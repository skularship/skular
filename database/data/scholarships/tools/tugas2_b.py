"""Tugas 2 batch B: baris lama staging yang belum punya data kurasi, disusun dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_b.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# ---------------------------------------------------------------- Van Deventer-Maas Indonesia (VDMI)

VDMI = 'https://vandeventermaas.or.id/ers/'
VDMI_MANUAL = 'https://vandeventermaas.or.id/wp-content/uploads/2026/01/2026-ORS-MANUAL-USER-.pdf'

vdmi = {
    'slug': 'van-deventer-maas',
    'names': ['Beasiswa Van Deventer Maas Indonesia Tribe (VDMI)', 'Beasiswa Van Deventer-Maas Indonesia',
              'Beasiswa Van Deventer Maas Indonesia', 'Beasiswa Van Deventer Maas', 'Beasiswa VDMI', 'Beasiswa VDMS',
              'Van Deventer-Maas Scholarship'],
    'levels': ['D3', 'D4', 'S1'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Yayasan Van Deventer-Maas Indonesia',
        'link': VDMI,
        'maximum_age': 27,
        'minimum_value': 3.0,
        'min_semester': 2,
        'max_semester': 6,
        'sktm_require': True,
        'requires_essay': True,
        'funding_type': 'tunjangan',
        'funding_summary': 'Rp800.000 per bulan dari semester 2 sampai masa studi standar, plus bonus TOEFL dan lulus tepat waktu.',
        'key_benefits': [
            'Rp800.000 per bulan langsung ke rekeningmu',
            'Bonus TOEFL sekali dan bonus lulus tepat waktu',
            'Boleh ikut Capacity Building (diseleksi)',
        ],
        'requirement_tags': ['esai', 'sktm'],
        'usual_open_month': 2,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'per bulan, S1/D4 semester 2-6, D3 semester 2-4',
        'year': 2026,
        'items': [
            item('Tunjangan bulanan', 800000, 'bulan', 'IDR', 'Dibayar langsung ke rekening penerima setiap bulan di tanggal yang sama.', VDMI),
            item('Bonus TOEFL dan lulus tepat waktu', None, 'sekali', 'IDR', 'Bonus TOEFL sekali (bila ada) dan bonus lulus (ujian) tepat waktu.', VDMI),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar online di Online Registration System',
              'Untuk mahasiswa S1/D4 semester 2-6 dan D3 semester 2-4, usia maksimal 27, IPK minimal 3,00, dari keluarga '
              'kurang mampu, aktif organisasi/sosial, dan tidak menerima beasiswa lain. Kampusmu harus kampus mitra YVDMI '
              '(cek kode kampus di halaman pendaftaran). Unduh formulir checklist berkas saat mengisi.',
              '2026: 10 Februari - 10 Maret', VDMI, after=False),
        stage('esai', 'Tulis esai tentang dirimu',
              'Minimal 1,5 halaman A4, Palatino Linotype 11, spasi 1: dirimu (keluarga, studi, kegiatan sosial), apa yang '
              'kamu tahu tentang Van Deventer-Maas Indonesia, kenapa VDMS harus memilihmu, manfaatnya bagimu, dan apa yang '
              'akan kamu lakukan untuk masyarakat.', None, VDMI, after=False),
        stage('berkas', 'Serahkan berkas lengkap ke PIC kampusmu',
              'Bila diundang ke tahap kedua, serahkan semua berkas ke Person in Charge di kampusmu. Kampus mengirimkannya '
              'ke kantor Yayasan di Yogyakarta untuk diseleksi.', None, VDMI),
        stage('kirim', 'Pengumuman dan tanda tangan perjanjian',
              'Bila disetujui, kamu menandatangani perjanjian dengan kampus atas nama Yayasan van Deventer-Maas Indonesia.',
              None, VDMI),
    ],
    'documents': [
        doc('SKTM atau surat rekomendasi kondisi ekonomi', 'SKTM dari kelurahan, atau surat rekomendasi kondisi ekonomi keluarga dari kampus (Rektor/Dekan/Kaprodi).',
            'Surat Keterangan Tidak Mampu (SKTM) from Kelurahan or Recommendation letter', VDMI),
        doc('Transkrip / IPK terakhir', 'IPK minimal 3,00.', 'The latest academic transcript / IPK (≥ 3.00)', VDMI),
        doc('Slip/surat penghasilan orang tua (2 bulan terakhir)', 'Untuk orang tua pegawai instansi/swasta.',
            "Parents’/guardian official income statement (for Institution/Private officers) at least the last 2 months.", VDMI),
        doc('Surat pernyataan pekerjaan & penghasilan (wiraswasta)', 'Bermeterai 10.000 dan dilegalisir kelurahan.',
            "Parents’/guardian statement of work & income (for Entrepreneur) signed and sealed with meterai 10.000", VDMI),
        doc('Fotokopi KTM dan KTP', None, 'Copies of ID (KTM and KTP).', VDMI),
        doc('Fotokopi Kartu Keluarga', None, 'Copy of Family Card (KK)', VDMI),
        doc('Rekening listrik 2 bulan terakhir', 'Atau surat keterangan rekening listrik yang dilegalisir kelurahan.',
            'Electricity bill (at least the last 2 months bill)', VDMI),
        doc('Esai tentang dirimu', 'Minimal 1,5 halaman A4, Palatino Linotype 11, spasi 1.', 'An essay about yourself', VDMI),
        doc('Fotokopi buku tabungan', 'Hanya untuk yang terpilih.', 'Copy of Bank Account (the front page of your own bank book) - Only for Selected students', VDMI, required=False),
    ],
    'files': [{'title': 'Manual Online Registration System 2026 (PDF)', 'url': VDMI_MANUAL, 'kind': 'panduan'}],
    'sources': [{'label': 'Van Deventer-Maas Indonesia: Online Registration System', 'url': VDMI,
                 'note': 'Jadwal 2026, syarat, besaran, dan daftar berkas.'}],
    'qc': 'Dicek dari halaman ORS resmi: pendaftaran 10 Feb-10 Mar 2026, Rp800.000/bulan, usia maks 27, IPK >= 3,00, '
          'S1/D4 semester 2-6 dan D3 semester 2-4, hanya kampus mitra.',
}

# ---------------------------------------------------------------- Beasiswa Unggulan Magister / Doktor

BU = 'https://beasiswaunggulan.kemendikdasmen.go.id/'
BU_PEDOMAN = 'https://beasiswaunggulan.kemendikdasmen.go.id/wp-content/uploads/2026/08/PEDOMAN-BU-MAPRES-DISABILITAS_FINAL.pdf'
BU_REKOM = 'https://beasiswaunggulan.kemendikdasmen.go.id/wp-content/uploads/2026/08/Format-Surat-Rekomendasi-Akademisi.pdf'
BU_PERNYATAAN = 'https://beasiswaunggulan.kemendikdasmen.go.id/wp-content/uploads/2026/08/Format-Dokumen-Surat-Pernyataan-Pendaftar-Beasiswa-Unggulan.pdf'
BU_AKTIF = 'https://beasiswaunggulan.kemendikdasmen.go.id/wp-content/uploads/2026/08/Format-Surat-Keterangan-Aktif-Kuliah.pdf'


def bu(level):
    master = level == 'S2'
    label = 'Magister' if master else 'Doktor'
    plan_doc = (doc('Rencana studi', 'Alasan memilih prodi, topik tesis, dan rencana studi dari awal sampai selesai.',
                    'rencana studi bagi program magister', BU_PEDOMAN) if master else
                doc('Proposal penelitian disertasi', 'Minimal memuat judul, latar belakang, rumusan masalah, pertanyaan penelitian, metode, manfaat, simpulan dan saran, dan daftar pustaka.',
                    'proposal penelitian disertasi bagi program doktor', BU_PEDOMAN))
    return {
        'slug': 'beasiswa-unggulan-' + ('magister' if master else 'doktor'),
        'names': ['Beasiswa Unggulan', 'Beasiswa Unggulan Kemendikdasmen', 'Beasiswa Unggulan Masyarakat Berprestasi',
                  'BU Kemendikdasmen', f'Beasiswa Unggulan {label}', f'Beasiswa Unggulan {level}'],
        'levels': [level],
        'confidence': 'tinggi',
        'distinct': ['Pegawai', 'Disabilitas', 'BSI', 'YHC', 'Hasnur', 'GIBS', 'Bank'],
        'fields': {
            'institution': 'Kemendikdasmen (Puslapdik)',
            'link': BU,
            'maximum_age': 32 if master else 46,
            'minimum_value': 3.0,
            'requires_essay': True,
            'requires_interview': True,
            'funding_type': 'penuh',
            'funding_summary': f'Biaya pendidikan, biaya hidup, dan biaya buku, maksimal {"4" if master else "6"} semester. Besaran diatur di perjanjian.',
            'key_benefits': [
                'Biaya pendidikan, biaya hidup, dan biaya buku',
                f'Jangka waktu maksimal {"4" if master else "6"} semester',
                'Kampus dalam negeri terakreditasi minimal B/Baik Sekali',
            ],
            'requirement_tags': ['esai', 'wawancara', 'rekomendasi', 'loa_unconditional'] + ([] if master else ['proposal']),
            'usual_open_month': 8,
            'scope': 'dalam_negeri',
        },
        'funding': {
            'basis': f'{label}, maksimal {"4" if master else "6"} semester',
            'year': 2026,
            'items': [
                item('Biaya pendidikan', None, None, 'IDR', 'Disalurkan ke kampus. Besaran ditetapkan dalam perjanjian kerja sama beasiswa.', BU_PEDOMAN),
                item('Biaya hidup', None, None, 'IDR', 'Besaran ditetapkan dalam perjanjian kerja sama beasiswa.', BU_PEDOMAN),
                item('Biaya buku', None, None, 'IDR', None, BU_PEDOMAN),
            ],
        },
        'stages': [
            stage('berkas', 'Daftar dan unggah berkas di laman Beasiswa Unggulan',
                  'Jalur Masyarakat Berprestasi. Usia belum ' + ('32 tahun (33 bila sudah kuliah)' if master else '46 tahun (47 bila sudah kuliah)')
                  + ' per 31 Desember, IPK ' + ('S1' if master else 'S2') + ' minimal 3,00, punya LoA unconditional atau surat aktif kuliah, '
                  'sertifikat UKBI minimal Unggul, dan pengalaman organisasi. Tidak untuk guru, dosen, atau pelaku budaya.',
                  '2026: 20-24 Agustus', BU, after=False),
            stage('esai', 'Tulis esai "Pengembangan SDM Menuju Indonesia Emas 2045"',
                  'Esai bahasa Indonesia 1.500-2.000 kata, ditulis di kolom esai sistem. ' + (
                      'Unggah juga rencana studi.' if master else 'Unggah juga proposal penelitian disertasi.'),
                  '2026: 20-24 Agustus', BU_PEDOMAN, after=False),
            stage('lainnya', 'Seleksi administrasi', None, 'Jadwal diumumkan di laman Beasiswa Unggulan', BU, after=False),
            stage('wawancara', 'Seleksi wawancara', None, 'Jadwal diumumkan di laman Beasiswa Unggulan', BU),
            stage('kirim', 'Pengumuman, pembekalan, dan tanda tangan kontrak', None, 'Jadwal diumumkan di laman Beasiswa Unggulan', BU),
        ],
        'documents': [
            doc('KTP atau Kartu Keluarga', None, 'Kartu Tanda Penduduk (KTP) atau Kartu Keluarga', BU_PEDOMAN),
            doc('NPWP', 'Bila punya.', 'Nomor Pokok Wajib Pajak (NPWP) bagi yang memiliki', BU_PEDOMAN, required=False),
            doc('LoA unconditional atau surat aktif kuliah', 'LoA untuk mahasiswa baru; surat keterangan aktif kuliah + KTM + KHS/KRS genap 2025/2026 untuk yang sudah kuliah.',
                'surat penerimaan/keterangan lulus/LoA unconditional dari perguruan tinggi (khusus mahasiswa baru)', BU_PEDOMAN),
            doc('Bukti pembayaran UKT/SPP', 'Nilai UKT/SPP harus terbaca jelas.', 'pembayaran UKT/SPP', BU_PEDOMAN),
            doc('Ijazah dan transkrip terakhir', f'IPK {"S1" if master else "S2"} minimal 3,00.', 'ijazah dan transkrip nilai terakhir (untuk S2 dan S3)', BU_PEDOMAN),
            doc('Sertifikat UKBI', 'Paket 1, predikat minimal Unggul (skor 578-640), dari Badan Bahasa.', 'sertifikat UKBI', BU_PEDOMAN),
            doc('Esai', '1.500-2.000 kata, bahasa Indonesia.', 'esai bagi program DIV/S1/S2/S3', BU_PEDOMAN),
            plan_doc,
            doc('Surat rekomendasi', 'Dari kampus asal, sesuai format Surat Rekomendasi Akademisi.', 'surat rekomendasi dari sekolah asal atau', BU_PEDOMAN),
            doc('Surat pernyataan pendaftar', 'Sesuai format dari laman Unduh.', 'surat pernyataan pendaftar sesuasi format', BU_PEDOMAN),
            doc('Bukti prestasi akademik/nonakademik', 'Bila ada; diutamakan tingkat nasional/internasional sejak 1 Agustus 2023.',
                'dokumen yang membuktikan prestasi akademik/', BU_PEDOMAN, required=False),
        ],
        'files': [
            {'title': 'Pedoman BU Masyarakat Berprestasi dan Penyandang Disabilitas 2026 (PDF)', 'url': BU_PEDOMAN, 'kind': 'booklet'},
            {'title': 'Format Surat Rekomendasi Akademisi (PDF)', 'url': BU_REKOM, 'kind': 'formulir'},
            {'title': 'Format Surat Pernyataan Pendaftar (PDF)', 'url': BU_PERNYATAAN, 'kind': 'formulir'},
            {'title': 'Format Surat Keterangan Aktif Kuliah (PDF)', 'url': BU_AKTIF, 'kind': 'formulir'},
        ],
        'sources': [
            {'label': 'Pedoman Beasiswa Unggulan 2026', 'url': BU_PEDOMAN, 'note': 'Syarat ' + label + ', berkas, jangka waktu, komponen.'},
            {'label': 'Laman Beasiswa Unggulan', 'url': BU, 'note': 'Jadwal 2026 (pendaftaran 20-24 Agustus).'},
        ],
        'qc': f'Dicek dari pedoman resmi 2026: usia belum {32 if master else 46} (on-going {33 if master else 47}), IPK 3,00, UKBI Unggul, '
              f'esai 1.500-2.000 kata, maks {"4" if master else "6"} semester, hanya kampus dalam negeri. maximum_age dipasang longgar '
              '(batas on-going dikurangi 1) agar mahasiswa on-going tidak tersaring.',
    }


# ---------------------------------------------------------------- Beasiswa Perintis (Rumah Amal Salman)

PERINTIS = 'https://beasiswaperintis.rumahamal.org/'
PERINTIS_FAQ = 'https://beasiswaperintis.rumahamal.org/faq'
PERINTIS_ABOUT = 'https://beasiswaperintis.rumahamal.org/tentang-kami/beasiswa-perintis'

perintis = {
    'slug': 'beasiswa-perintis',
    'names': ['Beasiswa Perintis', 'Beasiswa Perintis Rumah Amal Salman', 'Learning Camp Beasiswa Perintis', 'Beasiswa Perintis Salman'],
    'levels': ['SMA', 'SMK'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Rumah Amal Salman',
        'link': PERINTIS,
        'requires_interview': True,
        'funding_type': 'penuh',
        'funding_summary': 'Bimbel UTBK gratis 6 bulan; peserta terpilih dapat UKT + uang saku bulanan selama 4 tahun kuliah.',
        'key_benefits': [
            'Bimbingan intensif UTBK-SNBT online, gratis 100%',
            'Tryout mingguan, mentor, dan jaringan alumni',
            'Peserta terpilih (PLP): UKT + uang saku bulanan 4 tahun',
        ],
        'school_grades': [12],
        'max_graduate_years': 2,
        'usual_open_month': 7,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'Learning Camp gratis; PLP selama 4 tahun kuliah',
        'year': 2026,
        'items': [
            item('Learning Camp', None, None, 'IDR', 'Gratis tanpa biaya pendaftaran maupun biaya kegiatan.', PERINTIS_FAQ),
            item('UKT (PLP)', None, None, 'IDR', 'Untuk peserta Learning Camp yang lolos ke PTN pilihan Beasiswa Perintis dan seleksi akhir.', PERINTIS_ABOUT),
            item('Uang saku bulanan (PLP)', None, 'bulan', 'IDR', 'Selama 4 tahun kuliah.', PERINTIS_ABOUT),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar Learning Camp',
              'Untuk siswa kelas 12 SMA/SMK/MA/pesantren/Paket C, atau alumni 2 tahun terakhir yang belum kuliah. '
              'Syarat tambahan: follow IG @beasiswaperintis dan TikTok @beasiswa.perintis, pasang twibbon, dan bagikan '
              'info ke minimal 3 grup.', '2026: 14 Juli - 27 September', PERINTIS_FAQ, after=False),
        stage('lainnya', 'Tahap seleksi', 'Info berkas, ujian tulis, dan wawancara diumumkan panitia.', 'Oktober - Desember', PERINTIS_FAQ),
        stage('lainnya', 'Ikut Learning Camp (bimbel UTBK online)', 'Live class, tryout berkala, dan mentoring selama 6 bulan.', 'Desember - April', PERINTIS_FAQ),
        stage('kirim', 'Pengumuman PLP setelah lolos PTN',
              'Peserta yang lolos ke PTN pilihan Beasiswa Perintis ikut seleksi akhir Perintis Leadership Program.', None, PERINTIS_ABOUT),
    ],
    'documents': [],
    'files': [],
    'sources': [
        {'label': 'Beasiswa Perintis: FAQ Learning Camp', 'url': PERINTIS_FAQ, 'note': 'Jadwal 2026, syarat, manfaat.'},
        {'label': 'Beasiswa Perintis: tentang program', 'url': PERINTIS_ABOUT, 'note': 'Learning Camp dan PLP (UKT + uang saku 4 tahun).'},
    ],
    'qc': 'Program untuk siswa kelas 12 / gap year maks 2 tahun, bukan mahasiswa; baris jenjang S1 lama tidak diisi. '
          'Daftar berkas dan nominal uang saku belum dipublikasikan.',
}

# ---------------------------------------------------------------- Beasiswa ORBIT (YAAB-ORBIT Hasri Ainun Habibie)

ORBIT = 'https://beasiswaorbitainunhabibie.com/'
ORBIT_PROGRAM = 'https://beasiswaorbitainunhabibie.com/produk-dan-layanan'
ORBIT_FORM = 'https://beasiswaorbitainunhabibie.com/pengajuan-beasiswa/scholarship-application'

orbit = {
    'slug': 'orbit-ainun-habibie',
    'names': ['Beasiswa Orbit Ainun Habibie', 'Beasiswa ORBIT', 'Beasiswa YAAB-ORBIT Hasri Ainun Habibie', 'Beasiswa Orbit Hasri Ainun Habibie',
              'Yayasan Orbit Hasri Ainun Habibie'],
    'levels': ['SMA', 'S1'],
    'confidence': 'rendah',
    'fields': {
        'institution': 'Yayasan Amal Abadi Beasiswa ORBIT Hasri Ainun Habibie (YAAB-ORBIT HAH)',
        'link': ORBIT,
        'funding_type': 'tunjangan',
        'funding_summary': 'Bantuan biaya pendidikan dari orang tua bimbing (Pola Akta / Dana Abadi) + pelatihan anak bimbing.',
        'key_benefits': [
            'Bantuan biaya pendidikan berkelanjutan',
            'Pelatihan karakter, akademik, dan kepemimpinan',
        ],
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'per bulan sesuai jenjang (Pola Akta)',
        'year': 2026,
        'items': [
            item('Bantuan pendidikan (Pola Akta)', None, 'bulan', 'IDR',
                 'Situs menulis biaya partisipasi orang tua bimbing Rp400.000/bulan (SMA) dan Rp750.000/bulan (S1); '
                 'besaran yang diterima anak bimbing tidak dirinci.', ORBIT_PROGRAM),
        ],
    },
    'stages': [
        stage('berkas', 'Isi formulir pengajuan beasiswa online',
              'Formulir meminta data pribadi, data keluarga (penghasilan orang tua, jumlah tanggungan), dan pendidikan.',
              None, ORBIT_FORM, after=False),
        stage('kirim', 'Pengumuman dari yayasan', 'Jadwal dan tahap seleksi tidak dipublikasikan; hubungi yayasan lewat halaman kontak.', None, ORBIT),
    ],
    'documents': [],
    'files': [],
    'sources': [
        {'label': 'YAAB-ORBIT HAH: program beasiswa', 'url': ORBIT_PROGRAM, 'note': 'Skema Dana Abadi dan Pola Akta.'},
        {'label': 'YAAB-ORBIT HAH: formulir pengajuan', 'url': ORBIT_FORM, 'note': 'Data yang diminta.'},
    ],
    'qc': 'Situs resmi tidak menulis syarat, jadwal, atau tahap seleksi; hanya skema dan formulir. Baris D4 lama tidak diisi '
          '(situs hanya menyebut SMA dan S-1).',
}

# ---------------------------------------------------------------- NRC Fellowship 2027 (perbarui entri lama)

NRC = 'https://www.nutrifood.co.id/our-events/nutrifood-research-center-fellowship/'
NRC_FAQ = 'https://www.nutrifood.co.id/our-events/nutrifood-research-center-fellowship/faq/'

nrc = {
    'slug': 'nrc-fellowship',
    'names': ['Beasiswa Nutrifood Research Center Fellowship', 'Beasiswa Nutriood Research Center Fellowship',
              'Nutrifood Research Center Fellowship', 'NRC Fellowship', 'NRC Fellowship Nutrifood'],
    'levels': ['S1', 'S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Nutrifood Research Center',
        'link': NRC,
        'requires_essay': True,
        'requires_interview': True,
        'funding_type': 'parsial',
        'funding_summary': 'Dana riset maksimal Rp50 juta per proposal terpilih + mentoring 1-on-1 juri sampai publikasi. Bukan biaya hidup.',
        'key_benefits': [
            'Dana penelitian maksimal Rp50 juta per proposal',
            'Mentoring 1-on-1 oleh juri sampai publikasi',
            'Boleh dijadikan skripsi atau tesis',
        ],
        'requirement_tags': ['esai', 'cv', 'proposal', 'wawancara'],
        'usual_open_month': 12,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'dana riset maksimal per proposal terpilih',
        'year': 2027,
        'items': [
            item('Dana penelitian (maksimal)', 50000000, 'total', 'IDR',
                 'Untuk bahan penelitian termasuk publikasi; tidak untuk pembelian alat/aset dan honor peneliti.', NRC_FAQ),
        ],
    },
    'stages': [
        stage('berkas', 'Pilih satu dari 4 tema riset dan bentuk tim',
              'Untuk mahasiswa S1/S2 kampus di Indonesia, didampingi minimal satu dosen pembimbing. Jumlah anggota tim tidak dibatasi. '
              'Judul harus sesuai salah satu dari 4 tema kajian NRC Fellowship 2027.', None, NRC_FAQ, after=False),
        stage('esai', 'Tulis esai "What makes your team uniquely qualified to address this topic?"',
              'Alasan memilih tema dan alasan timmu pantas dipilih (pengalaman uji serupa, keahlian dosen, fasilitas kampus).', None, NRC_FAQ, after=False),
        stage('berkas', 'Unggah CV, esai, dan desain metode (1 PDF, maks 5 halaman)',
              'Desain metode: judul, jenis desain, subjek, perlakuan, parameter, timeline, dan alokasi dana.',
              'Pendaftaran 10 Desember 2026 - 28 Februari 2027 pukul 23.59', NRC_FAQ, after=False),
        stage('lainnya', 'Pengumuman seleksi awal (screening)', 'Yang lolos mendapat feedback untuk mengembangkan proposal.',
              'Paling lambat akhir Maret 2027', NRC_FAQ),
        stage('wawancara', 'Presentasi dan interview', None, None, NRC_FAQ),
        stage('kirim', 'Pengumuman penerima dana dan perjanjian penelitian',
              'Penelitian wajib selesai paling lambat November 2028.', None, NRC_FAQ),
    ],
    'documents': [
        doc('CV ketua tim dan dosen pembimbing utama', 'Hanya CV ketua tim dan dosen pembimbing utama.',
            'CV yang dikumpulkan hanya berisi CV ketua tim dan dosen pembimbing utama', NRC_FAQ),
        doc('Esai tim', 'Judul "What makes your team uniquely qualified to address this topic?".',
            'Buat esai dengan judul “What makes your team uniquely qualified to address this topic?”', NRC_FAQ),
        doc('Rencana desain metode', 'Judul, desain, subjek, perlakuan, parameter, timeline, alokasi dana (tanpa alat dan honor).',
            'Buat rencana desain metode yang memuat poin berikut', NRC_FAQ),
    ],
    'files': [],
    'sources': [
        {'label': 'Nutrifood: FAQ NRC Fellowship 2027', 'url': NRC_FAQ, 'note': 'Syarat, jadwal, berkas, dana.'},
        {'label': 'Nutrifood: NRC Fellowship 2027', 'url': NRC, 'note': '4 tema riset 2027.'},
    ],
    'qc': 'Diperbarui ke siklus 2027 dari FAQ resmi: daftar 10 Des 2026-28 Feb 2027, S1/S2 + dosen pembimbing, maks Rp50 juta, '
          '3 dokumen dalam 1 PDF maks 5 halaman. Ini dana riset, bukan beasiswa biaya hidup.',
}

# ---------------------------------------------------------------- MOE Taiwan Scholarship

MOE = 'https://taiwanscholarship.moe.gov.tw/web/index.aspx'
MOE_GUIDE = 'https://taiwanscholarship.moe.gov.tw/web/pages.aspx?p=7'
MOE_PROCESS = 'https://taiwanscholarship.moe.gov.tw/web/pages.aspx?p=8'
MOE_FAQ = 'https://taiwanscholarship.moe.gov.tw/web/pages.aspx?p=12'

moe = {
    'slug': 'moe-taiwan',
    'names': ['MOE Taiwan Scholarship', 'Taiwan Scholarship', 'MOE Taiwan Scholarship (Taiwan Scholarship Program)',
              'Beasiswa MOE Taiwan', 'Beasiswa Pemerintah Taiwan (MOE)'],
    'levels': ['SMA', 'S2', 'S3'],
    'confidence': 'sedang',
    'distinct': ['ICDF', 'Huayu', 'HES', 'MOFA'],
    'fields': {
        'institution': 'Kementerian Pendidikan Taiwan (MOE), lewat kantor perwakilan Taiwan',
        'link': MOE_GUIDE,
        'requires_interview': True,
        'funding_type': 'penuh',
        'funding_summary': 'Uang kuliah sampai NTD40.000/semester + tunjangan NTD15.000 (S1) atau NTD20.000 (S2/S3) per bulan.',
        'key_benefits': [
            'Uang kuliah dan biaya lain dibayar sampai NTD40.000 per semester',
            'Tunjangan hidup NTD15.000/bulan (S1) atau NTD20.000/bulan (S2/S3)',
            'Durasi S1 4 tahun, S2 2 tahun, S3 4 tahun (total maks 5 tahun)',
        ],
        'requirement_tags': ['wawancara', 'surat_sehat'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'per bulan selama studi (S1 4 th, S2 2 th, S3 4 th)',
        'year': 2026,
        'items': [
            item('Uang kuliah dan biaya lain (maksimal)', 40000, 'semester', 'TWD', 'Kelebihan di atas NTD40.000 dibayar sendiri ke kampus.', MOE_GUIDE),
            item('Tunjangan hidup S1', 15000, 'bulan', 'TWD', None, MOE_GUIDE),
            item('Tunjangan hidup S2/S3', 20000, 'bulan', 'TWD', None, MOE_GUIDE),
        ],
    },
    'stages': [
        stage('berkas', 'Kirim aplikasi beasiswa ke kantor perwakilan Taiwan',
              'Untuk warga asing lulusan SMA atau perguruan tinggi dengan prestasi akademik baik. Program yang tidak sepenuhnya '
              'berbahasa Inggris wajib TOCFL minimal Level 3. Jadwal pendaftaran mengikuti kantor perwakilan Taiwan di Indonesia.',
              None, MOE_PROCESS, after=False),
        stage('berkas', 'Daftar terpisah ke kampus di Taiwan', 'Pendaftaran kampus dilakukan sendiri, terpisah dari beasiswa.', None, MOE_PROCESS, after=False),
        stage('wawancara', 'Wawancara di kantor perwakilan', None, None, MOE_PROCESS),
        stage('lainnya', 'Serahkan surat penerimaan kampus ke kantor perwakilan', None, None, MOE_PROCESS),
        stage('kirim', 'Pengumuman dan sertifikat beasiswa', 'Yang lolos menerima sertifikat beasiswa dari kantor perwakilan sebelum berangkat.', None, MOE_PROCESS),
    ],
    'documents': [
        doc('Sertifikat TOCFL Level 3', 'Wajib untuk program yang tidak sepenuhnya berbahasa Inggris.',
            'A copy of the results or a certificate of TOCFL at Level 3 or above must be submitted.', MOE_GUIDE, required=False),
        doc('Surat keterangan sehat (Form B)', 'Item pemeriksaan sesuai Form B dari situs Taiwan Scholarship.', 'Items Required for Health Certificate (Form B)', MOE_GUIDE),
        doc('Surat penerimaan kampus di Taiwan', 'Diserahkan ke kantor perwakilan setelah diterima kampus.',
            'Provide a copy of the admission notice received from the university or college to the overseas mission.', MOE_PROCESS),
    ],
    'files': [],
    'sources': [
        {'label': 'Taiwan Scholarship: Scholarship Guidelines', 'url': MOE_GUIDE, 'note': 'Tabel perbandingan (pedoman diperbarui 10 Feb 2026).'},
        {'label': 'Taiwan Scholarship: Application Process', 'url': MOE_PROCESS, 'note': 'Enam langkah pendaftaran.'},
        {'label': 'Taiwan Scholarship: FAQ', 'url': MOE_FAQ, 'note': 'Durasi dan aturan beasiswa ganda.'},
    ],
    'qc': 'Hanya MOE Scholarship (Indonesia bukan negara sekutu diplomatik, jadi MOFA tidak berlaku). Jadwal dan daftar berkas lengkap '
          'ada di pengumuman kantor perwakilan Taiwan di Jakarta yang belum bisa dibaca. Baris S1 lama (konvensi jenjang tujuan) dilaporkan.',
}

# ---------------------------------------------------------------- Indofood Riset Nugraha

IRN = 'https://www.indofoodrisetnugraha.com/tentang-irn'
IRN_GUIDE = 'https://www.indofoodrisetnugraha.com/files/download/Panduan%20IRN%20Edisi%204%20%2017%20Juni.pdf'

irn = {
    'slug': 'indofood-riset-nugraha',
    'names': ['Indofood Riset Nugraha', 'Indofood Riset Nugraha (IRN)', 'Beasiswa Indofood Riset Nugraha', 'IRN Indofood'],
    'levels': ['S1'],
    'confidence': 'rendah',
    'fields': {
        'institution': 'PT Indofood Sukses Makmur Tbk',
        'link': 'https://www.indofoodrisetnugraha.com/',
        'funding_type': 'parsial',
        'funding_summary': 'Bantuan dana penelitian skripsi untuk mahasiswa S1 PTN/PTS di bidang pangan. Bukan biaya hidup.',
        'key_benefits': [
            'Dana penelitian untuk tugas akhir/skripsi',
            'Untuk mahasiswa S1 PTN dan PTS',
        ],
        'requirement_tags': ['proposal'],
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'dana penelitian skripsi per proposal lolos',
        'year': 2026,
        'items': [
            item('Dana penelitian skripsi', None, None, 'IDR', 'Besaran tidak dipublikasikan di situs.', IRN),
        ],
    },
    'stages': [
        stage('berkas', 'Kirim proposal penelitian skripsi', 'Proposal mengikuti format di Buku Panduan IRN, dikirim ke Sekretariat IRN.',
              None, IRN_GUIDE, after=False),
        stage('lainnya', 'Evaluasi tahap I (administrasi)', None, None, IRN_GUIDE),
        stage('lainnya', 'Evaluasi tahap II (substansi oleh panelis)', None, None, IRN_GUIDE),
        stage('kirim', 'Pengumuman peserta', 'Pengumuman periode 2026-2027 terbit 28 September 2026.', None, 'https://www.indofoodrisetnugraha.com/'),
    ],
    'documents': [doc('Proposal penelitian', 'Format sesuai Buku Panduan IRN.', 'Format atau sistematika proposal sesuai ketentuan dalam Buku', IRN_GUIDE)],
    'files': [{'title': 'Buku Panduan Indofood Riset Nugraha (Edisi 4, 2021)', 'url': IRN_GUIDE, 'kind': 'panduan'}],
    'sources': [
        {'label': 'IRN: Sekilas Tentang IRN', 'url': IRN, 'note': 'Bentuk program.'},
        {'label': 'Buku Panduan IRN Edisi 4', 'url': IRN_GUIDE, 'note': 'Format proposal dan tahap evaluasi.'},
    ],
    'qc': 'Situs resmi tidak memuat jadwal pendaftaran, besaran dana, atau syarat terbaru (halaman syarat "Coming Soon"); panduan terakhir 2021.',
}

ENTRIES = [vdmi, bu('S2'), bu('S3'), perintis, orbit, nrc, moe, irn]

EXACT = {'mext-research-student': ['MEXT Embassy: Research Student (S2/S3)']}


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
    index = {entry['slug']: entry for entry in data['scholarships']}
    for slug, names in EXACT.items():
        current = list(index[slug].get('exact_names') or [])
        index[slug]['exact_names'] = current + [name for name in names if name not in current]
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch B ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
