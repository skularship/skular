"""Tugas 2 batch C: baris lama staging yang belum punya data kurasi, dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_c.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# ---------------------------------------------------------------- Beasiswa Riset BAZNAS (Kategori I, mahasiswa)

BAZNAS = 'https://baznas.go.id/pendistribusian-show/telah-dibuka-beasiswa-riset-baznas-tahun-2026/7472'
BAZNAS_PANDUAN = 'https://bazn.as/PanduanBeasiswaRisetBAZNAS2026'


def baznas_riset(key, levels, amount, thesis):
    return {
        'slug': 'baznas-riset-' + key,
        'names': ['Beasiswa Riset BAZNAS', 'Beasiswa Riset BAZNAS RI', 'Beasiswa Riset Tugas Akhir BAZNAS'],
        'levels': levels,
        'confidence': 'tinggi',
        'distinct': ['DIY', 'MAZAWA', 'Daerah'],
        'fields': {
            'institution': 'BAZNAS RI',
            'link': BAZNAS,
            'funding_type': 'parsial',
            'funding_summary': f'Bantuan dana riset {thesis} Rp{amount:,}'.replace(',', '.') + ' + mentoring dan workshop penulisan ilmiah.',
            'key_benefits': [
                f'Bantuan dana riset Rp{amount:,}'.replace(',', '.'),
                'Mentoring penulisan riset dengan Pimpinan dan Tim Ahli BAZNAS RI',
                'Kesempatan paparan riset dan terbit di book chapter BAZNAS',
            ],
            'requirement_tags': ['proposal'],
            'usual_open_month': 11,
            'scope': 'dalam_negeri',
        },
        'funding': {
            'basis': f'bantuan dana riset {thesis}',
            'year': 2026,
            'items': [item('Bantuan dana riset', amount, 'total', 'IDR', None, BAZNAS)],
        },
        'stages': [
            stage('berkas', 'Unduh panduan dan format berkas',
                  f'Untuk mahasiswa yang sedang menyusun {thesis} dengan tema zakat (Kategori I). Panduan dan format berkas '
                  'ada di tautan panduan resmi BAZNAS.', '2026: 3-11 November pukul 23.59 WIB', BAZNAS, after=False),
            stage('berkas', 'Isi formulir dan unggah berkas',
                  'Lewat formulir Kategori I mahasiswa (mahasiswa S1 prodi Manajemen Zakat dan Wakaf memakai formulir MAZAWA).',
                  '2026: 3-11 November pukul 23.59 WIB', BAZNAS, after=False),
            stage('kirim', 'Pengumuman penerima', None, None, BAZNAS),
        ],
        'documents': [],
        'files': [{'title': 'Panduan Beasiswa Riset BAZNAS 2026', 'url': BAZNAS_PANDUAN, 'kind': 'panduan'}],
        'sources': [{'label': 'BAZNAS: Telah dibuka Beasiswa Riset BAZNAS 2026', 'url': BAZNAS, 'note': 'Kategori, besaran, jadwal 3-11 November 2026.'}],
        'qc': f'Dicek dari pengumuman resmi BAZNAS 3 Nov 2026: Rp{amount:,}'.replace(',', '.') + f' untuk {"/".join(levels)}, '
              'pendaftaran 3-11 November 2026. Daftar berkas ada di panduan (tautan pendek bazn.as) yang belum terbaca.',
    }


# ---------------------------------------------------------------- Hubert H. Humphrey Fellowship (AMINEF)

HHH = ('https://www.aminef.or.id/grants-for-indonesians/fulbright-programs/fellowships/'
       'hubert-h-humphrey-fellowship-program-mid-career-professionals/')
HHH_FLYER = 'https://www.aminef.or.id/c/uploads/2026/06/HHH-FOS-Flyer.pdf'

humphrey = {
    'slug': 'humphrey-fellowship',
    'names': ['Hubert H. Humphrey Fellowship (AMINEF)', 'Hubert H. Humphrey Fellowship', 'Humphrey Fellowship',
              'Hubert H. Humphrey Fellowship Program', 'Beasiswa Humphrey Fellowship'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'AMINEF (Fulbright Indonesia), didanai Departemen Luar Negeri AS',
        'link': HHH,
        'minimum_value': 2.75,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'Program non-gelar 10 bulan di AS: tunjangan bulanan, buku, kuliah bila perlu, tiket pulang-pergi.',
        'key_benefits': [
            'Tunjangan hidup bulanan dan tunjangan buku',
            'Biaya kuliah bila diperlukan dan tiket pesawat pulang-pergi',
            'Dana kegiatan profesional (kunjungan lapangan, konferensi)',
        ],
        'requirement_tags': ['rekomendasi', 'cv', 'toefl_itp', 'toefl_ibt', 'ielts', 'duolingo'],
        'language_minimums': {'toefl_itp': 533, 'toefl_ibt': 72, 'ielts': 6.0, 'duolingo': 115},
        'usual_open_month': 5,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'program non-gelar 10 bulan (Agustus-Juni)',
        'year': 2026,
        'items': [
            item('Tunjangan hidup', None, 'bulan', 'USD', 'Ditambah tunjangan buku dan perlengkapan.', HHH),
            item('Biaya kuliah', None, None, 'USD', 'Bila diperlukan.', HHH),
            item('Tiket pesawat pulang-pergi', None, 'sekali', 'USD', 'Termasuk ke program bahasa Inggris bila perlu, dan seminar di Washington, DC.', HHH),
        ],
    },
    'stages': [
        stage('berkas', 'Isi aplikasi online',
              'Untuk profesional menengah (minimal 5 tahun kerja penuh waktu setelah S1 di sektor publik/nirlaba), sedang bekerja '
              'dengan dukungan atasan, IPK S1 minimal 2,75. Bidang: komunikasi & jurnalisme, hukum & tata kelola, kebijakan SDA, '
              'kebijakan publik & ekonomi, kebijakan kesehatan masyarakat, atau kebijakan teknologi. Jangan daftar langsung ke kampus AS.',
              'Tenggat biasanya 15 Juli (bisa berubah)', HHH, after=False),
        stage('berkas', 'Lampirkan 2 surat referensi dan skor bahasa Inggris',
              'Satu referensi dari atasan langsung, satu dari profesor/mentor di luar tempat kerjamu. Skor maksimal 2 tahun.',
              None, HHH, after=False),
        stage('kirim', 'Pengumuman dan penempatan kampus',
              'Penerima ditempatkan berkelompok sesuai bidang di kampus AS yang ditunjuk IIE. Program Agustus/September sampai Juni.',
              None, HHH),
    ],
    'documents': [
        doc('Formulir aplikasi online', 'Dalam bahasa Inggris.', 'Completed application form', HHH),
        doc('Skor TOEFL/IELTS/Duolingo (maks 2 tahun)', 'Minimal TOEFL ITP 533, iBT 72, IELTS 6,0, atau Duolingo 115.',
            'Copy of most recent (less than two years old) TOEFL ITP/ iBT or IELTS or Duolingo score', HHH),
        doc('Dua surat referensi', 'Satu dari atasan langsung, satu dari profesor/mentor di luar tempat kerja.', 'Two letters of reference', HHH),
        doc('Transkrip dan ijazah terlegalisir + terjemahan Inggris', None,
            'Legalized copy of academic transcript and diploma (in original language and English translation)', HHH),
        doc('KTP atau paspor', None, 'Copy of a valid identity document (KTP or passport)', HHH),
        doc('CV', 'Dalam bahasa Inggris.', 'Curriculum vitae', HHH),
    ],
    'files': [{'title': 'Bidang studi Humphrey Fellowship (PDF)', 'url': HHH_FLYER, 'kind': 'panduan'}],
    'sources': [{'label': 'AMINEF: Hubert H. Humphrey Fellowship', 'url': HHH, 'note': 'Syarat, berkas, manfaat, tenggat 15 Juli.'}],
    'qc': 'Program non-gelar (sertifikat), bukan S2; disimpan di baris S2 lama karena sasarannya lulusan S1 berpengalaman. '
          'Status di halaman AMINEF: pendaftaran sedang ditutup, tenggat biasanya 15 Juli.',
}

# ---------------------------------------------------------------- Prof. Stefan Banach Programme (NAWA)

BANACH = 'https://nawa.gov.pl/en/students/foreign-students/the-banach-scholarship-programme/documents-for-download'
BANACH_CALL = 'https://nawa.gov.pl/images/Banach/2026/Banach-2026---Call-for-applications-EN.pdf'
BANACH_UNIS = 'https://nawa.gov.pl/images/Banach/2026/Banach-NAWA---Att.-2.-List-of-universities-2026.pdf'
BANACH_EN = 'https://nawa.gov.pl/images/Banach/2026/Banach-NAWA---Att.-4-List-of-certificates-confirming-knowledge-of-English-language-2026.pdf'

banach = {
    'slug': 'banach-nawa',
    'names': ['Stefan Banach NAWA Programme (Polandia)', 'Banach NAWA Programme', 'Prof. Stefan Banach Programme',
              'Stefan Banach Scholarship Programme', 'Beasiswa Banach NAWA', 'Beasiswa Pemerintah Polandia (Banach)'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'NAWA (Badan Pertukaran Akademik Polandia) dan Kemlu Polandia',
        'link': BANACH,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'PLN2.500/bulan (maks 12 bulan per tahun), bebas biaya kuliah di kampus negeri, dan uang perjalanan sekali.',
        'key_benefits': [
            'Tunjangan PLN2.500 per bulan',
            'Bebas biaya kuliah di universitas negeri dan kursus persiapan NAWA',
            'Uang perjalanan internasional sekali bayar',
        ],
        'requirement_tags': ['loa_conditional'],
        'usual_open_month': 4,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'per bulan selama masa studi S2 (maks 12 bulan/tahun)',
        'year': 2026,
        'items': [
            item('Tunjangan bulanan', 2500, 'bulan', 'PLN', 'Maks 12 bulan per tahun akademik (5 bulan semester musim dingin, 7 bulan musim panas).', BANACH_CALL),
            item('Biaya kuliah', None, None, 'PLN', 'Dibebaskan di universitas negeri; di kampus swasta diatur kampus.', BANACH_CALL),
            item('Uang perjalanan internasional', None, 'sekali', 'PLN', 'Dibayar bersama tunjangan pertama.', BANACH_CALL),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar ke kampus Polandia pilihanmu',
              'Pilih prodi S2 di kampus yang punya perjanjian dengan NAWA, lalu ikut seleksi masuknya sendiri (NAWA tidak membantu '
              'penerimaan). Lulus S1 tahun 2024 atau sesudahnya (atau semester akhir), belum punya gelar S2, dan bahasa Inggris '
              'minimal B2 (atau Polandia B2, atau B1 untuk jalur kursus persiapan).', None, BANACH_CALL, after=False),
        stage('berkas', 'Isi aplikasi di sistem NAWA + video presentasi diri 3 menit',
              'Pilih kelompok negara 2 (Indonesia). Video menjelaskan tujuan, minat, dan alasan memilih bidang di Polandia. '
              'Kuota tiap kelompok bisa membuat pendaftaran ditutup lebih cepat.', '2026: sampai 8 Mei pukul 15.00 waktu Warsawa',
              BANACH_CALL, after=False),
        stage('lainnya', 'Penilaian formal dan substansi',
              'Nilai rata-rata S1 (0-70 poin, minimal 50), presentasi diri (0-30, minimal 20), rekomendasi perwakilan Polandia (0-10). '
              'Total minimal 70 poin.', None, BANACH_CALL),
        stage('kirim', 'Pengumuman hasil', 'Penerima menandatangani perjanjian beasiswa paling lambat 45 hari.', '2026: paling lambat 31 Juli', BANACH_CALL),
    ],
    'documents': [
        doc('Paspor (halaman data diri)', None, "the passport2 page with the Applicant's personal data", BANACH_CALL),
        doc('Ijazah S1 + transkrip berisi rata-rata nilai', 'Bila belum lulus: surat keterangan kampus berisi rata-rata nilai dan daftar mata kuliah (ada template).',
            'the first-cycle diploma obtained in one of the Programme countries, together with a', BANACH_CALL),
        doc('Bukti ikut seleksi masuk kampus Polandia', 'Surat penerimaan (boleh bersyarat), LoA awal, bukti pendaftaran, atau balasan kampus.',
            'the document confirming participation in the admission for full-time second-cycle studies', BANACH_CALL),
        doc('Bukti kemampuan bahasa (B2)', 'Sertifikat sesuai daftar Lampiran 4 (Inggris) atau Lampiran 3 (Polandia).',
            'the document confirming knowledge of the language in which the Applicant plans to study', BANACH_CALL),
        doc('Video presentasi diri (3 menit)', 'Tujuan, minat, alasan memilih bidang di Polandia, dan dampaknya untukmu.', 'length of the recording – 3 minutes', BANACH_CALL),
    ],
    'files': [
        {'title': 'Banach 2026 Call for Applications (PDF)', 'url': BANACH_CALL, 'kind': 'booklet'},
        {'title': 'Daftar universitas mitra NAWA 2026 (PDF)', 'url': BANACH_UNIS, 'kind': 'panduan'},
        {'title': 'Daftar sertifikat bahasa Inggris yang diakui 2026 (PDF)', 'url': BANACH_EN, 'kind': 'panduan'},
    ],
    'sources': [{'label': 'NAWA: Banach 2026 Call for Applications', 'url': BANACH_CALL, 'note': 'Syarat, berkas, penilaian, PLN2.500/bulan, tenggat 8 Mei 2026.'}],
    'qc': 'Dicek dari pengumuman resmi NAWA 2026: Indonesia termasuk negara program (kelompok 2), lulus S1 >= 2024, B2, '
          'PLN2.500/bulan, tenggat 8 Mei 2026, hasil 31 Juli 2026. Call 2027 belum terbit.',
}

# ---------------------------------------------------------------- JASSO Monbukagakusho Honors Scholarship

JASSO = 'https://www.studyinjapan.go.jp/en/planning/scholarships/jasso-scholarships/'

jasso = {
    'slug': 'jasso-honors',
    'names': ['Beasiswa JASSO', 'JASSO Scholarship', 'Monbukagakusho Honors Scholarship for Privately Financed International Students',
              'Beasiswa JASSO Honors'],
    'levels': ['S1', 'S2', 'S3'],
    'confidence': 'sedang',
    'distinct': ['MEXT', 'Research Student', 'Teacher Training', 'Embassy'],
    'fields': {
        'institution': 'JASSO (Japan Student Services Organization)',
        'link': JASSO,
        'funding_type': 'tunjangan',
        'funding_summary': '¥48.000 per bulan untuk mahasiswa asing biaya sendiri di Jepang, biasanya 1 tahun (April-Maret).',
        'key_benefits': [
            'Tunjangan ¥48.000 per bulan',
            'Untuk mahasiswa asing biaya sendiri yang sudah kuliah di Jepang',
            'Lulusan SMA bisa dapat reservasi lewat nilai EJU',
        ],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'per bulan, biasanya April-Maret (atau Oktober-Maret)',
        'year': 2026,
        'items': [item('Tunjangan bulanan', 48000, 'bulan', 'JPY', 'Lembaga bahasa Jepang ¥30.000.', JASSO)],
    },
    'stages': [
        stage('berkas', 'Daftar lewat kampusmu di Jepang (atau reservasi lewat EJU)',
              'Sudah kuliah di Jepang sebagai mahasiswa reguler (status residence Student), IPK tahun lalu minimal 2,30, JLPT N2 / '
              'EJU Bahasa Jepang 200 / bahasa Inggris CEFR B2, kiriman uang rata-rata di bawah ¥90.000 per bulan. Calon mahasiswa S1 '
              'bisa memilih "Apply for Reservation Program" saat daftar EJU.', None, JASSO, after=False),
        stage('kirim', 'Pengumuman dari JASSO lewat kampus', 'Jumlah yang bisa direkomendasikan berbeda tiap kampus.', None, JASSO),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'Study in Japan (JASSO): JASSO Scholarships', 'url': JASSO, 'note': 'Besaran, syarat, cara daftar.'}],
    'qc': 'Hanya untuk mahasiswa biaya sendiri yang sudah di Jepang (atau reservasi lewat EJU); bukan beasiswa penuh. Jadwal mengikuti kampus.',
}

ENTRIES = [
    baznas_riset('sarjana', ['D4', 'S1'], 4000000, 'skripsi/tugas akhir'),
    baznas_riset('magister', ['S2'], 7000000, 'tesis'),
    baznas_riset('doktor', ['S3'], 10000000, 'disertasi'),
    humphrey, banach, jasso,
]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        check(entry)
    slugs = [entry['slug'] for entry in ENTRIES]
    assert len(set(slugs)) == len(slugs)
    by_slug = {entry['slug']: entry for entry in ENTRIES}
    rows = [by_slug.pop(e['slug'], e) for e in data['scholarships']]
    data['scholarships'] = rows + list(by_slug.values())
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch C ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
