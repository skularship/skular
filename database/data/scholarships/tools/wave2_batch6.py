"""Gelombang 2 batch 6: entri curated.json dari sumber resmi (riset 2026-12-10).

Jalankan: python3 wave2_batch6.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# ---------------------------------------------------------------- KJMU (DKI Jakarta)

KJMU = 'https://p4op.jakarta.go.id/kjmu'

KJMU_ENTRY = {
    'slug': 'kjmu',
    'names': ['Kartu Jakarta Mahasiswa Unggul', 'Kartu Jakarta Mahasiswa Unggul (KJMU)', 'KJMU', 'Beasiswa KJMU',
              'Beasiswa Kartu Jakarta Mahasiswa Unggul', 'KJMU DKI Jakarta'],
    'exact_names': ['KJMU'],
    'levels': ['S1', 'D4', 'D3'],
    'confidence': 'tinggi',
    'create': {'name': 'Kartu Jakarta Mahasiswa Unggul (KJMU)', 'location': 'DKI Jakarta (PTN/PTS dalam negeri)', 'link': KJMU},
    'distinct': ['S2 Dalam Negeri', 'Magister', 'KJP'],
    'fields': {
        'institution': 'Dinas Pendidikan Provinsi DKI Jakarta (P4OP)',
        'link': KJMU,
        'provinces': ['DKI Jakarta'],
        'sktm_require': False,
        'requires_essay': False,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'parsial',
        'funding_summary': 'Rp9 juta per semester untuk biaya pendidikan dan biaya pendukung personal.',
        'key_benefits': [
            'Bantuan Rp9.000.000 per semester',
            'Untuk biaya penyelenggaraan pendidikan dan biaya pendukung personal',
            'Pendaftaran gratis, sampai lulus tepat waktu',
        ],
        'requirement_tags': ['sktm'],
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'per semester, D3/D4/S1 sampai lulus tepat waktu',
        'year': 2026,
        'items': [
            item('Bantuan biaya pendidikan', 9000000, 'semester', 'IDR', 'Untuk biaya penyelenggaraan pendidikan dan biaya pendukung personal.', KJMU),
        ],
    },
    'stages': [
        stage('berkas', 'Buat akun di portal KJMU dan lengkapi datamu',
              'Untuk mahasiswa D3/D4/S1 dari keluarga kurang mampu di DKI Jakarta, kuliah di PTN atau PTS. Isi data diri, wali, dan '
              'kontak darurat. Penerima tidak boleh menerima beasiswa lain dari APBN/APBD, menikah, atau bekerja penuh waktu.',
              'Tahap II 2026: 30 September-11 Oktober 2026', KJMU, after=False),
        stage('berkas', 'Unggah berkas pendaftaran',
              'Mahasiswa baru: surat permohonan, surat pernyataan, surat ketaatan, surat kuasa pendebetan, ijazah SMA, KRS, KHS, dan '
              'instrumen kelayakan. Mahasiswa lanjutan: surat permohonan, surat pernyataan, surat ketaatan, dan instrumen kelayakan.',
              None, KJMU, after=False),
        stage('lainnya', 'Verifikasi oleh perguruan tinggi', 'Kampusmu memeriksa data dan berkasmu.', '30 September-20 Oktober 2026', KJMU, after=True),
        stage('lainnya', 'Verifikasi oleh Dinas Pendidikan', 'Dinas Pendidikan DKI Jakarta memverifikasi hasil kampus.', '16-21 Oktober 2026',
              KJMU, after=True),
        stage('kirim', 'Pengumuman penerima lewat Keputusan Gubernur', 'Dana disalurkan setelah penetapan.',
              '22-29 Oktober 2026; dana disalurkan 30 Oktober 2026', KJMU),
    ],
    'documents': [
        doc('Surat permohonan bantuan sosial biaya pendidikan', None, 'Surat Permohonan Bantuan Sosial Biaya Pendidikan.', KJMU),
        doc('Surat pernyataan calon penerima', None, 'Surat Pernyataan Calon Penerima Bantuan Sosial Biaya Pendidikan.', KJMU),
        doc('Surat pernyataan ketaatan penggunaan bantuan', None,
            'Surat Pernyataan Ketaatan Penggunaan Bantuan Biaya Peningkatan Mutu Pendidikan.', KJMU),
        doc('Surat kuasa pendebetan biaya pendidikan', 'Untuk mahasiswa baru.', 'Surat Kuasa Pendebetan Biaya Penyelenggaraan Pendidikan.', KJMU),
        doc('Ijazah SMA/sederajat, KRS, dan KHS', 'Untuk mahasiswa baru.', 'Ijazah SMA/Sederajat, KRS, dan KHS.', KJMU),
        doc('Instrumen kelayakan', 'Sesuai variabel Kepgub 1250 Tahun 2020.', 'Instrumen Kelayakan sesuai dengan variabel dalam Kepgub 1250 Tahun 2020.', KJMU),
        doc('Surat perpanjangan semester dari kampus', 'Hanya untuk D3 semester 7 atau D4/S1 semester 9.',
            'Surat perpanjangan semester dan Surat Keterangan dari kampus yang menyatakan perpanjangan studi', KJMU, required=False),
    ],
    'files': [],
    'sources': [
        {'label': 'Portal Pendaftaran KJMU (Dinas Pendidikan DKI Jakarta)', 'url': KJMU,
         'note': 'Timeline Tahap II 2026, besaran Rp9 juta per semester, tata cara, berkas, larangan.'},
    ],
    'dates': {'opening_date': '2026-09-30', 'closing_date': '2026-10-11'},
    'qc': (
        'Sumber resmi portal P4OP Dinas Pendidikan DKI Jakarta (p4op.jakarta.go.id/kjmu). Jadwal yang tertulis hanya Tahap II 2026 '
        '(sudah tutup); tahap berikutnya belum diumumkan, jadi bulan buka dikosongkan. Kriteria ekonomi memakai instrumen kelayakan '
        '(Kepgub 1250/2020), tidak menyebut SKTM, jadi SKTM tidak diwajibkan dan tag sktm hanya penanda keluarga kurang mampu, sama '
        'seperti KIP Kuliah. QC 5 fakta (30 Sep-11 Okt 2026; Rp9 juta/semester; verifikasi kampus 30 Sep-20 Okt; Kepgub 22-29 Okt; '
        'dana 30 Okt) cocok.'
    ),
}

# ---------------------------------------------------------------- Beasiswa Jakarta Unggul S2 Dalam Negeri

JKT_S2 = 'https://p4op.jakarta.go.id/kjmu/beasiswa'

JAKARTA_S2 = {
    'slug': 'jakarta-unggul-s2',
    'names': ['Beasiswa Jakarta Unggul S2 Dalam Negeri', 'Beasiswa Jakarta Unggul', 'Beasiswa S2 Dalam Negeri Pemprov DKI Jakarta',
              'Beasiswa S2 DKI Jakarta', 'Beasiswa Pendidikan Program Magister (S2) Dalam Negeri Provinsi DKI Jakarta',
              'Beasiswa Magister Pemprov DKI Jakarta'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'create': {'name': 'Beasiswa Jakarta Unggul S2 Dalam Negeri', 'location': 'DKI Jakarta (kampus dalam negeri)', 'link': JKT_S2},
    'distinct': ['KJMU', 'Mahasiswa Unggul', 'Luar Negeri'],
    'fields': {
        'institution': 'Dinas Pendidikan Provinsi DKI Jakarta (P4OP)',
        'link': JKT_S2,
        'provinces': ['DKI Jakarta'],
        'minimum_value': 3.0,
        'requires_essay': False,
        'requires_interview': True,
        'requires_language_test': False,
        'funding_type': None,
        'funding_summary': 'Biaya pendidikan S2 di prodi dalam negeri yang ditetapkan Pemprov DKI, dengan ikatan pengabdian.',
        'key_benefits': [
            'Dukungan biaya pendidikan magister di kampus dalam negeri',
            'Jalur reguler, afirmasi (DTSEN desil 1-5, disabilitas), dan kekhasan Betawi/keagamaan/kebudayaan',
        ],
        'requirement_tags': ['wawancara'],
        'usual_open_month': 11,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'S2 dalam negeri, ikatan pengabdian minimal 2 kali masa studi',
        'year': 2026,
        'items': [
            item('Biaya pendidikan program magister', None, None, 'IDR', 'Besarannya tidak tertulis di portal.', JKT_S2),
        ],
    },
    'stages': [
        stage('berkas', 'Pastikan kamu dan prodi S2-mu memenuhi kriteria',
              'NIK dan domisili DKI Jakarta, lulus D4/S1 dengan IPK minimal 3,00, sudah diterima atau kuliah S2 paling tinggi semester 2, '
              'belum pernah lulus S2, dan prodi termasuk yang ditetapkan Pemprov DKI. Tidak untuk kelas eksekutif, karyawan, jarak jauh, '
              'akhir pekan, atau internasional.', None, JKT_S2, after=False),
        stage('berkas', 'Daftar mandiri di portal dan unggah berkas',
              'Buat akun, lengkapi data diri, wali, dan kontak darurat, lalu unggah berkas wajib dan dokumen pendukung jalurmu '
              '(reguler, afirmasi, atau kekhasan).', '2026: 23-30 November 2026', JKT_S2, after=False),
        stage('lainnya', 'Verifikasi administrasi oleh perguruan tinggi', None, '23 November-1 Desember 2026', JKT_S2, after=True),
        stage('lainnya', 'Asesmen akademik oleh perguruan tinggi', None, '2-4 Desember 2026', JKT_S2, after=True),
        stage('wawancara', 'Asesmen wawancara oleh Pemprov DKI Jakarta', None, '7-8 Desember 2026', JKT_S2, after=True),
        stage('kirim', 'Pengumuman penerima lewat Keputusan Gubernur', 'Dana disalurkan setelah penetapan.',
              '9-14 Desember 2026; dana disalurkan 14 Desember 2026', JKT_S2),
    ],
    'documents': [
        doc('Surat permohonan beasiswa pendidikan', None, 'Surat Permohonan Beasiswa Pendidikan;', JKT_S2),
        doc('Surat pernyataan calon penerima bermeterai', None, 'Surat Pernyataan Calon Penerima Beasiswa Pendidikan bermeterai cukup;', JKT_S2),
        doc('Surat pernyataan ketaatan penggunaan bantuan', None,
            'Surat Pernyataan Ketaatan Penggunaan Bantuan Biaya Peningkatan Mutu Pendidikan;', JKT_S2),
        doc('Surat pernyataan belum pernah menempuh atau lulus S2', None,
            'Surat Pernyataan Belum Pernah Menempuh Pendidikan Program Magister (Strata Dua)', JKT_S2),
        doc('KTP', None, 'fotokopi Kartu Tanda Penduduk;', JKT_S2),
        doc('Kartu Keluarga', None, 'fotokopi Kartu Keluarga;', JKT_S2),
        doc('Ijazah dan transkrip D4/S1 yang dilegalisasi', None,
            'salinan ijazah dan transkrip nilai jenjang diploma empat atau sarjana (strata satu) yang telah dilegalisasi;', JKT_S2),
        doc('Surat lulus seleksi atau LoA program S2', 'Dokumen prioritas.',
            'Surat Keterangan Lulus Seleksi atau Letter of Acceptance (LoA) dari Perguruan Tinggi pada program magister', JKT_S2),
        doc('Surat keterangan aktif kuliah S2', 'Khusus penerimaan tahun anggaran 2026.',
            'Surat Keterangan Aktif Kuliah pada program magister (strata dua) dari Perguruan Tinggi', JKT_S2, required=False),
        doc('Bukti prestasi atau karya ilmiah', 'Jalur reguler, sebagai nilai tambah.',
            'Publikasi, prosiding, sertifikat seminar ilmiah, atau dokumen hasil penelitian/karya ilmiah.', JKT_S2, required=False),
        doc('Bukti terdaftar DTSEN desil 1-5', 'Jalur afirmasi keluarga prasejahtera.',
            'dokumen atau data yang menunjukkan terdaftar dalam DTSEN pada Desil 1 sampai dengan Desil 5.', JKT_S2, required=False),
    ],
    'files': [],
    'sources': [
        {'label': 'Portal Pendaftaran Beasiswa S2 Dalam Negeri (Dinas Pendidikan DKI Jakarta)', 'url': JKT_S2,
         'note': 'Timeline 2026, kriteria, berkas per jalur, larangan.'},
    ],
    'dates': {'opening_date': '2026-11-23', 'closing_date': '2026-11-30'},
    'qc': (
        'Sumber resmi portal P4OP Dinas Pendidikan DKI Jakarta (p4op.jakarta.go.id/kjmu/beasiswa). Besaran dana dan daftar prodi '
        'yang ditetapkan tidak tertulis di portal, jadi jenis dana dikosongkan. Jalur afirmasi disabilitas hanya salah satu jalur, '
        'jadi kelompok khusus tidak diisi. QC 5 fakta (23-30 Nov 2026; IPK 3,00; maks semester 2 S2; wawancara Pemprov 7-8 Des; '
        'Kepgub 9-14 Des) cocok.'
    ),
}

# ---------------------------------------------------------------- Yenching Academy

YEN = 'https://yenchingacademy.pku.edu.cn/ADMISSIONS.htm'
YEN_FAQ = 'https://yenchingacademy.pku.edu.cn/ADMISSIONS/Frequently_Asked_Questions.htm'

YENCHING = {
    'slug': 'yenching-academy',
    'names': ['Yenching Academy', 'Yenching Academy of Peking University', 'Yenching Scholars', 'Yenching Academy Scholarship',
              'Beasiswa Yenching', 'Beasiswa Yenching Academy', 'Yenching Scholarship'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'create': {'name': 'Yenching Academy of Peking University', 'location': 'Tiongkok (Peking University)', 'link': YEN},
    'distinct': ['Zhuoyue'],
    'fields': {
        'institution': 'Yenching Academy, Peking University',
        'link': YEN,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'Kuliah, asrama, tunjangan bulanan, satu tiket pulang-pergi, dan biaya studi lapangan.',
        'key_benefits': [
            'Biaya kuliah dan asrama',
            'Tunjangan bulanan',
            'Satu tiket pulang-pergi dan biaya studi lapangan',
        ],
        'requirement_tags': ['esai', 'rekomendasi', 'cv', 'wawancara', 'ielts', 'toefl_ibt'],
        'language_minimums': {'ielts': 7.0},
        'usual_open_month': 9,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'master China Studies 2 tahun di Peking University',
        'year': 2027,
        'items': [
            item('Biaya kuliah', None, None, 'CNY', None, YEN),
            item('Asrama', None, None, 'CNY', None, YEN),
            item('Tunjangan bulanan', None, 'bulan', 'CNY', None, YEN),
            item('Satu tiket pulang-pergi', None, 'sekali', 'CNY', None, YEN),
            item('Biaya studi lapangan', None, None, 'CNY', None, YEN),
        ],
    },
    'stages': [
        stage('tes', 'Tes IELTS atau TOEFL, skor dikirim langsung ke Yenching',
              'Minimal IELTS Academic 7,0 atau TOEFL iBT 5 (skor lama 100+ hasil 1 Sep 2025-21 Jan 2026 juga diterima). Tes setelah '
              '1 Sep 2025; kode TOEFL C488. Tidak perlu bila S1-mu berbahasa pengantar Inggris.', None, YEN, after=False),
        stage('esai', 'Tulis personal statement dan statement of research interest',
              'Personal statement maks 750 kata; statement of research interest maks 1.500 kata (tanpa sitasi), dalam bahasa Inggris.',
              None, YEN, after=False),
        stage('berkas', 'Minta 2 surat rekomendasi akademik',
              'Hanya dari profesor atau lektor kepala di bidang studi yang kamu tuju, dalam bahasa Inggris atau Mandarin.', None, YEN, after=False),
        stage('berkas', 'Kirim aplikasi di portal Yenching',
              'Syarat: S1 apa pun (atau lulus Agustus tahun masuk), prestasi akademik, minat studi Tiongkok, kepemimpinan, dan bahasa '
              'Inggris. Mahasiswa/alumni kampus mitra wajib ikut seleksi internal kampus dulu.',
              'Kohort 2027: 1 September-30 November 2026 (09.00 waktu Beijing)', YEN, after=False),
        stage('wawancara', 'Wawancara online', 'Finalis dihubungi sekitar seminggu sebelum wawancara.', 'Musim dingin atau awal musim semi',
              YEN_FAQ, after=True),
        stage('kirim', 'Pengumuman Yenching Scholars', 'Program master 2 tahun dimulai September.', None, YEN_FAQ),
    ],
    'documents': [
        doc('Formulir aplikasi online', None, 'Completed online application form;', YEN),
        doc('Personal statement', 'Maks 750 kata.', 'Personal statement (750 words or less);', YEN),
        doc('Statement of research interest', 'Maks 1.500 kata, tanpa sitasi.',
            'Statement of Research Interest (maximum 1500 words, excluding citations);', YEN),
        doc('CV', None, 'Curriculum Vitae;', YEN),
        doc('Transkrip resmi', None, 'Official transcript(s);', YEN),
        doc('Ijazah atau surat keterangan masih kuliah', None, 'Diploma(s) or Certificate(s) of Enrollment;', YEN),
        doc('2 surat rekomendasi akademik', 'Dari profesor atau lektor kepala di bidang tujuan.',
            'Two academic letters of recommendation (Chinese or English):', YEN),
        doc('Skor IELTS/TOEFL resmi', 'Dikirim langsung oleh lembaga tes; tidak perlu bila S1 berbahasa pengantar Inggris.',
            'English requirements and minimum scores*:', YEN, required=False),
    ],
    'files': [],
    'sources': [
        {'label': 'Yenching Academy: Application', 'url': YEN, 'note': 'Syarat, berkas, skor bahasa, tenggat internasional 30 Nov 2026, cakupan fellowship.'},
        {'label': 'Yenching Academy: FAQ', 'url': YEN_FAQ, 'note': 'Wawancara online musim dingin/awal semi, tanpa batas usia ketat, program 2 tahun.'},
    ],
    'dates': {'opening_date': '2026-09-01', 'closing_date': '2026-11-30'},
    'qc': (
        'Sumber resmi yenchingacademy.pku.edu.cn. Kohort 2027 untuk pelamar internasional sudah tutup (30 Nov 2026). Tanpa batas usia '
        'ketat (FAQ: belum ada yang diterima di atas 29), jadi usia maksimal dikosongkan. TOEFL kini skala 1-6 (minimal 5), jadi '
        'hanya IELTS 7,0 yang dipakai di pencocokan. QC 5 fakta (buka 1 Sep 2026; tutup 30 Nov 2026; PS 750 kata; 2 rekomendasi '
        'profesor; IELTS 7,0) cocok.'
    ),
}

# ---------------------------------------------------------------- Jardine Foundation (Oxford & Cambridge postgraduate)

JARDINE = 'https://www.jardine-foundation.org/scholarship-schemes'

JARDINE_PG = {
    'slug': 'jardine-oxbridge-pascasarjana',
    'names': ['Jardine Scholarship', 'Jardine Foundation Scholarship', 'Beasiswa Jardine', 'Beasiswa Jardine Foundation',
              'Jardine Oxford & Cambridge Postgraduate Scholarship', 'Jardine Oxford and Cambridge Postgraduate Scholarship',
              'Jardine Foundation Oxbridge Scholarship'],
    'levels': ['S2', 'S3'],
    'confidence': 'sedang',
    'create': {'name': 'Jardine Foundation Scholarship (Oxford & Cambridge)', 'location': 'Inggris (Oxford dan Cambridge)', 'link': JARDINE},
    'distinct': ['HKU', 'Fulbright University Vietnam', 'Undergraduate', 'UG Scheme', 'Jardine-UGM PG', 'Jardine-ITB PG'],
    'fields': {
        'institution': 'Jardine Foundation',
        'link': JARDINE,
        'requires_essay': False,
        'requires_interview': True,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Biaya kuliah dan college, tunjangan tahunan, Immigration Health Surcharge, dan tiket pulang-pergi.',
        'key_benefits': [
            'Biaya kuliah universitas dan biaya college',
            'Tunjangan tahunan untuk tempat tinggal, makan, dan keperluan lain',
            'Immigration Health Surcharge dan tiket ekonomi pulang-pergi',
        ],
        'requirement_tags': ['wawancara', 'loa_conditional'],
        'usual_open_month': 2,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'pascasarjana penuh waktu di Oxford/Cambridge, sampai 4 tahun',
        'year': 2026,
        'items': [
            item('Biaya kuliah universitas', None, None, 'GBP', 'Dibayar langsung ke universitas.', JARDINE),
            item('Biaya college', None, None, 'GBP', 'Dibayar langsung ke college.', JARDINE),
            item('Tunjangan tahunan', None, 'tahun', 'GBP', 'Dibayar 3 kali setahun; cicilan pertama lebih besar.', JARDINE),
            item('Immigration Health Surcharge', None, None, 'GBP', None, JARDINE),
            item('Tiket ekonomi berangkat dan pulang', None, None, 'GBP', None, JARDINE),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar ke Oxford atau Cambridge dan pilih college mitra Jardine',
              'Mitra Oxford: Exeter, Oriel, The Queen\'s, Trinity. Mitra Cambridge: Downing, Magdalene, Peterhouse, Trinity. Syarat: '
              'warga atau penduduk Indonesia minimal 7 tahun, di awal karier, dan sehat.', None, JARDINE, after=False),
        stage('berkas', 'Ajukan beasiswa Jardine lewat college mitra atau skema bersama',
              'Formulir lewat kantor admisi college mitra, atau lewat Jardine Cambridge Graduate Scholarship / Jardine Oxford Graduate '
              'Scholarship (kirim aplikasi Oxford paling lambat tenggat Desember/Januari). Alumni atau dosen UGM dan ITB juga bisa '
              'dinominasikan kampusnya (aplikasi April, wawancara Jakarta Agustus).', 'Februari: aplikasi tersedia di college', JARDINE, after=False),
        stage('lainnya', 'Review dan seleksi', 'Dinilai dari prestasi dan potensi akademik, kepemimpinan, kontribusi ke masyarakat, dan '
              'kebutuhan finansial.', 'Maret', JARDINE, after=True),
        stage('wawancara', 'Wawancara', 'Skema umum diwawancara di London.', 'April', JARDINE, after=True),
        stage('kirim', 'Pengumuman penerima Jardine Scholarship', 'Beasiswa baru dikonfirmasi setelah kamu diterima di college mitra.',
              'Mei; studi mulai Oktober', JARDINE),
    ],
    'documents': [],
    'files': [],
    'sources': [
        {'label': 'Jardine Foundation: Scholarship schemes', 'url': JARDINE,
         'note': 'Skema pascasarjana Oxford & Cambridge: syarat (Indonesia termasuk), cakupan dana, college mitra, siklus tahunan.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi jardine-foundation.org. Skema S1 Oxbridge dihentikan mulai 2027, skema pascasarjana tetap. Berkas lewat college '
        'atau skema bersama dan tidak dirinci di halaman Jardine, jadi checklist dikosongkan; keyakinan sedang. QC 5 fakta (Indonesia '
        'di daftar negara; minimal 7 tahun; sampai 4 tahun; 8 college mitra; siklus Feb-Mei) cocok.'
    ),
}

ENTRIES = [KJMU_ENTRY, JAKARTA_S2, YENCHING, JARDINE_PG]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        check(entry)
    slugs = {entry['slug'] for entry in ENTRIES}
    data['scholarships'] = [e for e in data['scholarships'] if e['slug'] not in slugs] + ENTRIES
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch 6 ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
