"""Gelombang 2 batch 5: entri curated.json dari sumber resmi (riset 2026-12-10).

Jalankan: python3 wave2_batch5.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

DAAD_DB = 'https://www2.daad.de/deutschland/stipendium/datenbank/en/21148-scholarship-database/'

# ---------------------------------------------------------------- DAAD EPOS

EPOS = DAAD_DB + '?status=3&origin=5&detail=50076777'
EPOS_LIST = ('https://static.daad.de/media/daad_de/pdfs_nicht_barrierefrei/in-deutschland-studieren-forschen-lehren/'
             'daad_epos_deadlines.pdf')
EPOS_CHECKLIST = ('https://static.daad.de/media/daad_de/pdfs_nicht_barrierefrei/in-deutschland-studieren-forschen-lehren/'
                  'epos_checkliste.pdf')
EPOS_FAQ = 'https://static.daad.de/media/daad_de/pdfs_nicht_barrierefrei/in-deutschland-studieren-forschen-lehren/epos_faq_en.pdf'

DAAD_EPOS = {
    'slug': 'daad-epos',
    'names': ['DAAD EPOS', 'Beasiswa DAAD EPOS', 'EPOS DAAD', 'DAAD EPOS Scholarship', 'Development-Related Postgraduate Courses (EPOS)',
              'DAAD Development-Related Postgraduate Courses', 'Development-Related Postgraduate Courses'],
    'levels': ['S2'],
    'confidence': 'tinggi',
    'create': {'name': 'DAAD EPOS (Development-Related Postgraduate Courses)', 'location': 'Jerman', 'link': EPOS},
    'distinct': ['Research Grants', 'Doctoral Programmes', 'One-Year', 'Short-Term', 'Helmut-Schmidt', 'Hilde Domin', 'In-Country',
                 'In-Region', 'STEM'],
    'fields': {
        'institution': 'DAAD (Deutscher Akademischer Austauschdienst)',
        'link': EPOS,
        'requires_essay': True,
        'requires_interview': False,
        'requires_language_test': True,
        'funding_type': 'tunjangan',
        'funding_summary': 'Tunjangan EUR 992/bulan, asuransi, dan tunjangan perjalanan selama 12-42 bulan.',
        'key_benefits': [
            'Tunjangan bulanan EUR 992 untuk jenjang master',
            'Asuransi kesehatan, kecelakaan, dan tanggung gugat',
            'Tunjangan perjalanan; bisa ada subsidi sewa dan tunjangan keluarga',
        ],
        'requirement_tags': ['esai', 'rekomendasi', 'cv', 'ielts', 'toefl_ibt'],
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': '12-42 bulan, sesuai lama program studi',
        'year': 2026,
        'items': [
            item('Tunjangan bulanan (master)', 992, 'bulan', 'EUR', 'Kandidat doktor EUR 1.400/bulan.', EPOS),
            item('Asuransi kesehatan, kecelakaan, dan tanggung gugat', None, None, 'EUR', None, EPOS),
            item('Tunjangan perjalanan', None, None, 'EUR', 'Kecuali sudah ditanggung pihak lain.', EPOS),
            item('Subsidi sewa dan tunjangan keluarga', None, 'bulan', 'EUR', 'Hanya dalam kondisi tertentu.', EPOS),
        ],
    },
    'stages': [
        stage('berkas', 'Pilih maksimal 3 program EPOS dan cek tenggat tiap program',
              'Hanya program di daftar EPOS 2027/2028. Syarat: S1 (biasanya 4 tahun) dengan nilai sepertiga teratas, minimal 2 tahun '
              'kerja relevan setelah S1, ijazah biasanya maks 6 tahun. Program berbahasa Jerman butuh minimal B1 saat daftar.',
              'Tenggat berbeda per program', EPOS_LIST, after=False),
        stage('esai', 'Tulis satu motivation letter untuk semua pilihan',
              'Alasan akademik, profesional, dan pribadi, plus kaitan dengan pembangunan. Bila memilih lebih dari 1 program, jelaskan '
              'pilihan dan urutan prioritasnya. Kirim surat yang sama ke semua program.', None, EPOS, after=False),
        stage('berkas', 'Kirim aplikasi lengkap langsung ke program studi',
              'Lamaran dikirim ke program studi, bukan ke DAAD. Susun berkas sesuai urutan checklist EPOS, dalam bahasa Inggris atau '
              'Jerman. Berkas tidak lengkap tidak diproses.', 'Sesuai tenggat program pilihanmu', EPOS, after=False),
        stage('lainnya', 'Panitia seleksi program mengusulkan kandidat', 'Panitia seleksi memilih calon penerima beasiswa DAAD.',
              None, EPOS, after=True),
        stage('berkas', 'Unggah berkas ke DAAD Portal bila diusulkan',
              'Kandidat yang diusulkan dihubungi DAAD untuk mengunggah aplikasi lengkap (PDF) ke DAAD Portal.', None, EPOS, after=True),
        stage('kirim', 'Pengumuman keputusan beasiswa DAAD', 'DAAD memberi tahu hasil akhir seleksi.', None, EPOS),
    ],
    'documents': [
        doc('Checklist EPOS yang diisi dan ditandatangani', None, 'Completed and signed', EPOS),
        doc('Formulir aplikasi EPOS', None, 'EPOS application form (please type your answers or make sure they are easy to read).', EPOS),
        doc('CV format Europass', 'Urut terbaru, tanpa jeda yang tidak dijelaskan.',
            'A curriculum vitae in reverse chronological order without any unexplained gaps', EPOS),
        doc('Motivation letter', 'Satu surat yang sama untuk semua program pilihan.',
            'One Letter of Motivation with detailed reference to academic, professional and personal reasons for applying for the programme.', EPOS),
        doc('Surat rekomendasi dari atasan saat ini', 'Kop resmi, tanda tangan, cap, dan bertanggal terbaru.',
            'Letter of recommendation from your current employer', EPOS),
        doc('Surat keterangan kerja minimal 2 tahun setelah S1', 'Bila bisa, sertakan jaminan diterima kerja lagi setelah pulang.',
            "Certificate(s) of Employment from the employer(s) showing at least two years of relevant work experience after the Bachelor's degree", EPOS),
        doc('Bukti kemampuan bahasa (IELTS atau TOEFL)', 'TOEFL institusional (ITP) tidak diterima. Program berbahasa Jerman butuh sertifikat Jerman.',
            'English – IELTS or TOEFL (Note: The institutional TOEFL is not accepted)', EPOS),
        doc('Ijazah perguruan tinggi', 'Terjemahan tersumpah bila bukan bahasa Jerman/Inggris.', 'Copies of your higher education degree certificates.', EPOS),
        doc('Transkrip nilai lengkap', 'Sertakan penjelasan sistem nilai bila tidak ada di transkrip.', 'Copy of your full set of transcript of records.', EPOS),
    ],
    'files': [
        {'label': 'Daftar program EPOS dan tenggat 2027/2028', 'url': EPOS_LIST},
        {'label': 'Checklist EPOS', 'url': EPOS_CHECKLIST},
        {'label': 'FAQ EPOS', 'url': EPOS_FAQ},
    ],
    'sources': [
        {'label': 'DAAD Scholarship Database: Development-Related Postgraduate Courses (EPOS)', 'url': EPOS,
         'note': 'Indonesia ada di pilihan negara; syarat, dana, berkas, dan 4 langkah seleksi.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi basis data beasiswa DAAD (www2.daad.de), dibuka dengan status lulusan dan negara Indonesia. Tenggat ada di PDF '
        'daftar program (static.daad.de tidak terjangkau dari riset), jadi tanggal dikosongkan. Biaya kuliah tidak disebut di halaman, '
        'jadi jenis dana ditulis tunjangan. QC 5 fakta (EUR 992/bulan; 2 tahun kerja; maks 3 program; kirim ke program studi; TOEFL '
        'institusional ditolak) cocok.'
    ),
}

# ---------------------------------------------------------------- DAAD Research Grants (doctoral)

RG = DAAD_DB + '?status=4&origin=5&detail=57135739'

DAAD_DOKTOR = {
    'slug': 'daad-research-grants-doktor',
    'names': ['DAAD Research Grants - Doctoral Programmes in Germany', 'DAAD Research Grants Doctoral Programmes in Germany',
              'DAAD Doctoral Programmes in Germany', 'Research Grants - Doctoral Programmes in Germany', 'Beasiswa DAAD Doktor',
              'DAAD Doctoral Research Grants', 'Beasiswa DAAD S3'],
    'levels': ['S3'],
    'confidence': 'tinggi',
    'create': {'name': 'DAAD Research Grants - Doctoral Programmes in Germany', 'location': 'Jerman', 'link': RG},
    'distinct': ['One-Year', 'Short-Term', 'Bi-nationally', 'EPOS', 'Development-Related', 'Postdoc', 'Hilde Domin', 'In-Country'],
    'fields': {
        'institution': 'DAAD (Deutscher Akademischer Austauschdienst)',
        'link': RG,
        'requires_essay': True,
        'requires_interview': False,
        'requires_language_test': False,
        'funding_type': 'tunjangan',
        'funding_summary': 'Tunjangan EUR 1.400/bulan, asuransi, dana riset tahunan, dan kursus bahasa, maks 4 tahun.',
        'key_benefits': [
            'Tunjangan bulanan EUR 1.400 sampai 4 tahun',
            'Asuransi, dana riset EUR 460/tahun, dan tunjangan perjalanan',
            'Kursus bahasa Jerman sebelum dan selama studi',
        ],
        'requirement_tags': ['esai', 'proposal', 'rekomendasi', 'cv'],
        'usual_open_month': 6,
        'scope': 'luar_negeri',
    },
    'funding': {
        'basis': 'doktor di Jerman, awalnya maks 3 tahun, bisa diperpanjang ke 4',
        'year': 2027,
        'items': [
            item('Tunjangan bulanan', 1400, 'bulan', 'EUR', None, RG),
            item('Dana riset tahunan', 460, 'tahun', 'EUR', None, RG),
            item('Asuransi kesehatan, kecelakaan, dan tanggung gugat', None, None, 'EUR', None, RG),
            item('Tunjangan perjalanan', None, None, 'EUR', 'Hanya bila diajukan.', RG),
            item('Kursus bahasa Jerman dan biaya tes TestDaF/DSH', None, None, 'EUR', None, RG),
        ],
    },
    'stages': [
        stage('berkas', 'Cari pembimbing atau program doktoral terstruktur di Jerman',
              'Proyek individu butuh surat kesediaan membimbing; program terstruktur butuh bukti kontak dengan koordinatornya. Gelar '
              'terakhir biasanya maks 6 tahun sebelum tenggat; bila sudah mulai doktor, maks 3 tahun.', None, RG, after=False),
        stage('esai', 'Tulis proposal riset dan motivation letter',
              'Proposal buatanmu sendiri yang sudah didiskusikan dengan pembimbing, plus riset sebelumnya (maks 10 halaman). Motivation '
              'letter 1-2 halaman: apa yang ingin kamu dapat dari proyek di Jerman.', None, RG, after=False),
        stage('berkas', 'Minta rekomendasi dosen lewat formulir DAAD Portal',
              'Formulir rekomendasi dibuat di DAAD Portal selama masa pendaftaran, diisi dosen, lalu kamu unggah.', None, RG, after=False),
        stage('berkas', 'Kirim aplikasi di DAAD Portal',
              'Isi formulir online dan unggah semua berkas (PDF). Portal tutup pukul 24.00 CET/CEST di hari terakhir.',
              'Dibuka 1 Juni sampai tenggat Indonesia; tenggat diperbarui tiap kuartal kedua', RG, after=False),
        stage('lainnya', 'Penilaian oleh komite seleksi', 'Komite ilmuwan independen menilai kualifikasi, kualitas proyek, dan potensimu.',
              None, RG, after=True),
        stage('kirim', 'Pengumuman hasil seleksi DAAD', 'Pendanaan harus dimulai pada 2027 untuk putaran ini.', None, RG),
    ],
    'documents': [
        doc('CV format tabel', 'Maks 3 halaman.', 'Full curriculum vitae in tabular form (max. 3 pages)', RG),
        doc('Daftar publikasi', 'Maks 10 halaman, bila ada.', 'List of publications (max. 10 pages), if applicable', RG, required=False),
        doc('Motivation letter', '1-2 halaman.', 'letter of motivation: 1-2 pages', RG),
        doc('Proposal riset', 'Termasuk riset sebelumnya, maks 10 halaman.',
            'A proposal, prepared and formulated by yourself, as well as a description of previous research work (max. 10 pages in total).', RG),
        doc('Jadwal riset', 'Disepakati dengan pembimbing (proyek individu) atau rencana modul (program terstruktur).',
            'Schedule for planned research work (must be agreed with academic supervisor)', RG),
        doc('Surat kesediaan pembimbing', 'Atau bukti kontak dengan koordinator program terstruktur.',
            'Letter confirming supervision by the doctoral supervisor.', RG),
        doc('Pernyataan aspek keselamatan dan etika riset dari pembimbing', None,
            'Declaration from the scientific supervisor in Germany on safety-relevant and ethical aspects of the research project.', RG),
        doc('Ijazah S1 dan S2', 'Ijazah terakhir boleh menyusul sebelum beasiswa mulai.',
            "all university degree certificates you have already obtained (e.g. Bachelor's, Master's), stating your final grade(s).", RG),
        doc('Transkrip nilai S1 dan S2', None, 'Transcripts of Records (undergraduate and postgraduate programmes) showing individual grades.', RG),
        doc('Surat rekomendasi dosen', 'Lewat formulir DAAD Portal.', 'One recent, supporting letter of recommendation from a university teacher', RG),
    ],
    'files': [],
    'sources': [
        {'label': 'DAAD Scholarship Database: Research Grants - Doctoral Programmes in Germany', 'url': RG,
         'note': 'Dibuka dengan status kandidat doktor dan negara Indonesia; dana, syarat, berkas, cara daftar.'},
    ],
    'dates': None,
    'qc': (
        'Sumber resmi basis data beasiswa DAAD (www2.daad.de), negara Indonesia, kantor DAAD Jakarta tercantum. Tenggat Indonesia ada '
        'di tautan terpisah yang tidak terbaca, jadi tanggal dikosongkan; portal dibuka 1 Juni. Tes bahasa tidak diwajibkan dengan skor '
        'tertentu (dinilai komite). QC 5 fakta (EUR 1.400/bulan; dana riset EUR 460; maks 4 tahun; gelar maks 6 tahun; buka 1 Juni) cocok.'
    ),
}

# ---------------------------------------------------------------- Manaaki New Zealand

MNK = 'https://www.nzscholarships.govt.nz/'
MNK_TERTIARY = MNK + 'international-tertiary-students/'
MNK_ELIG = MNK + 'check-eligibility-criteria/'
MNK_COUNTRIES = MNK + 'check-eligible-countries/'
MNK_APPLY = MNK + 'how-to-apply-for-a-scholarship/'
MNK_SELECT = MNK + '6-how-we-select-scholars/'
MNK_START = MNK + 'scholars-get-ready-to-start-your-scholarship/'
MNK_COURSES = MNK + 'research-available-courses/'


def manaaki(level):
    phd = level == 'S3'
    return {
        'slug': 'manaaki-' + ('doktor' if phd else 'master'),
        'names': ['Manaaki New Zealand Scholarship', 'Manaaki New Zealand Scholarships', 'Beasiswa Manaaki', 'Beasiswa Manaaki New Zealand',
                  'Manaaki Scholarship', 'New Zealand Scholarship', 'New Zealand Scholarships', 'Beasiswa New Zealand',
                  'Beasiswa Selandia Baru', 'New Zealand ASEAN Scholarship', 'NZ ASEAN Scholarship'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Manaaki New Zealand Scholarship', 'location': 'Selandia Baru', 'link': MNK_TERTIARY},
        'distinct': ['Short Term Training', 'Short-Term', 'English Language Training', 'ELTO', 'Samoa', 'Pacific', 'Vocational', 'Thematic'],
        'fields': {
            'institution': 'Pemerintah Selandia Baru (Manaaki New Zealand Scholarships, Education New Zealand)',
            'link': MNK_TERTIARY,
            'requires_essay': True,
            'requires_interview': True,
            'requires_language_test': True,
            'funding_type': 'penuh',
            'funding_summary': 'Kuliah penuh, tunjangan hidup, tunjangan awal, asuransi, dan tiket pulang-pergi.',
            'key_benefits': [
                'Biaya kuliah penuh dan tunjangan hidup',
                'Tunjangan awal, asuransi kesehatan, dan tiket pulang-pergi',
                'Tes IELTS untuk kandidat terpilih dari Indonesia dibayar Manaaki',
            ],
            'requirement_tags': ['esai', 'wawancara', 'ielts', 'toefl_ibt'] + (['proposal'] if phd else []),
            'language_minimums': {'ielts': 6.5, 'toefl_ibt': 90},
            'usual_open_month': 3,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': 'penuh selama studi ' + ('doktor (3,5 tahun)' if phd else 'master (1-2 tahun)') + ' di Selandia Baru',
            'year': 2027,
            'items': [
                item('Biaya kuliah penuh', None, None, 'NZD', None, MNK_START),
                item('Tunjangan hidup', None, None, 'NZD', None, MNK_START),
                item('Tunjangan awal (establishment allowance)', None, 'sekali', 'NZD', 'Untuk biaya awal di Selandia Baru.', MNK_START),
                item('Asuransi kesehatan dan perjalanan', None, None, 'NZD', None, MNK_START),
                item('Tiket berangkat dan pulang', None, None, 'NZD', 'Studi lebih dari 1,6 tahun dapat jatah pulang menjenguk keluarga.', MNK_START),
                item('Tunjangan kembali ke tanah air', None, 'sekali', 'NZD', None, MNK_START),
            ],
        },
        'stages': [
            stage('berkas', 'Cek kelayakan dan pilih program di kampus Selandia Baru',
                  'Minimal 1 tahun kerja penuh waktu atau 2 tahun paruh waktu yang relevan, tinggal di Indonesia 2 tahun terakhir, dan '
                  'program yang naik dari gelar tertinggimu. Pilih kampus dari 8 universitas dan 2 politeknik yang disetujui, '
                  'utamakan bidang prioritas Indonesia.', None, MNK_ELIG, after=False),
            stage('esai', 'Tulis jawaban formulir aplikasi' + (' dan proposal riset' if phd else ''),
                  'Jawab pertanyaan relationship, problem-solving, dan goal-setting, plus rencana kontribusimu untuk Indonesia'
                  + ('; tulis proposal riset yang kuat.' if phd else '.'), None, MNK_SELECT, after=False),
            stage('berkas', 'Kirim aplikasi online di portal Manaaki',
                  'Unggah transkrip beserta skala nilai. Portal bisa tutup lebih awal untuk negara dengan banyak pelamar.',
                  'Putaran 2027: 1-31 Maret 2027', MNK_TERTIARY, after=False),
            stage('tes', 'Tes psikometri online', 'Tes abstract reasoning dan kepribadian, dikerjakan maks 10 hari setelah email masuk.',
                  None, MNK_SELECT, after=True),
            stage('tes', 'Tes IELTS untuk kandidat terpilih', 'Untuk Indonesia, tes IELTS diatur dan dibayar Manaaki. Siapkan paspor yang berlaku.',
                  None, MNK_ELIG, after=True),
            stage('wawancara', 'Wawancara online',
                  'Dua pewawancara, sekitar 40 menit, 6 pertanyaan: program pilihan, kontribusi untuk Indonesia, skenario tantangan, '
                  'dan ketangguhan (siapkan contoh dengan metode C-A-R).'
                  + (' Bawa bukti sudah atau hampir mendapat pembimbing S3.' if phd else ''),
                  'Biasanya Mei-Juli', MNK_SELECT, after=True),
            stage('kirim', 'Pengumuman preferred candidate',
                  'Kandidat terpilih lalu mendaftar ke program pilihan dan mengurus visa pelajar.', None, MNK_SELECT),
        ],
        'documents': [
            doc('Transkrip nilai dengan skala nilai', None,
                'Applicants for a Manaaki Scholarship are required to upload a copy of the academic transcript for your qualification, '
                'including the Grading Scale.', MNK_APPLY),
            doc('Terjemahan transkrip dan ijazah yang terverifikasi', 'Diminta bila kamu masuk shortlist.',
                'If you are shortlisted, you will be asked to provide verified English-translated copies of the academic transcripts '
                'and completion certificates.', MNK_APPLY, required=False),
            doc('Paspor yang berlaku', 'Untuk tes IELTS bila masuk shortlist.',
                'All IELTS applications must include a digital colour copy of your passport.', MNK_ELIG, required=False),
            doc('Skor tes bahasa Inggris', 'Hanya untuk kandidat shortlist; skor 12 bulan terakhir bisa dipakai.',
                'Only shortlisted applicants need English language test scores', MNK_ELIG, required=False),
        ],
        'files': [],
        'sources': [
            {'label': 'Manaaki: Scholarships for international tertiary students', 'url': MNK_TERTIARY,
             'note': 'Portal putaran 2027 buka 1 Mar 2027, tutup 31 Mar 2027.'},
            {'label': 'Manaaki: Check eligible countries', 'url': MNK_COUNTRIES, 'note': 'Indonesia: Postgraduate Certificate/Diploma, Master, PhD.'},
            {'label': 'Manaaki: Check eligibility criteria', 'url': MNK_ELIG, 'note': 'Usia, pengalaman kerja, domisili, bahasa Inggris.'},
            {'label': 'Manaaki: How we select scholars', 'url': MNK_SELECT, 'note': 'Psikometri, penilaian, IELTS, wawancara Mei-Juli.'},
            {'label': 'Manaaki: Get ready to start your scholarship', 'url': MNK_START, 'note': 'Cakupan dana beasiswa penuh.'},
            {'label': 'Manaaki: Research available courses', 'url': MNK_COURSES, 'note': '8 universitas dan 2 politeknik yang disetujui.'},
        ],
        'dates': {'opening_date': '2027-03-01', 'closing_date': '2027-03-31'},
        'qc': (
            'Sumber resmi nzscholarships.govt.nz. Untuk Indonesia hanya pascasarjana (S1 hanya Timor-Leste). Usia minimal 18, tanpa '
            'batas atas (diutamakan di bawah 40), jadi usia maksimal dikosongkan. Skor bahasa adalah panduan umum pascasarjana '
            '(IELTS 6,5, TOEFL iBT 90), syarat pasti ikut kampus. QC 5 fakta (portal 1-31 Mar 2027; 1 tahun kerja; psikometri 10 hari; '
            'wawancara 40 menit; IELTS dibayar untuk Indonesia) cocok.'
        ),
    }


ENTRIES = [DAAD_EPOS, DAAD_DOKTOR, manaaki('S2'), manaaki('S3')]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        check(entry)
    slugs = {entry['slug'] for entry in ENTRIES}
    data['scholarships'] = [e for e in data['scholarships'] if e['slug'] not in slugs] + ENTRIES
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch 5 ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
