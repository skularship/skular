"""Gelombang 2 batch 4: entri curated.json dari sumber resmi (riset 2026-12-10).

Jalankan: python3 -I wave2_batch4.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# ---------------------------------------------------------------- TaiwanICDF

ICDF_ELIG = 'https://www.icdf.org.tw/wSite/np?ctNode=31563&CtUnit=365&BaseDSD=7&mp=2'
ICDF_GUIDE = ('https://www.icdf.org.tw/wSite/DownloadFile?type=attach&file=f1796733678212.pdf'
              '&realname=2027+TaiwanICDF+Scholarship+Application+Guidebook_v2.pdf')
ICDF_PROGRAMS = ('https://www.icdf.org.tw/wSite/DownloadFile?type=attach&file=f1796733687213.pdf'
                 '&realname=Programs+Available+for+Application+in+2027_v2.pdf')


def icdf(level):
    master = level == 'S2'
    return {
        'slug': 'taiwanicdf-' + ('master' if master else 'doktor'),
        'names': ['TaiwanICDF Scholarship', 'TaiwanICDF Scholarship Program', 'TaiwanICDF Higher Education Scholarship',
                  'International Higher Education Scholarship Program', 'Beasiswa TaiwanICDF', 'Beasiswa ICDF', 'ICDF Scholarship',
                  'Beasiswa ICDF Taiwan', 'Taiwan ICDF Scholarship'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'TaiwanICDF Higher Education Scholarship', 'location': 'Taiwan', 'link': ICDF_ELIG},
        'distinct': ['Taiwan-Europe', 'TES', 'Taiwan Scholarship', 'MOE', 'Huayu', 'MOFA'],
        'fields': {
            'institution': 'TaiwanICDF (International Cooperation and Development Fund)',
            'link': ICDF_ELIG,
            'requires_essay': True,
            'requires_interview': False,
            'requires_language_test': False,
            'funding_type': 'penuh',
            'funding_summary': 'Kuliah dan biaya wajib kampus, tunjangan bulanan, asrama, asuransi, dan tiket pesawat.',
            'key_benefits': [
                'Biaya kuliah dan biaya wajib kampus',
                'Tunjangan hidup bulanan dan asrama dari kampus',
                'Asuransi dan tiket pesawat internasional',
            ],
            'requirement_tags': ['esai'],
            'usual_open_month': 12,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': ('master' if master else 'doktor') + ' berbahasa Inggris di kampus Taiwan',
            'year': 2027,
            'items': [
                item('Biaya kuliah dan biaya wajib kampus', None, None, 'TWD', None, ICDF_GUIDE),
                item('Tunjangan hidup bulanan', None, 'bulan', 'TWD', 'Besarnya sesuai jenjang yang diterima.', ICDF_GUIDE),
                item('Asrama, asuransi, dan tiket pesawat internasional', None, None, 'TWD', 'Tidak menanggung pasangan/anak.', ICDF_GUIDE),
            ],
        },
        'stages': [
            stage('berkas', 'Pilih program di daftar TaiwanICDF 2027 dan cek syarat kampusnya',
                  'Hanya program berbahasa Inggris di daftar resmi 2027 (35 program). Cek syarat kampus: nilai, bahasa, proposal, '
                  'portofolio, atau wawancara bila ada.', None, ICDF_GUIDE, after=False),
            stage('esai', 'Tulis study plan',
                  'Jelaskan studimu, alasan memilih program, dan rencana memakai ilmunya untuk pembangunan di Indonesia; pakai contoh nyata.',
                  None, ICDF_GUIDE, after=False),
            stage('berkas', 'Kirim aplikasi beasiswa TaiwanICDF online',
                  'Siapkan paspor, transkrip, study plan, rekomendasi, dan bukti bahasa sesuai permintaan.',
                  '2027: 1 Desember 2026-15 Maret 2027', ICDF_ELIG, after=False),
            stage('berkas', 'Daftar terpisah ke kampus di Taiwan', 'Pendaftaran kampus punya proses dan tenggat sendiri.', None, ICDF_GUIDE, after=False),
            stage('lainnya', 'Ikuti arahan kantor perwakilan Taiwan', 'Kantor perwakilan Taiwan yang ditunjuk mengatur pengiriman dan penilaian berkas.',
                  None, ICDF_GUIDE, after=True),
            stage('kirim', 'Pengumuman keputusan beasiswa dan admisi kampus',
                  'Keputusan beasiswa dan admisi terpisah. Ijazah terakhir wajib diserahkan paling lambat 31 Juli 2027.', None, ICDF_GUIDE),
        ],
        'documents': [
            doc('Paspor', None, 'Gather your passport, academic records, study plan,', ICDF_GUIDE),
            doc('Transkrip dan ijazah', 'Terjemahan resmi bila diminta kampus.', 'Gather your passport, academic records, study plan,', ICDF_GUIDE),
            doc('Study plan', None, 'Gather your passport, academic records, study plan,', ICDF_GUIDE),
            doc('Surat rekomendasi', 'Bila diminta kampus.', 'recommendations and language evidence as', ICDF_GUIDE, required=False),
            doc('Bukti kemampuan bahasa Inggris', 'Skor tes atau surat bahasa pengantar kuliah, sesuai syarat kampus.',
                'recommendations and language evidence as', ICDF_GUIDE, required=False),
        ],
        'files': [
            {'label': '2027 TaiwanICDF Scholarship Application Guidebook', 'url': ICDF_GUIDE},
            {'label': 'Programs Available for Application in 2027', 'url': ICDF_PROGRAMS},
        ],
        'sources': [
            {'label': 'TaiwanICDF Scholarship Program: Eligibility', 'url': ICDF_ELIG, 'note': 'Aplikasi 2027 buka 1 Des 2026-15 Mar 2027.'},
            {'label': '2027 TaiwanICDF Scholarship Application Guidebook', 'url': ICDF_GUIDE,
             'note': '52 negara (Indonesia termasuk), S1 hanya untuk negara sekutu diplomatik, cakupan dana, langkah.'},
        ],
        'dates': {'opening_date': '2026-12-01', 'closing_date': '2027-03-15'},
        'qc': (
            'Sumber resmi icdf.org.tw (guidebook 2027 v2). Indonesia ada di daftar Asia-Pasifik; S1 hanya untuk sekutu diplomatik '
            'Taiwan (Indonesia bukan), jadi entri hanya S2/S3. Nominal tunjangan tidak tertulis di guidebook. Syarat bahasa dan IPK '
            'ikut kampus. QC 5 fakta (1 Des 2026-15 Mar 2027; 52 negara; cakupan kuliah/tunjangan/asrama/asuransi/tiket; aplikasi '
            'kampus terpisah; ijazah paling lambat 31 Jul 2027) cocok.'
        ),
    }


# ---------------------------------------------------------------- Knight-Hennessy

KHS_ADM = 'https://knight-hennessy.stanford.edu/admission'
KHS_ELIG = 'https://knight-hennessy.stanford.edu/admission/before-you-apply/eligibility'
KHS_DEAD = 'https://knight-hennessy.stanford.edu/admission/before-you-apply/application-deadlines'
KHS_FUND = 'https://knight-hennessy.stanford.edu/program-overview/funding'


def khs(level):
    phd = level == 'S3'
    return {
        'slug': 'knight-hennessy-' + ('doktor' if phd else 'master'),
        'names': ['Knight-Hennessy Scholars', 'Knight-Hennessy Scholarship', 'Knight Hennessy Scholars', 'Beasiswa Knight-Hennessy',
                  'Knight-Hennessy Scholars Stanford', 'Beasiswa Knight Hennessy'],
        'levels': [level],
        'confidence': 'tinggi',
        'create': {'name': 'Knight-Hennessy Scholars', 'location': 'Amerika Serikat (Stanford)', 'link': KHS_ADM},
        'fields': {
            'institution': 'Knight-Hennessy Scholars, Stanford University',
            'link': KHS_ADM,
            'requires_essay': True,
            'requires_interview': False,
            'requires_language_test': False,
            'funding_type': 'penuh',
            'funding_summary': 'Kuliah di Stanford, tunjangan hidup, dan tiket pulang tahunan, sampai 3 tahun.',
            'key_benefits': [
                'Biaya kuliah dan biaya terkait di Stanford',
                'Tunjangan hidup dan akademik, plus tiket pulang-pergi tahunan',
                'Dana pindahan sekali di tahun pertama',
            ],
            'requirement_tags': ['esai', 'rekomendasi', 'cv'],
            'usual_open_month': 6,
            'scope': 'luar_negeri',
        },
        'funding': {
            'basis': 'tiap tahun, sampai 3 tahun studi pascasarjana di Stanford',
            'year': 2027,
            'items': [
                item('Fellowship biaya kuliah dan biaya terkait', None, 'tahun', 'USD', 'Dibayar langsung ke Stanford.', KHS_FUND),
                item('Tunjangan hidup dan akademik', None, 'tahun', 'USD', 'Tempat tinggal, makan, buku, transportasi lokal.', KHS_FUND),
                item('Tiket ekonomi pulang-pergi tahunan', None, 'tahun', 'USD', None, KHS_FUND),
                item('Dana pindahan tahun pertama', None, 'sekali', 'USD', None, KHS_FUND),
            ],
        },
        'stages': [
            stage('berkas', 'Kirim aplikasi Knight-Hennessy Scholars',
                  'Resume, transkrip dan skor tes, surat rekomendasi, serta jawaban singkat dan esai. Syarat: S1 lulus paling lama 7 tahun '
                  'sebelum mulai kuliah (untuk 2027: lulus 2020 atau sesudahnya).',
                  'Kohort 2028 dibuka musim panas 2027; kohort 2027 tutup 6 Okt 2026', KHS_DEAD, after=False),
            stage('berkas', 'Daftar terpisah ke program pascasarjana Stanford',
                  'Kirim paling lambat tenggat program untuk pelamar KHS atau 1 Desember (mana yang lebih awal). MBA wajib Round 1.',
                  'Kohort 2027: paling lambat 1 Des 2026', KHS_DEAD, after=False),
            stage('lainnya', 'Video statement bila diundang', None, None, KHS_ADM, after=True),
            stage('lainnya', 'Tahap finalis di Stanford', None, None, KHS_ADM, after=True),
            stage('kirim', 'Pengumuman penerima Knight-Hennessy', 'Wajib juga diterima di program pascasarjana Stanford.', None, KHS_ADM),
        ],
        'documents': [],
        'files': [],
        'sources': [
            {'label': 'Knight-Hennessy: Admission', 'url': KHS_ADM, 'note': 'Kohort 2028 dibuka Juni 2027.'},
            {'label': 'Knight-Hennessy: Eligibility', 'url': KHS_ELIG, 'note': 'S1 maksimal 7 tahun sebelum mulai kuliah.'},
            {'label': 'Knight-Hennessy: Application Deadlines', 'url': KHS_DEAD, 'note': 'Tenggat KHS 6 Okt 2026, program Stanford maks 1 Des 2026.'},
            {'label': 'Knight-Hennessy: Funding', 'url': KHS_FUND, 'note': 'Kuliah, tunjangan, tiket tahunan, sampai 3 tahun.'},
        ],
        'dates': None,
        'qc': (
            'Sumber resmi knight-hennessy.stanford.edu. Kohort 2027 sudah tutup (6 Okt 2026); kohort 2028 dibuka musim panas/Juni 2027, '
            'tanggal belum ada. Batas 7 tahun sejak S1 tidak punya kolom pencocokan, ditulis di langkah. Isi tiap dokumen (resume, '
            'esai, rekomendasi) hanya dari menu situs, rinciannya tidak dibaca, jadi checklist dokumen dikosongkan. QC 5 fakta (tenggat '
            '6 Okt 2026; program maks 1 Des 2026; S1 2020+; dana sampai 3 tahun; tiket tahunan) cocok.'
        ),
    }


ENTRIES = [icdf('S2'), icdf('S3'), khs('S2'), khs('S3')]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    for entry in ENTRIES:
        check(entry)
    slugs = {entry['slug'] for entry in ENTRIES}
    data['scholarships'] = [e for e in data['scholarships'] if e['slug'] not in slugs] + ENTRIES
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch 4 ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
