import pandas as pd
import sqlite3
import datetime
import os
import re

DB_PATH = 'database/database.sqlite'
EXCEL_PATH = '9_10_26 Gizi Kurang Agustus.xls'

print("Membaca file excel...")
df = pd.read_excel(EXCEL_PATH)
print(f"Total baris pada Excel: {len(df)}")

conn = sqlite3.connect(DB_PATH)
cur = conn.cursor()

now = datetime.datetime.now().strftime('%Y-%m-%d %H:%M:%S')

# Helper map
district_cache = {}
sub_district_cache = {}
village_cache = {}

# Load existing districts, sub_districts, villages
cur.execute("SELECT id, name FROM districts")
for row in cur.fetchall():
    district_cache[row[1].upper().strip()] = row[0]

cur.execute("SELECT id, district_id, name FROM sub_districts")
for row in cur.fetchall():
    sub_district_cache[(row[1], row[2].upper().strip())] = row[0]

cur.execute("SELECT id, sub_district_id, name FROM villages")
for row in cur.fetchall():
    village_cache[(row[1], row[2].upper().strip())] = row[0]

def get_or_create_district(name):
    name_clean = str(name).strip().upper()
    if not name_clean or name_clean == 'NAN':
        name_clean = 'JAWA BARAT'
    if name_clean in district_cache:
        return district_cache[name_clean]
    
    code = f"DIST_{len(district_cache)+1:03d}"
    cur.execute("INSERT INTO districts (code, name, created_at, updated_at) VALUES (?, ?, ?, ?)",
                (code, name_clean.title(), now, now))
    d_id = cur.lastrowid
    district_cache[name_clean] = d_id
    return d_id

def get_or_create_sub_district(district_id, name):
    name_clean = str(name).strip().upper()
    if not name_clean or name_clean == 'NAN':
        name_clean = 'WILAYAH LAIN'
    key = (district_id, name_clean)
    if key in sub_district_cache:
        return sub_district_cache[key]
    
    code = f"SUB_{district_id}_{len(sub_district_cache)+1:04d}"
    cur.execute("INSERT INTO sub_districts (district_id, code, name, created_at, updated_at) VALUES (?, ?, ?, ?, ?)",
                (district_id, code, name_clean.title(), now, now))
    s_id = cur.lastrowid
    sub_district_cache[key] = s_id
    return s_id

def get_or_create_village(sub_district_id, name):
    name_clean = str(name).strip().upper()
    if not name_clean or name_clean == 'NAN':
        name_clean = 'DESA LAIN'
    key = (sub_district_id, name_clean)
    if key in village_cache:
        return village_cache[key]
    
    code = f"VIL_{sub_district_id}_{len(village_cache)+1:05d}"
    cur.execute("INSERT INTO villages (sub_district_id, code, name, created_at, updated_at) VALUES (?, ?, ?, ?, ?)",
                (sub_district_id, code, name_clean.title(), now, now))
    v_id = cur.lastrowid
    village_cache[key] = v_id
    return v_id

def parse_weight(v):
    if v is None or pd.isna(v):
        return 8.0
    if isinstance(v, datetime.time):
        return round(v.hour + v.minute / 10.0, 2)
    try:
        val = float(v)
        if val < 1.0: # fraction of day
            return round(val * 24.0, 2)
        return round(val, 2)
    except:
        return 8.0

def parse_height(v):
    if v is None or pd.isna(v):
        return 75.0
    if isinstance(v, datetime.datetime):
        days = (v.date() - datetime.date(1900, 1, 1)).days + 1
        return float(days * 24 + v.hour)
    try:
        return round(float(v), 2)
    except:
        return 75.0

print("Memulai import seluruh data sasaran gizi kurang...")

# Let's check existing NIKs to avoid duplicate violations
existing_niks = set()
cur.execute("SELECT nik FROM family_members")
for r in cur.fetchall():
    existing_niks.add(str(r[0]))

inserted_count = 0
skipped_count = 0

batch_families = []
batch_members = []
batch_children = []
batch_measurements = []

# Ambil ID user pertama untuk pencatat (admin)
cur.execute("SELECT id FROM users LIMIT 1")
default_user_row = cur.fetchone()
default_user_id = default_user_row[0] if default_user_row else 1

