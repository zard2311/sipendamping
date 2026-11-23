import sqlite3

def get_db_connection():
    db_path = 'database/database.sqlite'
    conn = sqlite3.connect(db_path)
    conn.row_factory = sqlite3.Row
    return conn

def cleanup_and_remap():
    conn = get_db_connection()
    cursor = conn.cursor()
    
    # 27 Kab/Kota Resmi Jawa Barat
    official_districts = {
        '3201': 'Kabupaten Bogor',
        '3202': 'Kabupaten Sukabumi',
        '3203': 'Kabupaten Cianjur',
        '3204': 'Kabupaten Bandung',
        '3205': 'Kabupaten Garut',
        '3206': 'Kabupaten Tasikmalaya',
        '3207': 'Kabupaten Ciamis',
        '3208': 'Kabupaten Kuningan',
        '3209': 'Kabupaten Cirebon',
        '3210': 'Kabupaten Majalengka',
        '3211': 'Kabupaten Sumedang',
        '3212': 'Kabupaten Indramayu',
        '3213': 'Kabupaten Subang',
        '3214': 'Kabupaten Purwakarta',
        '3215': 'Kabupaten Karawang',
        '3216': 'Kabupaten Bekasi',
        '3217': 'Kabupaten Bandung Barat',
        '3218': 'Kabupaten Pangandaran',
        '3271': 'Kota Bogor',
        '3272': 'Kota Sukabumi',
        '3273': 'Kota Bandung',
        '3274': 'Kota Cirebon',
        '3275': 'Kota Bekasi',
        '3276': 'Kota Depok',
        '3277': 'Kota Cimahi',
        '3278': 'Kota Tasikmalaya',
        '3279': 'Kota Banjar',
    }
    
    # Simpan mapping nama resmi -> ID
    name_to_target_id = {}
    
    for code, official_name in official_districts.items():
        cursor.execute("SELECT id FROM districts WHERE code = ?", (code,))
        row = cursor.fetchone()
        if row:
            name_to_target_id[official_name.upper()] = row['id']
            cursor.execute("UPDATE districts SET name = ? WHERE id = ?", (official_name, row['id']))
        else:
            cursor.execute("INSERT INTO districts (code, name, created_at, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)", (code, official_name))
            name_to_target_id[official_name.upper()] = cursor.lastrowid

    # Pemetaan untuk nama-nama lama / pendek
    alias_map = {
        'BANDUNG': name_to_target_id['KABUPATEN BANDUNG'],
        'KABUPATEN BANDUNG': name_to_target_id['KABUPATEN BANDUNG'],
        'BANDUNG BARAT': name_to_target_id['KABUPATEN BANDUNG BARAT'],
        'KABUPATEN BANDUNG BARAT': name_to_target_id['KABUPATEN BANDUNG BARAT'],
        'BOGOR': name_to_target_id['KABUPATEN BOGOR'],
        'KABUPATEN BOGOR': name_to_target_id['KABUPATEN BOGOR'],
        'KOTA BOGOR': name_to_target_id['KOTA BOGOR'],
        'SUKABUMI': name_to_target_id['KABUPATEN SUKABUMI'],
        'KABUPATEN SUKABUMI': name_to_target_id['KABUPATEN SUKABUMI'],
        'KOTA SUKABUMI': name_to_target_id['KOTA SUKABUMI'],
        'CIANJUR': name_to_target_id['KABUPATEN CIANJUR'],
        'GARUT': name_to_target_id['KABUPATEN GARUT'],
        'TASIKMALAYA': name_to_target_id['KABUPATEN TASIKMALAYA'],
        'KOTA TASIKMALAYA': name_to_target_id['KOTA TASIKMALAYA'],
        'CIAMIS': name_to_target_id['KABUPATEN CIAMIS'],
        'KUNINGAN': name_to_target_id['KABUPATEN KUNINGAN'],
        'CIREBON': name_to_target_id['KABUPATEN CIREBON'],
        'KOTA CIREBON': name_to_target_id['KOTA CIREBON'],
        'KARAWANG': name_to_target_id['KABUPATEN KARAWANG'],
        'MAJALENGKA': name_to_target_id['KABUPATEN MAJALENGKA'],
        'SUMEDANG': name_to_target_id['KABUPATEN SUMEDANG'],
        'INDRAMAYU': name_to_target_id['KABUPATEN INDRAMAYU'],
        'SUBANG': name_to_target_id['KABUPATEN SUBANG'],
        'PURWAKARTA': name_to_target_id['KABUPATEN PURWAKARTA'],
        'BEKASI': name_to_target_id['KABUPATEN BEKASI'],
        'KOTA BEKASI': name_to_target_id['KOTA BEKASI'],
        'PANGANDARAN': name_to_target_id['KABUPATEN PANGANDARAN'],
        'CIMAHI': name_to_target_id['KOTA CIMAHI'],
        'KOTA CIMAHI': name_to_target_id['KOTA CIMAHI'],
        'KOTA BANDUNG': name_to_target_id['KOTA BANDUNG'],
        'KOTA DEPOK': name_to_target_id['KOTA DEPOK'],
        'KOTA BANJAR': name_to_target_id['KOTA BANJAR'],
    }
    
    # 1. Remap sub_districts yang mengarah ke district non-resmi
    cursor.execute("SELECT id, name FROM districts")
    for d in cursor.fetchall():
        d_name_upper = d['name'].upper()
        if d['id'] not in name_to_target_id.values():
            # Ini duplikat
            target_id = alias_map.get(d_name_upper)
            if target_id:
                cursor.execute("UPDATE sub_districts SET district_id = ? WHERE district_id = ?", (target_id, d['id']))
                cursor.execute("UPDATE asn_profiles SET district_id = ? WHERE district_id = ?", (target_id, d['id']))
                cursor.execute("DELETE FROM districts WHERE id = ?", (d['id'],))
            else:
                # e.g. Brebes or other
                cursor.execute("DELETE FROM districts WHERE id = ?", (d['id'],))
                
    # 2. Hapus kecamatan duplikat jika ada (yang tidak punya desa atau code kosong)
    cursor.execute("""
        SELECT name, district_id, COUNT(*) as cnt, MIN(id) as keep_id 
        FROM sub_districts 
        GROUP BY name, district_id 
        HAVING cnt > 1
    """)
    for dup in cursor.fetchall():
        cursor.execute("SELECT id FROM sub_districts WHERE name = ? AND district_id = ? AND id != ?", 
                       (dup['name'], dup['district_id'], dup['keep_id']))
        for r in cursor.fetchall():
            cursor.execute("UPDATE villages SET sub_district_id = ? WHERE sub_district_id = ?", (dup['keep_id'], r['id']))
            cursor.execute("UPDATE asn_profiles SET sub_district_id = ? WHERE sub_district_id = ?", (dup['keep_id'], r['id']))
            cursor.execute("DELETE FROM sub_districts WHERE id = ?", (r['id'],))

    conn.commit()
    
    cursor.execute("SELECT COUNT(*) as c FROM districts")
    total_dists = cursor.fetchone()['c']
    cursor.execute("SELECT COUNT(*) as c FROM sub_districts")
    total_kecs = cursor.fetchone()['c']
    cursor.execute("SELECT COUNT(*) as c FROM villages")
    total_desas = cursor.fetchone()['c']
    
    print(f"\nHasil Pembersihan Master Wilayah:")
    print(f"- Total Kabupaten / Kota Resmi Jawa Barat: {total_dists}")
    print(f"- Total Kecamatan Terindeks Lengkap: {total_kecs}")
    print(f"- Total Desa / Kelurahan Terindeks Lengkap: {total_desas}")
    
    conn.close()

if __name__ == '__main__':
    cleanup_and_remap()
