import sys
import os
import openpyxl
import sqlite3
import datetime
import json

DB_PATH = 'database/database.sqlite'

def clean_str(val):
    if val is None:
        return ''
    return str(val).strip()

def main():
    if len(sys.argv) < 3:
        print(json.dumps({'status': False, 'message': 'Argumen file dan target_type dibutuhkan'}))
        sys.exit(1)

    file_path = sys.argv[1]
    target_type = sys.argv[2] # 'gizi_kurang' or 'bumil_kek'

    if not os.path.exists(file_path):
        print(json.dumps({'status': False, 'message': f'File {file_path} tidak ditemukan'}))
        sys.exit(1)

    try:
        conn = sqlite3.connect(DB_PATH)
        conn.row_factory = sqlite3.Row
        cur = conn.cursor()
        now = datetime.datetime.now().strftime('%Y-%m-%d %H:%M:%S')

        # Wilayah Cache with normalization
        def norm(text):
            if not text:
                return ''
            t = str(text).lower()
            t = re.sub(r'^(kabupaten|kota|kecamatan|desa|kelurahan|kab\.?|kec\.?|des\.?|kel\.?)\s+', '', t)
            return re.sub(r'[^a-z0-9]', '', t)

        cur.execute("SELECT id, name FROM districts")
        district_list = sorted([(r['id'], norm(r['name']), r['name']) for r in cur.fetchall()], key=lambda x: -len(x[1]))

        cur.execute("SELECT id, district_id, name FROM sub_districts")
        sub_list = sorted([(r['id'], r['district_id'], norm(r['name']), r['name']) for r in cur.fetchall()], key=lambda x: -len(x[1]))

        cur.execute("SELECT id, sub_district_id, name FROM villages")
        village_list = sorted([(r['id'], r['sub_district_id'], norm(r['name']), r['name']) for r in cur.fetchall()], key=lambda x: -len(x[1]))

        def get_district_id(kab_str):
            if not kab_str:
                return None
            k = str(kab_str).upper().strip()
            if 'BARAT' in k or 'KBB' in k:
                return 2 # Kabupaten Bandung Barat
            if 'KOTA BANDUNG' in k:
                return 41 # Kota Bandung
            if 'KABUPATEN BANDUNG' in k or 'KAB. BANDUNG' in k or 'KAB BANDUNG' in k or k == 'BANDUNG':
                return 1 # Kabupaten Bandung
            if 'CIMAHI' in k:
                return 45 # Kota Cimahi
            return None

        def resolve_wilayah(kab_raw, kec_raw, desa_raw):
            dist_id = get_district_id(kab_raw)
            kab_n = norm(kab_raw)
            kec_n = norm(kec_raw)
            desa_n = norm(desa_raw)

            # 1. District fallback if not in Bandung Raya standard
            if not dist_id:
                dist_id = next((d[0] for d in district_list if d[1] == kab_n), None)
                if not dist_id and kab_n:
                    dist_id = next((d[0] for d in district_list if d[1] in kab_n or kab_n in d[1]), None)

            # 2. SubDistrict
            sub_id = None
            if kec_n:
                sub_id = next((s[0] for s in sub_list if (dist_id is None or s[1] == dist_id) and s[2] == kec_n), None)
                if not sub_id:
                    sub_id = next((s[0] for s in sub_list if (dist_id is None or s[1] == dist_id) and (s[2] in kec_n or kec_n in s[2])), None)
                if sub_id and not dist_id:
                    dist_id = next((s[1] for s in sub_list if s[0] == sub_id), None)

            # 3. Village
            vill_id = None
            if desa_n:
                vill_id = next((v[0] for v in village_list if (sub_id is None or v[1] == sub_id) and v[2] == desa_n), None)
                if not vill_id:
                    vill_id = next((v[0] for v in village_list if (sub_id is None or v[1] == sub_id) and (v[2] in desa_n or desa_n in v[2])), None)

            if not vill_id and sub_id:
                vill_id = next((v[0] for v in village_list if v[1] == sub_id), None)

            if not vill_id:
                vill_id = 1

            return dist_id, sub_id, vill_id

        wb = openpyxl.load_workbook(file_path, data_only=True)
        sheet = wb.active

        rows = sheet.iter_rows(values_only=True)
        header = None
        for r in rows:
            clean_r = [clean_str(x).upper() for x in r if x is not None]
            if 'NAMA' in clean_r:
                header = [clean_str(x) for x in r]
                break

        if not header:
            print(json.dumps({'status': False, 'message': 'Header kolom NAMA tidak ditemukan dalam file Excel'}))
            sys.exit(1)

        h_idx = {name.upper().strip(): i for i, name in enumerate(header) if name}

        def get_val(r, col_names, default=''):
            for c in col_names:
                if c.upper() in h_idx:
                    idx = h_idx[c.upper()]
                    if idx < len(r) and r[idx] is not None:
                        return r[idx]
            return default

        imported_count = 0

        if target_type == 'gizi_kurang':
            for r in rows:
                nama = clean_str(get_val(r, ['Nama', 'Nama Anak', 'Nama Balita']))
                if not nama:
                    continue

                jk = clean_str(get_val(r, ['JK', 'Jenis Kelamin'], 'L')).upper()
                if jk not in ['L', 'P']:
                    jk = 'L'

                tgl_lahir = get_val(r, ['Tgl Lahir', 'Tanggal Lahir'])
                if isinstance(tgl_lahir, datetime.datetime):
                    tgl_lahir_str = tgl_lahir.strftime('%Y-%m-%d')
                else:
                    tgl_lahir_str = '2024-01-01'

                ortu = clean_str(get_val(r, ['Nama Ortu', 'Nama Ibu', 'Nama Orang Tua', 'Orang Tua']))
                kk_name = f"Kel. {ortu}" if ortu else f"Kel. {nama}"

                kab = clean_str(get_val(r, ['Kab/Kota', 'Kabupaten', 'Kota']))
                kec = clean_str(get_val(r, ['Kec', 'Kecamatan']))
                desa = clean_str(get_val(r, ['Desa/Kel', 'Desa', 'Kelurahan']))
                alamat_detail = clean_str(get_val(r, ['Alamat', 'Posyandu']))

                dist_id, sub_id, vill_id = resolve_wilayah(kab, kec, desa)
                alamat_full = f"{alamat_detail}, {desa}, Kec. {kec}, {kab}"

                nik_anak = f"32UP{datetime.datetime.now().strftime('%y%m%d')}C{imported_count+1:05d}"

                cur.execute("""
                    INSERT INTO families (family_card_number, head_of_family_name, address, village_id, economic_status, is_poor_family, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 'desil_1', 1, ?, ?)
                """, (nik_anak, kk_name, alamat_full, vill_id, now, now))
                family_id = cur.lastrowid

                cur.execute("""
                    INSERT INTO family_members (family_id, nik, name, relationship_status, gender, birth_date, created_at, updated_at)
                    VALUES (?, ?, ?, 'anak', ?, ?, ?, ?)
                """, (family_id, nik_anak, nama, jk, tgl_lahir_str, now, now))
                member_id = cur.lastrowid

                cur.execute("""
                    INSERT INTO children (family_member_id, birth_weight, birth_length, latest_underweight_status, latest_stunting_status, overall_risk_level, created_at, updated_at)
                    VALUES (?, 2.9, 48.0, 'indikasi_underweight', 'indikasi_stunting', 'high', ?, ?)
                """, (member_id, now, now))

                imported_count += 1

        else: # bumil_kek
            for r in rows:
                nama = clean_str(get_val(r, ['Nama', 'Nama Ibu', 'Nama Bumil']))
                if not nama:
                    continue

                nik = clean_str(get_val(r, ['NIK']))
                if not nik or len(nik) < 8:
                    nik = f"32UP{datetime.datetime.now().strftime('%y%m%d')}B{imported_count+1:05d}"

                suami = clean_str(get_val(r, ['Nama Suami', 'Suami']))
                kk_name = suami if suami else f"Kel. {nama}"

                kab = clean_str(get_val(r, ['Kab/Kota', 'Kabupaten', 'Kota']))
                kec = clean_str(get_val(r, ['Kec', 'Kecamatan']))
                desa = clean_str(get_val(r, ['Desa/Kel', 'Desa', 'Kelurahan']))
                alamat_detail = clean_str(get_val(r, ['Alamat', 'Posyandu']))

                dist_id, sub_id, vill_id = resolve_wilayah(kab, kec, desa)
                alamat_full = f"{alamat_detail}, {desa}, Kec. {kec}, {kab}"

                lila = 21.0
                try:
                    l_val = float(clean_str(get_val(r, ['LiLA', 'LILA', 'Lila'])))
                    if l_val > 0:
                        lila = l_val
                except:
                    lila = 21.0

                hpht = get_val(r, ['Tgl HPHT', 'HPHT'])
                if isinstance(hpht, datetime.datetime):
                    hpht_dt = hpht.date()
                else:
                    hpht_dt = datetime.date(2026, 3, 1)

                hpl_dt = hpht_dt + datetime.timedelta(days=280)

                tgl_lahir = get_val(r, ['Tgl Lahir', 'Tanggal Lahir'])
                if isinstance(tgl_lahir, datetime.datetime):
                    tgl_lahir_str = tgl_lahir.strftime('%Y-%m-%d')
                else:
                    tgl_lahir_str = '1998-01-01'

                cur.execute("""
                    INSERT INTO families (family_card_number, head_of_family_name, address, village_id, economic_status, is_poor_family, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 'desil_1', 1, ?, ?)
                """, (nik, kk_name, alamat_full, vill_id, now, now))
                family_id = cur.lastrowid

                cur.execute("""
                    INSERT INTO family_members (family_id, nik, name, relationship_status, gender, birth_date, created_at, updated_at)
                    VALUES (?, ?, ?, 'ibu', 'P', ?, ?, ?)
                """, (family_id, nik, nama, tgl_lahir_str, now, now))
                member_id = cur.lastrowid

                cur.execute("""
                    INSERT INTO pregnant_mothers (family_member_id, hpht, hpl, gestational_age_weeks_init, initial_lila, initial_hb, is_kek_indicator, is_anemia_indicator, status, created_at, updated_at)
                    VALUES (?, ?, ?, 16, ?, 10.2, 1, 0, 'pregnant', ?, ?)
                """, (member_id, hpht_dt.strftime('%Y-%m-%d'), hpl_dt.strftime('%Y-%m-%d'), lila, now, now))

                imported_count += 1

        conn.commit()
        conn.close()

        print(json.dumps({'status': True, 'count': imported_count, 'message': f'Berhasil mengimpor {imported_count} data sasaran baru.'}))

    except Exception as e:
        print(json.dumps({'status': False, 'message': str(e)}))
        sys.exit(1)

if __name__ == '__main__':
    main()
