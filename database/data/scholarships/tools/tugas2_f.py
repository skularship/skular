"""Tugas 2 batch F: baris jenjang tujuan (D3/D4/S1) untuk program siswa SMA, plus Mahaghora dan Beasiswa Astra.

Program untuk siswa kelas 12/lulusan baru tercatat di staging sebagai baris jenjang tujuan kuliahnya. Entri yang
punya batas kelas (school_grades) dan/atau tahun lulus (max_graduate_years) aman diperluas ke jenjang itu: mahasiswa
aktif tidak pernah tampil "Sangat Cocok" karena gradeFit() menilai mereka tidak sesuai atau belum tahu.
Jalankan: python3 -I tugas2_f.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# slug -> (levels to add, names to add, fields to set). Only entries whose sources already state the class/gap-year
# limit; the fields set here encode facts already written in the entry's checked stage text.
EXTEND = {
    'kip-kuliah': (['D3', 'D4', 'S1'], [], {}),
    'adik': (['D4', 'S1'], ['Beasiswa ADik'], {}),
    'beasiswa-perintis': (['S1'], [], {}),
    'gks-undergraduate': (['S1'], ['GKS-U Korea (S1)'], {}),
    'u-go': (['S1'], [], {'school_grades': [12], 'max_graduate_years': 2}),
}

# ---------------------------------------------------------------- Beasiswa Mahaghora (Batch 16)

MAHA = 'https://beasiswamahaghora.com'
MAHA_GB = 'https://beasiswamahaghora.com/assets/guidebook.pdf'

mahaghora = {
    'slug': 'mahaghora',
    'names': ['Beasiswa Mahaghora', 'Organisasi Beasiswa Mahaghora'],
    'levels': ['D4', 'S1'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'PT Mahaghora (Organisasi Beasiswa Mahaghora)',
        'link': MAHA,
        'school_grades': [12],
        'max_graduate_years': 1,
        'sktm_require': True,
        'requires_interview': True,
        'funding_type': 'parsial',
        'funding_summary': 'Biaya pendaftaran + kuliah maks 8 semester di kampus akreditasi A di Surabaya, plus organisasi dan mentoring.',
        'key_benefits': [
            'Biaya pendaftaran kuliah',
            'Biaya kuliah maksimal 8 semester',
            'Pengembangan diri, mentor, dan kesempatan magang di grup PT Mahaghora',
        ],
        'requirement_tags': ['sktm', 'cv', 'wawancara'],
        'usual_open_month': 6,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'S1/D4 maksimal 8 semester',
        'year': 2026,
        'items': [
            item('Biaya pendaftaran kuliah', None, 'sekali', 'IDR', None, MAHA_GB),
            item('Biaya kuliah', None, 'semester', 'IDR',
                 'Maksimal 8 semester. Tidak termasuk akomodasi, biaya hidup, praktikum, dan wisuda.', MAHA_GB),
        ],
    },
    'stages': [
        stage('berkas', 'Submission di website',
              'Buat akun, isi biodata, unggah semua berkas, dan unggah twibbon. Kampus pilihan: akreditasi A di Surabaya '
              '(PTN lewat SNBP/SNBT atau PTS).', '2026: 20 Juni - 31 Juli', MAHA_GB, after=False),
        stage('tes', 'Psychological Test (online)', None, '2026: 22-23 Agustus', MAHA_GB, after=True),
        stage('wawancara', 'Interview (online, sekitar 60 menit)', None, '2026: 2-13 September', MAHA_GB, after=True),
        stage('lainnya', 'Connect and Case (online)', 'Wajib ikut Technical Meeting sebelumnya.', '2026: 21 September - 2 Oktober',
              MAHA_GB, after=True),
        stage('berkas', 'Commitment and Integrity Signing',
              'Didampingi orang tua/wali di Zoom. Tanda tangan basah + materai Rp10.000 di GSL, CoC, dan MoU; kumpulkan SKTM.',
              '2026: 5 Oktober', MAHA_GB, after=True),
        stage('lainnya', 'Semifinal (offline di Surabaya)',
              'Tempat tinggal dan konsumsi disediakan; tiket transportasi diganti 75% sesuai batas guidebook.',
              '2026: 12-16 November', MAHA_GB, after=True),
        stage('lainnya', 'Final di hadapan Direksi (Surabaya)', None, '2026: 17 November', MAHA_GB, after=True),
        stage('kirim', 'Pengumuman awardee dan Welcoming & Inauguration', None, '2026: 18 November', MAHA_GB),
    ],
    'documents': [
        doc('Rapor', 'Semester 1-4 untuk siswa kelas XII; semester 1-6 untuk lulusan 2025/2026.',
            'Softcopy Rapor semester 1-4 bagi siswa/i SMA/SMK sederajat yang berada di kelas XII pada tahun ajaran 2026/2027.',
            MAHA_GB),
        doc('Ijazah', 'Untuk yang sudah lulus.', 'Softcopy Ijazah bagi siswa/i yang sudah lulus SMA/SMK sederajat.', MAHA_GB,
            required=False),
        doc('Bukti prestasi dan organisasi', 'Pengalaman organisasi wajib dibuktikan.',
            'Sertifikat/surat keterangan/bukti dokumentasi prestasi dan organisasi.', MAHA_GB),
        doc('KTP/Kartu Pelajar', None, 'Softcopy KTP/Kartu Pelajar.', MAHA_GB),
        doc('Kartu Keluarga', None, 'Softcopy Kartu Keluarga.', MAHA_GB),
        doc('BPJS/asuransi kesehatan', None, 'Softcopy BPJS/asuransi kesehatan.', MAHA_GB),
        doc('Surat keterangan dokter', 'Bila punya riwayat penyakit.', 'Surat keterangan dokter apabila memiliki riwayat penyakit.',
            MAHA_GB, required=False),
        doc('SKTM', 'Tingkat kecamatan/kelurahan, atau bukti lain status ekonomi.',
            'SKTM (Surat Keterangan Tidak Mampu) tingkat Kecamatan/Kelurahan', MAHA_GB),
        doc('Data desil keluarga (DTKS/DTSEN)', None,
            'Dokumen Data desil keluarga berdasarkan Data Terpadu Kesejahteraan Sosial', MAHA_GB),
        doc('Surat tanda penghasilan orang tua', 'Bila tidak ada, pakai template surat keterangan di contoh.',
            'Surat tanda penghasilan orang tua.', MAHA_GB),
        doc('Dokumentasi pekerjaan orang tua', None, 'Dokumentasi pekerjaan orang tua.', MAHA_GB),
        doc('Foto rumah', 'Tampak dari Google Maps dan foto asli.', 'Foto rumah (tampak dari Google Maps dan asli).', MAHA_GB),
        doc('Video keliling rumah', 'Dari halaman sampai belakang rumah.',
            'Video keliling rumah dari halaman hingga belakang rumah.', MAHA_GB),
        doc('Foto kendaraan + STNK', None, 'Foto kendaraan beserta STNK yang dimiliki.', MAHA_GB),
        doc('Bukti hutang', None, 'Surat keterangan/bukti lain atas hutang yang dimiliki (opsional)', MAHA_GB, required=False),
        doc('Slip air dan listrik 1 bulan terakhir', 'Scan PDF.', 'Slip pembayaran listrik selama 1 bulan terakhir.', MAHA_GB),
        doc('CV', None, 'Softcopy CV', MAHA_GB),
        doc('PPT Profil Diri', 'PDF maksimal 8 slide, maksimal 3 MB: keluarga, kesibukan, passion, jurusan, rencana.',
            'Softcopy PPT Profil Diri.', MAHA_GB),
    ],
    'files': [{'title': 'Guidebook Recruitment Beasiswa Mahaghora Batch 16', 'url': MAHA_GB, 'kind': 'panduan'}],
    'sources': [
        {'label': 'Beasiswa Mahaghora: Guidebook Batch 16', 'url': MAHA_GB, 'note': 'Syarat, berkas, benefit, 7 tahap, jadwal 2026.'},
        {'label': 'Beasiswa Mahaghora: beranda', 'url': MAHA, 'note': 'Organisasi, beasiswa, 8 semester.'},
    ],
    'qc': 'Dicek dari Guidebook Batch 16 resmi: siswa kelas XII 2026/2027 atau lulusan 2025/2026 yang belum kuliah, '
          'tidak menerima beasiswa lain/KIP-K, kampus akreditasi A di Surabaya, biaya kuliah maks 8 semester (tanpa biaya '
          'hidup), daftar 20 Jun - 31 Jul 2026, final 17 Nov 2026.',
}

# ---------------------------------------------------------------- Beasiswa Astra Politeknik Astra

ASTRA_FAQ = 'https://pmb.polytechnic.astra.ac.id/Page_FAQ.aspx?section=Beasiswa'
ASTRA_SYARAT = 'https://pmb.polytechnic.astra.ac.id/Page_Pendaftaran_Persyaratan_Pendaftaran.aspx'
ASTRA_JADWAL = 'https://pmb.polytechnic.astra.ac.id/Page_Jadwal_Seleksi.aspx'

astra = {
    'slug': 'astra-politeknik',
    'names': ['Beasiswa Astra Politeknik Astra', 'Beasiswa Astra (Politeknik Astra)', 'Beasiswa Politeknik Astra'],
    'levels': ['D3', 'D4'],
    'confidence': 'tinggi',
    'fields': {
        'institution': 'Politeknik Astra (ASTRAtech)',
        'link': ASTRA_FAQ,
        'maximum_age': 19,
        'school_grades': [12],
        'max_graduate_years': 1,
        'requires_essay': True,
        'requires_interview': True,
        'funding_type': 'penuh',
        'funding_summary': 'Beasiswa penuh kuliah D3/D4 di Politeknik Astra; wajib tinggal di asrama 1 semester.',
        'key_benefits': ['Beasiswa penuh (Full Scholarship) di Politeknik Astra', 'Prodi teknik, otomotif, alat berat, logistik, dan IT'],
        'requirement_tags': ['esai', 'cv', 'wawancara', 'surat_sehat'],
        'usual_open_month': 10,
        'campuses': ['Politeknik Astra'],
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'kuliah D3/D4 di Politeknik Astra',
        'year': 2027,
        'items': [item('Beasiswa penuh (Full Scholarship)', None, None, 'IDR', 'Rincian cakupan tidak tertulis di halaman PMB.',
                       ASTRA_FAQ)],
    },
    'stages': [
        stage('berkas', 'Daftar PMB jalur Beasiswa Astra', 'Tinggi minimal 165 cm khusus prodi Teknologi Rekayasa Pemeliharaan Alat Berat.',
              'Batch 1: 28 Oktober - 30 November 2026; Batch 2: 1-31 Desember 2026', ASTRA_JADWAL, after=False),
        stage('tes', 'Competency-Based Test (TPA + psikotes)', None, 'Batch 1: 5 Desember 2026; Batch 2: 9 Januari 2027',
              ASTRA_JADWAL, after=True),
        stage('esai', 'Motivational Letter dan CV',
              'Motlet: alasan ikut Beasiswa Astra, motivasi kuliah di Politeknik Astra, tujuan, dan komitmen.',
              'Batch 1: 7-10 Desember 2026; Batch 2: 11-14 Januari 2027', ASTRA_JADWAL, after=True),
        stage('wawancara', 'Wawancara Beasiswa Astra', 'Bawa slip gaji terbaru orang tua/wali.',
              'Batch 1: 18-22 Januari 2027; Batch 2: 25-29 Januari 2027', ASTRA_JADWAL, after=True),
        stage('lainnya', 'Tes kesehatan + buta warna Ishihara', 'Hasil dilengkapi surat keterangan RS/klinik.', None, ASTRA_FAQ,
              after=True),
        stage('kirim', 'Pengumuman Beasiswa Astra', None, 'Batch 1: 29 Januari 2027; Batch 2: 5 Februari 2027', ASTRA_JADWAL),
    ],
    'documents': [
        doc('Motivational Letter', None, 'Motivational Letter: Tulisan yang berisi alasan mengikuti program Beasiswa Astra', ASTRA_FAQ),
        doc('Curriculum Vitae (CV)', None, 'Curriculum Vitae (CV): Daftar riwayat hidup', ASTRA_FAQ),
        doc('Slip gaji terbaru orang tua/wali', 'Dibawa saat wawancara.',
            'Melampirkan slip gaji terbaru orang tua/wali pada saat wawancara.', ASTRA_SYARAT),
        doc('Surat keterangan kesehatan dari RS/klinik', 'Termasuk tidak buta warna.',
            'Dokumen hasil tes kesehatan harus dilengkapi dengan surat keterangan dari RS/Klinik.', ASTRA_SYARAT),
    ],
    'files': [],
    'sources': [
        {'label': 'PMB Politeknik Astra: FAQ Beasiswa', 'url': ASTRA_FAQ, 'note': 'Syarat dan 4 tahap seleksi Beasiswa Astra.'},
        {'label': 'PMB Politeknik Astra: Persyaratan Pendaftaran', 'url': ASTRA_SYARAT, 'note': 'Diperbarui 27 November 2026.'},
        {'label': 'PMB Politeknik Astra: Jadwal Seleksi', 'url': ASTRA_JADWAL, 'note': 'Batch 1 dan 2, TA 2027/2028.'},
    ],
    'qc': 'Dicek dari laman PMB resmi Politeknik Astra (diperbarui 27 Nov 2026): WNI usia maks 19, kelas XII lulus 2027 '
          'atau lulusan 2026 gap year maks 1 tahun, tidak menerima beasiswa lain, asrama 1 semester, tidak buta warna; '
          'Batch 1 daftar 28 Okt - 30 Nov 2026, pengumuman 29 Jan 2027. Besaran cakupan tidak tertulis.',
}

NEW = [mahaghora, astra]


def main(path):
    with open(path, encoding='utf-8') as handle:
        data = json.load(handle)
    rows = data['scholarships']
    by_slug = {entry['slug']: entry for entry in rows}
    for slug, (levels, names, fields) in EXTEND.items():
        entry = by_slug[slug]
        entry['levels'] += [level for level in levels if level not in entry['levels']]
        entry['names'] += [name for name in names if name not in entry['names']]
        entry['fields'].update(fields)
    for entry in NEW:
        check(entry)
        if entry['slug'] in by_slug:
            rows[rows.index(by_slug[entry['slug']])] = entry
        else:
            rows.append(entry)
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(EXTEND)} entri diperluas, {len(NEW)} entri baru, total {len(rows)}.')


if __name__ == '__main__':
    main(sys.argv[1])
