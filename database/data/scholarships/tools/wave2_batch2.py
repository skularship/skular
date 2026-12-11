"""Gelombang 2 batch 2: entri curated.json dari sumber resmi (riset 2026-12-10).

Jalankan: python3 -I wave2_batch2.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys


def doc(name, detail, quote, url, required=True, example=None):
    assert len(name) <= 80, name
    return {'name': name, 'detail': detail, 'required': required, 'example': example, 'source_url': url, 'source_quote': quote}


def stage(kind, title, needs, timing, url, after=None, example=None):
    assert timing is None or len(timing) <= 120, timing
    assert len(title) <= 80, title
    row = {'kind': kind, 'title': title, 'needs': needs, 'example': example, 'timing': timing, 'source_url': url}
    if after is not None:
        row['after'] = after
    return row


def item(label, amount, unit, currency, note, url, amount_max=None):
    assert len(label) <= 80, label
    return {'label': label, 'amount': amount, 'amount_max': amount_max, 'unit': unit, 'currency': currency, 'note': note, 'source_url': url, 'confirmations': 1}


# ---------------------------------------------------------------- Chevening

CHEV_ID = 'https://www.chevening.org/scholarship/indonesia/'
CHEV_ELIG = 'https://www.chevening.org/apply/eligibility/'
CHEV_TIME = 'https://www.chevening.org/apply/application-timeline/'
CHEV_CRIT = 'https://www.chevening.org/resource-hub/guidance/application-criteria/'
CHEV_REF = 'https://www.chevening.org/resource-hub/guidance/references/'
CHEV_PREP = 'https://www.chevening.org/resource-hub/guidance/prepare-your-application/'
CHEV_SCH = 'https://www.chevening.org/scholarships/'

CHEVENING = {
    'slug': 'chevening',
    'names': ['Chevening Scholarship', 'Chevening Scholarships', 'Beasiswa Chevening', 'Chevening', 'Chevening Scholarship Indonesia',
              'Beasiswa Chevening Inggris', 'Beasiswa Chevening UK', 'Chevening Awards', 'Beasiswa Pemerintah Inggris Chevening'],
    'levels': ['S2'],
    'only_levels': True,
    'confidence': 'tinggi',
    'create': {'name': 'Chevening Scholarship', 'location': 'Inggris', 'link': CHEV_ID},
    'distinct': ['Fellowship', 'Fellowships', 'SIDS'],
    'fields': {
        'institution': 'Pemerintah Inggris (FCDO), Chevening',
        'link': CHEV_ID,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Pendanaan penuh untuk master satu tahun di Inggris dari Pemerintah Inggris.',
        'key_benefits': [
            'Pendanaan penuh untuk master satu tahun di kampus Inggris pilihanmu',
            'Jaringan alumni Chevening di seluruh dunia',
            'Beasiswa mitra tambahan (partner awards) dengan pesaing lebih sedikit',
        ],
        'requirement_tags': ['esai', 'wawancara', 'rekomendasi', 'loa_unconditional'],
        'usual_open_month': 8,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'master satu tahun',
        'year': 2027,
        'items': [
            item('Pendanaan penuh (fully-funded)', None, None, 'GBP', 'Untuk hidup dan kuliah satu tahun di Inggris. Biaya wisuda tidak ditanggung.', CHEV_SCH),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar online, pilih 3 program master di Inggris',
              'Isi aplikasi online Chevening (simpan kode akses unikmu), pilih 3 program master satu tahun di kampus Inggris yang '
              'berbeda, dan tulis nama serta kontak 2 perekomendasi. Syarat: minimal 2 tahun pengalaman kerja (2.800 jam) setelah '
              'lulus S1 dan bersedia pulang ke Indonesia minimal 2 tahun.',
              'Biasanya Agustus-Oktober, tutup 11.00 UTC. Siklus 2027-28 sudah tutup', CHEV_TIME, after=False),
        stage('esai', 'Tulis 4 esai: kepemimpinan, relasi, pilihan program, rencana karier',
              'Jawab 4 pertanyaan: contoh kepemimpinan dan pengaruhmu, contoh membangun relasi profesional yang berdampak, alasan '
              'program pilihan pertamamu (modul yang relevan), dan rencana karier jangka pendek, menengah, panjang. Tulis sendiri: '
              'jawaban buatan AI dilarang dan dicek Chevening.',
              None, CHEV_CRIT, after=False),
        stage('lainnya', 'Daftar ke 3 kampus Inggris dan kejar unconditional offer',
              'Daftar ke kampus segera setelah aplikasi Chevening terkirim. Minimal satu unconditional offer wajib diunggah '
              'sebelum tenggat.', 'Siklus 2027-28: paling lambat 8 Jul 2027, 17.00 waktu Inggris', CHEV_TIME, after=True),
        stage('lainnya', 'Cek kelayakan dan penilaian reading committee', None, 'Oktober-Januari', CHEV_TIME, after=True),
        stage('wawancara', 'Shortlist dan wawancara di Kedutaan Inggris',
              'Yang lolos shortlist diundang wawancara. Unggah tanda pengenal berfoto, ijazah S1, dan 2 surat rekomendasi paling '
              'lambat 7 hari kerja sebelum wawancara.',
              'Shortlist pertengahan Februari, wawancara Maret-April', CHEV_TIME, after=True),
        stage('kirim', 'Pengumuman hasil', 'Kuliah di Inggris mulai September/Oktober.', 'Mulai pertengahan Juni', CHEV_TIME),
    ],
    'documents': [
        doc('2 surat rekomendasi (bahasa Inggris)',
            'Dari orang yang mengenalmu secara profesional/akademik, bukan teman atau keluarga; ditujukan ke Kedutaan Inggris. '
            'Bahasa lain wajib dengan terjemahan notaris.',
            'If you advance to the next stage of the application process, you’ll need to provide two reference letters.', CHEV_REF),
        doc('Ijazah S1', 'Dokumen resmi kampus berisi gelar dan predikat; transkrip tidak diterima.', 'Your undergraduate degree certificate.', CHEV_PREP),
        doc('Tanda pengenal berfoto (KTP/paspor)', None, 'Documents include photo ID, undergraduate education certificate/diploma, and reference letters.', CHEV_TIME),
        doc('Unconditional offer dari kampus Inggris', 'Minimal satu dari 3 program pilihanmu.',
            'The deadline to receive and submit at least one unconditional UK university offer is 17:00 BST (UK time) on 8 July 2027.', CHEV_TIME),
    ],
    'files': [],
    'sources': [
        {'label': 'Chevening in Indonesia', 'url': CHEV_ID, 'note': 'Aplikasi 2027-2028 sudah tutup.'},
        {'label': 'Chevening: eligibility criteria', 'url': CHEV_ELIG, 'note': 'Pengalaman kerja 2 tahun, 3 program, wajib pulang 2 tahun.'},
        {'label': 'Chevening: application timeline', 'url': CHEV_TIME, 'note': 'Buka Agustus, tutup Oktober, wawancara Maret-April, hasil Juni.'},
        {'label': 'Chevening: application criteria', 'url': CHEV_CRIT, 'note': '4 area esai.'},
        {'label': 'Chevening: references', 'url': CHEV_REF, 'note': '2 perekomendasi.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi chevening.org (siklus 2027-28, Indonesia sudah tutup). Bulan buka Agustus. Tidak ada IPK minimum dan '
        'tidak ada syarat skor bahasa dari Chevening (ikut syarat kampus). Syarat pengalaman kerja 2 tahun (2.800 jam) setelah '
        'S1 tidak punya kolom pencocokan, jadi ditulis di langkah. Nominal dana tidak ditulis di halaman yang dibaca. '
        'Pegawai/keluarga pegawai pemerintah Inggris, British Council, dan kampus mitra tidak boleh daftar. '
        'QC 5 fakta (2.800 jam kerja; pendanaan penuh 1 tahun; buka Agustus/tutup Oktober; 2 surat rekomendasi; wawancara Maret-April) cocok.'
    ),
}

# ---------------------------------------------------------------- GKS Undergraduate

GKS_TAB = 'https://www.studyinkorea.go.kr/ko/plan/scholarship.do?tab=gks-tab1'

GKS_U = {
    'slug': 'gks-undergraduate',
    'names': ['Global Korea Scholarship (GKS) for Undergraduate Degrees', 'Global Korea Scholarship for Undergraduate Degrees',
              'GKS Undergraduate', 'GKS-U', 'Beasiswa GKS S1', 'Beasiswa GKS Undergraduate', 'Global Korea Scholarship Undergraduate',
              'Global Korea Scholarship', 'Global Korea Scholarship (GKS)', 'Beasiswa Global Korea Scholarship', 'GKS', 'Beasiswa GKS',
              'Beasiswa Pemerintah Korea', 'Beasiswa Pemerintah Korea Selatan', 'KGSP', 'Korean Government Scholarship Program'],
    'levels': ['SMA'],
    'confidence': 'sedang',
    'create': {'name': 'Global Korea Scholarship (GKS) for Undergraduate Degrees', 'location': 'Korea Selatan', 'link': GKS_TAB},
    'distinct': ['Graduate', 'Master', 'Masters', 'PhD', 'Doctoral', 'Japan', 'Jepang', 'Exchange', 'Pertukaran', 'KAIST'],
    'fields': {
        'institution': 'NIIED, Pemerintah Korea Selatan',
        'link': GKS_TAB,
        'school_grades': [12],
        'maximum_age': 24,
        'funding_type': 'penuh',
        'funding_summary': 'Tiket pesawat, kursus bahasa Korea 1 tahun, biaya kuliah, dan tunjangan bulanan.',
        'key_benefits': [
            'Tiket pesawat',
            'Kursus bahasa Korea 1 tahun',
            'Biaya kuliah S1 (4-6 tahun) atau D3 (2-3 tahun)',
            'Tunjangan bulanan',
        ],
        'usual_open_month': 9,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'selama program',
        'year': 2026,
        'items': [
            item('Tiket, kursus bahasa, kuliah, tunjangan bulanan', None, None, 'KRW', 'Nominal tertulis di panduan GKS-U tiap tahun.', GKS_TAB),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar online jalur Kedutaan di Study in Korea',
              'Jalur Kedutaan (umum): pilih maksimal 3 kampus GKS, minimal satu kampus Tipe B; jalur R-GKS maksimal 2 kampus Tipe B. '
              'Jalur kampus (UIC sains-teknik atau D3): daftar langsung ke kampus GKS. Nilai: minimal 80%, atau 20% teratas di '
              'kelas, atau memenuhi batas IPK. Kamu dan kedua orang tua bukan WN Korea.',
              'Panduan terbit September; jalur Kedutaan September, jalur kampus September-November', GKS_TAB, after=False),
        stage('lainnya', 'Seleksi Kedutaan/kampus, NIIED, dan kampus tujuan', None, 'Oktober-Desember', GKS_TAB, after=True),
        stage('kirim', 'Pengumuman akhir NIIED', 'Mulai dengan kursus bahasa Korea 1 tahun, lalu kuliah.', 'Desember', GKS_TAB),
    ],
    'documents': [],
    'files': [
        {'title': 'GKS Undergraduate User Guide', 'url': 'https://www.studyinkorea.go.kr/public/v3/download/gks_undergraduate_user_guide.pdf', 'kind': 'panduan'},
    ],
    'sources': [
        {'label': 'Study in Korea: GKS Undergraduate Degrees', 'url': GKS_TAB, 'note': 'Kuota, jalur, syarat, jadwal September-Desember.'},
    ],
    'dates': None,
    'qc': (
        'Halaman resmi Study in Korea (GKS). Panduan GKS-U 2027 (lampiran pengumuman) belum terbaca dari jaringan riset, jadi '
        'daftar berkas dan nominal tunjangan belum diisi (perlu riset lanjutan). Siklus 2027 (pengumuman September 2026) sudah '
        'tutup. Usia di bawah 25. Syarat nilai alternatif (80% atau 20% teratas atau IPK), jadi minimum_report tidak diisi. '
        'Kuota 286 (Kedutaan 156, kampus 130). QC 5 fakta (umur <25; maks 3 kampus minimal 1 Tipe B; September; '
        'tiket/bahasa/kuliah/tunjangan; pengumuman Desember) cocok.'
    ),
}

# ---------------------------------------------------------------- Tanoto TELADAN

TANOTO = 'https://www.tanotofoundation.org/initiative/teladan/'
TANOTO_REG = 'https://www.tanotofoundation.org/registration-for-the-teladan-scholarship-program-by-tanoto-foundation-is-now-open/'

TELADAN = {
    'slug': 'tanoto-teladan',
    'names': ['Beasiswa TELADAN Tanoto Foundation', 'TELADAN Tanoto Foundation', 'Tanoto Foundation TELADAN', 'Beasiswa Tanoto Foundation',
              'Tanoto Foundation', 'TELADAN', 'Beasiswa TELADAN', 'Tanoto Scholarship', 'Beasiswa Tanoto', 'Program TELADAN',
              'Program TELADAN Tanoto Foundation', 'Tanoto Foundation Scholarship'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'create': {'name': 'Beasiswa TELADAN Tanoto Foundation', 'location': 'Indonesia', 'link': TANOTO},
    'distinct': ['BEACON', 'Fellowship', 'Medical Research', 'Professorship', 'SDG Academy'],
    'fields': {
        'institution': 'Tanoto Foundation',
        'link': TANOTO,
        'max_semester': 1,
        'minimum_report': 80,
        'funding_type': 'penuh',
        'funding_summary': 'Biaya kuliah penuh + uang saku bulanan + pelatihan kepemimpinan semester 2-8.',
        'key_benefits': [
            'Biaya kuliah penuh',
            'Uang saku bulanan',
            'Pelatihan kepemimpinan terstruktur semester 2-8',
            'Dana tambahan untuk kompetisi, konferensi, dan sertifikasi',
            'Peluang magang di jaringan industri mitra',
        ],
        'requirement_tags': ['prestasi'],
        'usual_open_month': 7,
        'scope': 'dalam_negeri',
        'campuses': ['Institut Pertanian Bogor', 'Institut Teknologi Bandung', 'Universitas Brawijaya', 'Universitas Diponegoro',
                     'Universitas Gadjah Mada', 'Universitas Hasanuddin', 'Universitas Indonesia', 'Universitas Mulawarman',
                     'Universitas Riau', 'Universitas Sumatera Utara'],
    },
    'funding': {
        'basis': 'selama kuliah S1',
        'year': 2026,
        'items': [
            item('Biaya kuliah penuh', None, None, 'IDR', None, TANOTO),
            item('Uang saku bulanan', None, 'bulan', 'IDR', 'Nominal tidak dipublikasikan.', TANOTO_REG),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar online lewat situs Tanoto Foundation',
              'Untuk mahasiswa S1 reguler semester 1 di 10 kampus mitra, rata-rata rapor kelas 12 minimal 8, aktif berorganisasi, '
              'dan tidak sedang menerima beasiswa lain (kecuali KIP Kuliah). Pemegang KIP Kuliah boleh ikut.',
              'TELADAN 2027: 1 Jul-7 Sep 2026 (sudah tutup)', TANOTO, after=False),
        stage('kirim', 'Pengumuman penerima TELADAN', 'Penerima wajib ikut program kepemimpinan semester 2-8 dan menolak beasiswa lain.', None, TANOTO_REG),
    ],
    'documents': [],
    'files': [],
    'sources': [
        {'label': 'Tanoto Foundation: TELADAN', 'url': TANOTO, 'note': 'Kampus mitra, pendaftaran TELADAN 2027 1 Jul-7 Sep 2026, manfaat.'},
        {'label': 'Tanoto Foundation: pendaftaran TELADAN dibuka', 'url': TANOTO_REG, 'note': 'Syarat lengkap (cohort 2026).'},
    ],
    'dates': None,
    'qc': (
        'Situs resmi Tanoto Foundation. Syarat lengkap dari pengumuman cohort 2026 (Juli 2025); halaman program menulis '
        'pendaftaran cohort 2027 1 Jul-7 Sep 2026 dan 10 kampus yang sama. Rapor kelas 12 minimal 8/10 = minimum_report 80. '
        'Berkas dan tahapan seleksi tidak dirinci di situs, jadi hanya daftar dan pengumuman. QC 5 fakta (S1 semester 1; '
        'biaya kuliah penuh + uang saku; 1 Jul-7 Sep 2026; 10 kampus mitra; rapor 8) cocok.'
    ),
}

# ---------------------------------------------------------------- Djarum Beasiswa Plus

DJARUM = 'https://djarumbeasiswaplus.org/our-program/regulation-djarum-beasiswa-plus'
DJARUM_HOME = 'https://djarumbeasiswaplus.org/'

DJARUM_PLUS = {
    'slug': 'djarum-beasiswa-plus',
    'names': ['Djarum Beasiswa Plus', 'Beasiswa Djarum Plus', 'Beasiswa Djarum', 'Djarum Foundation Beasiswa Plus', 'Beswan Djarum',
              'Beasiswa Djarum Foundation', 'Djarum Beasiswa Plus (Djarum Foundation)', 'Beasiswa Plus Djarum'],
    'levels': ['S1', 'D4'],
    'confidence': 'tinggi',
    'create': {'name': 'Djarum Beasiswa Plus', 'location': 'Indonesia', 'link': DJARUM},
    'distinct': ['Bakti Pendidikan', 'Badminton', 'Bulutangkis'],
    'fields': {
        'institution': 'Djarum Foundation',
        'link': DJARUM,
        'min_semester': 4,
        'max_semester': 4,
        'minimum_value': 3.0,
        'requires_interview': True,
        'funding_type': 'tunjangan',
        'funding_summary': 'Dana pendidikan + pelatihan soft skills (Nation Building, Leadership, Community Empowerment).',
        'key_benefits': [
            'Dana pendidikan',
            'Pelatihan soft skills: Nation Building, Leadership Development, Community Empowerment',
            'Kompetisi dan jaringan alumni Beswan Djarum',
        ],
        'requirement_tags': ['prestasi', 'wawancara'],
        'usual_open_month': 4,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'selama periode beasiswa',
        'year': 2026,
        'items': [
            item('Dana pendidikan', None, None, 'IDR', 'Nominal tidak dipublikasikan di situs resmi.', DJARUM_HOME),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar online dan unggah berkas',
              'Untuk mahasiswa S1/D4 semester 4 dari semua jurusan di kampus mitra, IPK minimal 3,00 di semester 3 (dan dijaga '
              'sampai akhir semester 4), aktif berorganisasi, dan tidak sedang menerima beasiswa lain. Isi formulir lengkap; '
              'email konfirmasi terkirim setelahnya.',
              '2026: 8 Apr-10 Jun (dibuka sekali setahun)', DJARUM, after=False),
        stage('tes', 'Tes tulis daring', 'Undangan tes dikirim lewat email ke yang lolos seleksi administrasi.', None, DJARUM, after=True),
        stage('wawancara', 'Wawancara', 'Untuk yang lolos tes tulis.', None, DJARUM, after=True),
        stage('kirim', 'Pengumuman di situs Djarum Beasiswa Plus', 'Juga diumumkan di Bagian Kemahasiswaan kampus.', None, DJARUM),
    ],
    'documents': [
        doc('Pas foto 4x6 berwarna dengan jas almamater', 'jpg/png, maks 500 KB.',
            'Scan pas foto ukuran 4 x 6 cm berwarna, memakai jas almamater (format file jpg atau png dengan ukuran maksimal 500 KB).', DJARUM),
        doc('Kartu Tanda Mahasiswa (KTM)', 'jpg/png, maks 500 KB.',
            'Scan Kartu Tanda Mahasiswa (format file jpg atau png dengan ukuran maksimal 500 KB).', DJARUM),
        doc('KTP', 'jpg/png, maks 500 KB.', 'Scan Kartu Tanda Penduduk (format file jpg atau png dengan ukuran maksimal 500 KB).', DJARUM),
        doc('Transkrip nilai sampai semester 3 (dilegalisir)', 'PDF, maks 1 MB.',
            'Scan Transkrip Nilai sampai dengan semester III dan IPK yang telah dilegalisir otoritas kampus (format file pdf dengan ukuran maksimal 1 MB).', DJARUM),
        doc('Bukti aktif organisasi, kepanitiaan, atau prestasi', 'PDF, maks 1 MB.',
            'Scan Salinan Surat Keterangan / sertifikat aktif berorganisasi dan atau sertifikat kepanitiaan dan atau sertifikat prestasi yang diikuti / dimiliki (format file pdf dengan ukuran maksimal 1 MB).', DJARUM),
        doc('Surat keterangan kampus: tidak menerima beasiswa lain', 'PDF, maks 500 KB. Untuk pendaftar 2026 berlaku periode 1 Nov 2026-31 Okt 2027.',
            'Scan Surat keterangan dari kampus bahwa tidak sedang menerima beasiswa dari pihak lain (contoh untuk pendaftar 2026 adalah terhitung periode 1 November 2026 - 31 Oktober 2027). Format file pdf dengan ukuran maksimal 500 KB.', DJARUM),
    ],
    'files': [],
    'sources': [
        {'label': 'Djarum Beasiswa Plus: Persyaratan', 'url': DJARUM, 'note': 'Syarat, berkas, alur, jadwal 2026.'},
        {'label': 'Djarum Beasiswa Plus: Mitra Perguruan Tinggi', 'url': 'https://djarumbeasiswaplus.org/our-program/partner-university', 'note': 'Daftar kampus mitra.'},
    ],
    'dates': None,
    'qc': (
        'Situs resmi djarumbeasiswaplus.org. Pendaftaran 2026 (8 Apr-10 Jun) sudah tutup; dibuka sekali setahun -> bulan buka '
        'April. Daftar kampus mitra dimuat lewat skrip, belum terbaca, jadi campuses kosong (wajib kuliah di kampus mitra). '
        'Nominal dana tidak ditulis di situs resmi. Tidak ada program untuk lulusan SMA, D3, atau S2. QC 5 fakta (semester 4; '
        'IPK 3,00; 8 Apr-10 Jun 2026; 6 berkas; tes tulis + wawancara) cocok.'
    ),
}

# ---------------------------------------------------------------- SI Scholarship for Global Professionals

SI = 'https://si.se/en/apply/scholarships/swedish-institute-scholarships-for-global-professionals/'
SI_PROGRAMMES = 'https://si.se/app/uploads/2026/11/tillganglighetsanpassad-eligible-master-programmes-sgp-2027_2028-3.pdf'

SISGP = {
    'slug': 'si-global-professionals',
    'names': ['SI Scholarship for Global Professionals', 'Swedish Institute Scholarships for Global Professionals',
              'Swedish Institute Scholarship for Global Professionals', 'SISGP', 'Beasiswa SISGP', 'Swedish Institute Scholarship',
              'Swedish Institute Scholarships', 'Beasiswa Swedish Institute', 'SI Scholarship', 'Beasiswa Pemerintah Swedia',
              'Beasiswa Swedish Institute (SISGP)', 'Swedish Institute Scholarships for Global Professionals (SISGP)'],
    'levels': ['S2'],
    'only_levels': True,
    'confidence': 'tinggi',
    'create': {'name': 'SI Scholarship for Global Professionals', 'location': 'Swedia', 'link': SI},
    'distinct': ['Pioneering Women', 'Women in STEM', 'Visby', 'Baltic', 'Eastern Partnership', 'Short Course', 'Young Professionals'],
    'fields': {
        'institution': 'Swedish Institute (Pemerintah Swedia)',
        'link': SI,
        'requires_essay': True,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Tuition penuh + SEK 12.000/bulan + travel grant SEK 15.000. Master 1-2 tahun di Swedia.',
        'key_benefits': [
            'Tuition penuh, dibayar langsung ke kampus',
            'Tunjangan hidup SEK 12.000 per bulan',
            'Travel grant SEK 15.000 (sekali)',
            'Jaringan SI Network for Global Professionals',
        ],
        'requirement_tags': ['esai', 'rekomendasi', 'cv'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'selama master 1-2 tahun',
        'year': 2027,
        'items': [
            item('Tuition', None, None, 'SEK', 'Dibayar SI langsung ke kampus tiap semester.', SI),
            item('Tunjangan hidup', 12000, 'bulan', 'SEK', None, SI),
            item('Travel grant', 15000, 'sekali', 'SEK', 'Tidak untuk yang sudah tinggal di Swedia.', SI),
            item('Tidak ditanggung', None, None, 'SEK', 'Asuransi, keluarga, dan biaya pendaftaran University Admissions.', SI),
        ],
    },
    'stages': [
        stage('lainnya', 'Daftar program master di University Admissions',
              'Pilih maksimal 4 program master berbahasa Inggris yang eligible SI (Governance, Public Health, Entrepreneurship and '
              'Innovation, STEM), bayar biaya pendaftaran tepat waktu, lalu simpan nomor aplikasi 8 digit. Syarat: minimal 3.000 '
              'jam pengalaman kerja sebelum Februari 2027 dan pengalaman memimpin.',
              '16 Okt 2026-15 Jan 2027', SI, after=False),
        stage('esai', 'Tulis motivasi dan siapkan CV template SI',
              'Motivasi ditulis di portal SI: kaitkan programmu dengan pembangunan berkelanjutan di Indonesia. CV maks 3 halaman '
              'pakai template SI 2027/2028. Kamu bisa dipilih acak untuk merekam video singkat.',
              None, SI, after=False),
        stage('berkas', 'Kirim aplikasi beasiswa di portal SI',
              'Satu aplikasi untuk semua programmu, dalam bahasa Inggris, dengan template resmi SI. Berkas salah format = gugur.',
              '8-24 Feb 2027, tutup 14.59 CET', SI, after=False),
        stage('lainnya', 'Screening dan penilaian SI', None, None, SI, after=True),
        stage('lainnya', 'Hasil seleksi University Admissions',
              'Kamu harus diterima (atau diterima bersyarat) di program eligible pada hari pengumuman; daftar cadangan tidak dihitung.',
              '1 Apr 2027', SI, after=True),
        stage('kirim', 'Pengumuman penerima beasiswa SI', 'Hanya penerima yang dihubungi; tawaran resmi lewat email akhir April.', '22 Apr 2027', SI),
    ],
    'documents': [
        doc('CV template SI 2027/2028 (maks 3 halaman)', None, 'You must use SI’s provided template for CV 2027/2028.', SI),
        doc('Bukti pengalaman kerja dan kepemimpinan (template SI)', 'Minimal 3.000 jam kerja; ditandatangani dan distempel instansi atau notaris.',
            'You must use SI’s provided template for proof of work and leadership experience 2027/2028.', SI),
        doc('2 surat rekomendasi (template SI)', 'Satu wajib dari pengalaman kerja; ditandatangani dan distempel.',
            'You are required to submit two letters of reference from two different referees.', SI),
        doc('Paspor atau KTP', None, 'You must submit a photocopy of your valid passport or National ID card with your scholarship application.', SI),
    ],
    'files': [
        {'title': 'Daftar program master eligible SI 2027/2028', 'url': SI_PROGRAMMES, 'kind': 'panduan'},
    ],
    'sources': [
        {'label': 'Swedish Institute: SI Scholarship for Global Professionals', 'url': SI, 'note': 'Syarat, dana, berkas, jadwal 2027/2028; Indonesia termasuk 34 negara.'},
    ],
    'dates': {'opening_date': '2027-02-08', 'closing_date': '2027-02-24'},
    'qc': (
        'Sumber resmi si.se (2027/2028). Indonesia termasuk 34 negara eligible. Tidak boleh sudah punya gelar dari kampus Swedia '
        'atau pernah menerima beasiswa SI. Syarat bahasa mengikuti University Admissions. Tanggal = portal beasiswa SI; daftar '
        'program ke University Admissions lebih dulu (tutup 15 Jan 2027). QC 5 fakta (3.000 jam kerja; SEK 12.000/bulan; '
        '8-24 Feb 2027; 2 surat rekomendasi template SI; pengumuman 22 Apr 2027) cocok.'
    ),
}

# ---------------------------------------------------------------- Erasmus Mundus

EM = 'https://erasmus-plus.ec.europa.eu/opportunities/opportunities-for-individuals/students/erasmus-mundus-joint-masters'
EM_CATALOGUE = 'https://www.eacea.ec.europa.eu/scholarships/erasmus-mundus-catalogue_en'

ERASMUS = {
    'slug': 'erasmus-mundus',
    'names': ['Erasmus Mundus Joint Masters', 'Erasmus Mundus Joint Master', 'Erasmus Mundus Joint Master Degrees', 'Erasmus Mundus',
              'Beasiswa Erasmus Mundus', 'Erasmus Mundus Scholarship', 'EMJM', 'EMJMD', 'Beasiswa Erasmus Mundus Joint Masters',
              'Erasmus Mundus Joint Master Degree (EMJMD)', 'Beasiswa Erasmus Mundus Eropa'],
    'levels': ['S2'],
    'only_levels': True,
    'confidence': 'sedang',
    'create': {'name': 'Erasmus Mundus Joint Masters', 'location': 'Eropa', 'link': EM},
    'distinct': ['Exchange', 'Pertukaran', 'Credit Mobility', 'Design Measures', 'Marie', 'MSCA'],
    'fields': {
        'institution': 'Uni Eropa (Erasmus+), konsorsium kampus',
        'link': EM,
        'funding_type': 'penuh',
        'funding_summary': 'Beasiswa penuh dari konsorsium: biaya partisipasi, tiket, visa, dan tunjangan hidup. Master 1-2 tahun.',
        'key_benefits': [
            'Biaya partisipasi (kuliah) ditanggung',
            'Kontribusi tiket, visa, dan tunjangan hidup',
            'Kuliah di beberapa negara, gelar joint atau multiple',
        ],
        'usual_open_month': 10,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'selama program 1-2 tahun',
        'year': 2026,
        'items': [
            item('Biaya partisipasi', None, None, 'EUR', 'Ditanggung untuk penerima beasiswa.', EM),
            item('Tiket, visa, tunjangan hidup', None, None, 'EUR', 'Kontribusi dari beasiswa; besaran mengikuti aturan program.', EM),
        ],
    },
    'stages': [
        stage('berkas', 'Pilih program di katalog EMJM dan daftar ke konsorsiumnya',
              'Cari program di katalog Erasmus Mundus. Tiap program punya syarat, berkas, tenggat, dan seleksi beasiswa sendiri; '
              'daftar langsung ke kampus/konsorsium penyelenggara, bukan ke Uni Eropa. Syarat umum: punya ijazah S1 atau di '
              'tahun terakhir S1.',
              'Umumnya Oktober-Januari, untuk kuliah tahun ajaran berikutnya', EM, after=False),
        stage('lainnya', 'Seleksi penerimaan dan beasiswa oleh konsorsium', 'Harus diterima di program dulu, lalu dipilih untuk beasiswa.', None, EM, after=True),
        stage('kirim', 'Pengumuman penerimaan dan beasiswa', None, None, EM),
    ],
    'documents': [
        doc('Ijazah S1 (atau bukti di tahun terakhir S1)', 'Berkas lain mengikuti tiap program.',
            'have a bachelor’s degree (first degree), or be in your last year of bachelor studies', EM),
    ],
    'files': [],
    'sources': [
        {'label': 'Erasmus+: Erasmus Mundus Joint Masters (students)', 'url': EM, 'note': 'Cara daftar, syarat umum, cakupan beasiswa.'},
        {'label': 'EACEA: katalog Erasmus Mundus', 'url': EM_CATALOGUE, 'note': 'Daftar program yang didanai.'},
    ],
    'dates': None,
    'qc': (
        'Halaman resmi Erasmus+ (Komisi Eropa). Satu baris untuk payung Erasmus Mundus; tiap program punya tenggat dan syarat '
        'sendiri, jadi tanpa tanggal dan tanpa IPK/skor bahasa. Nominal tunjangan tidak tertulis di halaman yang dibaca. '
        'QC 5 fakta (S1 atau tahun terakhir; biaya partisipasi + tiket/visa/hidup; Oktober-Januari; ijazah; seleksi konsorsium) cocok.'
    ),
}

# ---------------------------------------------------------------- Eiffel

EIFFEL = 'https://www.campusfrance.org/en/eiffel-scholarship-program-of-excellence'
EIFFEL_RULES = 'https://www.campusfrance.org/system/files/medias/documents/2026-10/reglementation_bourse_eiffel_2027_EN.pdf'


def eiffel(level):
    s3 = level == 'S3'
    allowance = 2000 if s3 else 1200
    names = ['France Excellence Eiffel Scholarship', 'Eiffel Excellence Scholarship', 'Eiffel Scholarship', 'Beasiswa Eiffel',
             'Beasiswa Eiffel Excellence', 'Eiffel Excellence Scholarship Program', 'France Excellence Eiffel', 'Beasiswa Eiffel Prancis',
             'Beasiswa Eiffel Perancis']
    names += ['Beasiswa Eiffel S3', 'Eiffel Doctoral Scholarship', 'Beasiswa Eiffel Doktor'] if s3 else ['Beasiswa Eiffel S2', 'Eiffel Master Scholarship', 'Beasiswa Eiffel Master']
    return {
        'slug': 'eiffel-doktor' if s3 else 'eiffel-master',
        'names': names,
        'levels': [level],
        'only_levels': True,
        'confidence': 'tinggi',
        'create': {'name': 'France Excellence Eiffel Scholarship', 'location': 'Prancis', 'link': EIFFEL},
        'distinct': ['BGF', 'Major', 'Make Our Planet', 'Charpak'],
        'fields': {
            'institution': 'Kementerian Luar Negeri Prancis (Campus France)',
            'link': EIFFEL,
            'maximum_age': 35 if s3 else 29,
            'funding_type': 'tunjangan',
            'funding_summary': f'Tunjangan €{allowance:,}/bulan + tiket internasional, asuransi, bantuan tempat tinggal. Tuition tidak ditanggung.'.replace(',', '.'),
            'key_benefits': [
                f'Tunjangan bulanan €{allowance:,}'.replace(',', '.'),
                'Tiket internasional dan bantuan transport domestik',
                'Asuransi dan bantuan mencari tempat tinggal',
                'Kegiatan budaya dan jaringan alumni Eiffel',
            ],
            'usual_open_month': 10,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': ('12, 18, atau 36 bulan' if s3 else '12-36 bulan sesuai tahun masuk master'),
            'year': 2026,
            'items': [
                item('Tunjangan bulanan', allowance, 'bulan', 'EUR', 'Berlaku sejak 1 Januari 2026.', EIFFEL_RULES),
                item('Layanan langsung', None, None, 'EUR', 'Tiket internasional, bantuan transport domestik, asuransi, bantuan tempat tinggal, kegiatan budaya.', EIFFEL_RULES),
                item('Tuition', None, None, 'EUR', 'Tidak ditanggung Eiffel.', EIFFEL_RULES),
            ],
        },
        'stages': [
            stage('berkas', 'Daftar ke program ' + ('doktor' if s3 else 'master') + ' di kampus Prancis',
                  'Eiffel tidak bisa dilamar sendiri: kampus Prancis yang mengajukanmu ke Campus France. Daftar ke programnya, lalu '
                  'tanyakan tenggat internal Eiffel di kampus itu (lebih awal dari tenggat Campus France). Bidang: biologi dan '
                  'kesehatan, transisi ekologi, matematika dan digital, teknik, sejarah/bahasa/budaya Prancis, hukum dan politik, '
                  'ekonomi dan manajemen.' + (' Doktor: program dual degree atau co-tutelle dengan kampus mitra di luar Prancis.' if s3 else ''),
                  'Kampus mengirim ke Campus France paling lambat 6 Jan 2027', EIFFEL, after=False),
            stage('lainnya', 'Kampus mengajukan pencalonanmu ke Campus France', None, 'Paling lambat 6 Jan 2027', EIFFEL, after=True),
            stage('kirim', 'Pengumuman penerima Eiffel', 'Studi wajib mulai 1 Sep-30 Nov 2027 dan tidak bisa ditunda.', 'Mulai 12 Apr 2027', EIFFEL),
        ],
        'documents': [],
        'files': [
            {'title': 'Eiffel Programme rules – 2027 Session', 'url': EIFFEL_RULES, 'kind': 'panduan'},
        ],
        'sources': [
            {'label': 'Campus France: France Excellence Eiffel', 'url': EIFFEL, 'note': 'Sesi 2027: buka Oktober 2026, tenggat 6 Jan 2027, hasil mulai 12 Apr 2027; usia.'},
            {'label': 'Aturan program Eiffel 2027', 'url': EIFFEL_RULES, 'note': 'Bidang, durasi, tunjangan, tuition tidak ditanggung.'},
        ],
        'dates': {'opening_date': None, 'closing_date': '2027-01-06'},
        'qc': (
            'Sumber resmi Campus France (sesi 2027). Tenggat 6 Jan 2027 adalah batas kampus mengirim ke Campus France; '
            'pendaftar mengikuti tenggat internal kampus. Usia maksimal ' + ('35 (doktor)' if s3 else '29 (master)') + '. Tidak bisa '
            'digabung dengan beasiswa Pemerintah Prancis lain, Erasmus+, atau AUF. QC 5 fakta (usia; €' + str(allowance) + '/bulan; '
            'tenggat 6 Jan 2027; tuition tidak ditanggung; hasil mulai 12 Apr 2027) cocok.'
        ),
    }


# ---------------------------------------------------------------- Swiss Government Excellence (PhD)

SWISS = 'https://www.sbfi.admin.ch/sbfi/en/home/education/scholarships-and-grants/swiss-government-excellence-scholarships.html'
SWISS_GLANCE = 'https://www.sbfi.admin.ch/en/swiss-government-excellence-scholarships-at-a-glance'
SWISS_ASIA = 'https://www.sbfi.admin.ch/dam/en/sd-web/ETBRLVHEDk7K/2026-08-04_Asia_List_of_countries_and_territories_complete.pdf'

SWISS_PHD = {
    'slug': 'swiss-government-excellence-phd',
    'names': ['Swiss Government Excellence Scholarships', 'Swiss Government Excellence Scholarship', 'Beasiswa Swiss Government Excellence',
              'Beasiswa Pemerintah Swiss', 'Swiss Government Scholarship', 'ESKAS', 'Swiss Government Excellence Scholarship PhD',
              'Beasiswa Swiss Excellence', 'Swiss Government Excellence Scholarships (ESKAS)'],
    'levels': ['S3'],
    'only_levels': True,
    'confidence': 'tinggi',
    'create': {'name': 'Swiss Government Excellence Scholarships', 'location': 'Swiss', 'link': SWISS},
    'distinct': ['Art', 'Arts', 'Seni', 'Postdoc', 'Postdoctoral'],
    'fields': {
        'institution': 'Pemerintah Swiss (SERI, komisi FCS/ESKAS)',
        'link': SWISS,
        'maximum_age': 35,
        'requires_essay': True,
        'funding_type': 'tunjangan',
        'funding_summary': 'CHF 2.450/bulan untuk biaya hidup + asuransi kesehatan wajib. Tuition/biaya semester tidak ditanggung.',
        'key_benefits': [
            'Tunjangan hidup CHF 2.450 per bulan',
            'Premi asuransi kesehatan wajib ditanggung',
            '12 bulan, bisa diperpanjang sampai 36 bulan',
        ],
        'requirement_tags': ['esai', 'proposal', 'cv', 'rekomendasi'],
        'usual_open_month': 8,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': '12 bulan, bisa diperpanjang 2x sampai 36 bulan',
        'year': 2027,
        'items': [
            item('Tunjangan hidup', 2450, 'bulan', 'CHF', 'Untuk satu orang.', SWISS_GLANCE),
            item('Asuransi kesehatan wajib', None, None, 'CHF', 'Premi ditanggung untuk penerima dari negara non-EU/EFTA.', SWISS_GLANCE),
            item('Tuition/biaya semester', None, None, 'CHF', 'Tidak ditanggung; sebagian kampus memungut sekitar CHF 600-2.000 per semester.', SWISS_GLANCE),
        ],
    },
    'stages': [
        stage('lainnya', 'Cari supervisor di kampus Swiss',
              'Wajib ada surat dukungan dari supervisor di Swiss (profesor/kepala lab yang berhak membimbing doktor). Mulai jauh '
              'hari: bisa berminggu-minggu sampai berbulan-bulan. Pendaftaran ke program doktor kampus adalah proses terpisah.',
              None, SWISS_GLANCE, after=False),
        stage('esai', 'Tulis motivation letter dan research proposal',
              'Motivation letter maks 2 halaman. Research proposal di formulir FCS/ESKAS maks 5 halaman, dengan timeline dan '
              'ringkasan untuk non-spesialis.',
              None, SWISS_GLANCE, after=False),
        stage('berkas', 'Daftar online lewat Kedutaan Swiss di Jakarta',
              'S2 harus selesai paling lambat 31 Jul 2027 (ETH Zurich: 30 Jun 2027). Usia maksimal 35.',
              'Indonesia: 20 Agu-30 Nov 2026, 23.59 waktu Swiss (sudah tutup)', SWISS_ASIA, after=False),
        stage('lainnya', 'Penilaian oleh FCS/ESKAS', 'Dinilai dari profil kandidat, kualitas proyek riset, dan potensi kerja sama riset.', None, SWISS, after=True),
        stage('kirim', 'Pengumuman keputusan beasiswa', 'Beasiswa 2028-2029 diiklankan mulai Agustus 2027.', 'Paling lambat akhir Mei', SWISS),
    ],
    'documents': [
        doc('Motivation letter (maks 2 halaman)', None,
            'Letter of motivation (max. 2 pages): reasons for stay in Switzerland, significance for future career and professional plans after the scholarship.', SWISS_GLANCE),
        doc('Research proposal (formulir FCS/ESKAS, maks 5 halaman)', None,
            'Research proposal : detailed research plan with a timeline specifying key milestones and activities.', SWISS_GLANCE),
        doc('Surat dukungan supervisor di Swiss', None, 'Letter of support from an academic supervisor at a Swiss higher education institution.', SWISS_GLANCE),
        doc('CV singkat supervisor (maks 2 halaman)', None, 'Short CV (max. 2 pages) from this academic supervisor.', SWISS_GLANCE),
    ],
    'files': [
        {'title': 'Daftar negara Asia: jadwal dan kontak (2027-2028)', 'url': SWISS_ASIA, 'kind': 'pengumuman'},
    ],
    'sources': [
        {'label': 'SERI: Swiss Government Excellence Scholarships 2027-2028', 'url': SWISS, 'note': 'Usia 35, CHF 2.450/bulan, keputusan akhir Mei.'},
        {'label': 'SERI: at a glance', 'url': SWISS_GLANCE, 'note': 'Syarat PhD scholarship, berkas, tuition tidak ditanggung.'},
        {'label': 'SERI: daftar negara Asia', 'url': SWISS_ASIA, 'note': 'Indonesia 20 Agu-30 Nov 2026, Research Fellowship dan PhD.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi SERI (2027-2028). Baris ini untuk PhD scholarship (lulusan S2 yang ingin S3 di Swiss); Research Fellowship '
        '(sedang S3 di luar Swiss) memakai syarat yang sama tetapi maksimal 12 bulan. Indonesia tutup 30 Nov 2026 -> bulan '
        'buka Agustus. Pendaftaran gratis; waspada tawaran palsu. QC 5 fakta (usia 35; CHF 2.450/bulan; 20 Agu-30 Nov 2026; '
        'surat supervisor; keputusan akhir Mei) cocok.'
    ),
}

# ---------------------------------------------------------------- MEXT Research Student

MEXT = 'https://www.studyinjapan.go.jp/en/smap-stopj-applications-research.html'
MEXT_GUIDE = 'https://www.studyinjapan.go.jp/en/_mt/2026/04/01-2027_Research_Guidelines_E.pdf'

MEXT_RS = {
    'slug': 'mext-research-student',
    'names': ['MEXT Scholarship Research Student', 'MEXT Research Student Scholarship', 'MEXT Research Student', 'Beasiswa MEXT',
              'MEXT', 'MEXT Scholarship', 'Monbukagakusho', 'Beasiswa Monbukagakusho', 'Beasiswa MEXT S2', 'Beasiswa MEXT S3',
              'Japanese Government (MEXT) Scholarship', 'Beasiswa Pemerintah Jepang (MEXT)', 'Beasiswa Pemerintah Jepang',
              'Beasiswa MEXT Research Student', 'MEXT Scholarship Embassy Recommendation', 'Beasiswa MEXT Jepang'],
    'levels': ['S2', 'S3'],
    'confidence': 'tinggi',
    'create': {'name': 'MEXT Scholarship (Research Student)', 'location': 'Jepang', 'link': MEXT},
    'distinct': ['Undergraduate', 'Teacher Training', 'Japanese Studies', 'College of Technology', 'Specialized Training',
                 'Young Leaders', 'YLP', 'JDS', 'University Recommendation', 'Rekomendasi Universitas'],
    'fields': {
        'institution': 'Pemerintah Jepang (MEXT), lewat Kedutaan Jepang',
        'link': MEXT,
        'maximum_age': 34,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'Bebas biaya ujian masuk dan kuliah + ¥144.000-145.000/bulan + tiket pesawat pergi-pulang.',
        'key_benefits': [
            'Bebas biaya ujian masuk, pendaftaran, dan kuliah',
            'Tunjangan ¥144.000 (S2) atau ¥145.000 (S3) per bulan',
            'Tiket pesawat ke Jepang dan pulang',
            'Persiapan bahasa Jepang sebelum masuk kampus',
        ],
        'requirement_tags': ['wawancara', 'rekomendasi', 'proposal'],
        'usual_open_month': 4,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'per bulan selama studi',
        'year': 2027,
        'items': [
            item('Biaya pendidikan', None, None, 'JPY', 'Biaya ujian masuk, pendaftaran, dan kuliah dibebaskan.', MEXT_GUIDE),
            item('Tunjangan (S2 reguler)', 144000, 'bulan', 'JPY', 'Research student/non-reguler ¥143.000; S3 ¥145.000.', MEXT_GUIDE),
            item('Tiket pesawat', None, None, 'JPY', 'Ke Jepang dan pulang setelah lulus, sesuai rute MEXT.', MEXT_GUIDE),
        ],
    },
    'stages': [
        stage('berkas', 'Siapkan berkas dan daftar ke Kedutaan Jepang',
              'Berkas dikirim ke Kedutaan/Konsulat Jepang di Indonesia, bukan ke MEXT. Lahir 2 April 1992 atau sesudahnya, dan '
              'bidang studi sama atau terkait jurusan S1/S2-mu.',
              'Rekrutmen April-Mei tahun sebelum berangkat; jadwal pasti dari Kedutaan', MEXT, after=False),
        stage('esai', 'Tulis Field of Study and Research Plan', 'Pakai formulir 2027; jelaskan rencana riset secara rinci dan konkret.', None, MEXT_GUIDE, after=False),
        stage('tes', 'Ujian tertulis bahasa Jepang dan Inggris di Kedutaan',
              'Semua pendaftar ikut kedua ujian. Hasil bahasa Jepang dipakai untuk kelas persiapan.', 'Seleksi pertama Mei-Juli', MEXT_GUIDE, after=True),
        stage('wawancara', 'Wawancara di Kedutaan', 'Tunjukkan tujuan studi yang jelas dan riset tentang kampus Jepang.', 'Seleksi pertama Mei-Juli', MEXT_GUIDE, after=True),
        stage('lainnya', 'Cari kampus penerima dan isi Placement Preference', 'Kirim formulir Placement Preference ke Kedutaan.', 'Pertengahan Sep-awal Okt', MEXT_GUIDE, after=True),
        stage('lainnya', 'Seleksi kedua MEXT dan penempatan kampus', None, 'November', MEXT_GUIDE, after=True),
        stage('kirim', 'Pengumuman hasil seleksi dan kampus penempatan', 'Diumumkan lewat Kedutaan; berangkat April atau Sep/Okt.', 'Januari-Maret', MEXT_GUIDE),
    ],
    'documents': [
        doc('Application Form 2027', 'Dengan foto terbaru.', 'Application Form', MEXT_GUIDE),
        doc('Placement Preference Application Form', 'Diserahkan setelah lolos seleksi pertama.', 'Placement Preference Application Form', MEXT_GUIDE),
        doc('Field of Study and Research Plan', 'Formulir 2027.', 'Field of Study and Research Plan', MEXT_GUIDE),
        doc('Transkrip nilai semua tahun kuliah', None, 'Academic transcript for all academic years of university attended', MEXT_GUIDE),
        doc('Ijazah atau surat keterangan lulus', 'Belum lulus: surat keterangan akan lulus.', 'Certification of graduation or degree certificate of the university attended', MEXT_GUIDE),
        doc('Surat rekomendasi rektor/dekan/dosen pembimbing', 'Format bebas.', 'Recommendation letter from the president/dean or the academic advisor at the current or last university attended', MEXT_GUIDE),
        doc('Surat keterangan sehat (formulir 2027)', 'Diisi dokter.', 'Medical certificate', MEXT_GUIDE),
        doc('Abstrak skripsi/tesis (bila ada)', None, 'Abstracts of theses', MEXT_GUIDE, required=False),
        doc('Sertifikat bahasa Jepang/Inggris (bila ada)', 'Maks 2 tahun.', 'Certificate of language proficiency', MEXT_GUIDE, required=False),
        doc('Surat rekomendasi atasan (bila bekerja)', None, 'Recommendation letter from the present employer', MEXT_GUIDE, required=False),
    ],
    'files': [
        {'title': 'Application Guidelines for Research Students 2027', 'url': MEXT_GUIDE, 'kind': 'panduan'},
    ],
    'sources': [
        {'label': 'Study in Japan: MEXT Scholarship for 2027 Embassy Recommendation', 'url': MEXT, 'note': 'Formulir dan panduan 2027.'},
        {'label': 'Panduan Research Students 2027', 'url': MEXT_GUIDE, 'note': 'Usia, tunjangan, berkas, seleksi.'},
    ],
    'dates': None,
    'qc': (
        'Panduan resmi MEXT Research Students 2027 (Study in Japan/JASSO). Situs Kedutaan Jepang di Indonesia menolak akses '
        'otomatis, jadi tanggal pasti Indonesia belum dicek; rekrutmen April-Mei -> bulan buka April. Usia: lahir 2 Apr 1992 '
        'atau sesudahnya (maximum_age 34 untuk siklus ini). Tunjangan S2 ¥144.000, S3 ¥145.000, research student ¥143.000. '
        'QC 5 fakta (lahir >= 2 Apr 1992; ¥144.000/bulan; rekrutmen April-Mei; 7 berkas wajib; ujian bahasa + wawancara) cocok.'
    ),
}

# ---------------------------------------------------------------- NL Scholarship

NL = 'https://www.studyinnl.org/finances/holland-scholarship'

NL_SCHOLARSHIP = {
    'slug': 'nl-scholarship',
    'names': ['NL Scholarship', 'Holland Scholarship', 'Beasiswa NL Scholarship', 'Beasiswa Holland Scholarship', 'Beasiswa Holland',
              'Holland Scholarship (NL Scholarship)', 'Beasiswa Belanda NL Scholarship', 'NL Scholarship (Holland Scholarship)'],
    'levels': ['SMA', 'S2'],
    'confidence': 'tinggi',
    'create': {'name': 'NL Scholarship', 'location': 'Belanda', 'link': NL},
    'distinct': ['Orange Knowledge', 'OKP', 'StuNed', 'Orange Tulip', 'Tulip'],
    'fields': {
        'institution': 'Kementerian Pendidikan Belanda dan kampus Belanda peserta',
        'link': NL,
        'funding_type': 'parsial',
        'funding_summary': '€5.000 sekali di tahun pertama. Bukan beasiswa tuition penuh.',
        'key_benefits': ['€5.000 di tahun pertama studi', 'Untuk S1 atau S2 penuh waktu di kampus Belanda peserta'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'sekali, tahun pertama',
        'year': 2027,
        'items': [item('Beasiswa tahun pertama', 5000, 'sekali', 'EUR', 'Bukan beasiswa tuition penuh.', NL)],
    },
    'stages': [
        stage('berkas', 'Daftar ke program S1/S2 di kampus Belanda peserta',
              'Untuk pelajar dari luar EEA yang belum punya gelar dari kampus Belanda. Daftar ke program penuh waktu di kampus '
              'peserta NL Scholarship; syarat tambahan, bidang, dan tenggat beasiswa ada di situs kampus masing-masing.',
              '2027-2028 sedang dibuka; tenggat beda tiap kampus', NL, after=False),
        stage('kirim', 'Pengumuman dari kampus tujuan', None, None, NL),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'Study in NL: NL Scholarship', 'url': NL, 'note': '€5.000, syarat umum, kampus peserta 2027-2028.'}],
    'dates': None,
    'qc': (
        'Situs resmi Study in NL (Nuffic). Pendaftaran 2027-2028 sedang dibuka tetapi tenggat diatur tiap kampus, jadi tanpa '
        'tanggal. Dana kecil (€5.000 sekali) -> parsial. Baris SMA = pendaftar S1. QC 5 fakta (luar EEA; €5.000; sedang '
        'dibuka; tenggat per kampus; belum punya gelar Belanda) cocok.'
    ),
}

# ---------------------------------------------------------------- Malaysia International Scholarship

MIS_HOME = 'https://biasiswa.mohe.gov.my/INTER/'
MIS_GUIDE = 'https://biasiswa.mohe.gov.my/INTER/doc/MIS/Guidelines%20MIS%202026.pdf'


def mis(level):
    s3 = level == 'S3'
    documents = [
        doc('Paspor (salinan dilegalisir, berlaku min. 6 bulan)', None,
            'A certified copy of the passport as evidence of nationality (with a minimum validity of 6 months);', MIS_GUIDE),
        doc('Transkrip ' + ('S1 dan S2' if s3 else 'S1') + ' (salinan dilegalisir)', 'IPK minimal 3,00.', 'A certified copy of the academic transcript(s):', MIS_GUIDE),
        doc('Hasil IELTS/TOEFL atau surat bahasa pengantar Inggris', 'IELTS 6,0 / TOEFL PBT 550 atau setara.',
            'A certified copy of English Proficiency test result (IELTS / TOEFL) or an official letter from the previous institution declaring English as the medium of instruction used for the obtained degree(s);', MIS_GUIDE),
        doc('2 surat rekomendasi', None, 'Letter of Recommendation from two (2) referees;', MIS_GUIDE),
        doc('CV', None, 'Curriculum Vitae; and', MIS_GUIDE),
        doc('Surat penerimaan kampus Malaysia (bila sudah ada)', None,
            'Admission letter to Malaysian university (if applicants are currently undertaking postgraduate studies or if applicants have secured admission to the university);', MIS_GUIDE, required=False),
        doc('Research proposal (min. 1.000 kata)', 'Wajib untuk S3 dan S2 riset.', 'Research Proposal *for Masters by Research and PhD applicants only', MIS_GUIDE, required=s3),
    ]
    return {
        'slug': 'mis-doktor' if s3 else 'mis-master',
        'names': ['Malaysia International Scholarship (MIS)', 'Malaysia International Scholarship', 'Beasiswa Malaysia International Scholarship',
                  'Beasiswa MIS Malaysia', 'Beasiswa Pemerintah Malaysia', 'Malaysia International Scholarship MIS'],
        'exact_names': ['MIS', 'Beasiswa MIS'],
        'levels': [level],
        'only_levels': True,
        'confidence': 'sedang',
        'create': {'name': 'Malaysia International Scholarship (MIS)', 'location': 'Malaysia', 'link': MIS_HOME},
        'distinct': ['MTCP', 'Commonwealth'],
        'fields': {
            'institution': 'Kementerian Pendidikan Tinggi Malaysia (MOHE)',
            'link': MIS_HOME,
            'minimum_value': 3.0,
            'maximum_age': 45 if s3 else 40,
            'requires_essay': s3,
            'requires_language_test': True,
            'funding_type': 'penuh',
            'funding_summary': 'Tuition penuh + tunjangan hidup RM1.500/bulan selama masa beasiswa.',
            'key_benefits': ['Tuition selama masa beasiswa', 'Tunjangan hidup RM1.500 per bulan'],
            'requirement_tags': ['ielts', 'rekomendasi', 'cv'] + (['proposal'] if s3 else []),
            'language_minimums': {'ielts': 6.0},
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': 'selama masa beasiswa',
            'year': 2026,
            'items': [
                item('Tuition', None, None, 'MYR', 'Untuk seluruh masa beasiswa.', MIS_GUIDE),
                item('Tunjangan hidup', 1500, 'bulan', 'MYR', 'Dibayar tiap 4 bulan setelah laporan kemajuan.', MIS_GUIDE),
            ],
        },
        'stages': [
            stage('berkas', 'Daftar online di sistem MIS',
                  'Isi formulir dan unggah berkas PDF (berbahasa Inggris atau dengan terjemahan resmi). Pilih kampus negeri atau '
                  'swasta yang termasuk daftar MIS, studi penuh waktu.',
                  None, MIS_GUIDE, after=False),
            stage('lainnya', 'Seleksi MOHE',
                  'Dinilai dari prestasi akademik dan kokurikuler, kualitas proposal riset (topik terkait Malaysia diutamakan), dan '
                  'kemampuan bahasa Inggris.', None, MIS_GUIDE, after=True),
            stage('kirim', 'Pengumuman: cek status penerimaan', None, '2026/2027: cek status 8 Okt-31 Des 2026', MIS_HOME),
        ],
        'documents': documents,
        'files': [{'title': 'Guidelines MIS 2026', 'url': MIS_GUIDE, 'kind': 'panduan'}],
        'sources': [
            {'label': 'MOHE: Malaysia International Scholarship', 'url': MIS_HOME, 'note': 'Aplikasi 2026/2027 sudah tutup.'},
            {'label': 'Guidelines MIS 2026', 'url': MIS_GUIDE, 'note': 'Syarat, berkas, dana.'},
        ],
        'dates': None,
        'qc': (
            'Panduan resmi MIS 2026 (MOHE). Indonesia termasuk negara ASEAN penerima. Aplikasi 2026/2027 sudah tutup; jendela '
            'pendaftaran tidak tertulis di panduan, jadi tanpa bulan buka. Usia maks ' + ('45' if s3 else '40') + '. Skor '
            'bahasa: IELTS 6,0 atau TOEFL PBT 550, atau ijazah berbahasa pengantar Inggris (alternatif). Kedokteran, '
            'keperawatan, farmasi tidak termasuk. QC 5 fakta (IPK 3,00; RM1.500/bulan; usia; 2 surat rekomendasi; seleksi MOHE) cocok.'
        ),
    }


ENTRIES = [CHEVENING, GKS_U, TELADAN, DJARUM_PLUS, SISGP, ERASMUS, eiffel('S2'), eiffel('S3'), SWISS_PHD, MEXT_RS, NL_SCHOLARSHIP, mis('S2'), mis('S3')]


def check(entry):
    fields = entry['fields']
    assert len(fields.get('funding_summary') or '') <= 120, (entry['slug'], len(fields['funding_summary']))
    assert entry['stages'][-1]['kind'] == 'kirim', entry['slug']
    assert 'Pengumuman' in entry['stages'][-1]['title'] or 'status' in entry['stages'][-1]['title'], entry['slug']
    for f in entry['funding']['items']:
        assert f['unit'] in {None, 'bulan', 'semester', 'tahun', 'sekali', 'total'}, f
    assert len(entry['funding']['basis']) <= 80, entry['slug']


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        check(entry)
    slugs = {entry['slug'] for entry in ENTRIES}
    data['scholarships'] = [e for e in data['scholarships'] if e['slug'] not in slugs] + ENTRIES
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch 2 ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
