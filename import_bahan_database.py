import sqlite3
import openpyxl
import datetime
import os
import re

DB_PATH = 'database/database.sqlite'
BAHAN_DIR = 'BAHAN DATABASE'

def get_conn():
    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row
    return conn

def clean_str(val):
    if val is None:
        return ''
    return str(val).strip()

def map_jabatan(kategori, eselon, jabatan_nama):
    kat = clean_str(kategori).upper()
    es = clean_str(eselon).upper()
    jn = clean_str(jabatan_nama).upper()

    # 1: JPT (Eselon 1 & 2) -> Quota 10
    if 'JPT' in kat or 'SEKRETARIS DAERAH' in kat or 'ESELON I' in es or 'ESELON II' in es or 'II.A' in es or 'II.B' in es or 'I.B' in es or 'KEPALA DINAS' in jn:
        return 1, 10
    # 2: JF Madya -> Quota 5
    elif 'MADYA' in kat or 'UTAMA' in kat or 'MADYA' in jn or 'UTAMA' in jn:
        return 2, 5
    # 3: Sekdis / Kabid / Administrator (JA) -> Quota 5
    elif 'ADMINISTRATOR' in kat or 'SEKDIS' in jn or 'SEKRETARIS' in jn or 'KABID' in jn or 'KEPALA BIDANG' in jn or 'III.A' in es or 'III.B' in es:
        return 3, 5
    # 4: JF Muda & Pengawas -> Quota 1
    else:
        return 4, 1

