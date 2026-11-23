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
        return (1, 5, 'JPT')
    elif 'Administrator' in kelompok or 'Pengawas' in kelompok or 'Eselon III' in kelompok or 'Eselon IV' in kelompok:
        return (2, 2, 'JA')
    else:
        return (3, 1, 'JF')

def main():
    print("Membaca file rekap jabatan pegawai Dinkes...")
    wb = openpyxl.load_workbook('./vendor/Rekap_Kelompok_Jabatan_Dinkes_09-10-2026.xlsx', data_only=True)
    sheet = wb['Semua']
    
    conn = get_db_connection()
    cursor = conn.cursor()
    
    cursor.execute("SELECT id FROM opds WHERE code = 'DINKES' OR name LIKE '%Dinas Kesehatan%' LIMIT 1")
    dinkes_opd_id = cursor.fetchone()['id']
    
    unit_kerja_map = {}
    cursor.execute("SELECT id, name FROM unit_kerjas WHERE opd_id = ?", (dinkes_opd_id,))
    for r in cursor.fetchall():
        unit_kerja_map[r['name'].upper()] = r['id']
        
    cursor.execute("SELECT id, UPPER(name) as name FROM districts")
    district_map = {r['name']: r['id'] for r in cursor.fetchall()}
    
    cursor.execute("SELECT id, district_id, UPPER(name) as name FROM sub_districts")
    sub_district_rows = cursor.fetchall()
    
    cursor.execute("SELECT id, sub_district_id, UPPER(name) as name FROM villages")
    village_rows = cursor.fetchall()
    
    def find_wilayah_ids(kab_name, kec_name, desa_name, raw_addr):
        dist_id = None
        sub_id = None
        vill_id = None
        
        kab_clean = clean_str(kab_name).upper().replace('KAB.', 'KABUPATEN').replace('(KOTA)', 'KOTA').strip()
        kec_clean = clean_str(kec_name).upper().replace('(KECAMATAN)', '').strip()
        desa_clean = clean_str(desa_name).upper().replace('(KELURAHAN)', '').replace('(DESA)', '').strip()
        
        # 1. Direct match if provided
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
                    
        # 2. Heuristic search inside raw_addr / full address if missing
        if not sub_id and raw_addr:
            raw_upper = raw_addr.upper()
            for r in sub_district_rows:
                # word boundary match for subdistrict
                if len(r['name']) >= 5 and f" {r['name']} " in f" {raw_upper} ":
                    sub_id = r['id']
                    dist_id = r['district_id']
                    break
                    
        return dist_id, sub_id, vill_id

    total_updated = 0
    
    for row_idx in range(2, sheet.max_row + 1):
        nip = clean_str(sheet.cell(row=row_idx, column=4).value)
        bidang_uptd = clean_str(sheet.cell(row=row_idx, column=8).value)
        alamat_jalan = clean_str(sheet.cell(row=row_idx, column=10).value)
        desa = clean_str(sheet.cell(row=row_idx, column=11).value)
        kecamatan = clean_str(sheet.cell(row=row_idx, column=12).value)
        kab_kota = clean_str(sheet.cell(row=row_idx, column=13).value)
        alamat_asli = clean_str(sheet.cell(row=row_idx, column=15).value) or alamat_jalan
        
        if not nip:
            continue
            
        full_domicile_text = alamat_asli if alamat_asli else (alamat_jalan or 'Jawa Barat')
        dist_id, sub_id, vill_id = find_wilayah_ids(kab_kota, kecamatan, desa, full_domicile_text)
        
        cursor.execute("""
            UPDATE asn_profiles SET
                district_id = ?,
                sub_district_id = ?,
                village_id = ?,
                domicile_address = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE nip = ?
        """, (dist_id, sub_id, vill_id, full_domicile_text, nip))
        total_updated += 1
        
    conn.commit()
    conn.close()
    print(f"SELESAI! Memperbarui domisili dan alamat {total_updated} ASN.")

if __name__ == '__main__':
    main()