for idx, r in df.iterrows():
    raw_nik = str(r['NIK']).strip().replace('.0', '') if not pd.isna(r['NIK']) else f"SASARAN_{idx+1}"
    if len(raw_nik) < 6:
        raw_nik = f"32_{raw_nik}_{idx+1}"
    
    if raw_nik in existing_niks:
        raw_nik = f"{raw_nik}_{idx+1}"
    existing_niks.add(raw_nik)

    nama_anak = str(r['Nama']).strip().title() if not pd.isna(r['Nama']) else f"Anak Sasaran {idx+1}"
    jk = 'L' if str(r['JK']).strip().upper() == 'L' else 'P'
    
    tgl_lahir = None
    if not pd.isna(r['Tgl Lahir']):
        try:
            tgl_lahir = pd.to_datetime(r['Tgl Lahir']).strftime('%Y-%m-%d')
        except:
            tgl_lahir = '2024-01-01'
    else:
        tgl_lahir = '2024-01-01'

    tgl_ukur = None
    if not pd.isna(r['Tgl Pengukuran']):
        try:
            tgl_ukur = pd.to_datetime(r['Tgl Pengukuran']).strftime('%Y-%m-%d')
        except:
            tgl_ukur = '2026-08-15'
    else:
        tgl_ukur = '2026-08-15'

    d_id = get_or_create_district(r['Kab/Kota'])
    s_id = get_or_create_sub_district(d_id, r['Kecamatan'])
    v_id = get_or_create_village(s_id, r['Desa/Kel'])

    posyandu = str(r['Posyandu']).strip().title() if not pd.isna(r['Posyandu']) else ''
    pusk = str(r['Puskesmas']).strip().title() if not pd.isna(r['Puskesmas']) else ''
    alamat = f"Posyandu {posyandu}, Puskesmas {pusk}" if posyandu else f"Puskesmas {pusk}"

    tb_u_str = str(r['TB/U']).strip().upper() if not pd.isna(r['TB/U']) else 'NORMAL'
    stunting_status = 'normal'
    if 'SANGAT PENDEK' in tb_u_str:
        stunting_status = 'stunting_berat'
    elif 'PENDEK' in tb_u_str:
        stunting_status = 'indikasi_stunting'

    bb_val = parse_weight(r['Berat'])
    tb_val = parse_height(r['Tinggi'])

    try:
        birth_dt = datetime.datetime.strptime(tgl_lahir, '%Y-%m-%d')
        meas_dt = datetime.datetime.strptime(tgl_ukur, '%Y-%m-%d')
        age_months = max(0, int((meas_dt - birth_dt).days / 30.4375))
    except:
        age_months = 12

    # 1. Insert Family
    kk_no = f"KK_{raw_nik[:12]}" if len(raw_nik) >= 12 else f"KK_{raw_nik}"
    cur.execute("""
        INSERT INTO families (family_card_number, head_of_family_name, nik_head, phone_number, address, village_id, economic_status, is_poor_family, bpjs_status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    """, (kk_no, f"Orang Tua {nama_anak}", raw_nik, '-', alamat, v_id, 'desil_1', 1, 'pbi_apbn', now, now))
    family_id = cur.lastrowid

    # 2. Insert Family Member (Anak)
    cur.execute("""
        INSERT INTO family_members (family_id, nik, name, relationship_status, gender, birth_date, blood_type, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    """, (family_id, raw_nik, nama_anak, 'anak', jk, tgl_lahir, '-', now, now))
    member_id = cur.lastrowid

    # 3. Insert Child
    cur.execute("""
        INSERT INTO children (family_member_id, birth_weight, birth_length, is_premature, birth_order, delivery_place, immunization_status, exclusive_breastfeeding, latest_stunting_status, latest_wasting_status, latest_underweight_status, latest_development_status, overall_risk_level, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    """, (member_id, 3.0, 48.0, 0, 1, pusk, 'belum_lengkap', 1, stunting_status, 'indikasi_wasting', 'indikasi_underweight', 'meragukan', 'high', now, now))
    child_id = cur.lastrowid

    # 4. Insert Child Measurement
    cur.execute("""
        INSERT INTO child_measurements (child_id, measurement_date, age_in_months, weight, height, status_bb_u, status_tb_u, status_bb_tb, stunting_risk_indication, wasting_risk_indication, notes, recorded_by, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    """, (child_id, tgl_ukur, age_months, bb_val, tb_val, 'berat_kurang', 'pendek' if stunting_status != 'normal' else 'normal', 'gizi_kurang', 1 if stunting_status != 'normal' else 0, 1, f"Data Agustus 2026 - Posyandu {posyandu}", default_user_id, now, now))

    inserted_count += 1
    if inserted_count % 5000 == 0:
        conn.commit()
        print(f"Telah diimport: {inserted_count} / {len(df)} data...")

conn.commit()
conn.close()

print(f"\nSELESAI! Total data sasaran balita gizi kurang berhasil diimport: {inserted_count}")
