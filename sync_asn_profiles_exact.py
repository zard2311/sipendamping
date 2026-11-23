import sqlite3
import openpyxl
import os

DB_PATH = 'database/database.sqlite'
EXCEL_PATH = 'BAHAN DATABASE/DATA ASN.xlsx'

def main():
    conn = sqlite3.connect(DB_PATH)
    cur = conn.cursor()

    # 1. Pastikan 7 Jabatan Terdaftar di database
    jabatans_def = [
        (1, 'JPT', 'JPT', 10, '10 Sasaran (5 Bumil KEK dan 5 Balita Gizi Kurang)'),
        (2, 'ADMINISTRATOR', 'Administrator', 5, '5 Sasaran (2 Bumil KEK dan 3 Balita Gizi Kurang)'),
        (3, 'JF_MADYA', 'Jabatan Fungsional Ahli Madya', 5, '5 Sasaran (2 Bumil KEK dan 3 Balita Gizi Kurang)'),
        (4, 'JF_MUDA', 'Jabatan Fungsional Ahli Muda', 1, '1 Sasaran (Salah satu: Bumil KEK atau Balita Gizi Kurang)'),
        (5, 'JF_UTAMA', 'Jabatan Fungsional Ahli Utama', 5, '5 Sasaran (2 Bumil KEK dan 3 Balita Gizi Kurang)'),
        (6, 'PENGAWAS', 'Pengawas', 1, '1 Sasaran (Salah satu: Bumil KEK atau Balita Gizi Kurang)'),
        (7, 'SEKDA', 'Sekretaris Daerah', 10, '10 Sasaran (5 Bumil KEK dan 5 Balita Gizi Kurang)'),
    ]

    for j_id, code, name, quota, desc in jabatans_def:
        cur.execute("SELECT id FROM jabatans WHERE id = ?", (j_id,))
        if cur.fetchone():
            cur.execute("""
                UPDATE jabatans SET code = ?, name = ?, default_quota = ?, description = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            """, (code, name, quota, desc, j_id))
        else:
            cur.execute("""
                INSERT INTO jabatans (id, code, name, default_quota, description, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            """, (j_id, code, name, quota, desc))

    conn.commit()

    mapping = {
        'Administrator': (2, 5),
        'Jabatan Fungsional Ahli Madya': (3, 5),
        'Jabatan Fungsional Ahli Muda': (4, 1),
        'Jabatan Fungsional Ahli Utama': (5, 5),
        'JPT': (1, 10),
        'Pengawas': (6, 1),
        'Sekretaris Daerah': (7, 10),
    }

    wb = openpyxl.load_workbook(EXCEL_PATH, data_only=True)
    sheet = wb['20261020_dinkes_pool_pegawai']
    rows = sheet.iter_rows(values_only=True)
    header = next(rows)
    h_idx = {name: i for i, name in enumerate(header)}

    updated_counts = {k: 0 for k in mapping.keys()}
    total_processed = 0

    for r in rows:
        nip = str(r[h_idx['peg_nip']]).strip() if r[h_idx['peg_nip']] else ''
        kat = str(r[h_idx['kategori_jabatan']]).strip() if r[h_idx['kategori_jabatan']] else ''

        if not nip or kat not in mapping:
            continue

        jab_id, quota = mapping[kat]

        cur.execute("""
            UPDATE asn_profiles
            SET jabatan_id = ?, quota_target = ?, updated_at = CURRENT_TIMESTAMP
            WHERE nip = ?
        """, (jab_id, quota, nip))

        if cur.rowcount > 0:
            updated_counts[kat] += 1
            total_processed += 1

    conn.commit()

    print("=== HASIL SINKRONISASI PROFIL ASN SESUAI TABEL EXCEL ===")
    print(f"{'Kategori Jabatan':<32} | {'Target Kuota':<12} | {'Komposisi Sasaran':<25} | {'Jumlah ASN':<10}")
    print("-" * 88)
    for kat, (jab_id, quota) in mapping.items():
        if quota == 10:
            komposisi = "5 KEK & 5 Gizi Kurang"
        elif quota == 5:
            komposisi = "2 KEK & 3 Gizi Kurang"
        else:
            komposisi = "Salah satu (KEK / Gizi)"
        print(f"{kat:<32} | {quota:<12} | {komposisi:<25} | {updated_counts[kat]:<10}")

    print("-" * 88)
    print(f"{'Grand Total':<72} | {total_processed:<10}")

    conn.close()

if __name__ == '__main__':
    main()
