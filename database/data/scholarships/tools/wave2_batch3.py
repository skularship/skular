"""Gelombang 2 batch 3: entri curated.json dari sumber resmi (riset 2026-12-10).

Jalankan: python3 -I wave2_batch3.py /home/user/skular/database/data/scholarships/curated.json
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


# ---------------------------------------------------------------- BIB Unggulan Keagamaan S2/S3

BIB_BOOKLET = ('https://beasiswalpdp-terintegrasi.kemenkeu.go.id/api/file/cms/master-details/booklet/'
               'program-bib-kemenag-s2-s3-unggulan-keagamaan_1776754628_z7km7SmI.pdf')
BIB_PORTAL = 'https://beasiswalpdp-terintegrasi.kemenkeu.go.id/'


def bib(level):
    master = level == 'S2'
    label = 'Magister' if master else 'Doktor'
    return {
        'slug': 'bib-unggulan-keagamaan-' + ('magister' if master else 'doktor'),
        # No alias with "LPDP" or "Beasiswa Unggulan" alone: those words would read as LPDP Reguler / Beasiswa Unggulan rows.
        'names': ['Beasiswa Indonesia Bangkit', 'Beasiswa Indonesia Bangkit (BIB)', 'BIB Kemenag', 'Beasiswa BIB',
                  'Beasiswa Indonesia Bangkit Kemenag', 'Beasiswa Indonesia Bangkit Unggulan Keagamaan',
                  'Beasiswa Indonesia Bangkit (BIB) Unggulan Keagamaan', 'Beasiswa Kemenag'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Beasiswa Indonesia Bangkit (BIB) Unggulan Keagamaan', 'location': 'Dalam dan luar negeri', 'link': BIB_PORTAL},
        'distinct': ['Pesantren', 'PJJ', 'Double Degree', 'Akselerasi', 'Partnership', 'Targeted', 'ICRS', 'Kader Ulama', 'Afirmasi'],
        'fields': {
            'institution': 'Kementerian Agama (PUSPENMA) dan LPDP',
            'link': BIB_PORTAL,
            'maximum_age': 40 if master else 48,
            'minimum_value': 3.0 if master else 3.25,
            'requires_essay': True,
            'requires_interview': True,
            'requires_language_test': True,
            'funding_type': 'penuh',
            'funding_summary': f'Pendanaan penuh {label}: kuliah, penelitian, biaya hidup bulanan, asuransi, dan transportasi.',
            'key_benefits': [
                'Pendanaan penuh: dana pendidikan dan dana pendukung',
                f'Durasi pendanaan maksimal {"24" if master else "48"} bulan',
                'Boleh daftar tanpa LoA: pilih 3 program studi tujuan',
            ],
            'requirement_tags': ['esai', 'wawancara', 'rekomendasi', 'proposal', 'toefl_itp', 'toefl_ibt', 'ielts', 'duolingo', 'surat_sehat'],
            'language_minimums': {'toefl_itp': 450, 'duolingo': 80, 'ielts': 5.0} if master else {'toefl_itp': 500, 'duolingo': 90, 'ielts': 5.5},
            'usual_open_month': 4,
        },
        'funding': {
            'basis': f'{label}, maksimal {"24" if master else "48"} bulan',
            'year': 2026,
            'items': [
                item('Dana pendidikan', None, None, 'IDR',
                     'Pendaftaran, SPP/UKT, tunjangan buku, penelitian ' + ('tesis' if master else 'disertasi') + ', seminar dan publikasi internasional.', BIB_BOOKLET),
                item('Dana pendukung', None, None, 'IDR',
                     'Transportasi, biaya hidup bulanan, asuransi kesehatan, kedatangan, visa (luar negeri)'
                     + ('.' if master else ', tunjangan keluarga.'), BIB_BOOKLET),
            ],
        },
        'stages': [
            stage('berkas', 'Daftar di portal LPDP dan isi status profesimu',
                  'Daftar mandiri di beasiswalpdp-terintegrasi.kemenkeu.go.id. Sasaran ' + (
                      'Magister: guru binaan Kemenag (NUPTK/NPK), PNS Kemenag, tenaga kependidikan, dan alumni pendidikan keagamaan.'
                      if master else 'Doktor: dosen binaan Kemenag (NIDN/NUPTK), PNS Kemenag, dan dosen Ma\'had Aly (khusus luar negeri).')
                  + ' Belum punya LoA unconditional? Pilih 3 program studi tujuan.',
                  '2026: 1 April-31 Mei. Siklus 2027 belum diumumkan', BIB_BOOKLET, after=False),
            stage('esai', 'Tulis personal statement dan komitmen kembali ke Indonesia',
                  'Isi di formulir online: personal statement serta komitmen kembali, rencana pasca studi, dan rencana kontribusi di Indonesia.',
                  None, BIB_BOOKLET, after=False),
            stage('tes', 'Siapkan sertifikat bahasa (maks. 2 tahun)',
                  ('Magister dalam negeri: TOEFL ITP 450 / Duolingo 80 / IELTS 5.0; luar negeri: ITP 520 / iBT 61 / Duolingo 110 / IELTS 6.0.'
                   if master else
                   'Doktor dalam negeri: TOEFL ITP 500 / Duolingo 90 / IELTS 5.5; luar negeri: ITP 550 / iBT 80 / Duolingo 120 / IELTS 6.5.')
                  + ' Prodi keagamaan Islam/Timur Tengah boleh sertifikat Bahasa Arab dari PTKIN.',
                  None, BIB_BOOKLET, after=False),
            stage('lainnya', 'Seleksi administrasi dan masa sanggah', None, '2026: administrasi 1-15 Juni, sanggah 17-18 Juni', BIB_BOOKLET, after=True),
            stage('lainnya', 'Asesmen kapasitas akademik dan psikologis',
                  'Peserta wajib mengikuti simulasi sesuai jadwal.', '2026: 25-29 Juni', BIB_BOOKLET, after=True),
            stage('wawancara', 'Seleksi wawancara (substansi)', None, '2026: 3-20 Juli', BIB_BOOKLET, after=True),
            stage('kirim', 'Pengumuman kelulusan', 'Yang lulus tanpa LoA diberi waktu mencari LoA unconditional: 12 bulan (dalam negeri) atau 18 bulan (luar negeri).',
                  '2026: 27 Juli, kuliah mulai Agustus', BIB_BOOKLET),
        ],
        'documents': [
            doc('KTP dan Kartu Keluarga', None, 'Kartu Tanda Penduduk (KTP)', BIB_BOOKLET),
            doc('Bukti status profesi (NUPTK/NPK/NIDN atau SK)', 'Sesuai sasaran program; SK pengangkatan untuk tenaga kependidikan dan PNS Kemenag.',
                'Dokumen Bukti Nomor Unik/Status', BIB_BOOKLET),
            doc('Surat izin instansi/lembaga', None, 'Dokumen Surat Izin', BIB_BOOKLET),
            doc('Surat rekomendasi akademisi/tokoh masyarakat', None, 'Dokumen Surat Rekomendasi', BIB_BOOKLET),
            doc('Proposal penelitian', 'Cantumkan outline jadwal penelitian dari awal sampai selesai.', 'Dokumen Proposal Penelitian', BIB_BOOKLET),
            doc('Ijazah dan transkrip (sekolah dan kuliah)',
                f'IPK {"S1/D4 minimal 3,00" if master else "S2 minimal 3,25"} skala 4,00.',
                'Scan Ijazah dan Transkrip pada', BIB_BOOKLET),
            doc('Sertifikat bahasa asing', 'Berlaku paling lambat 2 tahun terakhir.', 'Sertifikat Bahasa Asing', BIB_BOOKLET),
            doc('Surat keterangan kesehatan', None, 'Surat Keterangan Kesehatan', BIB_BOOKLET),
            doc('Keterangan prestasi', None, 'Dokumen Keterangan', BIB_BOOKLET, required=False),
        ],
        'files': [{'label': 'Panduan Pendaftaran BIB Unggulan Keagamaan Magister dan Doktor 2026', 'url': BIB_BOOKLET}],
        'sources': [
            {'label': 'Panduan Pendaftaran BIB Unggulan Keagamaan 2026 (Revisi ke-1, 1 April 2026)', 'url': BIB_BOOKLET,
             'note': 'Syarat umum, khusus, dokumen, jadwal, komponen pendanaan.'},
        ],
        'dates': None,
        'qc': (
            f'Sumber booklet resmi di portal LPDP (siklus 2026, sudah tutup). Usia maks {40 if master else 48} per 31 Des tahun daftar; '
            f'IPK {"3,00 (S1/D4)" if master else "3,25 (S2)"}; skor bahasa yang diisi = syarat dalam negeri (luar negeri lebih tinggi, '
            'Bahasa Arab PTKIN bisa jadi pengganti untuk prodi keagamaan Islam). Sasaran profesi (guru/dosen/PNS/alumni pendidikan '
            'keagamaan) tidak punya kolom pencocokan, jadi ditulis di langkah. Nominal per komponen tidak tertulis di booklet. '
            'QC 5 fakta (usia; IPK; jadwal 1 Apr-31 Mei; asesmen 25-29 Jun; pengumuman 27 Jul) cocok.'
        ),
    }


# ---------------------------------------------------------------- ADik

ADIK_SYARAT = 'https://adik.kemdiktisaintek.go.id/syarat-dan-ketentuan-adik-2026/'
ADIK_HOME = 'https://adik.kemdiktisaintek.go.id/'

ADIK = {
    'slug': 'adik',
    'names': ['Beasiswa Afirmasi Pendidikan Tinggi', 'Beasiswa Afirmasi Pendidikan Tinggi (ADik)', 'Afirmasi Pendidikan Tinggi',
              'Beasiswa ADik', 'Program ADik', 'ADik Kemdiktisaintek', 'Beasiswa ADik Papua', 'Beasiswa ADik 3T'],
    'exact_names': ['ADik'],
    'levels': ['SMA'],
    'only_levels': True,
    'confidence': 'sedang',
    'create': {'name': 'Beasiswa Afirmasi Pendidikan Tinggi (ADik)', 'location': 'Indonesia', 'link': ADIK_HOME},
    'distinct': ['ADEM', 'Pendidikan Menengah', 'Dosen', 'Pra-Doktoral', 'LPDP'],
    'related': ['KIP Kuliah Afirmasi'],
    'fields': {
        'institution': 'Kemdiktisaintek (PPAPT)',
        'link': ADIK_HOME,
        'school_grades': [12],
        'max_graduate_years': 1,
        'minimum_report': 75,
        'special_groups': ['papua', 'daerah_3t'],
        'requires_essay': False,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': None,
        'funding_summary': 'Bantuan biaya kuliah dari APBN untuk siswa Papua, daerah khusus 3T, dan anak pekerja migran.',
        'key_benefits': [
            'Untuk siswa Papua, daerah khusus 3T, dan anak Pekerja Migran Indonesia',
            'Pilih maksimal 2 kampus, masing-masing 2 program studi',
            'Lewat jalur SNBP, UTBK-SNBT, atau seleksi mandiri ADik',
        ],
        'requirement_tags': [],
        'usual_open_month': 2,
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'kuliah S1/D3/D4 di kampus yang ditetapkan', 'year': 2026, 'items': []},
    'stages': [
        stage('berkas', 'Minta sekolah mengusulkanmu ke Dinas Pendidikan',
              'ADik tidak didaftar sendiri: sekolah membantu mengisi berkas lalu Dinas Pendidikan kabupaten/kota/provinsi, Koordinator ADEM, '
              'atau Atdikbud mendaftarkanmu di SIM ADik sesuai kuota. Siapkan NIK, NISN, dan NPSN.',
              '2026: 27 Februari-22 Mei', ADIK_SYARAT, after=False),
        stage('berkas', 'Tulis tangan deskripsi diri dan minta izin orang tua',
              'Deskripsi diri ditulis tangan sendiri sesuai template di laman ADik, plus surat persetujuan orang tua/wali.',
              None, ADIK_SYARAT, after=False),
        stage('tes', 'Ikut seleksi masuk kampus (SNBP, UTBK-SNBT, atau mandiri ADik)',
              'Rata-rata rapor tiap semester dan 6 mapel jurusan minimal 75. Pilih maksimal 2 kampus, masing-masing 2 program studi.',
              None, ADIK_SYARAT, after=False),
        stage('lainnya', 'Verifikasi berkas dan seleksi oleh kampus', 'Pimpinan kampus menentukan penerima ADik.', None, ADIK_SYARAT, after=True),
        stage('kirim', 'Pengumuman: penetapan penerima ADik', 'Penerima menandatangani surat perjanjian kinerja.', None, ADIK_SYARAT),
    ],
    'documents': [
        doc('NIK, NISN, dan NPSN', None, 'Nomor Induk Kependudukan (NIK)', ADIK_SYARAT),
        doc('Deskripsi diri tulisan tangan', 'Sesuai template di laman ADik.', 'Menyertakan deskripsi diri yang ditulis tangan sendiri oleh siswa pendaftar', ADIK_SYARAT),
        doc('Surat persetujuan orang tua/wali', None, 'Menyertakan surat persetujuan orang tua/wali', ADIK_SYARAT),
        doc('Rapor (rata-rata minimal 75)', None, 'Nilai rapor rata-rata setiap semester untuk seluruh mata pelajaran minimal adalah 75', ADIK_SYARAT),
    ],
    'files': [],
    'sources': [
        {'label': 'Syarat dan Ketentuan ADik 2026', 'url': ADIK_SYARAT, 'note': 'Kriteria Papua, 3T, repatriasi; syarat; jalur; jadwal; tahapan.'},
        {'label': 'Laman ADik Kemdiktisaintek', 'url': ADIK_HOME, 'note': 'Pedoman dan panduan SIM ADik 2026.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi adik.kemdiktisaintek.go.id (siklus 2026, sudah tutup). Lulusan tahun berjalan atau 1 tahun sebelumnya; rapor 75; '
        'didaftarkan Disdik/Koordinator ADEM/Atdikbud, bukan mandiri. Kelompok khusus: Papua dan 3T (anak PMI belum ada di daftar '
        'kelompok, ditulis di benefit). Komponen dan nominal bantuan tidak tertulis di halaman yang dibaca, jadi jenis dana kosong. '
        'ADik Disabilitas diusulkan kampus (pedoman terpisah). QC 5 fakta (rapor 75; maks 2 PT x 2 prodi; daftar 27 Feb-22 Mei; '
        'tidak menerima beasiswa APBN lain; deskripsi diri tulis tangan) cocok.'
    ),
}

# ---------------------------------------------------------------- MEXT Undergraduate

MEXT_UG = 'https://www.studyinjapan.go.jp/en/smap-stopj-applications-undergraduate.html'
MEXT_UG_GUIDE = 'https://www.studyinjapan.go.jp/en/_mt/2026/04/2027_Guidelines_Undergraduate_E.pdf'

MEXT_UNDERGRADUATE = {
    'slug': 'mext-undergraduate',
    'names': ['MEXT Scholarship Undergraduate', 'MEXT Undergraduate Scholarship', 'MEXT Undergraduate', 'Beasiswa MEXT S1',
              'Beasiswa MEXT Undergraduate', 'Japanese Government (MEXT) Scholarship Undergraduate', 'Beasiswa MEXT', 'MEXT',
              'MEXT Scholarship', 'Monbukagakusho', 'Beasiswa Monbukagakusho', 'Japanese Government (MEXT) Scholarship',
              'Beasiswa Pemerintah Jepang (MEXT)', 'Beasiswa Pemerintah Jepang', 'Beasiswa MEXT Jepang'],
    'levels': ['SMA'],
    'confidence': 'tinggi',
    'create': {'name': 'MEXT Scholarship Undergraduate (Embassy Recommendation)', 'location': 'Jepang', 'link': MEXT_UG},
    'distinct': ['Research', 'Research Student', 'Teacher Training', 'Japanese Studies', 'College of Technology', 'Specialized Training',
                 'Young Leaders', 'YLP', 'JDS', 'University Recommendation', 'Rekomendasi Universitas'],
    'fields': {
        'institution': 'MEXT, Pemerintah Jepang (lewat Kedutaan Jepang)',
        'link': MEXT_UG,
        'maximum_age': 24,
        'requires_essay': False,
        'requires_interview': True,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Tunjangan ¥117.000/bulan, biaya ujian masuk dan kuliah dibebaskan, tiket pesawat pp.',
        'key_benefits': [
            'Tunjangan ¥117.000 per bulan',
            'Biaya ujian masuk, pendaftaran, dan kuliah dibebaskan',
            'Tahun pertama kursus persiapan bahasa Jepang',
        ],
        'requirement_tags': ['wawancara', 'rekomendasi', 'surat_sehat'],
        'usual_open_month': 4,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S1 di Jepang termasuk 1 tahun persiapan',
        'year': 2027,
        'items': [
            item('Tunjangan bulanan', 117000, 'bulan', 'JPY', 'Tambahan ¥2.000-3.000 di wilayah tertentu; bisa berubah tiap tahun anggaran.', MEXT_UG_GUIDE),
            item('Biaya ujian masuk, pendaftaran, dan kuliah', None, None, 'JPY', 'Dibebaskan.', MEXT_UG_GUIDE),
            item('Tiket pesawat ekonomi pergi-pulang', None, 'sekali', 'JPY', None, MEXT_UG_GUIDE),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar ke Kedutaan/Konsulat Jepang',
              'Pilih bidang (Sosial-Humaniora A/B atau Sains A/B/C) dan jurusan. Kirim 2 paket berkas (asli + salinan) ke Kedutaan. '
              'Syarat: lahir pada/setelah 2 April 2002 dan menyelesaikan 12 tahun sekolah paling lambat Maret 2027.',
              'Rekrutmen April-Mei tahun sebelum berangkat', MEXT_UG, after=False),
        stage('tes', 'Ujian tulis seleksi pertama di Kedutaan',
              'Sosial-Humaniora A: Jepang, Inggris, Matematika A. Sains: Jepang, Inggris, Matematika B, plus Fisika/Kimia/Biologi '
              'sesuai jalur. Kalkulator tidak boleh dipakai.',
              'Seleksi pertama Mei-Agustus', MEXT_UG_GUIDE, after=True),
        stage('wawancara', 'Wawancara seleksi pertama di Kedutaan', None, 'Seleksi pertama Mei-Agustus', MEXT_UG_GUIDE, after=True),
        stage('lainnya', 'Seleksi kedua oleh MEXT',
              'Yang lolos direkomendasikan ke MEXT. Ingin langsung masuk kampus (direct placement)? Isi Placement Preference Form.',
              None, MEXT_UG_GUIDE, after=True),
        stage('kirim', 'Pengumuman hasil akhir lewat Kedutaan', 'Tahun pertama kursus persiapan, kuliah S1 mulai April.', 'Setelah Februari 2027',
              MEXT_UG_GUIDE),
    ],
    'documents': [
        doc('Formulir aplikasi (FY2027) dengan pasfoto 4,5 x 3,5 cm', None, 'Use the FY2027 Application Form.', MEXT_UG_GUIDE),
        doc('Transkrip nilai semua tahun sekolah', None, 'Academic transcript(s) for all', MEXT_UG_GUIDE),
        doc('Ijazah atau surat keterangan akan lulus', None, 'Certificate(s) of graduation of', MEXT_UG_GUIDE),
        doc('Surat rekomendasi wali kelas atau kepala sekolah', 'Format bebas; contoh tersedia di situs.', 'Recommendation letter from either a', MEXT_UG_GUIDE),
        doc('Surat keterangan sehat (formulir FY2027)', None, 'Use the FY2027certificate form.', MEXT_UG_GUIDE),
        doc('Sertifikat bahasa Jepang/Inggris', 'Bila punya; terbit paling lama 2 tahun sebelum mendaftar.', 'Certificate of language proficiency', MEXT_UG_GUIDE,
            required=False),
    ],
    'files': [{'label': 'Application Guidelines MEXT Undergraduate 2027', 'url': MEXT_UG_GUIDE}],
    'sources': [
        {'label': 'Study in Japan: MEXT 2027 Embassy Recommendation (Undergraduate)', 'url': MEXT_UG, 'note': 'Rekrutmen April-Mei, seleksi pertama Mei-Agustus.'},
        {'label': 'Application Guidelines Undergraduate 2027', 'url': MEXT_UG_GUIDE, 'note': 'Usia, latar pendidikan, tunjangan, seleksi, dokumen.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi studyinjapan.go.jp (pedoman 2027). Lahir pada/setelah 2 Apr 2002 = usia maks 24; 12 tahun sekolah sampai Maret '
        '2027. Tanggal tutup Kedutaan Indonesia tidak tertulis di sumber, jadi hanya bulan buka (April). Bidang seni/musik tidak '
        'bisa. QC 5 fakta (¥117.000; kuliah dibebaskan; ujian tulis per bidang; rekomendasi guru; hasil setelah Feb 2027) cocok.'
    ),
}

# ---------------------------------------------------------------- Gates Cambridge

GATES_SCH = 'https://www.gatescambridge.org/programme/the-scholarship/'
GATES_ELIG = 'https://www.gatescambridge.org/apply/eligibility/'
GATES_TIME = 'https://www.gatescambridge.org/apply/timeline/'
GATES_HOW = 'https://www.gatescambridge.org/apply/how-to-apply/'


def gates(level):
    phd = level == 'S3'
    stages = [
        stage('berkas', 'Daftar kuliah dan dana di Graduate Application Portal Cambridge',
              'Satu formulir untuk masuk kuliah, college, dan dana. Isi bagian Gates Cambridge di seksi funding. Tenggat ikut '
              'Course Funding Deadline program di Course Directory.',
              'Dibuka 11 Sep 2026; tenggat 8 Des 2026 atau 6 Jan 2027 (tergantung program)', GATES_TIME, after=False),
        stage('esai', 'Jawab 4 pertanyaan Gates Cambridge',
              'Prestasi akademik (±200 kata), alasan memilih program (±200 kata), komitmen memperbaiki hidup orang lain (±300 kata), '
              'dan kapasitas kepemimpinan (±300 kata).', None, GATES_HOW, after=False),
    ]
    if phd:
        stages.append(stage('berkas', 'Unggah research proposal (program PhD tertentu)',
                            'Wajib untuk PhD yang tidak meminta proposal di pendaftaran kampus, mis. Chemistry, Physics, Medicine.',
                            None, GATES_HOW, after=False))
    stages += [
        stage('berkas', 'Minta 2 referensi akademik + 1 referensi Gates',
              'Perekomendasi Gates menilai kecocokanmu dengan 4 kriteria beasiswa.', None, GATES_HOW, after=False),
        stage('lainnya', 'Peringkat dari departemen kampus', None, 'Desember-Februari', GATES_TIME, after=True),
        stage('lainnya', 'Penilaian dan seleksi oleh panel Gates Cambridge', 'Hasil seleksi tahap departemen diberitahu paling lambat 8 Maret 2027.', '22-23 Maret 2027', GATES_TIME, after=True),
        stage('kirim', 'Pengumuman: tawaran beasiswa', 'Terima dalam 72 jam setelah tawaran.', 'Paling lambat awal April 2027', GATES_TIME),
    ]
    return {
        'slug': 'gates-cambridge-' + ('doktor' if phd else 'master'),
        'names': ['Gates Cambridge Scholarship', 'Gates Cambridge Scholarships', 'Beasiswa Gates Cambridge', 'Gates Cambridge',
                  'Gates Cambridge Trust'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Gates Cambridge Scholarship', 'location': 'Inggris', 'link': GATES_SCH},
        'distinct': ['Gates Millennium', 'Gates Foundation Grant'],
        'fields': {
            'institution': 'Gates Cambridge Trust, University of Cambridge',
            'link': GATES_SCH,
            'requires_essay': True,
            'requires_interview': False,
            'requires_language_test': False,
            'funding_type': 'penuh',
            'funding_summary': 'Biaya kuliah, tunjangan hidup £23.152/tahun, tiket pesawat, visa dan IHS di Cambridge.',
            'key_benefits': [
                'Biaya kuliah (University Composition Fee) penuh',
                'Tunjangan hidup £23.152 per 12 bulan (tarif 2026-27)',
                'Tiket pesawat awal dan akhir studi, visa, dan Immigration Health Surcharge',
            ],
            'requirement_tags': ['esai', 'rekomendasi'] + (['proposal'] if phd else []),
            'usual_open_month': 9,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': 'PhD sampai 4 tahun' if phd else 'master satu tahun (pro rata)',
            'year': 2026,
            'items': [
                item('Biaya kuliah (University Composition Fee)', None, None, 'GBP', None, GATES_SCH),
                item('Tunjangan hidup', 23152, 'tahun', 'GBP', 'Untuk 12 bulan, tarif 2026-27; pro rata bila program lebih pendek.', GATES_SCH),
                item('Tiket pesawat ekonomi awal dan akhir studi', None, 'sekali', 'GBP', None, GATES_SCH),
                item('Biaya visa dan Immigration Health Surcharge', None, 'sekali', 'GBP', None, GATES_SCH),
            ],
        },
        'stages': stages,
        'documents': [
            doc('Jawaban 4 pertanyaan seleksi Gates', None, 'In the funding application form, we ask four questions', GATES_HOW),
            doc('Referensi Gates Cambridge', 'Selain 2 referensi akademik untuk pendaftaran kampus.',
                'Gates Cambridge applicants must arrange for someone to submit a reference', GATES_HOW),
        ] + ([doc('Research proposal Gates', 'Hanya untuk program PhD tertentu.', 'Gates Cambridge requires PhD applicants to submit a research proposal', GATES_HOW)]
             if phd else []),
        'files': [],
        'sources': [
            {'label': 'Gates Cambridge: The Scholarship', 'url': GATES_SCH, 'note': 'Sekitar 70 beasiswa per tahun, komponen dana.'},
            {'label': 'Gates Cambridge: Eligibility', 'url': GATES_ELIG, 'note': 'Warga negara di luar Inggris; PhD, MLitt, atau master 1 tahun.'},
            {'label': 'Gates Cambridge: Timeline 2027/8', 'url': GATES_TIME, 'note': 'Putaran internasional.'},
            {'label': 'Gates Cambridge: How to apply', 'url': GATES_HOW, 'note': '4 pertanyaan, proposal, referensi.'},
        ],
        'dates': {'opening_date': '2026-09-11', 'closing_date': '2027-01-06'},
        'qc': (
            'Sumber resmi gatescambridge.org (siklus 2027/8, putaran internasional). Tenggat ikut program: 8 Des 2026 atau 6 Jan 2027, '
            'tanggal tutup diisi yang paling akhir. Program sarjana, MASt, dan part-time selain PhD tidak bisa. Tidak ada syarat IPK '
            'angka. QC 5 fakta (buka 11 Sep 2026; £23.152; 4 pertanyaan; panel 22-23 Mar 2027; hasil diberitahu 8 Mar 2027) cocok.'
        ),
    }


# ---------------------------------------------------------------- Schwarzman

SCHW_ADM = 'https://www.schwarzmanscholars.org/admissions/'
SCHW_APP = 'https://www.schwarzmanscholars.org/admissions/application-instructions/'
SCHW_PROG = 'https://www.schwarzmanscholars.org/program-experience/'

SCHWARZMAN = {
    'slug': 'schwarzman',
    'names': ['Schwarzman Scholars', 'Schwarzman Scholarship', 'Beasiswa Schwarzman', 'Beasiswa Schwarzman Scholars',
              'Schwarzman Scholars Tsinghua'],
    'levels': ['S2'],
    'only_levels': True,
    'confidence': 'tinggi',
    'create': {'name': 'Schwarzman Scholars', 'location': 'Tiongkok', 'link': SCHW_ADM},
    'fields': {
        'institution': 'Schwarzman Scholars, Tsinghua University',
        'link': SCHW_ADM,
        'maximum_age': 28,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'Master satu tahun di Tsinghua didanai penuh: kuliah, asrama, makan, perjalanan, asuransi.',
        'key_benefits': [
            'Kuliah, asrama, dan makan ditanggung',
            'Tiket ke dan dari Beijing, study tour, dan asuransi kesehatan',
            'Uang saku pribadi',
        ],
        'requirement_tags': ['esai', 'rekomendasi', 'wawancara', 'toefl_ibt', 'ielts', 'duolingo'],
        'language_minimums': {'toefl_ibt': 100, 'ielts': 7.0, 'duolingo': 130},
        'usual_open_month': 4,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'master satu tahun di Tsinghua University',
        'year': 2028,
        'items': [
            item('Biaya kuliah, asrama, dan makan', None, None, 'USD', None, SCHW_PROG),
            item('Perjalanan ke/dari Beijing dan study tour', None, None, 'USD', None, SCHW_PROG),
            item('Asuransi kesehatan dan uang saku pribadi', None, None, 'USD', None, SCHW_PROG),
        ],
    },
    'stages': [
        stage('berkas', 'Isi aplikasi online (bahasa Inggris)',
              'Unggah transkrip semua jenjang (terjemahan bila bukan bahasa Inggris), pengalaman, dan video perkenalan 1 menit (dianjurkan). '
              'Syarat: punya gelar S1 sebelum 1 Agustus 2028 dan berusia 18-28 per 1 Agustus 2028.',
              'Kelas 2028-2029: April-September 2027', SCHW_APP, after=False),
        stage('esai', 'Tulis Leadership Essay dan Statement of Purpose',
              'Leadership Essay 750 kata dan Statement of Purpose 500 kata, plus 2 jawaban singkat. Semua harus tulisanmu sendiri.',
              None, SCHW_APP, after=False),
        stage('tes', 'Siapkan skor bahasa Inggris',
              'Minimal TOEFL iBT 100, IELTS 7, atau Duolingo 130. Dibebaskan bila pernah kuliah minimal 2 tahun berbahasa Inggris.',
              None, SCHW_APP, after=False),
        stage('berkas', 'Daftarkan 3 perekomendasi', 'Aplikasi boleh dikirim sebelum semua surat masuk; pantau statusnya.', None, SCHW_APP, after=False),
        stage('wawancara', 'Wawancara panel internasional',
              'Wawancara tatap muka akhir Oktober (London) dan awal November (New York).', 'Seleksi Oktober-November 2027', SCHW_ADM, after=True),
        stage('kirim', 'Pengumuman hasil seleksi', 'Program dimulai Agustus 2028.', None, SCHW_APP),
    ],
    'documents': [
        doc('Transkrip semua jenjang kuliah', 'Terjemahan resmi bila bukan bahasa Inggris.',
            'You are required to upload a transcript for each undergraduate and graduate degree you attended', SCHW_APP),
        doc('Leadership Essay (750 kata) dan Statement of Purpose (500 kata)', None,
            'The two required essays are a Leadership Essay (750 words) and a Statement of Purpose (500 words)', SCHW_APP),
        doc('3 surat rekomendasi', None, 'Register three recommenders', SCHW_APP),
        doc('Skor TOEFL iBT/IELTS/Duolingo', 'Kecuali pernah kuliah 2 tahun berbahasa Inggris.', 'IELTS: 7', SCHW_APP),
        doc('Video perkenalan 1 menit', 'Sangat dianjurkan, tidak wajib.', 'Provide a link to your one-minute video introduction', SCHW_APP, required=False),
    ],
    'files': [],
    'sources': [
        {'label': 'Schwarzman Scholars: Admissions', 'url': SCHW_ADM, 'note': 'Usia 18-28, gelar S1, wawancara Okt-Nov.'},
        {'label': 'Schwarzman Scholars: Application Instructions', 'url': SCHW_APP, 'note': 'Jendela April-September 2027, esai, bahasa, rekomendasi.'},
        {'label': 'Schwarzman Scholars: Program Experience', 'url': SCHW_PROG, 'note': 'Komponen beasiswa.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi schwarzmanscholars.org. Kelas 2027-2028 sudah tutup; kelas 2028-2029 jalur global April-September 2027 (tanggal '
        'tidak ditulis, jadi hanya bulan buka). Usia maks 28 dihitung per 1 Agt 2028. Skor bahasa dibebaskan bila kuliah 2 tahun '
        'berbahasa Inggris. Nominal tidak tertulis. QC 5 fakta (usia 18-28; esai 750/500 kata; 3 rekomendasi; TOEFL 100/IELTS 7; '
        'wawancara Okt-Nov) cocok.'
    ),
}

# ---------------------------------------------------------------- ADB-Japan Scholarship Program

ADB = 'https://www.adb.org/work-with-us/careers/japan-scholarship-program'

ADB_JSP = {
    'slug': 'adb-jsp',
    'names': ['ADB-Japan Scholarship Program', 'ADB Japan Scholarship Program', 'ADB-JSP', 'ADB JSP', 'Beasiswa ADB-Japan',
              'Beasiswa ADB', 'Asian Development Bank Japan Scholarship', 'Beasiswa ADB Japan Scholarship Program'],
    'levels': ['S2'],
    'only_levels': True,
    'confidence': 'tinggi',
    'create': {'name': 'ADB-Japan Scholarship Program (ADB-JSP)', 'location': 'Asia-Pasifik (17 kampus di Jepang)', 'link': ADB},
    'distinct': ['JJ/WBGSP', 'World Bank', 'JDS'],
    'fields': {
        'institution': 'Asian Development Bank, didanai Pemerintah Jepang',
        'link': ADB,
        'maximum_age': 35,
        'requires_essay': False,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Kuliah, tunjangan bulanan termasuk tempat tinggal, buku, asuransi, dan perjalanan.',
        'key_benefits': [
            'Biaya kuliah penuh dan tunjangan bulanan (termasuk tempat tinggal)',
            'Buku, asuransi kesehatan, dan biaya perjalanan',
            '27 kampus mitra di Asia-Pasifik, 17 di Jepang',
        ],
        'requirement_tags': [],
        'study_fields': ['ekonomi_bisnis', 'sosial_hukum', 'sains', 'teknologi', 'teknik', 'kesehatan', 'pertanian'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'master di kampus mitra ADB-JSP',
        'year': 2026,
        'items': [
            item('Biaya kuliah penuh', None, None, 'USD', None, ADB),
            item('Tunjangan bulanan (termasuk tempat tinggal)', None, 'bulan', 'USD', None, ADB),
            item('Buku, asuransi kesehatan, dan perjalanan', None, None, 'USD', 'Hibah tesis bisa tersedia untuk riset.', ADB),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar dan diterima di program master kampus mitra',
              'Minta informasi dan formulir dari kampus mitra pilihanmu. Syarat: S1 dengan nilai sangat baik, minimal 2 tahun kerja penuh '
              'waktu setelah lulus, usia maks 35, tinggal dan bekerja di Indonesia, belum kuliah S2.',
              'Jadwal ikut tiap kampus mitra', ADB, after=False),
        stage('berkas', 'Kirim berkas ADB-JSP lewat kampus mitra',
              'Kirim dokumen ke kampus mitra, termasuk ADB-Japan Scholarship Program information sheet.', None, ADB, after=False),
        stage('lainnya', 'Penilaian dan shortlist oleh kampus mitra, seleksi akhir ADB', None, None, ADB, after=True),
        stage('kirim', 'Pengumuman hasil dari kampus mitra', 'Wajib kembali dan bekerja di Indonesia minimal 2 tahun setelah lulus.', None, ADB),
    ],
    'documents': [
        doc('ADB-JSP information sheet', 'Formulir PDF di situs ADB.', 'which include the ADB-Japan Scholarship Program information sheet', ADB),
        doc('Surat penerimaan program master kampus mitra', None, 'Have gained admission to an approved master’s course at a Designated Institution.', ADB),
        doc('Ijazah S1', 'Dengan catatan akademik sangat baik.', 'Hold a bachelor\'s degree or its equivalent with superior academic record.', ADB),
        doc('Bukti 2 tahun pengalaman kerja penuh waktu', 'Setelah lulus S1.', 'Have at least two (2) years of full-time professional working experience', ADB),
    ],
    'files': [{'label': 'ADB-JSP Application Form (information sheet)', 'url': 'https://www.adb.org/sites/default/files/page/41935/insheet.pdf'}],
    'sources': [{'label': 'ADB: ADB-Japan Scholarship Program', 'url': ADB, 'note': 'Indonesia termasuk negara layak; syarat, manfaat, prosedur.'}],
    'dates': None,
    'qc': (
        'Sumber resmi adb.org. Indonesia tercantum di daftar negara. Usia maks 35 saat mendaftar; 2 tahun kerja penuh waktu setelah S1; '
        'tidak boleh tinggal/bekerja di luar negeri atau sedang S2. Jadwal dan syarat bahasa ikut kampus mitra, jadi tidak ada tanggal. '
        'QC 5 fakta (usia 35; kerja 2 tahun; kuliah penuh + tunjangan; daftar lewat kampus mitra; wajib pulang 2 tahun) cocok.'
    ),
}

# ---------------------------------------------------------------- VLIR-UOS ICP Connect

VLIR = 'https://www.vliruos.be/en/scholarships'
VLIR_LIST = 'https://www.vliruos.be/country-list-icp-scholarships'

VLIR_ICP = {
    'slug': 'vliruos-icp-connect',
    'names': ['VLIR-UOS ICP Connect Scholarship', 'VLIRUOS ICP Connect Scholarship', 'ICP Connect Scholarship', 'VLIR-UOS Scholarship',
              'VLIRUOS Scholarship', 'Beasiswa VLIR-UOS', 'Beasiswa VLIRUOS', 'Beasiswa ICP Connect', 'VLIR-UOS ICP Scholarship'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'create': {'name': 'VLIRUOS ICP Connect Scholarship', 'location': 'Belgia (Flanders)', 'link': VLIR},
    'distinct': ['Training', 'ITP', 'Short', 'PhD', 'Doctoral'],
    'fields': {
        'institution': 'VLIRUOS, Belgia',
        'link': VLIR,
        'maximum_age': 45,
        'requires_essay': True,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Kuliah, perjalanan, asuransi, dan biaya hidup (makan dan tempat tinggal) selama program.',
        'key_benefits': [
            'Biaya kuliah, perjalanan, asuransi, dan biaya hidup',
            'Untuk seluruh durasi program (12/24/36 bulan)',
            'Program berbahasa Inggris di kampus Flanders',
        ],
        'requirement_tags': ['esai'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'seluruh durasi program (12/24/36 bulan)',
        'year': 2027,
        'items': [
            item('Biaya kuliah, perjalanan, dan asuransi', None, None, 'EUR', None, VLIR),
            item('Biaya hidup (makan dan tempat tinggal)', None, None, 'EUR', None, VLIR),
        ],
    },
    'stages': [
        stage('berkas', 'Pilih satu program ICP dan daftar lewat situs kampusnya',
              'Daftar program dan beasiswa sekaligus lewat situs kampus penyelenggara; tandai bahwa kamu melamar beasiswa. '
              'Hanya boleh 1 program ICP per tahun. Usia: master awal maks 35, advanced master maks 45 (per 1 Januari tahun masuk).',
              'Tenggat beda tiap program; panggilan 2027-2028 sedang buka', VLIR, after=False),
        stage('esai', 'Tunjukkan motivasimu sebagai agent of change',
              'Motivasi dan rencana karier yang relevan dengan pembangunan berkelanjutan dinilai, bukan hanya nilai akademik.',
              None, VLIR, after=False),
        stage('lainnya', 'Seleksi oleh penyelenggara program', None, None, VLIR, after=True),
        stage('kirim', 'Pengumuman: VLIRUOS menghubungi penerima lewat email', None, 'Paling lambat pertengahan Mei', VLIR),
    ],
    'documents': [],
    'files': [],
    'sources': [
        {'label': 'VLIRUOS: Study Scholarships (ICP Connect)', 'url': VLIR, 'note': 'Kriteria, cakupan dana, cara daftar, panggilan 2027-2028 buka.'},
        {'label': 'VLIRUOS: daftar 25 negara layak', 'url': VLIR_LIST, 'note': 'Indonesia termasuk (Asia Tenggara).'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi vliruos.be. Indonesia ada di daftar 25 negara. Usia maks diisi 45 (advanced master); master awal maks 35, ditulis '
        'di langkah. Ada juga 2 program bachelor profesional (min 19 tahun), tidak dimasukkan ke entri ini. Belum pernah menerima '
        'beasiswa pemerintah Belgia. Berkas ikut tiap program. QC 5 fakta (25 negara; usia 35/45; 1 program per tahun; dana mencakup '
        'kuliah/perjalanan/asuransi/hidup; kabar paling lambat pertengahan Mei) cocok.'
    ),
}

# ---------------------------------------------------------------- HKPFS

HKPFS = 'https://cerg1.ugc.edu.hk/hkpfs/index.html'
HKPFS_LEAFLET = 'https://cerg1.ugc.edu.hk/hkpfs/Leaflet_HKPFS.pdf'

HKPFS_ENTRY = {
    'slug': 'hkpfs',
    'names': ['Hong Kong PhD Fellowship Scheme', 'Hong Kong PhD Fellowship Scheme (HKPFS)', 'HKPFS', 'Beasiswa HKPFS',
              'Beasiswa Hong Kong PhD Fellowship', 'Hong Kong PhD Fellowship'],
    'levels': ['S3'],
    'only_levels': True,
    'confidence': 'tinggi',
    'create': {'name': 'Hong Kong PhD Fellowship Scheme (HKPFS)', 'location': 'Hong Kong', 'link': HKPFS},
    'fields': {
        'institution': 'Research Grants Council (RGC) Hong Kong',
        'link': HKPFS,
        'requires_essay': False,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'tunjangan',
        'funding_summary': 'Tunjangan HK$344.400 per tahun + HK$14.400 per tahun untuk konferensi, sampai 3 tahun.',
        'key_benefits': [
            'Tunjangan HK$344.400 per tahun (2026/27)',
            'HK$14.400 per tahun untuk konferensi dan perjalanan riset',
            'PhD di 8 kampus Hong Kong, sampai 3 tahun',
        ],
        'requirement_tags': [],
        'usual_open_month': 9,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'per tahun, sampai 3 tahun',
        'year': 2026,
        'items': [
            item('Tunjangan tahunan', 344400, 'tahun', 'HKD', 'Tarif 2026/27, sekitar US$44.150.', HKPFS),
            item('Tunjangan konferensi dan perjalanan riset', 14400, 'tahun', 'HKD', None, HKPFS),
        ],
    },
    'stages': [
        stage('berkas', 'Ajukan aplikasi awal HKPFS di sistem online RGC',
              'Dapatkan HKPFS Reference Number. Daftar sebagai mahasiswa PhD penuh waktu baru di salah satu dari 8 kampus: CityU, HKBU, Lingnan, CUHK, EdUHK, PolyU, '
              'HKUST, atau HKU. Ikuti juga pendaftaran PhD di kampus pilihanmu.',
              '2027/28: 1 September-1 Desember 2026, 12.00 waktu Hong Kong', HKPFS_LEAFLET, after=False),
        stage('berkas', 'Kirim aplikasi lengkap ke kampus dengan HKPFS Reference Number',
              'Setelah aplikasi awal, kirim aplikasi PhD lengkap ke kampus pilihan dengan nomor referensi HKPFS. Tenggat kampus bisa '
              'langsung setelah tenggat aplikasi awal, jadi cek tiap kampus.', 'Ikut tenggat tiap kampus', HKPFS_LEAFLET, after=False),
        stage('lainnya', 'Shortlist oleh kampus dan penilaian panel RGC',
              'Dinilai: prestasi akademik, kemampuan riset, komunikasi, dan kepemimpinan.', None, HKPFS, after=True),
        stage('kirim', 'Pengumuman penerima fellowship', 'Kuliah PhD biasanya mulai September.', None, HKPFS),
    ],
    'documents': [],
    'files': [{'label': 'Leaflet HKPFS 2027/28', 'url': HKPFS_LEAFLET}],
    'sources': [
        {'label': 'RGC: Hong Kong PhD Fellowship Scheme', 'url': HKPFS, 'note': 'Kelayakan, 8 kampus, besaran fellowship 2026/27, kriteria.'},
        {'label': 'Leaflet HKPFS 2027/28', 'url': HKPFS_LEAFLET, 'note': 'Aplikasi awal 1 Sep-1 Des 2026.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi cerg1.ugc.edu.hk. Siklus 2027/28 tutup 1 Des 2026 (12.00 HKT), jadi hanya bulan buka September. Terbuka untuk '
        'semua kewarganegaraan. Biaya kuliah tidak disebut di halaman yang dibaca, jadi jenis dana = tunjangan. Berkas detail ikut '
        'kampus. QC 5 fakta (HK$344.400; HK$14.400; 8 kampus; 1 Sep-1 Des 2026; sampai 3 tahun) cocok.'
    ),
}

# ---------------------------------------------------------------- IsDB MSP

ISDB = 'https://www.isdb.org/scholarships/scholarship-programs'
ISDB_MSP = 'https://www.isdb.org/sites/default/files/media/documents/2026-11/Booklet-%20MSP-PhD.pdf'

ISDB_MSP_ENTRY = {
    'slug': 'isdb-msp',
    'names': ['IsDB Merit Scholarship Program for High Technology', 'Merit Scholarship Program for High Technology (MSP)',
              'IsDB Merit Scholarship', 'IsDB MSP', 'Beasiswa IsDB', 'IsDB Scholarship', 'Islamic Development Bank Scholarship',
              'Beasiswa Islamic Development Bank', 'Beasiswa IsDB S3'],
    'levels': ['S3'],
    'only_levels': True,
    'confidence': 'sedang',
    'create': {'name': 'IsDB Merit Scholarship Program for High Technology (MSP)', 'location': 'Negara anggota IsDB', 'link': ISDB},
    'distinct': ['Muslim Communities', 'SPMC', 'Least Developed', 'LDMC', 'ICF', 'Undergraduate', 'Prize'],
    'fields': {
        'institution': 'Islamic Development Bank (IsDB)',
        'link': ISDB,
        'maximum_age': 35,
        'requires_essay': False,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'penuh',
        'funding_summary': 'Kuliah, tunjangan bulanan, asuransi, dana tesis dan konferensi, tiket pulang-pergi.',
        'key_benefits': [
            'Biaya kuliah dibayar langsung ke kampus',
            'Tunjangan bulanan sesuai biaya hidup negara studi',
            'Asuransi, dana penulisan tesis, konferensi, dan tiket pesawat',
        ],
        'requirement_tags': ['proposal'],
        'study_fields': ['sains', 'teknologi', 'teknik', 'kesehatan', 'pertanian'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'PhD sekitar 3 tahun',
        'year': 2027,
        'items': [
            item('Biaya kuliah', None, None, 'USD', 'Dibayar langsung ke kampus.', ISDB_MSP),
            item('Tunjangan bulanan (status lajang)', None, 'bulan', 'USD', 'Sesuai biaya hidup di negara studi.', ISDB_MSP),
            item('Asuransi, dana tesis, konferensi, tiket pp dan dana kedatangan', None, None, 'USD', None, ISDB_MSP),
        ],
    },
    'stages': [
        stage('berkas', 'Minta institusimu menominasikanmu',
              'MSP hanya untuk peneliti/dosen yang terikat institusi pendidikan atau riset di negaranya; institusi yang menominasikan. '
              'Syarat: usia maks 35, S2 sains/teknologi dengan nilai sangat baik, minimal 2 tahun pengalaman kerja/riset, dan publikasi.',
              None, ISDB_MSP, after=False),
        stage('berkas', 'Dapatkan admisi PhD dan proposal riset yang disahkan institusi',
              'Admisi atau undangan dari kampus wajib. Proposal riset di bidang yang disetujui harus disahkan institusi penominasi.',
              None, ISDB_MSP, after=False),
        stage('berkas', 'Daftar online di portal beasiswa IsDB', 'isdbscholarships.smartsimple.com', 'Panggilan 2027-2028 sudah dibuka', ISDB, after=False),
        stage('lainnya', 'Penilaian dan persetujuan kantor Gubernur IsDB', None, None, ISDB_MSP, after=True),
        stage('kirim', 'Pengumuman penerima dari IsDB', 'Jangan ambil keputusan soal pekerjaanmu sebelum ada pemberitahuan resmi.', None, ISDB_MSP),
    ],
    'documents': [
        doc('Surat admisi atau undangan dari kampus', None, 'Prior admission or invitation from a', ISDB_MSP),
        doc('Proposal riset disahkan institusi penominasi', None, 'proposal endorsed by the nominating', ISDB_MSP),
    ],
    'files': [{'label': 'Booklet MSP PhD (IsDB)', 'url': ISDB_MSP}],
    'sources': [
        {'label': 'IsDB: Scholarship Programs 2027-2028', 'url': ISDB, 'note': 'Pendaftaran 2027-2028 dibuka; portal SmartSimple.'},
        {'label': 'Booklet MSP PhD', 'url': ISDB_MSP, 'note': 'Kelayakan, institusi penominasi, manfaat; Indonesia negara anggota.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi isdb.org (booklet 2026). Indonesia tercantum sebagai negara anggota. Hanya lewat nominasi institusi (bukan '
        'pendaftar perorangan). Tenggat 2027-2028 tidak tertulis di halaman yang dibaca. Program postdoc (usia 40) tidak dimasukkan. '
        'QC 5 fakta (usia 35; S2 sains/teknologi; kerja/riset 2 tahun; nominasi institusi; kuliah + tunjangan) cocok.'
    ),
}


ENTRIES = [bib('S2'), bib('S3'), ADIK, MEXT_UNDERGRADUATE, gates('S2'), gates('S3'), SCHWARZMAN, ADB_JSP, VLIR_ICP, HKPFS_ENTRY, ISDB_MSP_ENTRY]


def check(entry):
    fields = entry['fields']
    assert len(fields.get('funding_summary') or '') <= 120, (entry['slug'], len(fields['funding_summary']))
    assert entry['stages'][-1]['kind'] == 'kirim', entry['slug']
    assert 'Pengumuman' in entry['stages'][-1]['title'], entry['slug']
    for f in entry['funding']['items']:
        assert f['unit'] in {None, 'bulan', 'semester', 'tahun', 'sekali', 'total'}, f
    assert len(entry['funding']['basis']) <= 80, entry['slug']
    for benefit in fields.get('key_benefits') or []:
        assert len(benefit) <= 120, benefit


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        check(entry)
    slugs = {entry['slug'] for entry in ENTRIES}
    assert len(slugs) == len(ENTRIES)
    data['scholarships'] = [e for e in data['scholarships'] if e['slug'] not in slugs] + ENTRIES
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch 3 ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
