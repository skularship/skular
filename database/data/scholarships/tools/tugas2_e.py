"""Tugas 2 batch E: baris lama staging yang belum punya data kurasi, dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_e.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402


def src(label, url, note):
    return {'label': label, 'url': url, 'note': note}


# ---------------------------------------------------------------- Fast Retailing Foundation (S1 Jepang)

FRF = 'https://www.fastretailing-foundation.or.jp/eng/scholarships/indonesia.html'
FRF_GL = 'https://www.fastretailing-foundation.or.jp/eng/scholarships/pdf/ScholarshipProgramApplicationGuidelines_eng.pdf'

frf = {
    'slug': 'fast-retailing-indonesia',
    'names': ['Fast Retailing Foundation Scholarship for Indonesian Students', 'FRF Scholarship for Studying in Japan',
              'Beasiswa Fast Retailing Foundation'],
    'levels': ['S1'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Fast Retailing Foundation (Jepang)',
        'link': FRF,
        'maximum_age': 19,
        'school_grades': [12],
        'max_graduate_years': 1,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'Kuliah S1 berbahasa Inggris di 12 kampus Jepang: biaya kuliah, ¥200.000 persiapan, ¥144-160 ribu/bulan.',
        'key_benefits': [
            'Biaya ujian, masuk, kuliah, dan asuransi kampus',
            'Dana persiapan ¥200.000 sekali',
            'Tunjangan bulanan ¥144.000-160.000 sampai lulus',
        ],
        'requirement_tags': ['esai', 'wawancara', 'rekomendasi'],
        'usual_open_month': 7,
        'estimated_quota': 10,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S1 sampai lulus (maks ¥4,5 juta per tahun)',
        'year': 2026,
        'items': [
            item('Biaya ujian, masuk, kuliah, dan asuransi', None, None, 'JPY', 'Sesuai tagihan kampus yang ditunjuk.', FRF_GL),
            item('Dana persiapan', 200000, 'sekali', 'JPY', 'Untuk biaya datang ke Jepang dan mulai tinggal.', FRF_GL),
            item('Tunjangan bulanan', 144000, 'bulan', 'JPY', '¥160.000 di Kanto; daerah lain ¥144.000.', FRF_GL, amount_max=160000),
        ],
    },
    'stages': [
        stage('berkas', 'Registrasi dan formulir aplikasi',
              'Formulir berbahasa Inggris: data diri, prestasi, nilai SMA, skor TOEFL/IELTS, skor SAT/ACT/IB/EJU bila ada.',
              '2026: 1 Juli - 1 September 08.00 JST', FRF, after=False),
        stage('esai', 'Tiga esai pendek',
              'Esai 1 mimpi dan misimu (150-200 kata), esai 2 kenapa harus ke Jepang (100-150 kata), '
              'esai 3 pengalaman yang membuatmu tumbuh (100-150 kata).', '2026: bersama formulir', FRF_GL, after=False),
        stage('berkas', 'Surat rekomendasi', None, '2026: 1 Juli - 1 September', FRF, after=False),
        stage('wawancara', 'Wawancara pertama (Jakarta)', 'Undangan paling lambat 30 September.',
              '2026: 10 atau 11 Oktober, seharian', FRF, after=True),
        stage('wawancara', 'Wawancara final (Jakarta)', 'Undangan paling lambat 23 Oktober.', '2026: 29 Oktober', FRF, after=True),
        stage('kirim', 'Pengumuman hasil akhir lewat email', None, '2026: paling lambat 13 November', FRF),
    ],
    'documents': [],
    'files': [{'title': 'Application Guidelines FRF 2027', 'url': FRF_GL, 'kind': 'panduan'}],
    'sources': [
        src('Fast Retailing Foundation: Scholarship for Indonesian students', FRF, 'Dana, jadwal 2026, kuota sekitar 10.'),
        src('FRF Application Guidelines 2027', FRF_GL, 'Syarat usia maks 19 saat masuk kuliah, skor disarankan, esai.'),
    ],
    'qc': 'Dicek dari laman dan panduan resmi FRF: lulusan/calon lulusan SMA, usia maks 19 saat masuk kuliah, '
          'disarankan TOEFL iBT 90/IELTS 7.0 dan SAT 1450, maks ¥4,5 juta/tahun, jadwal 1 Jul - 13 Nov 2026.',
}

# ---------------------------------------------------------------- JISPA (Japan-IMF) S2 dan S3

JISPA = 'https://www.imf.org/en/countries/resrep/oap-home/jispa-home/application'
JISPA_PHD = 'https://www.imf.org/en/countries/resrep/oap-home/jispa-home/phd-track'
JISPA_GL = 'https://www.imf.org/-/media/files/oap/jispa/ay-2027-application-guidelines-for-masters-track.pdf'

jispa_master = {
    'slug': 'jispa-master',
    'names': ["Japan-IMF Scholarship Program for Asia (JISPA) Master's Track", 'JISPA Master\'s Track',
              'Japan-IMF Scholarship Program for Asia'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'IMF dan Pemerintah Jepang',
        'link': JISPA,
        'requires_essay': True,
        'requires_interview': True,
        'requires_language_test': True,
        'language_minimums': {'toefl_ibt': 79, 'ielts': 6.0},
        'funding_type': 'penuh',
        'funding_summary': 'S2 ekonomi makro/kebijakan di GRIPS, Hitotsubashi, IUJ, atau UTokyo untuk pegawai pemerintah.',
        'key_benefits': ['Biaya kuliah dan tunjangan hidup di Jepang', 'Program orientasi di IUJ', 'Untuk pegawai bank sentral/kementerian ekonomi'],
        'requirement_tags': ['rekomendasi', 'proposal', 'toefl_ibt', 'ielts'],
        'usual_open_month': 9,
        'study_fields': ['ekonomi_bisnis'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S2 di Jepang',
        'year': 2026,
        'items': [item('Biaya kuliah dan tunjangan hidup', None, None, 'JPY', 'Rincian di panduan resmi AY2027-28.', JISPA_GL)],
    },
    'stages': [
        stage('berkas', 'Formulir online + nominasi instansi',
              'Wajib bekerja di bank sentral, kementerian keuangan/ekonomi/perencanaan/perdagangan, pajak, BPS, '
              'atau regulator keuangan, dan dinominasikan instansi.', '2026: 15 September - 20 Oktober 23.59 JST', JISPA, after=False),
        stage('esai', 'Statement of Purpose dan proposal riset', None, '2026: bersama formulir', JISPA, after=False),
        stage('berkas', 'Dua surat rekomendasi', None, '2026: paling lambat 1 November', JISPA, after=False),
        stage('tes', 'Tes matematika', 'Untuk semua pendaftar yang memenuhi syarat.', '2026: 3 Desember', JISPA, after=True),
        stage('wawancara', 'Wawancara', None, '2027: akhir Januari - akhir Februari', JISPA, after=True),
        stage('kirim', 'Pengumuman penerima', None, '2027: 11 Maret', JISPA),
    ],
    'documents': [
        doc('Nomination and Certification Form', 'Ditandatangani instansi tempatmu bekerja.', 'Nomination and Certification Form from the Agency', JISPA),
        doc('Statement of Purpose dan Research Proposal', None, 'Statement of Purpose and Research Proposal', JISPA),
        doc('Transkrip dan ijazah resmi', 'Salinan terlegalisasi.', 'Official Transcripts and Certified Copies of Diplomas/Degree Certificates', JISPA),
        doc('Dua surat rekomendasi', None, 'Two Letters of Reference', JISPA),
        doc('Sertifikat TOEFL/IELTS', 'Setara TOEFL iBT 79-80 atau IELTS 6.0.', 'TOEFL/IELTS certificate if available', JISPA, required=False),
    ],
    'files': [{'title': 'Application Guidelines Master\'s Track AY2027-28', 'url': JISPA_GL, 'kind': 'panduan'}],
    'sources': [src('IMF: JISPA Master\'s Track', JISPA, 'Syarat, berkas, jadwal AY2027-28.')],
    'qc': 'Dicek dari laman resmi IMF: S1 16 tahun pendidikan, pegawai instansi ekonomi pemerintah dengan nominasi, '
          'TOEFL iBT 79-80/IELTS 6.0, prioritas usia <36, daftar 15 Sep - 20 Okt 2026, pengumuman 11 Mar 2027.',
}

jispa_phd = {
    'slug': 'jispa-phd',
    'names': ['JISPA Ph.D. Track (Japan-IMF Scholarship Program for Asia)', 'JISPA Ph.D. Track', 'JISPA PhD Track'],
    'levels': ['S3'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'IMF dan Pemerintah Jepang',
        'link': JISPA_PHD,
        'requires_language_test': True,
        'language_minimums': {'toefl_ibt': 79, 'ielts': 6.0},
        'funding_type': 'penuh',
        'funding_summary': 'S3 di kampus Jepang mana pun: biaya kuliah, tunjangan bulanan, tiket PP, dukungan riset lapangan.',
        'key_benefits': ['Biaya masuk dan kuliah', 'Tunjangan bulanan', 'Tiket pesawat pulang-pergi kelas ekonomi'],
        'requirement_tags': ['loa_unconditional', 'toefl_ibt', 'ielts'],
        'usual_open_month': 5,
        'study_fields': ['ekonomi_bisnis'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S3 di Jepang',
        'year': 2027,
        'items': [
            item('Biaya masuk dan kuliah', None, None, 'JPY', 'Dibayarkan lewat kampus.', JISPA_PHD),
            item('Tunjangan bulanan', None, 'bulan', 'JPY', 'Asuransi kampus dibayar dari tunjangan.', JISPA_PHD),
            item('Tiket pesawat pulang-pergi', None, 'sekali', 'JPY', 'Kelas ekonomi.', JISPA_PHD),
        ],
    },
    'stages': [
        stage('berkas', 'Cari sendiri penerimaan program doktor di Jepang', 'IMF tidak mengurus pendaftaran kampus.', None,
              JISPA_PHD, after=False),
        stage('berkas', 'Formulir + nominasi instansi', 'Pegawai instansi ekonomi pemerintah, wajib kembali ke instansi.',
              '2027: 1 Mei - 1 Juni 23.59 JST', JISPA_PHD, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, JISPA_PHD),
    ],
    'documents': [],
    'files': [],
    'sources': [src('IMF: JISPA Ph.D. Track', JISPA_PHD, 'Benefit, syarat, jendela pendaftaran 2027.')],
    'qc': 'Dicek dari laman resmi IMF: S2/17 tahun pendidikan, pegawai instansi ekonomi pemerintah dengan nominasi, '
          'TOEFL iBT 79-80/IELTS 6.0, prioritas usia <38, daftar 1 Mei - 1 Juni 2027 (panduan terbit awal Maret 2027).',
}

# ---------------------------------------------------------------- BAZNAS DIY (regional)

DIY_RISET = ('https://diy.baznas.go.id/berita/news-show/'
             'baznas-diy-buka-pendaftaran-beasiswa-riset-s1-dan-s2-tahun-2026-untuk-mahasiswa-diy/56075')
DIY_S1 = 'https://diy.baznas.go.id/berita/news-show/info-beasiswa-s1-baznas-diy-tahun-2026/48832'


def diy_riset(key, level, amount, quota, thesis):
    rupiah = f'Rp{amount:,}'.replace(',', '.')
    return {
        'slug': 'baznas-diy-riset-' + key,
        'names': ['Beasiswa Riset BAZNAS DIY (regional)', 'Beasiswa Riset BAZNAS DIY'],
        'levels': [level],
        'confidence': 'tinggi',
        'fields': {
            'institution': 'BAZNAS DI Yogyakarta',
            'link': DIY_RISET,
            'minimum_value': 3.0,
            'sktm_require': True,
            'funding_type': 'parsial',
            'funding_summary': f'Bantuan dana riset {thesis} {rupiah} untuk mahasiswa kurang mampu asal DIY.',
            'key_benefits': [f'Bantuan dana riset {rupiah}'],
            'requirement_tags': ['sktm', 'proposal'],
            'usual_open_month': 10,
            'estimated_quota': quota,
            'provinces': ['DI Yogyakarta'],
            'scope': 'dalam_negeri',
        },
        'funding': {'basis': f'bantuan riset {thesis}', 'year': 2026,
                    'items': [item('Bantuan dana riset', amount, 'sekali', 'IDR', None, DIY_RISET)]},
        'stages': [
            stage('berkas', 'Daftar online dan unggah berkas', 'Lewat tautan resmi di pengumuman BAZNAS DIY.',
                  '2026: 14 Oktober - 5 November', DIY_RISET, after=False),
            stage('berkas', 'Seleksi berkas', None, '2026: 10-15 November', DIY_RISET, after=True),
            stage('kirim', 'Pengumuman kelulusan', None, '2026: 17 November', DIY_RISET),
        ],
        'documents': [
            doc('SKTM asli', None, 'Surat Keterangan Tidak Mampu (SKTM) asli', DIY_RISET),
            doc('Transkrip nilai terbaru dan KRS', 'IPK minimal 3.00.', 'Transkrip nilai terbaru & Kartu Rencana Studi (KRS)', DIY_RISET),
            doc('Fotokopi KTP, KK, dan KTM', 'KTP dan KK DIY.', 'Fotokopi KTP, KK, dan Kartu Tanda Mahasiswa (KTM)', DIY_RISET),
            doc('Proposal penelitian/tugas akhir', 'Sudah disahkan dosen pembimbing.',
                'Proposal penelitian/tugas akhir yang telah disahkan oleh dosen pembimbing', DIY_RISET),
        ],
        'files': [],
        'sources': [src('BAZNAS DIY: Beasiswa Riset S1 dan S2 2026', DIY_RISET, 'Kuota, nominal, syarat, berkas, jadwal.')],
        'qc': f'Dicek dari berita resmi BAZNAS DIY 16 Okt 2026: {level} {rupiah} untuk {quota} mahasiswa, KTP/KK DIY, '
              'IPK 3,00, SKTM, daftar 14 Okt - 5 Nov 2026.',
    }


diy_s1 = {
    'slug': 'baznas-diy-s1',
    'names': ['Beasiswa S1 BAZNAS DIY (regional)', 'Beasiswa Perguruan Tinggi BAZNAS DIY'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'BAZNAS DI Yogyakarta',
        'link': DIY_S1,
        'minimum_value': 3.0,
        'min_semester': 6,
        'sktm_require': True,
        'requires_interview': True,
        'funding_type': 'parsial',
        'funding_summary': 'Bantuan biaya kuliah untuk mahasiswa S1 semester akhir dari keluarga kurang mampu.',
        'key_benefits': ['Bantuan biaya kuliah semester akhir', 'Pembinaan'],
        'requirement_tags': ['sktm', 'wawancara'],
        'usual_open_month': 7,
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'bantuan biaya kuliah', 'year': 2026,
                'items': [item('Bantuan biaya kuliah', None, None, 'IDR', 'Besaran tidak disebut di pengumuman.', DIY_S1)]},
    'stages': [
        stage('berkas', 'Daftar online', 'Diutamakan KTP/domisili DIY.', '2026: 7-25 Juli', DIY_S1, after=False),
        stage('berkas', 'Verifikasi dokumen', None, '2026: 26-28 Juli', DIY_S1, after=True),
        stage('wawancara', 'Wawancara', None, '2026: 29-30 Juli', DIY_S1, after=True),
        stage('kirim', 'Pengumuman', None, '2026: 3-4 Agustus', DIY_S1),
    ],
    'documents': [
        doc('SKTM dari Kalurahan', None, 'Dari keluarga kurang mampu (dibuktikan dengan SKTM dari Kalurahan).', DIY_S1),
        doc('Surat keterangan tidak menerima beasiswa lain', 'Dari bagian kemahasiswaan.',
            'Surat keterangan dari bagian kemahasiswaan bahwa tidak menerima beasiswa dari instansi lain.', DIY_S1),
    ],
    'files': [],
    'sources': [src('BAZNAS DIY: Info Beasiswa S1 2026', DIY_S1, 'Syarat dan jadwal Juli-Agustus 2026.')],
    'qc': 'Dicek dari berita resmi BAZNAS DIY 8 Jul 2026: S1 minimal semester 6, IPK 3,00, diutamakan KTP DIY, '
          'SKTM Kalurahan, daftar 7-25 Juli, wawancara 29-30 Juli, pengumuman 3-4 Agustus 2026. Nominal tidak disebut.',
}

# ---------------------------------------------------------------- LPDP - France (IFI)

IFI = 'https://www.ifi-id.com/beasiswa/'
IFI_PRODI = 'https://www.ifi-id.com/wp-content/uploads/2026/01/Daftar-Program-Studi-Beasiswa-Co-funding-LPDP-France-Master-2026.pdf'

lpdp_fr_master = {
    'slug': 'lpdp-france-master',
    'names': ['Beasiswa LPDP - France Master', 'Beasiswa Co-funding LPDP - France Master', 'LPDP France Master'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'LPDP dan Pemerintah Prancis (lewat Campus France/IFI)',
        'link': IFI,
        'minimum_value': 3.0,
        'maximum_age': 37,
        'requires_language_test': True,
        'language_minimums': {'toefl_ibt': 80, 'ielts': 6.5},
        'funding_type': 'penuh',
        'funding_summary': 'S2 berbahasa Inggris di Prancis (200+ prodi, 50 kampus): kuliah, hidup, transportasi, visa, asuransi.',
        'key_benefits': ['Biaya kuliah dan biaya hidup', 'Transportasi, visa, dan asuransi kesehatan', 'Pilihan 200+ prodi berbahasa Inggris'],
        'requirement_tags': ['toefl_ibt', 'ielts'],
        'usual_open_month': 1,
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'S2 di Prancis', 'year': 2026,
                'items': [item('Kuliah, hidup, transportasi, visa, asuransi', None, None, 'IDR', 'Rincian di laman LPDP.', IFI)]},
    'stages': [
        stage('berkas', 'Daftar di LPDP + isi formulir Campus France',
              'Bidang 2026: manufaktur maju, hilirisasi, transformasi digital, energi, pangan, maritim, kesehatan, '
              'industri kreatif, pariwisata. Kirim email konfirmasi ke IFI lalu finalisasi di LPDP.',
              '2026: 22 Januari - 23 Februari', IFI, after=False),
        stage('berkas', 'Daftar ke kampus Prancis', 'Mengikuti kalender tiap kampus.', None, IFI, after=False),
        stage('kirim', 'Pengumuman penerima final', None, '2026: sekitar akhir Juni', IFI),
    ],
    'documents': [],
    'files': [{'title': 'Daftar prodi LPDP-France Master 2026', 'url': IFI_PRODI, 'kind': 'panduan'}],
    'sources': [src('IFI: Beasiswa Co-funding LPDP - France Master 2026', IFI, 'Syarat, bidang, jadwal 2026.')],
    'qc': 'Dicek dari laman resmi IFI: WNI, TOEFL iBT 80/IELTS 6,5, IPK 3,0, usia maks 37, daftar 22 Jan - 23 Feb 2026, '
          'pengumuman akhir Juni 2026.',
}

lpdp_fr_doktor = {
    'slug': 'lpdp-france-doktor',
    'names': ['Beasiswa LPDP - France Doktor', 'Beasiswa LPDP - France Program Doktor', 'LPDP France Doktor'],
    'levels': ['S3'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'LPDP dan Pemerintah Prancis (lewat IFI)',
        'link': IFI,
        'maximum_age': 47,
        'funding_type': 'penuh',
        'funding_summary': 'S3 di Prancis: LPDP menanggung biaya hidup 48 bulan + tiket PP, kampus/lab menanggung biaya riset.',
        'key_benefits': ['Biaya hidup 48 bulan', 'Tiket pesawat pulang-pergi', 'Biaya riset disertasi dari kampus/lab'],
        'requirement_tags': ['loa_unconditional'],
        'usual_open_month': 4,
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'S3 di Prancis', 'year': 2026,
                'items': [item('Biaya hidup', None, 'bulan', 'IDR', 'Selama 48 bulan dari LPDP.', IFI),
                          item('Tiket pesawat pulang-pergi', None, 'sekali', 'IDR', None, IFI)]},
    'stages': [
        stage('berkas', 'Pra-registrasi di IFI + daftar di LPDP', 'Pilih topik riset dari daftar LPDP-France 2026.',
              '2026: 17 April - 18 Mei', IFI, after=False),
        stage('berkas', 'Unggah LoA di situs IFI', 'Setelah lolos seleksi administrasi.', None, IFI, after=True),
        stage('kirim', 'Pengumuman hasil akhir', 'Di situs pendaftaran LPDP.', '2026: 10 Juli', IFI),
    ],
    'documents': [],
    'files': [],
    'sources': [src('IFI: Beasiswa LPDP - France Program Doktor 2026', IFI, 'Syarat, benefit, jadwal 2026.')],
    'qc': 'Dicek dari laman resmi IFI: punya gelar master, usia maks 47 per 31 Des 2026, belum terdaftar/lulus doktor lain, '
          'daftar 17 Apr - 18 Mei 2026, hasil 10 Jul 2026, biaya hidup 48 bulan + tiket PP.',
}

# ---------------------------------------------------------------- AUN: ACYLS dan China-AUN

ACYLS = 'https://www.aunsec.org/aun-action/scholarships/asean-china-young-leaders-scholarship-20252026'
CAUN = 'https://www.aunsec.org/aun-action/scholarships/china-aun-scholarship'

acyls = {
    'slug': 'acyls',
    'names': ['ASEAN-China Young Leaders Scholarship (ACYLS)', 'ASEAN-China Young Leaders Scholarship'],
    'levels': ['S2', 'S3'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Pemerintah Tiongkok lewat ASEAN University Network (AUN)',
        'link': ACYLS,
        'maximum_age': 44,
        'requires_language_test': True,
        'language_minimums': {'ielts': 6.0, 'toefl_ibt': 80},
        'funding_type': 'penuh',
        'funding_summary': 'S2/S3 di Tiongkok: bebas kuliah, asrama, tiket PP, asuransi, dan tunjangan.',
        'key_benefits': ['Bebas biaya kuliah', 'Akomodasi dan asuransi kesehatan', 'Tiket PP dan tunjangan'],
        'requirement_tags': ['ielts', 'toefl_ibt'],
        'usual_open_month': 1,
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'S2/S3 di Tiongkok', 'year': 2026,
                'items': [item('Kuliah, akomodasi, tiket, asuransi, tunjangan', None, None, 'CNY', None, ACYLS)]},
    'stages': [
        stage('berkas', 'Daftar online di CGSIS (campuschina.org)', 'Unggah semua berkas sesuai daftar dokumen.', None, ACYLS, after=False),
        stage('berkas', 'Kirim formulir + berkas PDF ke AUN', 'AUN menyeleksi dan mengirim rekomendasi.', '2026: paling lambat 1 Maret',
              ACYLS, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, ACYLS),
    ],
    'documents': [],
    'files': [],
    'sources': [src('AUN: ASEAN-China Young Leaders Scholarship 2026/2027', ACYLS, 'Syarat dan tenggat 1 Maret 2026.')],
    'qc': 'Dicek dari laman resmi AUN: warga ASEAN, IELTS 6.0/TOEFL 80, di bawah 45 tahun, minimal 1 tahun kerja, '
          'bukan penerima beasiswa pemerintah Tiongkok lain, tenggat 1 Maret 2026.',
}

caun = {
    'slug': 'china-aun',
    'names': ['China-AUN Scholarship (Chinese Government Scholarship - AUN)', 'China-AUN Scholarship'],
    'levels': ['S2', 'S3'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'China Scholarship Council lewat ASEAN University Network (AUN)',
        'link': CAUN,
        'maximum_age': 39,
        'funding_type': 'penuh',
        'funding_summary': 'S2/S3 di Tiongkok: bebas kuliah, asrama, CNY3.000 (S2) atau CNY3.500 (S3) per bulan, asuransi.',
        'key_benefits': ['Bebas biaya kuliah', 'Asrama gratis atau subsidi akomodasi', 'Tunjangan CNY3.000-3.500/bulan'],
        'requirement_tags': ['rekomendasi', 'proposal'],
        'usual_open_month': 1,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'S2 maks 3 tahun, S3 maks 4 tahun',
        'year': 2027,
        'items': [
            item('Tunjangan S2', 3000, 'bulan', 'CNY', None, CAUN),
            item('Tunjangan S3', 3500, 'bulan', 'CNY', None, CAUN),
            item('Asuransi kesehatan', 800, 'tahun', 'CNY', None, CAUN),
        ],
    },
    'stages': [
        stage('berkas', 'Cari kampus dan prodi di campuschina.org, minta pre-admission', None, None, CAUN, after=False),
        stage('berkas', 'Isi aplikasi online CGS dan unggah berkas', 'Rencana studi minimal 1.000 kata untuk pascasarjana.',
              None, CAUN, after=False),
        stage('berkas', 'Kirim softcopy berkas ke AUN', None, '2027: paling lambat 16 Februari', CAUN, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, CAUN),
    ],
    'documents': [
        doc('Formulir Chinese Government Scholarship (online)', None, 'Application Form for Chinese Government Scholarship (filled in online);', CAUN),
        doc('Paspor', 'Berlaku minimal 12 bulan dari mulai studi.', 'clear scanned copy of the information page of their ordinary passports', CAUN),
        doc('Ijazah tertinggi (fotokopi dilegalisasi notaris)', None, 'Diploma and certificate of highest education (notarized photocopy)', CAUN),
        doc('Transkrip nilai', None, 'Academic records.', CAUN),
        doc('Dokumen pre-admission dari kampus', None, 'Pre-Admission Documents.', CAUN),
        doc('Rencana studi/riset', 'Minimal 1.000 kata untuk pascasarjana.', 'A study or research plan written in Chinese or in English', CAUN),
        doc('Dua surat rekomendasi', 'Dari profesor/lektor kepala.', 'Recommendation letters.', CAUN),
        doc('Foreigner Physical Examination Form', None, 'Foreigner Physical Examination Form', CAUN),
        doc('SKCK', 'Diterbitkan maksimal 6 bulan sebelum mendaftar.', 'Certificate of Non-Criminal Record', CAUN),
    ],
    'files': [],
    'sources': [src('AUN: China-AUN Scholarship 2027/2028', CAUN, 'Cakupan, syarat usia, berkas, tenggat 16 Feb 2027.')],
    'qc': 'Dicek dari laman resmi AUN: S2 usia <35, S3 usia <40, HSK 4 untuk prodi berbahasa Mandarin, '
          'tunjangan CNY3.000/3.500, tenggat softcopy 16 Februari 2027.',
}

# ---------------------------------------------------------------- SEARCA

SEARCA = 'https://www.searca.org/scholarship'

searca = {
    'slug': 'searca-full',
    'names': ["SEARCA Full Master's and PhD Scholarships (AY 2027-2028)", "SEARCA Full Master's and PhD Scholarships",
              'SEARCA Graduate Scholarship', 'Beasiswa SEARCA'],
    'levels': ['S2', 'S3'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'SEARCA (SEAMEO)',
        'link': SEARCA,
        'maximum_age': 45,
        'requires_interview': True,
        'funding_type': 'penuh',
        'funding_summary': 'S2/S3 bidang pertanian di IPB, UB, UGM, UPLB, Kasetsart, UPM, dll.: kuliah, tunjangan, tiket, asuransi.',
        'key_benefits': ['Biaya kuliah dan tunjangan hidup', 'Tunjangan perjalanan, buku, dan tesis', 'Asuransi kesehatan'],
        'requirement_tags': ['wawancara'],
        'usual_open_month': 9,
        'study_fields': ['pertanian'],
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'S2/S3 penuh', 'year': 2026,
                'items': [item('Kuliah, tunjangan, perjalanan, buku, asuransi', None, None, 'USD', None, SEARCA)]},
    'stages': [
        stage('berkas', 'Kirim berkas ke Kementerian Pendidikan (Tinggi)',
              'Usia maks 40 (S2) atau 45 (S3), bidang pertanian dan terkait.', '2026: 1 September - 31 Oktober', SEARCA, after=False),
        stage('berkas', 'Evaluasi dan endorsement kementerian', None, '2026: 1-30 November', SEARCA, after=True),
        stage('berkas', 'Unggah ke portal SEARCA iSCHO', 'Hanya yang lolos seleksi kementerian.', '2026: 1-31 Desember', SEARCA, after=True),
        stage('wawancara', 'Wawancara', None, '2027: 15 Januari - 15 April', SEARCA, after=True),
        stage('kirim', 'Pengumuman hasil', 'Hanya untuk yang sudah punya surat penerimaan kampus.', '2027: mulai 31 Mei', SEARCA),
    ],
    'documents': [],
    'files': [],
    'sources': [src('SEARCA: Graduate Scholarships', SEARCA, 'Syarat umum, cakupan, kampus, jadwal AY2027-28.')],
    'qc': 'Dicek dari laman resmi SEARCA: usia maks 40 (S2)/45 (S3), bidang pertanian, lewat kementerian 1 Sep - 31 Okt 2026, '
          'wawancara Jan-Apr 2027, hasil mulai 31 Mei 2027. ',
}

# ---------------------------------------------------------------- Berani Cerdas Sulteng

BC = 'https://bc.sultengprov.go.id'
BC_PERIODE = 'https://bc.sultengprov.go.id/periode-akademik'

berani_cerdas = {
    'slug': 'berani-cerdas-sulteng',
    'names': ['Beasiswa Berani Cerdas (Sulteng)', 'Beasiswa Berani Cerdas', 'Berani Cerdas Sulawesi Tengah'],
    'levels': ['D3', 'D4', 'S1', 'S2', 'S3'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Pemerintah Provinsi Sulawesi Tengah',
        'link': BC,
        'funding_type': 'parsial',
        'funding_summary': 'Beasiswa/bantuan biaya pendidikan Pemprov Sulteng per semester: afirmasi, prestasi, dan ekonomi.',
        'key_benefits': ['Bantuan biaya pendidikan per semester', 'Jalur afirmasi, prestasi akademik, dan non-akademik'],
        'provinces': ['Sulawesi Tengah'],
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'per semester', 'year': 2026,
                'items': [item('Beasiswa atau bantuan pendidikan', None, 'semester', 'IDR', 'Besaran tidak tertulis di situs.', BC)]},
    'stages': [
        stage('berkas', 'Daftar online dan unggah berkas', 'Pilih kategori: afirmasi, prestasi akademik, prestasi non akademik, '
              'atau bantuan biaya pendidikan.', 'Per semester; periode Ganjil 2026/2027 sudah tutup', BC_PERIODE, after=False),
        stage('kirim', 'Pengumuman hasil seleksi', 'Di situs dan akun pendaftar.', None, BC),
    ],
    'documents': [
        doc('KTP dan Kartu Keluarga', None, 'Dokumen yang diperlukan antara lain KTP, Kartu Keluarga, bukti status', BC),
        doc('Surat permohonan beasiswa ke Gubernur', 'Format resmi di situs.', 'Format Surat Permohonan Beasiswa Ke Gubernur', BC),
        doc('Surat aktif kuliah', 'Format resmi di situs.', 'Format Surat Aktif Kuliah', BC),
        doc('Surat pernyataan keaslian dokumen', None, 'Format Surat Penyataan Keasilian Dokumen', BC),
        doc('Surat pernyataan tidak sedang menerima beasiswa', 'Untuk mahasiswa aktif.',
            'Format Surat Pernyataan Tidak Sedang Menerima Beasiswa (untuk', BC),
        doc('Surat keterangan usulan DTSEN', 'Untuk jalur afirmasi/ekonomi.', 'Format Surat Keterangan Usulan DTSEN', BC, required=False),
    ],
    'files': [],
    'sources': [src('Berani Cerdas Sulteng', BC, 'Sasaran, kategori, format berkas.'),
                src('Berani Cerdas: Periode akademik', BC_PERIODE, 'Periode per jenjang D3/D4/S1/S2/S3, Ganjil 2026/2027.')],
    'qc': 'Dicek dari situs resmi bc.sultengprov.go.id: untuk siswa/mahasiswa asal Sulawesi Tengah, kategori afirmasi/prestasi/'
          'ekonomi, format berkas resmi, periode per jenjang (Ganjil 2026/2027 tutup). Nominal dan tanggal tidak tertulis.',
}

# ---------------------------------------------------------------- Elemenesia

ELEMEN = 'https://www.elemenesia.com'

elemenesia = {
    'slug': 'elemenesia',
    'names': ['Beasiswa Elemenesia', 'Elemenesia Research Scholarship', 'Beasiswa Penelitian Elemenesia'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Elemenesia Foundation',
        'link': ELEMEN,
        'funding_type': 'parsial',
        'funding_summary': 'Beasiswa untuk mahasiswa S1 tingkat akhir: jalur penelitian (sains/teknik) dan jalur tingkat akhir (bidang lain).',
        'key_benefits': ['Bantuan penyelesaian skripsi/tugas akhir', 'Tanpa biaya pendaftaran'],
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'bantuan tingkat akhir', 'year': 2026,
                'items': [item('Bantuan beasiswa', None, None, 'IDR', 'Besaran tidak tertulis di situs.', ELEMEN)]},
    'stages': [
        stage('berkas', 'Pilih jalur dan daftar',
              'Sains/teknik: Research Scholarship (untuk skripsi). Bidang lain: Final Year Student Scholarship.', None,
              ELEMEN, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, ELEMEN),
    ],
    'documents': [],
    'files': [],
    'sources': [src('Elemenesia: beranda', ELEMEN, 'Dua jalur beasiswa 2026 untuk S1 tingkat akhir.'),
                src('Elemenesia Research Scholarship 2026', 'https://www.elemenesia.com/beasiswapenelitian/', 'Jalur sains/teknik.')],
    'qc': 'Dicek dari situs resmi Elemenesia: dua jalur 2026 untuk S1 tingkat akhir, tanpa pungutan biaya. '
          'Syarat rinci, nominal, dan jadwal ada di formulir daftar (belum terbaca).',
}

# ---------------------------------------------------------------- Youth Ekselensia Scholarship (SMA)

YES = 'https://greatedunesia.id/pengembangan-program/youth-ekselensia-scholarship/'

yes = {
    'slug': 'youth-ekselensia',
    'names': ['Youth Ekselensia Scholarship (YES)', 'Youth Ekselensia Scholarship', 'Beasiswa YES Dompet Dhuafa'],
    'levels': ['SMA'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'GREAT Edunesia Dompet Dhuafa',
        'link': YES,
        'special_groups': ['yatim'],
        'funding_type': 'tunjangan',
        'funding_summary': 'Beasiswa terpadu SMA untuk yatim, dhuafa, dan mualaf + pembinaan persiapan masuk PTN.',
        'key_benefits': ['Pembinaan Campus Preparation masuk PTN', 'Mentoring Al-Qur\'an dan kepemimpinan'],
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'selama SMA', 'year': 2026,
                'items': [item('Beasiswa dan pembinaan', None, None, 'IDR', 'Besaran tidak tertulis di situs.', YES)]},
    'stages': [
        stage('berkas', 'Pendaftaran', 'Sasaran: yatim, dhuafa, dan mualaf tingkat SMA.', None, YES, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, YES),
    ],
    'documents': [],
    'files': [],
    'sources': [src('GREAT Edunesia: Youth Ekselensia Scholarship', YES, 'Sasaran, tujuan, pembinaan.')],
    'qc': 'Dicek dari laman resmi GREAT Edunesia Dompet Dhuafa: sasaran yatim, dhuafa, mualaf tingkat SMA, '
          'pembinaan persiapan PTN. Jadwal dan nominal tidak tertulis.',
}

# ---------------------------------------------------------------- Kemdiktisaintek: Tut Wuri Handayani, IASP

KD = 'https://kualifikasidikti.kemdiktisaintek.go.id/'

tut_wuri = {
    'slug': 'tut-wuri-handayani',
    'names': ['Beasiswa Tut Wuri Handayani'],
    'levels': ['S2', 'S3'],
    'confidence': 'rendah',
    'fields': {
        'institution': 'Ditjen Pendidikan Tinggi, Kemdiktisaintek',
        'link': KD,
        'funding_type': 'penuh',
        'funding_summary': 'Beasiswa S2/S3 untuk tenaga kependidikan (tendik) Kemdiktisaintek, LLDIKTI, dan PTN.',
        'key_benefits': ['Studi S2/S3 untuk tenaga kependidikan'],
        'scope': None,
    },
    'funding': {'basis': 'studi S2/S3', 'year': 2026, 'items': []},
    'stages': [
        stage('berkas', 'Registrasi akun tendik', 'Status: tendik Kemdiktisaintek, LLDIKTI, atau PTN.', None, KD, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, KD),
    ],
    'documents': [],
    'files': [],
    'sources': [src('Kemdiktisaintek: Beasiswa SDM Pendidikan Tinggi', KD, 'Sasaran Beasiswa Tut Wuri Handayani.')],
    'qc': 'Dicek dari laman resmi kualifikasidikti: hanya untuk tenaga kependidikan. Syarat rinci, dana, dan jadwal ada '
          'di dalam sistem pendaftaran (perlu akun).',
}

iasp = {
    'slug': 'iasp',
    'names': ['Indonesia-Austria Scholarship Programme (IASP)', 'Indonesia-Austria Scholarship Programme', 'Beasiswa IASP'],
    'levels': ['S3'],
    'confidence': 'rendah',
    'fields': {
        'institution': 'Kemdiktisaintek bersama Pemerintah Austria (OeAD)',
        'link': KD,
        'funding_type': 'penuh',
        'funding_summary': 'Beasiswa S3 di Austria untuk dosen, didanai bersama Pemerintah Indonesia dan Austria.',
        'key_benefits': ['Studi doktor di Austria', 'Pendanaan bersama Indonesia-Austria'],
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'studi S3 di Austria', 'year': 2026, 'items': []},
    'stages': [
        stage('berkas', 'Registrasi akun dosen di kualifikasidikti', None, None, KD, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, KD),
    ],
    'documents': [],
    'files': [],
    'sources': [src('Kemdiktisaintek: Beasiswa SDM Pendidikan Tinggi', KD, 'Deskripsi IASP.')],
    'qc': 'Dicek dari laman resmi kualifikasidikti: beasiswa S3 di Austria, skema pendanaan bersama Indonesia-Austria. '
          'Syarat rinci ada di dalam sistem pendaftaran.',
}

ENTRIES = [
    frf, jispa_master, jispa_phd,
    diy_riset('sarjana', 'S1', 1000000, 35, 'skripsi/tugas akhir'),
    diy_riset('magister', 'S2', 1500000, 10, 'tesis'),
    diy_s1, lpdp_fr_master, lpdp_fr_doktor, acyls, berani_cerdas, elemenesia, yes, tut_wuri, iasp,
]


def per_level(entry, ages):
    """Split one program into one entry per level when the age limit differs per level."""
    import copy
    out = []
    for level, age in ages.items():
        clone = copy.deepcopy(entry)
        clone['slug'] = entry['slug'] + '-' + level.lower()
        clone['levels'] = [level]
        clone['fields']['maximum_age'] = age
        out.append(clone)
    return out


ENTRIES += per_level(caun, {'S2': 34, 'S3': 39}) + per_level(searca, {'S2': 40, 'S3': 45})


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        if entry['funding']['items']:
            check(entry)
        else:
            assert entry['stages'][-1]['kind'] == 'kirim' and 'Pengumuman' in entry['stages'][-1]['title'], entry['slug']
        if entry['fields'].get('scope') is None:
            entry['fields'].pop('scope', None)
    slugs = [entry['slug'] for entry in ENTRIES]
    assert len(set(slugs)) == len(slugs)
    by_slug = {entry['slug']: entry for entry in ENTRIES}
    rows = [by_slug.pop(e['slug'], e) for e in data['scholarships']]
    data['scholarships'] = rows + list(by_slug.values())
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch E ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
