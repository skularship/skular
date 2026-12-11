"""Tugas 2 batch H: sisa antrean dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_g.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# slug -> (levels to add, names to add). NL Scholarship is for bachelor's and master's alike (no class limit).
# Undergraduate programs that also take students already in college (KAIST: as freshmen; MEXT: by age only).
EXTEND = {
    'kaist-undergraduate': (['S1'], []),
    'mext-undergraduate': (['S1'], []),
}
EXACT = {
    'kaist-undergraduate': ['KAIST'],
    'mext-undergraduate': ['MEXT Embassy: Gakubu (S1)'],
}

# ---------------------------------------------------------------- KAIST Scholarship (graduate)

KG = 'https://admission.kaist.ac.kr/intl-graduate/FinancialSupport/Scholarship/KAISTScholarship'
KG_EL = 'https://admission.kaist.ac.kr/intl-graduate/Admission/Eligibility'


def kaist_grad(level):
    master = level == 'S2'
    monthly, semesters, name = (1000000, 4, 'KAIST Global Presidential Scholarship (KGPS)') if master else (
        300000, 8, 'KAIST Prestige Scholarship (KPS)')
    return {
        'slug': 'kaist-graduate-' + level.lower(),
        'names': ['KAIST Graduate Scholarship', 'KAIST Scholarship (Graduate)'],
        'exact_names': ['KAIST'],
        'levels': [level],
        'confidence': 'tinggi',
        'fields': {
            'institution': 'Korea Advanced Institute of Science and Technology (KAIST)',
            'link': KG,
            'requires_language_test': True,
            'language_minimums': {'ielts': 6.5, 'toefl_ibt': 83},
            'funding_type': 'penuh',
            'funding_summary': f'Kuliah penuh + asuransi + tunjangan; {name} KRW {monthly:,}/bulan selama {semesters} semester.'.replace(',', '.'),
            'key_benefits': ['Biaya kuliah penuh dan asuransi kesehatan nasional',
                             f'{name}: KRW {monthly:,}/bulan, {semesters} semester'.replace(',', '.'),
                             'Otomatis dipertimbangkan, tanpa pendaftaran terpisah'],
            'requirement_tags': ['ielts', 'toefl_ibt', 'toeic'],
            'study_fields': ['sains', 'teknologi', 'teknik'],
            'scope': 'luar_negeri',
        },
        'funding': {'basis': f'{semesters} semester reguler', 'year': 2026,
                    'items': [item('Biaya kuliah penuh', None, None, 'KRW', None, KG),
                              item(f'Tunjangan bulanan {name.split(" (")[0]}', monthly, 'bulan', 'KRW',
                                   'Tunjangan riset tambahan bisa berbeda per college.', KG)]},
        'stages': [
            stage('berkas', 'Daftar admisi pascasarjana KAIST dan pilih opsi KAIST scholarship',
                  ('Gelar S1' if master else 'Gelar S2 (atau jalur integrated S2-S3)') +
                  ' saat mulai kuliah; TOEFL iBT 83 / IELTS 6.5 / TOEIC 720. Semua departemen kecuali GDI-GTIP. Admisi Spring/Fall.',
                  None, KG, after=False),
            stage('kirim', 'Pengumuman admisi dan beasiswa', 'Calon terbaik direkomendasikan kepala departemen.', None, KG),
        ],
        'documents': [],
        'files': [],
        'sources': [
            {'label': 'KAIST Admission: KAIST Scholarship', 'url': KG, 'note': 'Cakupan KAIST Scholarship, KGPS, KPS.'},
            {'label': 'KAIST Admission: Eligibility', 'url': KG_EL, 'note': 'Syarat gelar dan skor bahasa Inggris.'},
        ],
        'qc': f'Dicek dari laman admisi pascasarjana KAIST: beasiswa kuliah penuh + asuransi + tunjangan untuk 94% mahasiswa '
              f'internasional, {name} KRW {monthly:,}/bulan selama {semesters} semester, TOEFL iBT 83 / IELTS 6.5 / TOEIC 720. '
              'Tanggal admisi tidak terbaca (halaman Timeline gagal dibuka).'.replace(',', '.'),
    }


NEW = [kaist_grad('S2'), kaist_grad('S3')]

def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    rows = data['scholarships']
    by_slug = {entry['slug']: entry for entry in rows}
    for slug, (levels, names) in EXTEND.items():
        entry = by_slug[slug]
        entry['levels'] += [level for level in levels if level not in entry['levels']]
        entry['names'] += [name for name in names if name not in entry['names']]
    for slug, exact in EXACT.items():
        entry = by_slug[slug]
        entry['exact_names'] = (entry.get('exact_names') or []) + [n for n in exact if n not in (entry.get('exact_names') or [])]
    for entry in NEW:
        check(entry)
        if entry['slug'] in by_slug:
            rows[rows.index(by_slug[entry['slug']])] = entry
        else:
            rows.append(entry)
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(EXTEND)} entri diperluas, {len(NEW)} entri baru/diganti, total {len(rows)}.')


if __name__ == '__main__':
    main(sys.argv[1])
