"""Tugas 2 batch A: baris lama yang programnya sudah dikurasi di jenjang lain.

Hanya memperluas `levels` bila sumber entri itu sendiri menyebut jenjangnya, dan menambah nama persis baris lama
(`exact_names`) yang tidak terbaca setara karena huruf atau tahun di namanya.
Jalankan: python3 -I tugas2_a.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

ORDER = ['SMA', 'SMK', 'D3', 'D4', 'S1', 'S2', 'S3']

# slug -> extra levels; evidence is the entry's own text (quoted in the comment).
LEVELS = {
    'bank-indonesia': ['D4'],          # "Minimal semester 3 untuk S1/D4."
    'pertamina-sobat-bumi': ['D4'],    # "maksimal 8 semester (S1/D4)"
    'mdj': ['D3', 'D4'],               # "mahasiswa D3-S1" / "mahasiswa d3 hingga s1"
    'meratus': ['D3', 'D4'],           # "Untuk SMK/D3/D4 teknik"
    'rusia': ['S2', 'S3'],             # "S1 hingga S3"
    'indonesia-maju': ['S2'],          # "jalur bergelar S1/S2"
    'bca-finance-peduli': ['D4'],      # "mahasiswa aktif S1/D4"
    'cimb-niaga': ['D4'],              # "semester 5 S1/D4"
    'rumah-kepemimpinan': ['D4'],      # "untuk mahasiswa D4/S1"
    'guru-rpl': ['D4'],                # "belum/tidak sedang D4/S1"
    'bpi': ['D4'],                     # "jenjang D4/S1"
    'glow-and-lovely': ['S1', 'D4'],   # "Jalur parsial (mahasiswi)"
}

EXACT = {
    'turkiye-burslari-master': ['Türkiye Burslari S2'],
    'hkpfs': ['Hong Kong PhD Fellowship Scheme (HKPFS) 2027/28'],
    'fulbright-doktor': ['Fulbright Master dan PhD Indonesia'],
    'indonesia-bangkit': ['Beasiswa LPDP (Beasiswa Indonesia Bangkit)'],
    'bpi': ['Beasiswa BPI Kemendikbud'],
}


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    by_slug = {entry['slug']: entry for entry in data['scholarships']}
    for slug, extra in LEVELS.items():
        entry = by_slug[slug]
        entry['levels'] = sorted(set(entry['levels']) | set(extra), key=ORDER.index)
    for slug, names in EXACT.items():
        entry = by_slug[slug]
        current = list(entry.get('exact_names') or [])
        entry['exact_names'] = current + [name for name in names if name not in current]
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print('ok', len(LEVELS), 'level extensions,', len(EXACT), 'exact-name additions')


if __name__ == '__main__':
    main(sys.argv[1])