def main():
    print("=== SINKRONISASI BAHAN DATABASE SIPENDAMPING ===")
    conn = get_conn()
    cur = conn.cursor()
    now = datetime.datetime.now().strftime('%Y-%m-%d %H:%M:%S')

    # 1. Cache Wilayah
    print("1. Memuat cache wilayah Jawa Barat...")
    cur.execute("SELECT id, UPPER(name) as name FROM districts")
    district_cache = {r['name']: r['id'] for r in cur.fetchall()}

    cur.execute("SELECT id, district_id, UPPER(name) as name FROM sub_districts")
    sub_district_rows = cur.fetchall()

    cur.execute("SELECT id, sub_district_id, UPPER(name) as name FROM villages")
    village_rows = cur.fetchall()

    def resolve_wilayah(kab_raw, kec_raw, desa_raw):
        kab = clean_str(kab_raw).upper().replace('KAB.', 'KABUPATEN').strip()
        kec = clean_str(kec_raw).upper().replace('KEC.', 'KECAMATAN').strip()
        desa = clean_str(desa_raw).upper().replace('DESA ', '').replace('KEL. ', '').replace('KELURAHAN ', '').strip()

        dist_id = None
        sub_id = None
        vill_id = None

        if kab:
            # 1. Exact match first (Crucial: prevents KABUPATEN BANDUNG from matching KABUPATEN BANDUNG BARAT)
            for k, d_id in district_cache.items():
                if kab == k:
                    dist_id = d_id
                    break
            if dist_id is None:
                for k, d_id in district_cache.items():
                    if kab in k or k in kab:
                        dist_id = d_id
                        break

        if kec:
            # Exact match subdistrict
            for r in sub_district_rows:
                if (dist_id is None or r['district_id'] == dist_id) and kec == r['name']:
                    sub_id = r['id']
                    if dist_id is None:
                        dist_id = r['district_id']
                    break
            if sub_id is None:
                for r in sub_district_rows:
                    if (dist_id is None or r['district_id'] == dist_id) and (kec in r['name'] or r['name'] in kec):
                        sub_id = r['id']
                        if dist_id is None:
                            dist_id = r['district_id']
                        break

        if desa and sub_id:
            for r in village_rows:
                if r['sub_district_id'] == sub_id and desa == r['name']:
                    vill_id = r['id']
                    break
            if vill_id is None:
                for r in village_rows:
                    if r['sub_district_id'] == sub_id and (desa in r['name'] or r['name'] in desa):
                        vill_id = r['id']
                        break

        if not vill_id and sub_id:
            for r in village_rows:
                if r['sub_district_id'] == sub_id:
                    vill_id = r['id']
                    break

        if not vill_id and dist_id:
            for s in sub_district_rows:
                if s['district_id'] == dist_id:
                    for r in village_rows:
                        if r['sub_district_id'] == s['id']:
                            vill_id = r['id']
                            sub_id = s['id']
                            break
                    if vill_id:
                        break

        if not vill_id:
            vill_id = 1 # Fallback village

        return dist_id, sub_id, vill_id

    # 2. Import DATA ASN.xlsx
    print("\n2. Mengimpor Data ASN dari BAHAN DATABASE/DATA ASN.xlsx...")
    asn_wb = openpyxl.load_workbook(os.path.join(BAHAN_DIR, 'DATA ASN.xlsx'), data_only=True)
    asn_sheet = asn_wb['20261020_dinkes_pool_pegawai']
    asn_rows = asn_sheet.iter_rows(values_only=True)
    header = next(asn_rows)
    h_idx = {name: i for i, name in enumerate(header)}

    # Cache existing OPDs & Unit Kerjas
    cur.execute("SELECT id, UPPER(name) as name FROM opds")
    opd_cache = {r['name']: r['id'] for r in cur.fetchall()}

    cur.execute("SELECT id, opd_id, UPPER(name) as name FROM unit_kerjas")
    unit_cache = {(r['opd_id'], r['name']): r['id'] for r in cur.fetchall()}

    default_pw_hash = '$2y$12$4MLQL78aLoH/8MskLmtyuObt/BqI38xbbjrEIp4Bd/7KEXN0Gmtpm' # 'password'

    opd_aliases = {
        'DINAS KESEHATAN': 'DINAS KESEHATAN PROVINSI JAWA BARAT',
        'DINAS SOSIAL': 'DINAS SOSIAL PROVINSI JAWA BARAT',
        'DINAS PEMBERDAYAAN PEREMPUAN, PERLINDUNGAN ANAK DAN KELUARGA BERENCANA': 'DINAS PEMBERDAYAAN PEREMPUAN, PERLINDUNGAN ANAK DAN KB',
    }

    asn_count = 0
    for row in asn_rows:
        nip = clean_str(row[h_idx['peg_nip']])
        name = clean_str(row[h_idx['peg_nama_lengkap']])
        if not nip or not name:
            continue

        raw_opd_name = clean_str(row[h_idx['satuan_kerja_nama']]).upper()
        if not raw_opd_name:
            raw_opd_name = 'DINAS KESEHATAN'
        
        opd_name = opd_aliases.get(raw_opd_name, raw_opd_name)

        if opd_name not in opd_cache:
            code = f"OPD_{len(opd_cache)+1:03d}"
            cur.execute("INSERT INTO opds (code, name, created_at, updated_at) VALUES (?, ?, ?, ?)",
                        (code, opd_name, now, now))
            opd_id = cur.lastrowid
            opd_cache[opd_name] = opd_id
        else:
            opd_id = opd_cache[opd_name]

        unit_name = clean_str(row[h_idx['unit_kerja_nama']]).upper()
        if not unit_name:
            unit_name = opd_name
        
        unit_key = (opd_id, unit_name)
        if unit_key not in unit_cache:
            cur.execute("INSERT INTO unit_kerjas (opd_id, name, created_at, updated_at) VALUES (?, ?, ?, ?)",
                        (opd_id, unit_name, now, now))
            unit_id = cur.lastrowid
            unit_cache[unit_key] = unit_id
        else:
            unit_id = unit_cache[unit_key]

        kategori = clean_str(row[h_idx['kategori_jabatan']])
        eselon = clean_str(row[h_idx['eselon_nm']])
        jabatan_nama = clean_str(row[h_idx['jabatan_nama']])
        jab_id, quota = map_jabatan(kategori, eselon, jabatan_nama)

        dist_id, sub_id, vill_id = resolve_wilayah(
            row[h_idx['kabkota']],
            row[h_idx['kecamatan']],
            row[h_idx['kelurahan']]
        )
        domicile = clean_str(row[h_idx['alamat']])

        email = f"asn.{nip}@dinkes.jabarprov.go.id"

        # Check existing user
        cur.execute("SELECT id FROM users WHERE email = ? LIMIT 1", (email,))
        u = cur.fetchone()
        if u:
            user_id = u['id']
            cur.execute("UPDATE users SET name = ? WHERE id = ?", (name, user_id))
        else:
            cur.execute("""
                INSERT INTO users (name, email, password, role, is_active, created_at, updated_at)
                VALUES (?, ?, ?, 'asn_pendamping', 1, ?, ?)
            """, (name, email, default_pw_hash, now, now))
            user_id = cur.lastrowid

        # Insert or update ASN Profile
        cur.execute("SELECT id FROM asn_profiles WHERE nip = ? LIMIT 1", (nip,))
        p = cur.fetchone()
        if p:
            cur.execute("""
                UPDATE asn_profiles SET
                    name = ?, jabatan_id = ?, opd_id = ?, unit_kerja_id = ?,
                    district_id = ?, sub_district_id = ?, village_id = ?,
                    domicile_address = ?, quota_target = ?, status_asn = 'pns', updated_at = ?
                WHERE id = ?
            """, (name, jab_id, opd_id, unit_id, dist_id, sub_id, vill_id, domicile, quota, now, p['id']))
        else:
            cur.execute("""
                INSERT INTO asn_profiles (
                    user_id, nip, name, jabatan_id, opd_id, unit_kerja_id,
                    district_id, sub_district_id, village_id, domicile_address,
                    quota_target, status_asn, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pns', ?, ?)
            """, (user_id, nip, name, jab_id, opd_id, unit_id, dist_id, sub_id, vill_id, domicile, quota, now, now))

        asn_count += 1

    conn.commit()
    print(f"-> Sukses memproses {asn_count} ASN ke database.")

    # Purge all old target data so ONLY BAHAN DATABASE targets exist
    print("\nMembersihkan data target lama agar HANYA data sasaran dari BAHAN DATABASE yang tersimpan...")
    cur.execute("DELETE FROM assignment_items")
    cur.execute("DELETE FROM egg_distributions")
    cur.execute("DELETE FROM visits")
    cur.execute("DELETE FROM checklist_assessments")
    cur.execute("DELETE FROM assignments")
    cur.execute("DELETE FROM children")
    cur.execute("DELETE FROM pregnant_mothers")
    cur.execute("DELETE FROM family_members")
    cur.execute("DELETE FROM families")
    conn.commit()

    # 3. Import DATA Bumil KEK
    print("\n3. Mengimpor Data Ibu Hamil KEK dari BAHAN DATABASE/DATA Bumil KEK Rekap Bandung Raya (201026).xlsx...")
    bumil_wb = openpyxl.load_workbook(os.path.join(BAHAN_DIR, 'DATA Bumil KEK Rekap Bandung Raya (201026).xlsx'), data_only=True)
    bumil_sheet = bumil_wb['REKAP BDG RAYA']
    bumil_rows = bumil_sheet.iter_rows(values_only=True)
    b_header = next(bumil_rows)
    b_idx = {name: i for i, name in enumerate(b_header)}

    bumil_count = 0
    for r in bumil_rows:
        nama = clean_str(r[b_idx['Nama']])
        if not nama:
            continue

        nik = clean_str(r[b_idx['NIK']]).replace('\xa0', '').strip()
        if not nik or len(nik) < 8:
            nik = f"32BUMIL{bumil_count+1:08d}"
        else:
            # Check unique NIK
            cur.execute("SELECT id FROM family_members WHERE nik = ? LIMIT 1", (nik,))
            if cur.fetchone():
                nik = f"{nik}_{bumil_count+1}"

        suami = clean_str(r[b_idx['Nama Suami']])
        kk_name = suami if suami else f"Kel. {nama}"

        kab = clean_str(r[b_idx['Kab/Kota']])
        kec = clean_str(r[b_idx['Kec']])
        desa = clean_str(r[b_idx['Desa/Kel']])
        puskesmas = clean_str(r[b_idx['Puskesmas']])
        posyandu = clean_str(r[b_idx['Posyandu']])

        dist_id, sub_id, vill_id = resolve_wilayah(kab, kec, desa)
        alamat = f"{desa}, Kec. {kec}, {kab}. Puskesmas {puskesmas}, Posyandu {posyandu}"

        lila = 21.0
        try:
            lila_val = float(clean_str(r[b_idx['LiLA']]))
            if lila_val > 0:
                lila = lila_val
        except:
            lila = 21.0

        if isinstance(r[b_idx['Tgl HPHT']], datetime.datetime):
            hpht_dt = r[b_idx['Tgl HPHT']].date()
        else:
            hpht_dt = datetime.date(2026, 3, 1)

        hpht_str = hpht_dt.strftime('%Y-%m-%d')
        hpl_dt = hpht_dt + datetime.timedelta(days=280)
        hpl_str = hpl_dt.strftime('%Y-%m-%d')

        tgl_lahir = '1998-01-01'
        if isinstance(r[b_idx['Tgl Lahir']], datetime.datetime):
            tgl_lahir = r[b_idx['Tgl Lahir']].strftime('%Y-%m-%d')

        # Create Family
        cur.execute("""
            INSERT INTO families (family_card_number, head_of_family_name, address, village_id, economic_status, is_poor_family, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'desil_1', 1, ?, ?)
        """, (nik, kk_name, alamat, vill_id, now, now))
        family_id = cur.lastrowid

        # Create Family Member
        cur.execute("""
            INSERT INTO family_members (family_id, nik, name, relationship_status, gender, birth_date, created_at, updated_at)
            VALUES (?, ?, ?, 'ibu', 'P', ?, ?, ?)
        """, (family_id, nik, nama, tgl_lahir, now, now))
        member_id = cur.lastrowid

        # Create Pregnant Mother
        cur.execute("""
            INSERT INTO pregnant_mothers (
                family_member_id, hpht, hpl, gestational_age_weeks_init, initial_lila, initial_hb, is_kek_indicator, is_anemia_indicator, status, created_at, updated_at
            ) VALUES (?, ?, ?, 16, ?, 10.2, 1, 0, 'pregnant', ?, ?)
        """, (member_id, hpht_str, hpl_str, lila, now, now))

        bumil_count += 1
        if bumil_count % 1000 == 0:
            conn.commit()
            print(f"  .. {bumil_count} bumil diimpor")

    conn.commit()
    print(f"-> Sukses memproses {bumil_count} Ibu Hamil KEK ke database.")

    # 4. Import DATA Gizi Kurang
    print("\n4. Mengimpor Data Balita Gizi Kurang dari BAHAN DATABASE/DATA Gizi Kurang (KBB, Kab. Bandung, Kota Bandung, Kota Cimahi).xlsx...")
    gizi_wb = openpyxl.load_workbook(os.path.join(BAHAN_DIR, 'DATA Gizi Kurang (KBB, Kab. Bandung, Kota Bandung, Kota Cimahi).xlsx'), data_only=True)
    gizi_sheet = gizi_wb['Gizi Kurang Bandung Raya']
    g_rows = gizi_sheet.iter_rows(values_only=True)
    next(g_rows) # skip title row
    g_header = next(g_rows)
    g_idx = {name: i for i, name in enumerate(g_header)}

    gizi_count = 0
    for r in g_rows:
        nama = clean_str(r[g_idx['Nama']])
        if not nama:
            continue

        ortu = clean_str(r[g_idx['Nama Ortu']])
        kk_name = f"Kel. {ortu}" if ortu else f"Kel. {nama}"

        jk = clean_str(r[g_idx['JK']])
        if not jk or jk not in ['L', 'P']:
            jk = 'L'

        tgl_lahir = '2024-01-01'
        if isinstance(r[g_idx['Tgl Lahir']], datetime.datetime):
            tgl_lahir = r[g_idx['Tgl Lahir']].strftime('%Y-%m-%d')

        kab = clean_str(r[g_idx['Kab/Kota']])
        kec = clean_str(r[g_idx['Kec']])
        desa = clean_str(r[g_idx['Desa/Kel']])
        puskesmas = clean_str(r[g_idx['Pukesmas']])
        posyandu = clean_str(r[g_idx['Posyandu']])
        rt = clean_str(r[g_idx['RT']])
        rw = clean_str(r[g_idx['RW']])
        alamat_extra = clean_str(r[g_idx['Alamat']])

        dist_id, sub_id, vill_id = resolve_wilayah(kab, kec, desa)
        alamat = f"RT {rt}/RW {rw} {alamat_extra}, {desa}, Kec. {kec}, {kab}. Posyandu {posyandu}, Puskesmas {puskesmas}"

        nik_anak = f"32BALITA{gizi_count+1:08d}"

        # Create Family
        cur.execute("""
            INSERT INTO families (family_card_number, head_of_family_name, address, village_id, economic_status, is_poor_family, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'desil_1', 1, ?, ?)
        """, (nik_anak, kk_name, alamat, vill_id, now, now))
        family_id = cur.lastrowid

        # Create Member
        cur.execute("""
            INSERT INTO family_members (family_id, nik, name, relationship_status, gender, birth_date, created_at, updated_at)
            VALUES (?, ?, ?, 'anak', ?, ?, ?, ?)
        """, (family_id, nik_anak, nama, jk, tgl_lahir, now, now))
        member_id = cur.lastrowid

        # Create Child
        cur.execute("""
            INSERT INTO children (
                family_member_id, birth_weight, birth_length, latest_underweight_status, latest_stunting_status, overall_risk_level, created_at, updated_at
            ) VALUES (?, 2.9, 48.0, 'indikasi_underweight', 'indikasi_stunting', 'high', ?, ?)
        """, (member_id, now, now))

        gizi_count += 1
        if gizi_count % 2000 == 0:
            conn.commit()
            print(f"  .. {gizi_count} balita diimpor")

    conn.commit()
    print(f"-> Sukses memproses {gizi_count} Balita Gizi Kurang ke database.")

    # Pastikan user Kepala Dinas (id: 3) terhubung ke OPD Dinkes
    cur.execute("SELECT id FROM opds WHERE name LIKE '%KESEHATAN%' LIMIT 1")
    dinkes_row = cur.fetchone()
    if dinkes_row:
        dinkes_id = dinkes_row['id']
        cur.execute("SELECT id FROM asn_profiles WHERE user_id = 3")
        if not cur.fetchone():
            cur.execute("""
                INSERT INTO asn_profiles (
                    user_id, nip, name, jabatan_id, opd_id, quota_target, status_asn, created_at, updated_at
                ) VALUES (3, '196501011990031001', 'Dr. H. Bambang Prawira, M.Si (Kepala Dinas)', 1, ?, 10, 'pns', ?, ?)
            """, (dinkes_id, now, now))
            conn.commit()

    conn.close()
    print("\n=== SELURUH DATA DARI BAHAN DATABASE BERHASIL DISINKRONISASI! ===")

if __name__ == '__main__':
    main()
