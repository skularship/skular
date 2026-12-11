"""Tugas 2 batch H: sisa antrean dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_g.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# slug -> (levels to add, names to add). NL Scholarship is for bachelor's and master's alike (no class limit).
EXTEND = {}

# ---------------------------------------------------------------- Latvian State Scholarships (VIAA)

LV = 'https://www.viaa.gov.lv/en/latvian-state-scholarships'
LV_ST = 'https://www.viaa.gov.lv/en/studies'


def latvia(level):
    bachelor = level == 'S1'
    fields = {
        'institution': 'State Education Development Agency (VIAA), Latvia',
        'link': LV,
        'funding_type': 'tunjangan',
        'funding_summary': 'Beasiswa 1 tahun akademik (S1/S2 10 bulan, S3 11 bulan) untuk biaya kuliah atau tempat tinggal di Latvia.',
        'key_benefits': ['Beasiswa bulanan selama 1 tahun akademik', 'Bisa dipakai untuk biaya kuliah atau akomodasi dan makan',
                         'Bisa daftar ulang untuk 1 tahun lagi'],
        'requirement_tags': ['cv'],
        'usual_open_month': 2,
        'scope': 'luar_negeri',
    }
    if bachelor:
        fields['min_semester'] = 3
    return {
        'slug': 'latvia-state-' + level.lower(),
        'names': ['Latvian State Scholarships (VIAA)', 'Latvian State Scholarships'],
        'levels': [level],
        'confidence': 'sedang',
        'fields': fields,
        'funding': {'basis': 'per tahun akademik (maks 10 bulan; S3 11 bulan)', 'year': 2026,
                    'items': [item('Beasiswa bulanan VIAA', None, 'bulan', 'EUR',
                                   'Tidak cukup menutup semua biaya hidup di Latvia.', LV_ST)]},
        'stages': [
            stage('berkas', 'Minta confirmation letter dari kampus Latvia',
                  'Dibuat contact person kampus memakai template resmi.' +
                  (' Pelamar S1 sudah menyelesaikan minimal 1 tahun kuliah.' if bachelor else ''), None, LV_ST, after=False),
            stage('berkas', 'Isi formulir online dan unggah berkas', None, '2026: 1 Februari - 1 April', LV_ST, after=False),
            stage('kirim', 'Pengumuman keputusan lewat email', None, '2026: Juni', LV_ST),
        ],
        'documents': [
            doc('Confirmation letter kampus Latvia', 'Template resmi, dibuat contact person kampus.',
                'Only confirmation letter prepared by the contact person of the HEI using a unified template letter will be considered as valid',
                LV_ST),
            doc('CV format Europass', None, 'CV Europass template', LV_ST),
            doc('Study plan', 'Pakai formulir study plan dari VIAA.', 'Please use this study plan form', LV_ST),
        ] + ([doc('Ijazah S1 dan lampirannya', 'Untuk mahasiswa S2 tahun pertama.',
                  "First year Master's students must provide their bachelor diploma copy and its supplement", LV_ST)]
             if level == 'S2' else []),
        'files': [
            {'title': 'Unified template letter (confirmation letter)', 'url': 'https://www.viaa.gov.lv/en/media/17868/download?attachment', 'kind': 'formulir'},
            {'title': 'Study plan form', 'url': 'https://www.viaa.gov.lv/en/media/17874/download?attachment', 'kind': 'formulir'},
        ],
        'sources': [
            {'label': 'VIAA: Latvian state scholarships 2027/2028', 'url': LV, 'note': 'Indonesia termasuk negara yang boleh mendaftar (kelompok II).'},
            {'label': 'VIAA: Scholarships for studies', 'url': LV_ST, 'note': 'Syarat, durasi, berkas, jadwal siklus 2026.'},
        ],
        'qc': 'Dicek dari laman resmi VIAA: Indonesia ada di daftar negara 2027/2028 (kelompok II), beasiswa 1 tahun akademik, '
              'S1 minimal sudah 1 tahun kuliah, siklus 2026 dibuka 1 Feb - 1 Apr dan diputus Juni. Besaran per bulan ada di '
              'tabel yang tidak terbaca; jadwal 2027 belum diumumkan.',
    }


# ---------------------------------------------------------------- Danish Government Scholarships

DK = 'https://studyindenmark.dk/study-options/scholarships'

denmark = {
    'slug': 'danish-government',
    'names': ['Danish Government Scholarship', 'Danish Government Scholarships'],
    'levels': ['S2'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Kementerian Sains, Pendidikan Tinggi, dan Digital Denmark (lewat kampus)',
        'link': DK,
        'funding_type': 'parsial',
        'funding_summary': 'Bebas biaya kuliah penuh/sebagian dan/atau tunjangan hidup, dipilih langsung oleh kampus Denmark.',
        'key_benefits': ['Pembebasan biaya kuliah penuh atau sebagian', 'Bisa ditambah tunjangan biaya hidup',
                         'Diberikan kampus untuk mahasiswa full degree non-EU'],
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'ditentukan kampus', 'year': 2026,
                'items': [item('Pembebasan biaya kuliah dan/atau tunjangan hidup', None, None, 'DKK',
                               'Besaran ditentukan tiap kampus.', DK)]},
    'stages': [
        stage('berkas', 'Daftar program full degree di kampus Denmark',
              'Ikuti jalur beasiswa di laman admisi kampus pilihan; kampus seni (Artistic HEI) tidak termasuk.', None, DK,
              after=False),
        stage('kirim', 'Pengumuman dari kampus', None, None, DK),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'Study in Denmark: Scholarships', 'url': DK,
                 'note': 'Danish government scholarships for highly qualified non-EU/EEA students.'}],
    'qc': 'Dicek dari Study in Denmark (Kementerian Denmark): untuk warga non-EU/EEA di program full degree, dikelola dan '
          'dipilih tiap kampus, bisa berupa bebas biaya kuliah penuh/sebagian dan/atau tunjangan hidup. Syarat dan jadwal '
          'mengikuti kampus.',
}



# ---------------------------------------------------------------- TIPP (TICA, Thailand)

TIPP = 'https://tica-thaigov.mfa.go.th/en/content/tipp-2027'
TIPP_GL = 'https://image.mfa.go.th/mfa/0/GH2PYnujXi/เอกสาร/Guidelines_for_TIPP_2026_2.pdf'
TIPP_FULL = 'https://image.mfa.go.th/mfa/0/GH2PYnujXi/เอกสาร/List_of_countries-territories_eligible_for_Full-support_scholarship_1_1.pdf'

tipp = {
    'slug': 'tipp-tica',
    'names': ['Thailand International Postgraduate Programme (TIPP, TICA)', 'Thailand International Postgraduate Programme (TIPP)', 'TIPP'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Thailand International Cooperation Agency (TICA), Kemlu Thailand',
        'link': TIPP,
        'maximum_age': 45,
        'requires_language_test': True,
        'funding_type': 'penuh',
        'funding_summary': 'S2 di Thailand: kuliah, tiket PP, visa, tunjangan hidup 7.000 baht + akomodasi 7.000-9.000 baht/bulan, asuransi.',
        'key_benefits': ['Biaya kuliah dan asuransi', 'Tunjangan hidup 7.000 baht + akomodasi 7.000-9.000 baht per bulan',
                         'Tiket pesawat PP dan biaya visa (Indonesia penerima dukungan penuh)'],
        'requirement_tags': ['rekomendasi', 'surat_sehat'],
        'usual_open_month': 11,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'per bulan selama studi (1-2 tahun)',
        'year': 2026,
        'items': [
            item('Tunjangan hidup', 7000, 'bulan', 'THB', None, TIPP_GL),
            item('Tunjangan akomodasi', 7000, 'bulan', 'THB', '7.000 atau 9.000 baht per bulan.', TIPP_GL, amount_max=9000),
            item('Settlement allowance', 6000, 'sekali', 'THB', None, TIPP_GL),
            item('Biaya kuliah, asuransi, tiket PP, visa', None, None, 'THB', None, TIPP_GL),
        ],
    },
    'stages': [
        stage('berkas', 'Isi formulir online TIPP dan siapkan berkas',
              'Pilih program S2 dari daftar kursus TIPP; S1 relevan, bahasa Inggris baik, usia maks 45. Diutamakan pegawai pemerintah atau bidang terkait.',
              None, TIPP_GL, after=False),
        stage('berkas', 'Nominasi lewat National Focal Point (Kemlu/instansi pusat)',
              'Berkas asli + 2 salinan dikirim lewat Kedutaan Besar Thailand.', '2026: paling lambat 23 Februari', TIPP_GL, after=False),
        stage('kirim', 'Pengumuman penerima (Approved Candidates)', None, None, TIPP),
    ],
    'documents': [
        doc('Formulir aplikasi TIPP', 'Ditandatangani atasan dan National Focal Point.', 'TIPP application form', TIPP_GL),
        doc('Medical report formulir TICA', 'Surat sehat format lain tidak diterima.', 'Medical report', TIPP_GL),
        doc('Transkrip S1', None, "Transcript of Bachelor's degree", TIPP_GL),
        doc('Ijazah S1', None, "Certificate of Bachelor's degree", TIPP_GL),
        doc('3 surat rekomendasi', 'Satu orang per surat: dosen, atasan, atau pemberi kerja.', 'Recommendation Letter from at least 3 person', TIPP_GL),
        doc('Skor tes bahasa Inggris', 'TOEFL/IELTS sesuai syarat kampus, maks 2 tahun.', 'English test score (e.g. TOEFL, IELTS)', TIPP_GL),
    ],
    'files': [
        {'title': 'Guidelines for TIPP 2026', 'url': TIPP_GL, 'kind': 'panduan'},
        {'title': 'Daftar negara penerima dukungan penuh TIPP/AITC 2026', 'url': TIPP_FULL, 'kind': 'panduan'},
    ],
    'sources': [
        {'label': 'TICA: Guidelines for TIPP 2026', 'url': TIPP_GL, 'note': 'Syarat, 6 berkas wajib, tenggat 23 Feb 2026, tunjangan.'},
        {'label': 'TICA: daftar negara dukungan penuh 2026', 'url': TIPP_FULL, 'note': 'Indonesia termasuk penerima dukungan penuh.'},
    ],
    'qc': 'Dicek dari panduan resmi TIPP 2026 dan daftar negara TICA: Indonesia penerima dukungan penuh, usia maks 45, wajib '
          'nominasi National Focal Point, 6 berkas wajib, tenggat kedutaan 23 Feb 2026, tunjangan 7.000 + 7.000-9.000 baht/bulan.',
}

# ---------------------------------------------------------------- Beasiswa Pembangunan Jaya (IPB)

PJ = 'https://kemahasiswaan.ipb.ac.id/pembukaan-beasiswa-pembangunan-jaya'

pjaya = {
    'slug': 'pembangunan-jaya-ipb',
    'names': ['Beasiswa Pembangunan Jaya'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Pembangunan Jaya, lewat Direktorat Kemahasiswaan IPB University',
        'link': PJ,
        'minimum_value': 3.0,
        'min_semester': 5,
        'max_semester': 7,
        'campuses': ['Institut Pertanian Bogor'],
        'funding_type': 'parsial',
        'funding_summary': 'Beasiswa untuk mahasiswa S1 IPB semester 5 (lanjut semester 7). IPK 3,50, atau 3,00 bila tidak mampu.',
        'key_benefits': ['Bantuan beasiswa tahun akademik 2026-2027', 'Bisa berlanjut di semester 7 bagi penerima semester 5'],
        'usual_open_month': 9,
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'tahun akademik 2026-2027', 'year': 2026,
                'items': [item('Bantuan beasiswa', None, None, 'IDR', 'Besaran tidak tertulis di laman.', PJ)]},
    'stages': [
        stage('berkas', 'Daftar dan unggah berkas di studentportal.ipb.ac.id',
              'Semester 5 (atau semester 7 penerima sebelumnya), tidak cuti, tidak menerima beasiswa lain; IPK 3,50, atau 3,00 dengan surat penghasilan orang tua.',
              '2026: tenggat 24 September', PJ, after=False),
        stage('kirim', 'Pengumuman penerima', None, None, PJ),
    ],
    'documents': [
        doc('Kartu Tanda Mahasiswa (KTM)', None, 'Kartu Tanda Mahasiswa (KTM)', PJ),
        doc('KTP', None, 'Kartu Tanda Penduduk (KTP)', PJ),
        doc('Kartu Keluarga', None, 'Kartu Keluarga (KK)', PJ),
        doc('Transkrip nilai terakhir', None, 'Transkrip nilai terakhir', PJ),
        doc('Slip gaji / surat penghasilan orang tua / SKTM', None, 'Fotocopy slip gaji orangtua / surat keterangan penghasilan orangtua / SKTM', PJ),
        doc('Rencana studi/pekerjaan setelah lulus S1', 'Kertas A4, format bebas.', 'Membuat rencana studi / pekerjaan dibidang yang diminati oleh mahasiswa setelah lulus S1', PJ),
    ],
    'files': [],
    'sources': [{'label': 'Kemahasiswaan IPB: Pembukaan Beasiswa Pembangunan Jaya', 'url': PJ, 'note': 'Syarat, 6 berkas, tenggat 24 Sep 2026.'}],
    'qc': 'Dicek dari laman Direktorat Kemahasiswaan IPB: mahasiswa S1 IPB semester 5 (atau 7 penerima lanjutan), IPK 3,50 '
          'atau 3,00 bagi yang tidak mampu, tidak menerima beasiswa lain, tenggat 24 Sep 2026. Baris D4 tidak diisi (sumber hanya S1).',
}

# ---------------------------------------------------------------- Kartu Sarjana Jepara

JEP = 'https://berita.jepara.go.id/pemkab-jepara-beri-bantuan-pendidikan-mahasiswa-rp15-juta-per-semester/'

jepara = {
    'slug': 'kartu-sarjana-jepara',
    'names': ['Kartu Sarjana Jepara', 'Program Kartu Sarjana Jepara'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Pemerintah Kabupaten Jepara (Disdikpora)',
        'link': JEP,
        'maximum_age': 23,
        'funding_type': 'parsial',
        'funding_summary': 'Bantuan Rp1,5 juta per semester sampai semester 8 untuk mahasiswa asal Jepara (prasejahtera, prestasi, tahfidz).',
        'key_benefits': ['Rp1.500.000 per semester hingga semester 8', 'Tiga jalur: prasejahtera, prestasi, tahfidz minimal 10 juz'],
        'usual_open_month': 6,
        'provinces': ['Jawa Tengah'],
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'per semester sampai semester 8', 'year': 2026,
                'items': [item('Bantuan biaya kuliah', 1500000, 'semester', 'IDR', 'Hingga semester delapan.', JEP)]},
    'stages': [
        stage('berkas', 'Daftar online sesuai jalur',
              'Mahasiswa asal Jepara (KTP Jepara), usia maks 23, tidak menerima beasiswa lain. Jalur prestasi: sertifikat min. kabupaten; tahfidz: min. 10 juz.',
              '2026: 1-30 Juni', JEP, after=False),
        stage('berkas', 'Verifikasi administrasi', None, '2026: Juli', JEP, after=True),
        stage('kirim', 'Pengumuman penetapan penerima', 'Penyaluran bantuan Agustus.', '2026: Juli', JEP),
    ],
    'documents': [
        doc('KTP Jepara', None, 'KTP Jepara', JEP),
        doc('Kartu keluarga', None, 'kartu keluarga', JEP),
        doc('Surat aktif kuliah', None, 'surat aktif kuliah', JEP),
        doc('Kartu hasil studi', None, 'kartu hasil studi', JEP),
        doc('Pas foto', None, 'pas foto', JEP),
        doc('Rekening aktif Bank Jateng', None, 'rekening aktif Bank Jateng', JEP),
        doc('Sertifikat kejuaraan min. tingkat kabupaten', 'Khusus jalur prestasi.', 'sertifikat kejuaraan minimal tingkat kabupaten', JEP, required=False),
        doc('Sertifikat hafalan min. 10 juz', 'Khusus jalur tahfidz.', 'sertifikat hafalan minimal 10 juz', JEP, required=False),
    ],
    'files': [],
    'sources': [{'label': 'Kabar Jepara (Diskominfo Pemkab Jepara), 29 Mei 2026', 'url': JEP, 'note': 'Besaran, syarat, berkas, jadwal 2026.'}],
    'qc': 'Dicek dari portal berita resmi Pemkab Jepara: Rp1,5 juta/semester sampai semester 8, usia maks 23, tiga jalur, '
          'daftar 1-30 Juni 2026, verifikasi dan penetapan Juli, penyaluran Agustus 2026.',
}

# ---------------------------------------------------------------- GrabScholar (Kuliah S1)

GRAB = 'https://www.benihbaik.com/beasiswa-grab'

grab = {
    'slug': 'grabscholar-kuliah',
    'names': ['Beasiswa Grab Kuliah', 'GrabScholar', 'Beasiswa GrabScholar'],
    'levels': ['S1'],
    'confidence': 'rendah',
    'fields': {
        'institution': 'Grab Indonesia bersama BenihBaik.com',
        'link': GRAB,
        'funding_type': 'parsial',
        'funding_summary': 'Bantuan biaya pendidikan (tunai, sekali, cair bertahap), biaya hidup, pengembangan diri, dan peluang magang di Grab.',
        'key_benefits': ['Bantuan biaya pendidikan dan biaya hidup', 'Pengembangan diri dan peluang magang di Grab',
                         'Terbuka untuk keluarga Mitra Grab dan masyarakat umum'],
        'usual_open_month': 6,
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'sekali, dicairkan bertahap', 'year': 2026,
                'items': [item('Bantuan biaya pendidikan tunai', None, 'sekali', 'IDR', 'Besaran tidak tertulis di laman.', GRAB)]},
    'stages': [
        stage('berkas', 'Registrasi lewat BenihBaik.com', 'Mahasiswa S1 di kampus mitra; keluarga Mitra Grab atau umum.', '2026: 17 Juni - 31 Juli', GRAB, after=False),
        stage('berkas', 'Seleksi administrasi', None, '2026: 1 Agustus - 6 November', GRAB, after=True),
        stage('kirim', 'Pengumuman penerima beasiswa', None, '2026: 1 Desember', GRAB),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'BenihBaik.com: GrabScholar 2026', 'url': GRAB, 'note': 'Manfaat dan alur 2026; syarat S1 rinci tidak terbaca.'}],
    'qc': 'Dicek dari laman resmi GrabScholar 2026 (BenihBaik.com): terbuka untuk S1, alur 17 Jun - 31 Jul, seleksi sampai 6 Nov, '
          'pengumuman 1 Des 2026. Syarat khusus S1 tidak terbaca, jadi keyakinan rendah. Baris D4 tidak diisi.',
}

# ---------------------------------------------------------------- SEMESTA SEVIMA

SEM = 'https://maukuliah.id/beasiswa-semesta'

semesta = {
    'slug': 'semesta-sevima',
    'names': ['Beasiswa SEMESTA SEVIMA', 'SEMESTA - Tech Career Academy by SEVIMA', 'Beasiswa SEMESTA'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'PT Sentra Vidya Utama (SEVIMA)',
        'link': SEM,
        'requires_interview': True,
        'funding_type': 'penuh',
        'funding_summary': 'Kuliah S1 IT dibiayai penuh sampai lulus sambil bekerja di SEVIMA dengan gaji setara UMR + tunjangan.',
        'key_benefits': ['Biaya kuliah S1 penuh hingga lulus', 'Bekerja di SEVIMA sejak hari pertama, gaji setara UMR', 'Mentor praktisi IT'],
        'requirement_tags': ['wawancara'],
        'estimated_quota': 10,
        'study_fields': ['teknologi'],
        'scope': 'dalam_negeri',
    },
    'funding': {'basis': 'sampai lulus S1', 'year': 2026,
                'items': [item('Biaya kuliah S1 penuh', None, None, 'IDR', None, SEM),
                          item('Gaji setara UMR + tunjangan', None, 'bulan', 'IDR', None, SEM)]},
    'stages': [
        stage('berkas', 'Isi formulir pendaftaran', 'WNI, kelas 12 atau lulusan SMA/SMK, tidak terikat beasiswa lain, minat kuat programming.', None, SEM, after=False),
        stage('tes', 'CBT', None, None, SEM, after=True),
        stage('lainnya', 'Hackathon', None, None, SEM, after=True),
        stage('wawancara', 'Wawancara', None, None, SEM, after=True),
        stage('kirim', 'Pengumuman dan penganugerahan', None, 'Batch 8: 28 Oktober 2026', SEM),
    ],
    'documents': [],
    'files': [],
    'sources': [{'label': 'maukuliah.id: Beasiswa SEMESTA', 'url': SEM, 'note': 'Benefit, syarat, seleksi, Batch 8 (10 awardee).'}],
    'qc': 'Dicek dari laman resmi SEMESTA (SEVIMA): S1 Sistem Informasi/Ilmu Komputer, kuliah penuh + kerja bergaji UMR, '
          'syarat kelas 12/lulusan SMA/SMK, seleksi CBT-hackathon-wawancara, Batch 8 menerima 10 awardee (28 Okt 2026).',
}

# ---------------------------------------------------------------- Ernst Mach Grant ASEA-UNINET (Full PhD)

EM = 'https://oead.at/en/study-research-teaching/overview-grants-and-scholarships/ernst-mach-grant/faq-ernst-mach-grant-asea-uninet'

ernst = {
    'slug': 'ernst-mach-asea-uninet',
    'names': ['Ernst Mach Grant ASEA-UNINET', 'Ernst Mach Grant - ASEA-UNINET'],
    'levels': ['S3'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'OeAD (Agency for Education and Internationalisation), Austria',
        'link': EM,
        'maximum_age': 35,
        'requires_interview': True,
        'requires_language_test': True,
        'funding_type': 'tunjangan',
        'funding_summary': 'Full PhD Grant di kampus mitra ASEA-UNINET Austria, maks 36 bulan, untuk WNI usia maks 35.',
        'key_benefits': ['Beasiswa bulanan untuk S3 penuh maks 36 bulan', 'Kampus mitra ASEA-UNINET di Austria'],
        'requirement_tags': ['rekomendasi', 'proposal', 'wawancara'],
        'usual_open_month': 1,
        'scope': 'luar_negeri',
    },
    'funding': {'basis': 'per bulan, maks 36 bulan', 'year': 2027,
                'items': [item('Beasiswa bulanan', None, 'bulan', 'EUR', 'Tarif tetap, tidak bisa dinaikkan.', EM)]},
    'stages': [
        stage('berkas', 'Dapatkan konfirmasi supervisi profesor Austria',
              'Dari profesor penuh/associate di kampus mitra ASEA-UNINET Austria; maks 6 bulan saat mendaftar.', None, EM, after=False),
        stage('berkas', 'Daftar online: proposal riset, rekomendasi, bukti bahasa Inggris B2/C1', None, '2027: tenggat 1 Maret', EM, after=False),
        stage('wawancara', 'Evaluasi ahli dan wawancara ASEA-UNINET', None, None, EM, after=True),
        stage('kirim', 'Pengumuman lewat email', None, None, EM),
    ],
    'documents': [
        doc('Surat konfirmasi supervisi (Letter of Invitation)', 'Kop, tanggal, tanda tangan, maks 6 bulan.', 'consent letter of supervision', EM),
        doc('Surat rekomendasi', 'Satu dari kampus anggota ASEA-UNINET di Indonesia; bukan dari supervisor Austria.', 'Letters of Recommendation', EM),
        doc('Bukti bahasa Inggris B2/C1', 'Maks 1 tahun.', 'proof of very good English language proficiency', EM),
        doc('Research proposal', None, 'Research Proposal', EM),
    ],
    'files': [],
    'sources': [{'label': 'OeAD: FAQ Ernst Mach Grant ASEA-UNINET 2027/2028', 'url': EM, 'note': 'Eligibilitas, usia, berkas, seleksi.'}],
    'qc': 'Dicek dari FAQ resmi OeAD untuk tahun akademik 2027/2028 dan daftar program OeAD: WNI termasuk, Full PhD maks 36 '
          'bulan, usia maks 35, kampus mitra ASEA-UNINET, tenggat 1 Maret 2027. Besaran bulanan tidak tertulis di FAQ.',
}

NEW = [latvia('S1'), latvia('S2'), latvia('S3'), denmark, tipp, pjaya, jepara, grab, semesta, ernst]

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
