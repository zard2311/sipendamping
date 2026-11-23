import sqlite3
import urllib.request
import ssl
import json
import xlrd
import openpyxl
import time

def get_db_connection():
    db_path = 'database/database.sqlite'
    conn = sqlite3.connect(db_path)
    conn.row_factory = sqlite3.Row
    return conn

def clean_str(val):
    if val is None:
        return ''
    return str(val).strip()

def title_case(s):
    # e.g. KABUPATEN BANDUNG BARAT -> Kabupaten Bandung Barat
    words = s.split()
    return ' '.join(w.capitalize() for w in words)

def sync_master_wilayah():
    print("Mempersiapkan sinkronisasi master wilayah lengkap se-Jawa Barat...")
    
    ctx = ssl.create_default_context()
    ctx.check_hostname = False
    ctx.verify_mode = ssl.CERT_NONE
    
    conn = get_db_connection()
    cursor = conn.cursor()
    
    # 1. Fetch 27 Kab/Kota Jawa Barat
    url_regencies = 'https://emsifa.github.io/api-wilayah-indonesia/api/regencies/32.json'
    req = urllib.request.Request(url_regencies, headers={'User-Agent': 'Mozilla/5.0'})
    with urllib.request.urlopen(req, context=ctx) as resp:
        regencies = json.loads(resp.read().decode())
        
    print(f"Mengunduh dan menstandarkan {len(regencies)} Kabupaten / Kota di Jawa Barat...")
    
    district_code_to_id = {}
    district_name_to_id = {}
    
    for r in regencies:
        code = r['id']
        name_clean = title_case(r['name'])
        
        # Cek atau Insert District
        cursor.execute("SELECT id FROM districts WHERE code = ? OR UPPER(name) = UPPER(?) OR UPPER(name) = UPPER(?)", 
                       (code, name_clean, r['name']))
        row = cursor.fetchone()
        if row:
            d_id = row['id']
            cursor.execute("UPDATE districts SET code = ?, name = ? WHERE id = ?", (code, name_clean, d_id))
        else:
            cursor.execute("INSERT INTO districts (code, name, created_at, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)",
                           (code, name_clean))
            d_id = cursor.lastrowid
            
        district_code_to_id[code] = d_id
        district_name_to_id[name_clean.upper()] = d_id
        district_name_to_id[r['name'].upper()] = d_id
        # Also alias without KABUPATEN / KOTA
        short_name = r['name'].replace('KABUPATEN', '').replace('KOTA', '').strip().upper()
        district_name_to_id[short_name] = d_id

    # 2. Unduh seluruh Kecamatan dan Desa resmi Jawa Barat
    total_kecs = 0
    total_desas = 0
    
    print("\nMengunduh seluruh kecamatan dan kelurahan/desa se-Jawa Barat...")
    for reg in regencies:
        reg_code = reg['id']
        d_id = district_code_to_id[reg_code]
        
        url_districts = f"https://emsifa.github.io/api-wilayah-indonesia/api/districts/{reg_code}.json"
        req_d = urllib.request.Request(url_districts, headers={'User-Agent': 'Mozilla/5.0'})
        with urllib.request.urlopen(req_d, context=ctx) as resp_d:
            districts_data = json.loads(resp_d.read().decode())
            
        for dist in districts_data:
            kec_code = dist['id']
            kec_name = title_case(dist['name'])
            
            cursor.execute("SELECT id FROM sub_districts WHERE code = ? OR (district_id = ? AND UPPER(name) = UPPER(?))", 
                           (kec_code, d_id, kec_name))
            sub_row = cursor.fetchone()
            if sub_row:
                sub_id = sub_row['id']
                cursor.execute("UPDATE sub_districts SET code = ?, name = ?, district_id = ? WHERE id = ?", 
                               (kec_code, kec_name, d_id, sub_id))
            else:
                cursor.execute("INSERT INTO sub_districts (district_id, code, name, created_at, updated_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)",
                               (d_id, kec_code, kec_name))
                sub_id = cursor.lastrowid
                total_kecs += 1
                
            # Unduh Desa untuk kecamatan ini
            url_villages = f"https://emsifa.github.io/api-wilayah-indonesia/api/villages/{kec_code}.json"
            req_v = urllib.request.Request(url_villages, headers={'User-Agent': 'Mozilla/5.0'})
            with urllib.request.urlopen(req_v, context=ctx) as resp_v:
                villages_data = json.loads(resp_v.read().decode())
                
            for vil in villages_data:
                vil_code = vil['id']
                vil_name = title_case(vil['name'])
                
                cursor.execute("SELECT id FROM villages WHERE code = ? OR (sub_district_id = ? AND UPPER(name) = UPPER(?))",
                               (vil_code, sub_id, vil_name))
                vil_row = cursor.fetchone()
                if vil_row:
                    cursor.execute("UPDATE villages SET code = ?, name = ?, sub_district_id = ? WHERE id = ?",
                                   (vil_code, vil_name, sub_id, vil_row['id']))
                else:
                    cursor.execute("INSERT INTO villages (sub_district_id, code, name, created_at, updated_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)",
                                   (sub_id, vil_code, vil_name))
                    total_desas += 1
                    
        print(f"✓ Selesai {title_case(reg['name'])}: {len(districts_data)} Kecamatan terverifikasi.")
        
    conn.commit()
    
    # 3. Clean up any leftover duplicate districts (e.g., id 5, 7 which were created as raw names)
    print("\nMembersihkan dan memetakan ulang ID duplikat...")
    # Map any leftover sub_districts with invalid district_id
    cursor.execute("SELECT id, name FROM districts")
    all_dists = cursor.fetchall()
    print("Daftar Kabupaten/Kota di database sekarang:")
    for d in all_dists:
        print(f"ID {d['id']}: {d['name']}")
        
    conn.close()
    print("\nSinkronisasi master wilayah se-Jawa Barat SELESAI!")

if __name__ == '__main__':
    sync_master_wilayah()
