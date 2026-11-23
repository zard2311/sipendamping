import sqlite3
import openpyxl
import re
import os

def get_db_connection():
    db_path = 'database/database.sqlite'
    conn = sqlite3.connect(db_path)
    conn.row_factory = sqlite3.Row
    return conn

def clean_str(val):
    if val is None:
        return ''
    return str(val).strip()

def map_jabatan_and_quota(kelompok, eselon):
    kelompok = clean_str(kelompok)
    eselon = clean_str(eselon)
    
    if 'JPT' in kelompok or 'Eselon II' in kelompok:
        return (1, 5, 'JPT') # JPT quota 5
    elif 'Administrator' in kelompok or 'Pengawas' in kelompok or 'Eselon III' in kelompok or 'Eselon IV' in kelompok:
        return (2, 2, 'JA') # JA quota 2
    else:
        # Fungsional Ahli Utama, Madya, Muda
        return (3, 1, 'JF') # JF quota 1

def main():
    print("Membaca file rekap jabatan pegawai Dinkes...")
    wb = openpyxl.load_workbook('./vendor/Rekap_Kelompok_Jabatan_Dinkes_09-10-2026.xlsx', data_only=True)
    sheet = wb['Semua']
    
    conn = get_db_connection()
    cursor = conn.cursor()
    
    # 1. Pastikan OPD Dinkes ada
    cursor.execute("SELECT id FROM opds WHERE code = 'DINKES' OR name LIKE '%Dinas Kesehatan%' LIMIT 1")
    opd_row = cursor.fetchone()
    if opd_row:
        dinkes_opd_id = opd_row['id']
    else:
        cursor.execute("INSERT INTO opds (code, name, created_at, updated_at) VALUES ('DINKES', 'Dinas Kesehatan Provinsi Jawa Barat', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)")
        dinkes_opd_id = cursor.lastrowid
        
    # 2. Ambil atau Buat Unit Kerja
    unit_kerja_map = {}
    cursor.execute("SELECT id, name FROM unit_kerjas WHERE opd_id = ?", (dinkes_opd_id,))
    for r in cursor.fetchall():
        unit_kerja_map[r['name'].upper()] = r['id']
        
    # Default password hash ('password')
    default_pw_hash = '$2y$12$4MLQL78aLoH/8MskLmtyuObt/BqI38xbbjrEIp4Bd/7KEXN0Gmtpm'
    
    total_imported = 0
    total_updated = 0
    
    # Cache all districts, sub_districts, villages for fast domicile resolution
    print("Memuat data cache wilayah domisili Jawa Barat...")
    cursor.execute("SELECT id, UPPER(name) as name FROM districts")
    district_map = {r['name']: r['id'] for r in cursor.fetchall()}
    
    cursor.execute("SELECT id, district_id, UPPER(name) as name FROM sub_districts")
    sub_district_rows = cursor.fetchall()
    
    cursor.execute("SELECT id, sub_district_id, UPPER(name) as name FROM villages")
    village_rows = cursor.fetchall()
    
    # Helper to find village/subdistrict
    def find_wilayah_ids(kab_name, kec_name, desa_name):
        dist_id = None
        sub_id = None
        vill_id = None
        
        kab_clean = clean_str(kab_name).upper().replace('KAB.', 'KABUPATEN').strip()
        kec_clean = clean_str(kec_name).upper().strip()
        desa_clean = clean_str(desa_name).upper().strip()
        
        if kab_clean:
            for k, d_id in district_map.items():
                if kab_clean in k or k in kab_clean:
                    dist_id = d_id
                    break
                    
        if kec_clean:
            for r in sub_district_rows:
                if (dist_id is None or r['district_id'] == dist_id) and (kec_clean in r['name'] or r['name'] in kec_clean):
                    sub_id = r['id']
                    dist_id = r['district_id']
                    break
                    
        if desa_clean and sub_id:
            for r in village_rows:
                if r['sub_district_id'] == sub_id and (desa_clean in r['name'] or r['name'] in desa_clean):
                    vill_id = r['id']
                    break
                    
        return dist_id, sub_id, vill_id

    print(f"Memproses {sheet.max_row - 1} data pegawai...")
    
    for row_idx in range(2, sheet.max_row + 1):
        kelompok = clean_str(sheet.cell(row=row_idx, column=2).value)
        name = clean_str(sheet.cell(row=row_idx, column=3).value)
        nip = clean_str(sheet.cell(row=row_idx, column=4).value)
        golongan = clean_str(sheet.cell(row=row_idx, column=5).value)
        eselon = clean_str(sheet.cell(row=row_idx, column=6).value)
        nama_jabatan = clean_str(sheet.cell(row=row_idx, column=7).value)
        bidang_uptd = clean_str(sheet.cell(row=row_idx, column=8).value)
        unit_kerja_text = clean_str(sheet.cell(row=row_idx, column=9).value)
        
        alamat_jalan = clean_str(sheet.cell(row=row_idx, column=10).value)
        desa = clean_str(sheet.cell(row=row_idx, column=11).value)
        kecamatan = clean_str(sheet.cell(row=row_idx, column=12).value)
        kab_kota = clean_str(sheet.cell(row=row_idx, column=13).value)
        alamat_asli = clean_str(sheet.cell(row=row_idx, column=15).value) or clean_str(sheet.cell(row=row_idx, column=10).value)
        
        if not nip or not name:
            continue
            
        # Ensure Unit Kerja
        unit_name_target = bidang_uptd.upper() if bidang_uptd else 'DINAS KESEHATAN'
        if unit_name_target not in unit_kerja_map:
            cursor.execute("INSERT INTO unit_kerjas (opd_id, name, created_at, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)", (dinkes_opd_id, unit_name_target))
            unit_kerja_id = cursor.lastrowid
            unit_kerja_map[unit_name_target] = unit_kerja_id
        else:
            unit_kerja_id = unit_kerja_map[unit_name_target]
            
        jabatan_id, quota, echelon_code = map_jabatan_and_quota(kelompok, eselon)
        dist_id, sub_id, vill_id = find_wilayah_ids(kab_kota, kecamatan, desa)
        
        # Format clean email from NIP/Name
        clean_email = f"asn.{nip}@dinkes.jabarprov.go.id"
        
        # Check if user with this NIP already exists via AsnProfile or User
        cursor.execute("SELECT id, user_id FROM asn_profiles WHERE nip = ?", (nip,))
        existing_asn = cursor.fetchone()
        
        if existing_asn:
            user_id = existing_asn['user_id']
            # Update User
            cursor.execute("""
                UPDATE users SET name = ?, email = COALESCE(email, ?), updated_at = CURRENT_TIMESTAMP WHERE id = ?
            """, (name, clean_email, user_id))
            
            # Update AsnProfile
            cursor.execute("""
                UPDATE asn_profiles SET
                    name = ?,
                    jabatan_id = ?,
                    rank_group = ?,
                    opd_id = ?,
                    unit_kerja_id = ?,
                    district_id = COALESCE(?, district_id),
                    sub_district_id = COALESCE(?, sub_district_id),
                    village_id = COALESCE(?, village_id),
                    quota_target = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            """, (name, jabatan_id, golongan, dinkes_opd_id, unit_kerja_id, dist_id, sub_id, vill_id, quota, existing_asn['id']))
            total_updated += 1
        else:
            # Check user by email
            cursor.execute("SELECT id FROM users WHERE email = ?", (clean_email,))
            u_row = cursor.fetchone()
            if u_row:
                user_id = u_row['id']
            else:
                cursor.execute("""
                    INSERT INTO users (name, email, phone_number, password, role, is_active, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 'asn_pendamping', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                """, (name, clean_email, '0812' + nip[-8:], default_pw_hash))
                user_id = cursor.lastrowid
                
            # Insert AsnProfile
            cursor.execute("""
                INSERT INTO asn_profiles (user_id, nip, name, jabatan_id, rank_group, opd_id, unit_kerja_id, district_id, sub_district_id, village_id, quota_target, status_asn, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pns', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            """, (user_id, nip, name, jabatan_id, golongan, dinkes_opd_id, unit_kerja_id, dist_id, sub_id, vill_id, quota))
            total_imported += 1

    conn.commit()
    conn.close()
    
    print(f"\nSELESAI! Berhasil mengimpor {total_imported} ASN baru dan memperbarui {total_updated} ASN.")

if __name__ == '__main__':
    main()
