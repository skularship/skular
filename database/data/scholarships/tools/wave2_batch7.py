"""Gelombang 2 batch 7: jenjang S2/S3 untuk program yang sudah ada di S1 (riset 2026-12-11, sumber resmi).

Nama baris sama persis dengan baris S1 (Chinese Government Scholarship (China-Indonesia), Türkiye Bursları,
Stipendium Hungaricum), jadi S2/S3 bergabung ke kartu yang sama sebagai badge jenjang, bukan kartu baru.

Jalankan: python3 wave2_batch7.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# ---------------------------------------------------------------- Chinese Government Scholarship S2/S3

CGS = 'https://id.china-embassy.gov.cn/eng/whjy/lxxx/202610/t20261027_12047772.htm'
CGS_PDF = 'https://id.china-embassy.gov.cn/whjy/Study_China/202610/P020261027634896536750.pdf'


def cgs(level):
    master = level == 'S2'
    label = 'S2' if master else 'S3'
    age = 35 if master else 40
    return {
        'slug': 'chinese-government-' + ('master' if master else 'doktor'),
        'names': ['Chinese Government Scholarship (China-Indonesia)', 'Chinese Government Scholarship',
                  'China-Indonesia Scholarship in Higher Education Program'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Chinese Government Scholarship (China-Indonesia)', 'location': 'Tiongkok', 'link': CGS},
        'distinct': ['Confucius', 'Chinese Language', 'Belt and Road'],
        'fields': {
            'institution': 'Pemerintah Tiongkok (CSC) lewat Kedubes RRT Jakarta',
            'link': CGS,
            'maximum_age': age - 1,
            'requires_essay': False,
            'requires_interview': False,
            'requires_language_test': True,
            'funding_type': 'penuh',
            'funding_summary': f'Beasiswa penuh {label} di Tiongkok, tidak termasuk tiket pesawat internasional.',
            'key_benefits': [
                'Beasiswa penuh (full scholarship)',
                'Tidak termasuk biaya perjalanan internasional',
                '20 kursi program China-Indonesia untuk S1, S2, dan S3',
            ],
            'requirement_tags': ['proposal', 'rekomendasi', 'loa_conditional', 'ielts', 'toefl_ibt', 'surat_sehat'],
            'usual_open_month': 10,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': f'beasiswa penuh selama studi {label}',
            'year': 2027,
            'items': [
                item('Beasiswa penuh', None, None, 'CNY', 'Tidak termasuk biaya perjalanan internasional.', CGS),
            ],
        },
        'stages': [
            stage('berkas', 'Minta pre-admission dari kampus tujuan',
                  'Hubungi kampus atau profesor di Tiongkok dan dapatkan minimal satu pre-admission notice atau invitation letter. '
                  'Prioritas jurusan: kelautan, kedokteran, kesehatan, pariwisata, pendidikan.',
                  'Sebelum 14 Februari 2027', CGS, after=False),
            stage('berkas', 'Daftar online di campuschina.org',
                  f'Kode agensi Indonesia 3602. Usia di bawah {age} tahun, sudah lulus {"S1" if master else "S2"}. Kelas berbahasa '
                  'Mandarin butuh HSK 4; kelas berbahasa Inggris pakai IELTS/TOEFL sesuai syarat kampus.',
                  '27 Oktober 2026-14 Februari 2027', CGS, after=False),
            stage('lainnya', 'Kedubes meneruskan ke CSC untuk seleksi akhir', None, '15 Februari-1 Maret 2027', CGS, after=True),
            stage('kirim', 'Pengumuman hasil di sistem CSC', 'Penerima mengunduh admission notice dan formulir visa JW201.',
                  'Juli-Agustus 2027', CGS),
        ],
        'documents': [
            doc('Formulir aplikasi CGS', 'Bahasa Mandarin atau Inggris.',
                'Application Form for Chinese Government Scholarship (in Chinese or English).', CGS),
            doc('Paspor (halaman data)', 'Masa berlaku minimal 12 bulan dari awal studi.',
                'Applicants are required to submit a clear scanned copy of the information page of their ordinary passports.', CGS),
            doc(f'Ijazah {"S1" if master else "S2"} terlegalisasi notaris', 'Yang belum lulus: surat keterangan status mahasiswa.',
                'Notarized highest diploma: Prospective diploma winners must submit official proof of student status by their current school.', CGS),
            doc('Transkrip nilai', 'Terjemahan Mandarin/Inggris tersertifikasi bila bukan dua bahasa itu.',
                'Transcripts in languages other than Chinese or English must be attached with notarized Chinese or English translations.', CGS),
            doc('Sertifikat bahasa (HSK 4 atau IELTS/TOEFL)', 'HSK 4 untuk kelas berbahasa Mandarin; IELTS/TOEFL sesuai syarat kampus.',
                "Applicants for master's, doctoral, general scholar, and senior scholar programs taught in Chinese must submit a valid HSK score report",
                CGS),
            doc('Pre-admission notice atau invitation letter', 'Minimal satu dari kampus yang kamu lamar.',
                'All applicants must provide a pre-admission document issued by the universities applying.', CGS),
            doc('Study plan atau research proposal', 'Bahasa Mandarin atau Inggris, minimal 800 kata.',
                'A Study Plan or Research Proposal in Chinese or English.', CGS),
            doc('2 surat rekomendasi dari profesor', 'Dari profesor atau associate professor, bahasa Mandarin atau Inggris.',
                'Applicants for graduate programs or senior scholar programs must submit two letters of recommendation in Chinese or English from '
                'professors or associate professors.', CGS),
            doc('Foreigner Physical Examination Form', 'Hasil berlaku 6 bulan; semua item wajib terisi dan dicap rumah sakit.',
                'Applicants planning to stay in China for more than 6 months must submit a photocopy of the Foreigner Physical Examination Form '
                'completed in English', CGS),
            doc('SKCK', 'Diterbitkan kepolisian, biasanya maksimal 6 bulan sebelum mendaftar.',
                'Non-criminal record report. The applicant shall submit a valid certificate of Non-Criminal Record issued by the local public '
                'security authority', CGS),
            doc('Portofolio karya (jurusan seni/desain)', None,
                'To apply for art or design related majors, applicants could submit their own works', CGS, required=False),
        ],
        'files': [{'title': 'Pengumuman Kedubes RRT: CGS 2027/2028 (PDF)', 'url': CGS_PDF, 'kind': 'pengumuman'}],
        'sources': [
            {'label': 'Kedubes RRT di Jakarta: 2027/2028 Chinese Government Scholarship Application', 'url': CGS,
             'note': 'Kuota, syarat usia per jenjang, HSK, berkas, jadwal 2027.'},
        ],
        'dates': {'opening_date': '2026-10-27', 'closing_date': '2027-02-14'},
        'qc': (f'Dicek dari pengumuman Kedubes RRT 27 Okt 2026: usia di bawah {age} ({label}), HSK 4 untuk kelas Mandarin, 13 berkas, '
               'jadwal 14 Feb 2027, kuota 20 bersama S1-S3. Besaran stipend S2/S3 tidak tertulis di pengumuman, jadi tidak diisi.'),
    }


# ---------------------------------------------------------------- Türkiye Bursları S2/S3

TB = 'https://www.turkiyeburslari.gov.tr'
TB_FULL = TB + '/fulltimeprograms'
TB_CRIT = TB + '/scholarshipsprograms'
TB_CAL = TB + '/calendar'
TB_EVAL = TB + '/evaluationandselectionprocess'
TB_STEPS = TB + '/applysteps'
TB_WHY = TB + '/whyturkiyescholarships'
NOT_HEALTH = ['sains', 'teknologi', 'teknik', 'pertanian', 'ekonomi_bisnis', 'sosial_hukum', 'humaniora', 'pendidikan', 'agama',
              'seni_desain']


def tb(level):
    master = level == 'S2'
    label = 'S2' if master else 'S3'
    age = 30 if master else 35
    stipend = 9500 if master else 13000
    tags = ['esai', 'wawancara'] + ([] if master else ['proposal'])
    documents = [
        doc('KTP atau paspor', None, 'A valid identity document, ID card or passport', TB_STEPS),
        doc('Pas foto terbaru', 'Diambil maksimal 1 tahun terakhir.', 'A photograph of the candidate taken within the last 1 year', TB_STEPS),
        doc(f'Ijazah {"S1" if master else "S2"} atau surat keterangan lulus', 'Boleh yang lulus akhir tahun ajaran ini (sebelum Agustus).',
            'Diploma or temporary graduation certificate', TB_STEPS),
        doc('Transkrip nilai', 'Nilai minimal 75%.', 'Transcript', TB_STEPS),
        doc('Hasil ujian nasional (bila ada)', None, 'National exam results (if any)', TB_STEPS, required=False),
        doc('Skor GRE/GMAT (bila diminta program)', None,
            'International exam results (GRE, GMAT, SAT, etc.) if required by the chosen university or program', TB_STEPS, required=False),
        doc('Sertifikat bahasa (bila diminta program)', 'Untuk program berbahasa Inggris atau bahasa lain.',
            'International language test results such as TOEFL, DELF if required by the chosen university or program', TB_STEPS,
            required=False),
    ]
    if not master:
        documents.append(doc('Proposal riset dan contoh tulisan risetmu', None,
                             'A proposal for a research topic and a written example of the research you have carried out (only for PhD applications)',
                             TB_STEPS))
    return {
        'slug': 'turkiye-burslari-' + ('master' if master else 'doktor'),
        'names': ['Türkiye Bursları', 'Turkiye Burslari', 'Türkiye Scholarships', 'Turkiye Scholarships'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Türkiye Bursları', 'location': 'Turki', 'link': TB_FULL},
        'distinct': ['IsDB'],
        'fields': {
            'institution': 'Pemerintah Turki (YTB)',
            'link': TB_FULL,
            'maximum_age': age - 1,
            'requires_essay': True,
            'requires_interview': True,
            'requires_language_test': False,
            'funding_type': 'penuh',
            'funding_summary': f'Kuliah gratis, akomodasi, asuransi, tiket pesawat, kursus bahasa Turki, stipend {stipend:,} TL/bulan.'.replace(',', '.'),
            'key_benefits': [
                f'Stipend {stipend:,} TL per bulan'.replace(',', '.'),
                'Uang kuliah dan asuransi kesehatan ditanggung',
                'Asrama tahun pertama, lalu tunjangan sewa 5.000-6.000 TL/bulan',
                'Tiket pesawat awal studi dan saat lulus, kursus bahasa Turki 1 tahun',
            ],
            'requirement_tags': tags,
            'study_fields': NOT_HEALTH,
            'usual_open_month': 1,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': f'per bulan selama studi {label}',
            'year': 2026,
            'items': [
                item('Stipend bulanan', stipend, 'bulan', 'TRY', None, TB_WHY),
                item('Tunjangan sewa rumah (mulai tahun kedua)', 5000, 'bulan', 'TRY', '6.000 TL untuk Istanbul dan Ankara.', TB_WHY,
                     amount_max=6000),
                item('Uang kuliah, asuransi, tiket pesawat, kursus bahasa Turki', None, None, 'TRY', None, TB_FULL),
            ],
        },
        'stages': [
            stage('berkas', 'Daftar online di TBBS',
                  f'Usia di bawah {age} tahun, nilai minimal 75%. Pilih sampai 12 program; bidang kesehatan tidak dibuka untuk S2/S3. '
                  'Tulis letter of intent yang menjelaskan minat dan tujuan kariermu.',
                  '10 Januari-20 Februari (setiap tahun)', TB_FULL, after=False),
            stage('lainnya', 'Penilaian awal dan evaluasi komite ahli',
                  'Dicek nilai, usia, dan berkas, lalu dinilai dari prestasi akademik, minat, tujuan karier, letter of intent, dan kegiatan sosial.',
                  'Maret-April', TB_EVAL, after=True),
            stage('wawancara', 'Wawancara', 'Sekitar 15-30 menit oleh akademisi dan ahli. Bawa semua dokumen pendidikan terakhirmu.',
                  'April-Juni', TB_EVAL, after=True),
            stage('kirim', 'Pengumuman hasil', 'Penerima menjalani proses awal di Agustus dan berangkat ke Turki di September.',
                  'Awal Agustus', TB_CAL),
        ],
        'documents': documents,
        'files': [],
        'sources': [
            {'label': 'Türkiye Scholarships: Full-Time Scholarships', 'url': TB_FULL, 'note': 'Cakupan, stipend, periode daftar tiap tahun.'},
            {'label': 'Türkiye Scholarships: Criteria & Scholarship Programs', 'url': TB_CRIT, 'note': 'Nilai minimal 75%, batas usia.'},
            {'label': 'Türkiye Scholarships: Application Calendar', 'url': TB_CAL, 'note': 'Kalender seleksi.'},
            {'label': 'Türkiye Scholarships: Evaluation and Selection Process', 'url': TB_EVAL, 'note': 'Tahap seleksi dan wawancara.'},
            {'label': 'Türkiye Scholarships: 5 Steps to Application', 'url': TB_STEPS, 'note': 'Berkas.'},
            {'label': 'Türkiye Scholarships: Why Türkiye Scholarships?', 'url': TB_WHY, 'note': 'Stipend dan tunjangan sewa.'},
        ],
        'dates': {'opening_date': '2027-01-10', 'closing_date': '2027-02-20'},
        'qc': (f'Dicek dari situs resmi YTB: usia di bawah {age}, nilai minimal 75%, stipend {stipend} TL, tunjangan sewa 5.000/6.000 TL, '
               'kalender, tahap, berkas. Tanggal 2027 dari periode tetap "10 Januari-20 Februari setiap tahun" di situs resmi; '
               'pengumuman 2027 belum terbit.'),
    }


# ---------------------------------------------------------------- Stipendium Hungaricum S2/S3

SH_APPLY = 'https://stipendiumhungaricum.hu/apply/'
SH_ABOUT = 'https://stipendiumhungaricum.hu/about/'
SH_INDO = 'https://stipendiumhungaricum.hu/partners/?partner=indonesia'
SH_DOCS_MA = 'https://stipendiumhungaricum.hu/wp-content/uploads/2026/12/document-for-applicants-ba-ma-otm_27.pdf'
SH_DOCS_PHD = 'https://stipendiumhungaricum.hu/wp-content/uploads/2026/12/document-for-applicants-phd_27.pdf'
SH_CHECK = 'https://stipendiumhungaricum.hu/wp-content/uploads/2026/12/Checklist_2027.pdf'


def sh(level):
    master = level == 'S2'
    label = 'S2' if master else 'S3'
    src = SH_DOCS_MA if master else SH_DOCS_PHD
    documents = [
        doc('Formulir aplikasi online + foto terbaru', 'Diisi dalam bahasa Inggris; foto maksimal 2 tahun terakhir.',
            'the applicants must fill out and save all requested information on the online application form in English', src),
        doc('Motivation letter', 'Minimal 1 halaman, Times New Roman 12, dalam bahasa program yang dipilih.',
            'minimum 1 page, typed in Times New Roman 12', src),
        doc('Bukti kemampuan bahasa', 'Level minimal ditentukan kampus tujuan.',
            'scanned copy of the original proof of language proficiency, with a minimum level determined by the Host Institution', src),
        doc('Transkrip nilai dan terjemahannya', None,
            'copy of the original transcript of records regarding all academic semesters or school years completed during previous studies', src),
        doc('Paspor atau KTP', 'Bila belum punya paspor, unggah KTP.', 'in case the applicants do not yet have a passport, they should upload'
            if master else 'in case the applicant does not yet have a passport, they should upload', src),
        doc('Surat keterangan sehat (untuk penerima)', 'Dibawa ke Hongaria, diterbitkan tidak sebelum 1 November 2026.',
            'the medical certificate of satisfactory health condition must be issued and signed by a physician' if master
            else 'the medical certificates of satisfactory health condition must be issued and signed by a physician', src, required=False),
    ]
    if master:
        documents.insert(3, doc('Ijazah S1 dan terjemahannya', None,
                                'master-level programmes: scanned copy of the original bachelor’s degree certificate or equivalent AND its translation',
                                src))
    else:
        documents.insert(3, doc('Ijazah S2 dan terjemahannya', None,
                                'scanned copy of the original master degree certificate or equivalent AND its translation', src))
        documents += [
            doc('Research plan', 'Minimal 2 halaman, dicek plagiarisme oleh kampus.',
                'The work plan must indicate the resources used, the document is checked by the universities for plagiarism', src),
            doc('Surat rekomendasi akademik', 'Dari dosen pembimbing lama atau saat ini yang bergelar doktor/ilmiah.',
                'a signed Letter of Recommendation from the applicant’s former or current academic tutor or supervisor', src),
            doc('Statement of the Supervisor (bila diminta)', 'Pernyataan calon pembimbing di Hongaria, paling lambat 15 Maret 2027.',
                'a statement by the supervisor at the proposed Host Institution declaring that the supervisor undertakes to supervise', src,
                required=False),
        ]
    stages = [
        stage('berkas', 'Daftar dan unggah berkas di sistem online',
              'Pelamar Indonesia tidak perlu daftar terpisah ke mitra pengirim (Kemdiktisaintek); cukup lewat sistem online. '
              'Dosen tetap menambah surat izin dari kampus dan NIDN.',
              'Tenggat 15 Januari 2027 pukul 14.00 CET', src, after=False),
    ]
    if not master:
        stages.append(stage('berkas', 'Unggah Statement of Supervisor (bila diminta)',
                            'Bila belum ada saat tenggat, unggah dulu surat pernyataan akan menyusulkannya.', 'Paling lambat 15 Maret 2027',
                            src, after=True))
    stages += [
        stage('lainnya', 'Cek teknis dan nominasi', 'Hanya pelamar yang dinominasikan yang lanjut.', 'Sampai akhir Februari (pola 2026)',
              SH_APPLY, after=True),
        stage('tes', 'Seleksi masuk oleh kampus tujuan', 'Ujian masuk kampus berlangsung setelah tenggat.', 'Maret-Mei', SH_APPLY,
              after=True),
        stage('kirim', 'Pengumuman hasil seleksi', None, 'Akhir Juni (pola 2026)', SH_APPLY),
    ]
    if master:
        summary = 'Bebas uang kuliah, stipend HUF 43.700/bulan, asrama atau HUF 40.000/bulan, asuransi kesehatan.'
        benefits = ['Bebas uang kuliah', 'Stipend HUF 43.700 per bulan, 12 bulan setahun', 'Asrama gratis atau HUF 40.000 per bulan',
                    'Asuransi kesehatan']
        stipend = item('Stipend bulanan', 43700, 'bulan', 'HUF', '12 bulan setahun sampai studi selesai.', SH_ABOUT)
    else:
        summary = 'Bebas uang kuliah, stipend HUF 140.000-180.000/bulan, asrama atau HUF 40.000/bulan, asuransi.'
        benefits = ['Bebas uang kuliah', 'Stipend HUF 140.000 per bulan (4 semester pertama), lalu HUF 180.000',
                    'Asrama gratis atau HUF 40.000 per bulan', 'Asuransi kesehatan']
        stipend = item('Stipend bulanan', 140000, 'bulan', 'HUF', 'HUF 140.000 di fase pertama (4 semester), HUF 180.000 di fase kedua.',
                       SH_ABOUT, amount_max=180000)
    return {
        'slug': 'stipendium-hungaricum-' + ('master' if master else 'doktor'),
        'names': ['Stipendium Hungaricum', 'Stipendium Hungaricum Scholarship', 'Beasiswa Stipendium Hungaricum'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Stipendium Hungaricum', 'location': 'Hongaria', 'link': SH_APPLY},
        'distinct': ['Dissertation'],
        'fields': {
            'institution': 'Pemerintah Hongaria (Tempus Public Foundation)',
            'link': SH_APPLY,
            'requires_essay': True,
            'requires_interview': False,
            'requires_language_test': True,
            'funding_type': 'penuh',
            'funding_summary': summary,
            'key_benefits': benefits,
            'requirement_tags': ['esai', 'surat_sehat'] + ([] if master else ['proposal', 'rekomendasi']),
            'usual_open_month': 11,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': f'per bulan selama studi {label}',
            'year': 2026,
            'items': [
                stipend,
                item('Kontribusi akomodasi', 40000, 'bulan', 'HUF', 'Atau kamar asrama gratis.', SH_ABOUT),
                item('Asuransi kesehatan tambahan', 65000, 'tahun', 'HUF', 'Plus layanan kesehatan sesuai hukum Hongaria.', SH_ABOUT),
            ],
        },
        'stages': stages,
        'documents': documents,
        'files': [
            {'title': f'Daftar berkas pelamar {"BA/MA" if master else "PhD"} 2027/2028 (PDF)', 'url': src, 'kind': 'panduan'},
            {'title': 'Checklist berkas 2027 (PDF)', 'url': SH_CHECK, 'kind': 'panduan'},
        ],
        'sources': [
            {'label': f'Stipendium Hungaricum: Documents for {"all" if master else "doctoral"} applicants 2027/2028', 'url': src,
             'note': 'Berkas dan tenggat 15 Januari 2027.'},
            {'label': 'Stipendium Hungaricum: About', 'url': SH_ABOUT, 'note': 'Besaran stipend, akomodasi, asuransi.'},
            {'label': 'Stipendium Hungaricum: Sending Partner Indonesia', 'url': SH_INDO,
             'note': f'Indonesia membuka studi penuh {label} semua bidang; tanpa pendaftaran terpisah.'},
            {'label': 'Stipendium Hungaricum: Apply', 'url': SH_APPLY, 'note': 'Linimasa seleksi (pola 2026) dan FAQ ujian masuk.'},
        ],
        'dates': {'opening_date': None, 'closing_date': '2027-01-15'},
        'qc': (f'Dicek dari situs resmi SH: daftar berkas 2027/2028 ({label}), tenggat 15 Jan 2027, besaran stipend di halaman About, '
               'Indonesia membuka S2/S3 semua bidang. Tanggal buka 2027/2028 belum diumumkan (berita 26 Nov 2026: "opening soon"); '
               'tahap setelah tenggat memakai pola 2026.'),
    }


ENTRIES = [cgs('S2'), cgs('S3'), tb('S2'), tb('S3'), sh('S2'), sh('S3')]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    known = {entry['slug'] for entry in data['scholarships']}
    for entry in ENTRIES:
        check(entry)
        assert entry['slug'] not in known, entry['slug']
        assert len(entry['fields']['funding_summary']) <= 120, entry['fields']['funding_summary']
        for benefit in entry['fields']['key_benefits']:
            assert len(benefit) <= 120, benefit
        data['scholarships'].append(entry)
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(len(ENTRIES), 'entri ditambah;', len(data['scholarships']), 'total')


if __name__ == '__main__':
    main(sys.argv[1])
