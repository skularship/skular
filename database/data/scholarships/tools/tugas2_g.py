"""Tugas 2 batch G: sisa antrean dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_g.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# slug -> (levels to add, names to add). NL Scholarship is for bachelor's and master's alike (no class limit).
EXTEND = {
    'nl-scholarship': (['S1'], []),
}

BAZNAS = 'https://baznas.go.id/program/pendidikan-dakwah'
BAZNAS_DAFTAR = 'https://beasiswa.baznas.go.id'

cendekia = {
    'slug': 'cendekia-baznas',
    'names': ['Beasiswa Cendekia Baznas', 'Beasiswa Cendekia BAZNAS', 'Beasiswa Cendekia BAZNAS Dalam Negeri'],
    'levels': ['D4', 'S1'],
    'confidence': 'rendah',
    'fields': {
        'institution': 'Badan Amil Zakat Nasional (BAZNAS)',
        'link': BAZNAS_DAFTAR,
        'sktm_require': True,
        'funding_type': 'parsial',
        'funding_summary': 'Subsidi UKT selama 4 semester untuk mahasiswa D4/S1 dari keluarga kurang mampu.',
        'key_benefits': ['Subsidi UKT selama 4 semester'],
        'requirement_tags': ['sktm'],
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'subsidi UKT 4 semester',
        'year': 2026,
        'items': [item('Subsidi UKT', None, 'semester', 'IDR', 'Selama 4 semester; besaran tidak tertulis.', BAZNAS)],
    },
    'stages': [
        stage('berkas', 'Daftar di portal beasiswa BAZNAS', 'Untuk mahasiswa dari keluarga kurang mampu.', None, BAZNAS_DAFTAR,
              after=False),
        stage('kirim', 'Pengumuman penerima', None, None, BAZNAS_DAFTAR),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'BAZNAS: Pendidikan dan Dakwah', 'url': BAZNAS,
                 'note': 'Beasiswa Cendekia BAZNAS Dalam Negeri: D4/S1, subsidi UKT 4 semester.'}],
    'qc': 'Dicek dari laman resmi BAZNAS: Cendekia BAZNAS Dalam Negeri untuk mahasiswa D4/S1 dari keluarga kurang mampu, '
          'subsidi UKT 4 semester. Syarat rinci, jadwal, dan besaran ada di portal pendaftaran saat dibuka.',
}


# ---------------------------------------------------------------- Beasiswa Bakti BCA (S1 PTN, semester 3)

BCA = 'https://www.bca.co.id/id/tentang-bca/CSR/Bakti-BCA/bakti-pendidikan/beasiswa-bakti-bca'
BCA_GUIDE = 'https://pustaka.bca.co.id/tentang-bca/CSR/bakti-bca/beasiswa-bakti-bca/20260730-panduan-pendaftara-beasiswa-bakti-bca.pdf'
BCA_FAQ = 'https://pustaka.bca.co.id/tentang-bca/CSR/bakti-bca/beasiswa-bakti-bca/20260730-faq-beasiswa-bakti-bca.pdf'

bakti_bca = {
    'slug': 'bakti-bca',
    'names': ['Beasiswa Bakti BCA'],
    'levels': ['S1'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'PT Bank Central Asia Tbk (Bakti BCA)',
        'link': BCA,
        'maximum_age': 21,
        'min_semester': 3,
        'max_semester': 3,
        'campus_types': ['negeri'],
        'requires_interview': True,
        'funding_type': 'parsial',
        'funding_summary': 'Dana pendidikan + program pengembangan Bakti Champions selama 1 tahun (semester 4-5) untuk S1 PTN.',
        'key_benefits': ['Bantuan dana pendidikan 1 tahun', 'Program pengembangan dan project-based learning', 'Komunitas alumni Bakti Champions'],
        'requirement_tags': ['wawancara'],
        'usual_open_month': 8,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': '1 tahun (Januari-Desember, semester 4 dan 5)',
        'year': 2026,
        'items': [item('Bantuan dana pendidikan', None, None, 'IDR', 'Besaran tidak tertulis di laman.', BCA)],
    },
    'stages': [
        stage('berkas', 'Pendaftaran online',
              'S1 non-vokasi PTN, sedang semester 3, usia maks 21 per 31 Des 2026, belum menikah, tidak menerima beasiswa lain. '
              'Pilih kategori: bantuan finansial, prestasi akademis, atau prestasi non-akademis (min. provinsi, 3 tahun terakhir).',
              '2026: dibuka 3 Agustus', BCA, after=False),
        stage('berkas', 'Pengumuman lolos seleksi administrasi', None, '2026: 13 Oktober', BCA, after=True),
        stage('tes', 'Assessment online', None, '2026: 14-18 Oktober', BCA, after=True),
        stage('wawancara', 'Assessment tahap II dan interview', None, '2026: 27 Oktober - 1 November', BCA, after=True),
        stage('kirim', 'Pengumuman penerima beasiswa', None, '2026: 25 November', BCA),
    ],
    'documents': [],
    'files': [
        {'title': 'Panduan pendaftaran Beasiswa Bakti BCA', 'url': BCA_GUIDE, 'kind': 'panduan'},
        {'title': 'FAQ Beasiswa Bakti BCA', 'url': BCA_FAQ, 'kind': 'panduan'},
    ],
    'sources': [{'label': 'BCA: Beasiswa Bakti BCA', 'url': BCA, 'note': 'Kategori, kriteria umum, periode, tahapan 2026.'}],
    'qc': 'Dicek dari laman resmi BCA: S1 non-vokasi PTN semester 3, usia maks 21 per 31 Des 2026, tiga kategori, '
          'manfaat Jan-Des untuk semester 4-5, daftar mulai 3 Agu 2026, pengumuman 25 Nov 2026. Nominal tidak tertulis.',
}

# ---------------------------------------------------------------- Amartha STEAM Fellowship

AMARTHA = 'https://beasiswa.amartha.org/steam/'
AMARTHA_PRODI = 'https://beasiswa.amartha.org/steam/Daftar-Program-Studi-Amartha-STEAM-Fellowship.pdf'

amartha = {
    'slug': 'amartha-steam',
    'names': ['Beasiswa Amartha STEAM Fellowship', 'Amartha STEAM Fellowship'],
    'levels': ['D4', 'S1'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Amartha.org (Yayasan Tanggung Renteng Sejahtera)',
        'link': AMARTHA,
        'gender': 'perempuan',
        'minimum_value': 3.0,
        'min_semester': 4,
        'max_semester': 4,
        'funding_type': 'parsial',
        'funding_summary': 'Hingga Rp22 juta/tahun: UKT maks Rp5 juta/semester + uang saku Rp1 juta/bulan, untuk mahasiswi STEAM.',
        'key_benefits': ['Dana UKT hingga Rp5.000.000 per semester', 'Uang saku Rp1.000.000 per bulan', 'Bootcamp, pendanaan inovasi sosial, magang'],
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': '1 tahun program (total hingga Rp22 juta)',
        'year': 2026,
        'items': [
            item('Dana UKT', 5000000, 'semester', 'IDR', 'Hingga Rp5 juta per semester.', AMARTHA),
            item('Uang saku', 1000000, 'bulan', 'IDR', None, AMARTHA),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar akun dan isi formulir',
              'Mahasiswi aktif semester 4, IPK minimal 3,00, prodi STEAM di kampus yang ada di daftar resmi.', None, AMARTHA,
              after=False),
        stage('kirim', 'Pengumuman penerima', None, None, AMARTHA),
    ],
    'documents': [],
    'files': [{'title': 'Daftar program studi Amartha STEAM Fellowship', 'url': AMARTHA_PRODI, 'kind': 'panduan'}],
    'sources': [{'label': 'Amartha STEAM Fellowship', 'url': AMARTHA, 'note': 'Fasilitas dan persyaratan.'}],
    'qc': 'Dicek dari laman resmi Amartha STEAM Fellowship: perempuan, mahasiswa aktif semester 4, IPK 3,00, prodi STEAM di '
          'kampus terdaftar, dana hingga Rp22 juta/tahun (UKT hingga Rp5 juta/semester + Rp1 juta/bulan). Jadwal tidak tertulis.',
}

# ---------------------------------------------------------------- Arryman Scholarship (ISRSF - SOAS)

ARRYMAN = 'https://isrsf.org/arryman-scholarship-page'

arryman = {
    'slug': 'arryman-soas',
    'names': ['Arryman Scholarship (ISRSF - SOAS)', 'Arryman Scholarship', 'SOAS Arryman Scholarship'],
    'levels': ['S2', 'S3'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Indonesian Scholarship and Research Support Foundation (ISRSF)',
        'link': ARRYMAN,
        'maximum_age': 35,
        'minimum_value': 3.0,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': True,
        'language_minimums': {'ielts': 6.5, 'toefl_ibt': 95, 'duolingo': 120},
        'funding_type': 'penuh',
        'funding_summary': 'Jalur S2 lanjut S3 ekonomi di SOAS London: kuliah penuh, tunjangan hidup, tiket PP, visa, asuransi.',
        'key_benefits': ['Biaya kuliah penuh S2 sampai S3', 'Tunjangan tempat tinggal dan hidup', 'Peluang postdoc di IFAR setelah lulus'],
        'requirement_tags': ['ielts', 'toefl_ibt', 'duolingo', 'esai', 'rekomendasi', 'wawancara'],
        'usual_open_month': 11,
        'study_fields': ['ekonomi_bisnis'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S2 sampai selesai S3 di SOAS',
        'year': 2027,
        'items': [
            item('Biaya kuliah penuh', None, None, 'GBP', None, ARRYMAN),
            item('Tunjangan tempat tinggal dan hidup', None, 'bulan', 'GBP', None, ARRYMAN),
            item('Tiket PP Jakarta-London', None, 'sekali', 'GBP', 'Ditambah biaya visa dan asuransi kesehatan.', ARRYMAN),
        ],
    },
    'stages': [
        stage('esai', 'Formulir online + esai publikasi + 2 rekomendasi',
              'Satu jalur S2 lanjut S3 (bukan S2 atau S3 saja) di bidang ekonomi/kebijakan ekonomi/pembangunan.',
              '2027: tenggat 31 Januari', ARRYMAN, after=False),
        stage('berkas', 'Seleksi administrasi', None, '2027: Februari', ARRYMAN, after=True),
        stage('wawancara', 'Wawancara', None, '2027: Maret', ARRYMAN, after=True),
        stage('kirim', 'Pengumuman penerima lewat email', 'Lalu wajib diterima resmi oleh Departemen Ekonomi SOAS.',
              '2027: 31 Maret', ARRYMAN),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'ISRSF: Arryman Scholarship 2027', 'url': ARRYMAN, 'note': 'Cakupan, syarat, skor bahasa, jadwal.'}],
    'qc': 'Dicek dari laman resmi ISRSF: WNI usia maks 35, S1 IPK 3,0, IELTS 6.5 (6.0 tiap bagian)/TOEFL iBT 95/Duolingo 120, '
          'wajib kembali sebagai akademisi, tenggat 31 Jan 2027, pengumuman 31 Mar 2027.',
}

# ---------------------------------------------------------------- MTCP Scholarship (Malaysia, S2)

MTCP = 'https://mtcp.kln.gov.my/scholarship'
MTCP_GL = 'https://mtcp.kln.gov.my/storage/scholarship/admin/1777383818_APPLICATION%20GUIDELINES%20FOR%20MTCP%20SCHOLARSHIP%202026.pdf'

mtcp = {
    'slug': 'mtcp',
    'names': ['Malaysian Technical Cooperation Programme (MTCP) Scholarship', 'MTCP Scholarship'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Kementerian Luar Negeri Malaysia (MTCP)',
        'link': MTCP,
        'maximum_age': 45,
        'minimum_value': 3.0,
        'requires_language_test': True,
        'language_minimums': {'ielts': 6.0, 'toefl_ibt': 60},
        'funding_type': 'penuh',
        'funding_summary': 'S2 penuh waktu di Malaysia (24-36 bulan): biaya kuliah, tunjangan bulanan, tiket pesawat PP.',
        'key_benefits': ['Biaya kuliah selama masa beasiswa', 'Tunjangan bulanan', 'Tiket pesawat ekonomi pergi-pulang'],
        'requirement_tags': ['ielts', 'toefl_ibt', 'cv', 'rekomendasi', 'surat_sehat', 'loa_unconditional'],
        'usual_open_month': 5,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S2 24-36 bulan',
        'year': 2026,
        'items': [
            item('Biaya kuliah', None, None, 'MYR', 'Dibayar langsung ke kampus.', MTCP_GL),
            item('Tunjangan bulanan', None, 'bulan', 'MYR', None, MTCP_GL),
            item('Tiket pesawat ekonomi PP', None, 'sekali', 'MYR', None, MTCP_GL),
        ],
    },
    'stages': [
        stage('berkas', 'Dapatkan Full Offer Letter kampus Malaysia', 'Intake September/Oktober; kampus dari daftar MTCP.', None,
              MTCP_GL, after=False),
        stage('berkas', 'Daftar dan unggah berkas di sistem MTCP', None, '2026: 4 Mei - 12 Juni', MTCP_GL, after=False),
        stage('kirim', 'Pengumuman penerima', 'Status dipantau di sistem MTCP.', None, MTCP_GL),
    ],
    'documents': [
        doc('Paspor', 'Berlaku minimal 12 bulan.', 'Copy of Passport Information Page as evidence of nationality', MTCP_GL),
        doc('Transkrip akademik S1', 'Plus dokumen sistem penilaian kampus.', 'Copy of Academic Transcript', MTCP_GL),
        doc('Bukti kemampuan bahasa Inggris', 'IELTS 6 / TOEFL iBT 60, atau surat bahasa pengantar Inggris.',
            'Proof of English Language Proficiency test', MTCP_GL),
        doc('Curriculum Vitae', None, 'Curriculum Vitae', MTCP_GL),
        doc('Medical Report', 'Formulir dari situs MTCP, berlaku 6 bulan.', 'Medical Report', MTCP_GL),
        doc('Dua surat rekomendasi', 'Formulir dari situs MTCP.', 'Letter of Recommendation from two (2) referees', MTCP_GL),
        doc('Full Offer Letter kampus Malaysia', 'Untuk intake September/Oktober.', 'Valid Full Offer Letter from Malaysian Universities',
            MTCP_GL),
    ],
    'files': [{'title': 'Application Guidelines MTCP Scholarship 2026', 'url': MTCP_GL, 'kind': 'panduan'}],
    'sources': [
        {'label': 'MTCP Scholarship', 'url': MTCP, 'note': 'Syarat, benefit, dokumen resmi.'},
        {'label': 'Guidelines MTCP Scholarship 2026', 'url': MTCP_GL, 'note': 'Jadwal 4 Mei-12 Jun 2026, 7 berkas, bidang prioritas.'},
    ],
    'qc': 'Dicek dari laman dan panduan resmi MTCP 2026: Indonesia ada di daftar negara penerima (no. 58), usia maks 45, '
          'IPK 3,0, IELTS 6/TOEFL iBT 60, wajib Full Offer Letter, daftar 4 Mei - 12 Juni 2026.',
}

# ---------------------------------------------------------------- SCG Sharing the Dream (tingkat Sarjana)

SCG = 'https://ancorafoundation.org/scgsharingthedream'

scg = {
    'slug': 'scg-sharing-the-dream',
    'names': ['SCG Sharing the Dream', 'Beasiswa SCG Sharing the Dream'],
    'levels': ['D4', 'S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'SCG bersama Ancora Foundation',
        'link': SCG,
        'minimum_value': 3.0,
        'minimum_report': 75,
        'funding_type': 'parsial',
        'funding_summary': 'Bantuan dana pendidikan + pengembangan diri. Tingkat Sarjana hanya untuk alumni penerima SMA atau anak pekerja bangunan.',
        'key_benefits': ['Bantuan dana pendidikan', 'Program pengembangan diri Green Active Generation'],
        'estimated_quota': 12,
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'tingkat Sarjana', 'year': 2026,
                'items': [item('Bantuan dana pendidikan', None, None, 'IDR', 'Besaran tidak tertulis di laman.', SCG)]},
    'stages': [
        stage('berkas', 'Daftar lewat formulir jalur Sarjana',
              'Jalur umum (10 kursi): pernah menerima Sharing the Dream saat SMA. Jalur anak pekerja bangunan (2 kursi): '
              'KTP Sukabumi atau Bandung. Kelas 12/lulusan rapor 75, mahasiswa aktif D4/S1 IPK 3,00.', None, SCG, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, SCG),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'SCG Sharing the Dream Indonesia', 'url': SCG, 'note': 'Persyaratan jalur Sarjana dan kuota 2026.'}],
    'qc': 'Dicek dari laman resmi SCG Sharing the Dream 2026: tingkat Sarjana 10 kursi jalur umum (alumni penerima SMA) dan '
          '2 kursi anak pekerja bangunan (Sukabumi/Bandung); rapor 75 atau IPK 3,00. Nominal dan jadwal tidak tertulis.',
}

# ---------------------------------------------------------------- BeSMART Surabaya (Bantuan Biaya Perkuliahan)

BESMART = 'https://besmart.surabaya.go.id'
BESMART_P = 'https://besmart.surabaya.go.id/files/pengumuman.pdf'

besmart = {
    'slug': 'besmart-surabaya',
    'names': ['Beasiswa Pemuda Tangguh Surabaya, kategori mahasiswa (regional)', 'BeSMART Surabaya',
              'Bantuan Biaya Perkuliahan/Pendidikan Kota Surabaya'],
    'levels': ['D3', 'D4', 'S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Pemerintah Kota Surabaya (Disbudporapar)',
        'link': BESMART,
        'maximum_age': 29,
        'minimum_value': 2.5,
        'sktm_require': True,
        'funding_type': 'parsial',
        'funding_summary': 'Bantuan biaya kuliah dari Pemkot Surabaya untuk warga Surabaya desil 1-5/miskin di kampus mitra.',
        'key_benefits': ['Bantuan biaya perkuliahan di PTN seluruh Indonesia atau PTS Surabaya mitra'],
        'requirement_tags': ['sktm'],
        'usual_open_month': 8,
        'provinces': ['Jawa Timur'],
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'biaya perkuliahan', 'year': 2026,
                'items': [item('Bantuan biaya perkuliahan', None, None, 'IDR', 'Besaran mengikuti kampus mitra.', BESMART_P)]},
    'stages': [
        stage('berkas', 'Pendaftaran online di BeSMART',
              'Warga Kota Surabaya usia 16 - 29 tahun 6 bulan, keluarga miskin/pra miskin atau desil 1-5 DTSEN, kampus mitra; '
              'IPK PTN 3,00, PTS 2,50 (semester 1-2) / 3,00.', '2026: 3-14 Agustus', BESMART_P, after=False),
        stage('berkas', 'Verifikasi dokumen', None, '2026: 3-21 Agustus', BESMART_P, after=True),
        stage('lainnya', 'Klarifikasi ke perguruan tinggi', None, '2026: 24 Agustus - 3 September', BESMART_P, after=True),
        stage('kirim', 'Pengumuman hasil seleksi', 'Lalu daftar ulang sesuai jadwal.', '2026: 4 September', BESMART_P),
    ],
    'documents': [
        doc('KTP', None, 'hasil scan atau foto berwarna Kartu Tanda Penduduk (KTP) asli', BESMART_P),
        doc('Kartu Keluarga', None, 'hasil scan atau foto berwarna Kartu Keluarga asli', BESMART_P),
        doc('Pas foto formal', 'Latar polos, JPG.', 'file pas foto formal terbaru dengan latar belakang warna polos', BESMART_P),
        doc('Surat pernyataan bermeterai', 'Format dari laman BeSMART, redaksi tidak boleh diubah.',
            'surat pernyataan yang sudah ditandatangani dan dibubuhi meterai', BESMART_P),
        doc('Ijazah SMA/SMK/MA asli', 'Bukan SKL.', 'ijazah SMA/SMK/MA/MAK atau sederajat asli', BESMART_P),
        doc('KRS', None, 'Kartu Rencana Studi/ Lembar Registrasi Mata Kuliah', BESMART_P),
        doc('Transkrip nilai', 'Untuk semester 2 ke atas.', 'Transkrip Nilai/Transkrip Akademik asli', BESMART_P, required=False),
        doc('Bukti diterima di perguruan tinggi', None, 'bukti lainnya yang sah bahwa telah diterima di Perguruan Tinggi', BESMART_P),
    ],
    'files': [{'title': 'Pengumuman seleksi Bantuan Biaya Perkuliahan Kota Surabaya Agustus 2026', 'url': BESMART_P, 'kind': 'panduan'}],
    'sources': [
        {'label': 'BeSMART Pemkot Surabaya', 'url': BESMART, 'note': 'Persyaratan, alur, kampus mitra.'},
        {'label': 'Pengumuman No. 400.5/6860/436.7.16/2026', 'url': BESMART_P, 'note': 'Kriteria, dokumen, jadwal periode Agustus 2026.'},
    ],
    'qc': 'Dicek dari laman BeSMART dan pengumuman resmi Pemkot Surabaya periode Agustus 2026: warga Surabaya desil 1-5/miskin, '
          'usia 16-29,5 tahun, kampus mitra, IPK PTN 3,00, daftar 3-14 Agu, hasil 4 Sep 2026. Baris staging menautkan ke '
          'BeSMART; nama program resminya "Bantuan Biaya Perkuliahan/Pendidikan".',
}

NEW = [cendekia, bakti_bca, amartha, arryman, mtcp, scg, besmart]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    rows = data['scholarships']
    by_slug = {entry['slug']: entry for entry in rows}
    for slug, (levels, names) in EXTEND.items():
        entry = by_slug[slug]
        entry['levels'] += [level for level in levels if level not in entry['levels']]
        entry['names'] += [name for name in names if name not in entry['names']]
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
