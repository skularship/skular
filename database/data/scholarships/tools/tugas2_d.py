"""Tugas 2 batch D: baris lama staging yang belum punya data kurasi, dari sumber resmi (riset 2026-12-11).

Hanya memperbarui baris yang sudah ada (nama persis + jenjang baris itu); tidak membuat baris baru.
Jalankan: python3 -I tugas2_d.py /home/user/skular/database/data/scholarships/curated.json
"""
import json
import sys

sys.path.insert(0, '/tmp/claude-0/s/259968571950/tools')
from wave2_batch3 import check, doc, item, stage  # noqa: E402

# ---------------------------------------------------------------- OSC Medcom S2 (Pascasarjana)

OSC_S2 = 'https://osc.medcom.id/beasiswa/universitas-s2'
OSC_FAQ = 'https://osc.medcom.id/beasiswa/faq'

osc_s2 = {
    'slug': 'osc-medcom-s2',
    'names': ['Beasiswa OSC Medcom.id', 'Beasiswa OSC S2', 'Beasiswa OSC Pascasarjana', 'OSC Pascasarjana S2'],
    'levels': ['S2'],
    'confidence': 'sedang',
    'fields': {
        'institution': 'Surya Edukasi Bangsa Foundation dan Medcom.id, bersama PTS penyedia beasiswa',
        'link': OSC_S2,
        'minimum_value': 3.0,
        'funding_type': 'penuh',
        'funding_summary': 'Bebas uang pangkal 100% + uang semester 4 semester di PTS pilihan (S&K tiap kampus).',
        'key_benefits': [
            'Bebas uang pangkal 100%',
            'Beasiswa uang semester selama 4 semester',
            'Sertifikat pemenang dan finalis',
        ],
        'usual_open_month': 8,
        'scope': 'dalam_negeri',
    },
    'funding': {
        'basis': 'uang pangkal + uang semester 4 semester di PTS mitra',
        'year': 2025,
        'items': [
            item('Uang pangkal', None, None, 'IDR', 'Bebas 100%, sesuai kebijakan kampus pilihan.', OSC_S2),
            item('Uang semester', None, 'semester', 'IDR', 'Selama 4 semester. Biaya lain ditanggung awardee.', OSC_FAQ),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar dan pilih kampus + 2 prodi',
              'Lengkapi profil di osc.medcom.id dan bayar pendaftaran Rp150.000. Hanya 1 universitas dan 2 prodi, '
              'pilihan tidak bisa diubah.', '2025: 21 Agustus - 12 November', OSC_S2, after=False),
        stage('tes', 'Tryout wajib', 'Memakai voucher tryout gratis yang sudah termasuk pendaftaran.',
              '2025: 7-8 November', OSC_S2, after=False),
        stage('tes', 'Seleksi I: Online Test',
              'Soal pilihan ganda 120 menit, pakai laptop/komputer, kamera aktif.', '2025: 15 November', OSC_S2, after=True),
        stage('wawancara', 'Seleksi II: Final Test (berkas dan wawancara)',
              'Tanggal ditentukan kampus tujuan. Bila offline, bawa hard copy berkas.', '2025: 21 November - 5 Desember',
              OSC_FAQ, after=True),
        stage('kirim', 'Pengumuman pemenang (OSC Awards)', None, '2025: 19 Desember', OSC_S2),
    ],
    'documents': [
        doc('Form data diri beasiswa OSC S2', 'Unduh di laman profil kampus tujuan; dikirim saat lolos ke Final Test.',
            'Form data diri beasiswa OSC S2 (download di laman profil kampus tujuan)', OSC_S2),
        doc('Pas foto 4x6', 'Warna latar sesuai tahun lahir.',
            'Pas foto ukuran 4x6 dengan warna latar belakang sesuai tahun lahir', OSC_S2),
        doc('Scan ijazah atau SKL', None, 'Scan Ijazah atau SKL', OSC_S2),
        doc('Scan transkrip nilai S1', 'IPK S1 minimal 3.0.', 'Scan transkrip nilai S1', OSC_S2),
        doc('Sertifikat/piagam penghargaan', 'Akademik dan non akademik, bila ada.',
            'Scan sertifikat / piagam penghargaan akademik dan non akademik (bila ada)', OSC_S2, required=False),
        doc('Portofolio karya', 'Karya tulis, foto, desain, dan lain-lain, bila ada.',
            'Portofolio karya berupa karya tulis / foto / design / dll (bila ada)', OSC_S2, required=False),
    ],
    'files': [],
    'sources': [
        {'label': 'OSC Medcom: Beasiswa OSC S2', 'url': OSC_S2, 'note': 'Syarat, berkas Final Test, kampus 2025, timeline 2025.'},
        {'label': 'OSC Medcom: FAQ', 'url': OSC_FAQ, 'note': 'Cakupan 4 semester S2, tahapan Online Test dan Final Test.'},
    ],
    'qc': 'Dicek dari laman resmi OSC S2 (siklus 2025, belum ada siklus S2 2026 di laman): IPK S1 minimal 3.0, '
          'tanpa batas usia, biaya daftar Rp150.000, 5 PTS mitra, berkas Final Test, timeline 21 Agt - 19 Des 2025.',
}

# ---------------------------------------------------------------- YBM BRILiaN Bright Scholarship (S1 PTN)

BRIGHT = 'https://brilianscholarship.id/artikel/1'
BRIGHT_TL = 'https://brilianscholarship.id/detail/1'

bright = {
    'slug': 'ybm-brilian-bright',
    'names': ['Beasiswa YBM BRI Bright Scholarship', 'Bright Scholarship YBM BRILiaN', 'Bright Scholarship YBM BRI',
              'Beasiswa Bright Scholarship', 'Bright Scholarship'],
    'levels': ['S1'],
    'confidence': 'sedang',
    'distinct': ['Smart Scholarship'],
    'fields': {
        'institution': 'YBM BRILiaN (dulu YBM BRI)',
        'link': BRIGHT,
        'funding_type': 'penuh',
        'funding_summary': 'Biaya kuliah per semester, uang saku bulanan, asrama, dan pembinaan untuk mahasiswa S1 PTN terpilih.',
        'key_benefits': [
            'Tunjangan biaya semester selama aktif kuliah',
            'Uang saku bulanan',
            'Tunjangan tempat tinggal asrama',
        ],
        'requires_interview': True,
        'usual_open_month': 7,
        'scope': 'dalam_negeri',
        'campus_types': ['negeri'],
    },
    'funding': {
        'basis': 'biaya kuliah + uang saku + asrama selama aktif',
        'year': 2026,
        'items': [
            item('Tuition fee', None, 'semester', 'IDR', 'Tunjangan biaya semesteran selama aktif menjadi mahasiswa.', BRIGHT),
            item('Living allowance', None, 'bulan', 'IDR', 'Uang saku bulanan.', BRIGHT),
            item('Fasilitas asrama', None, None, 'IDR', 'Tunjangan tempat tinggal asrama.', BRIGHT),
        ],
    },
    'stages': [
        stage('berkas', 'Daftar dan unggah berkas', 'Buat akun di brilianscholarship.id lalu isi pendaftaran.',
              '2026: 13-31 Juli', BRIGHT_TL, after=False),
        stage('berkas', 'Seleksi administrasi', 'Verifikasi dan validasi berkas.', '2026: 14 Juli - 5 Agustus',
              BRIGHT_TL, after=True),
        stage('tes', 'Tes Potensi Akademik (TPA)', None, '2026: 15-16 Agustus', BRIGHT_TL, after=True),
        stage('lainnya', 'Psikotes', None, '2026: 26-27 Agustus', BRIGHT_TL, after=True),
        stage('wawancara', 'Wawancara psikologi', None, '2026: 4-12 September', BRIGHT_TL, after=True),
        stage('wawancara', 'Wawancara akhir', None, '2026: 19-26 September', BRIGHT_TL, after=True),
        stage('kirim', 'Pengumuman awardee terpilih', None, '2026: 30 September', BRIGHT_TL),
    ],
    'documents': [],
    'files': [],
    'sources': [
        {'label': 'YBM BRILiaN: Bright Scholarship', 'url': BRIGHT, 'note': 'Sasaran mahasiswa S1 PTN terpilih dan benefit.'},
        {'label': 'YBM BRILiaN: Timeline Bright Scholarship', 'url': BRIGHT_TL, 'note': 'Jadwal 13 Juli - 30 September 2026.'},
    ],
    'qc': 'Dicek dari situs resmi brilianscholarship.id: untuk mahasiswa S1 di PTN terpilih, benefit tuition fee, '
          'living allowance, asrama; timeline 2026 dari pendaftaran 13-31 Juli sampai pengumuman 30 September. '
          'Besaran rupiah dan daftar berkas tidak tertulis di situs.',
}

# ---------------------------------------------------------------- Bantuan Dana Pendidikan BAZNAS & PP Muhammadiyah

PPM = 'https://scholarship.muhammadiyah.or.id/program/bantuan-dana-pendidikan-baznas-pp-muhammadiyah-2025/'


def baznas_ppm(key, level, amount, quota):
    rupiah = f'Rp{amount:,}'.replace(',', '.')
    return {
        'slug': 'baznas-ppm-' + key,
        'names': ['Bantuan Dana Pendidikan BAZNAS dan PP Muhammadiyah', 'Bantuan Dana Pendidikan BAZNAS & PP Muhammadiyah',
                  'Beasiswa BAZNAS dan PP Muhammadiyah'],
        'levels': [level],
        'confidence': 'sedang',
        'fields': {
            'institution': 'BAZNAS dan PP Muhammadiyah, dikelola Muhammadiyah Scholarship Agency (MSA)',
            'link': PPM,
            'funding_type': 'parsial',
            'funding_summary': f'Bantuan dana pendidikan sekali {rupiah}, cair 2 kali (50%-50%).',
            'key_benefits': [f'Bantuan dana pendidikan {rupiah} (sekali)', 'Pembekalan AIK'],
            'usual_open_month': 9,
            'estimated_quota': quota,
            'scope': 'dalam_negeri',
        },
        'funding': {
            'basis': 'bantuan dana pendidikan satu kali',
            'year': 2025,
            'items': [item('Bantuan dana pendidikan', amount, 'sekali', 'IDR',
                           'Disalurkan 2 kali (50%, 50%) ke rekening penerima.', PPM)],
        },
        'stages': [
            stage('berkas', 'Isi formulir pendaftaran',
                  'Untuk mahasiswa aktif di PTMA maupun non-PTMA. Panduan dan formulir lewat tautan di laman MSA.',
                  '2025: 25 September - 15 Oktober', PPM, after=False),
            stage('berkas', 'Seleksi', None, '2025: 16 Oktober - 14 November', PPM, after=True),
            stage('kirim', 'Pengumuman penerima', None, '2025: 15 November', PPM),
        ],
        'documents': [],
        'files': [],
        'sources': [{'label': 'MSA: Bantuan Dana Pendidikan BAZNAS & PP Muhammadiyah 2025', 'url': PPM,
                     'note': 'Sasaran, besaran per jenjang, kuota, timeline 2025.'}],
        'qc': f'Dicek dari laman resmi MSA: {level} {rupiah} sekali untuk {quota} mahasiswa, mahasiswa aktif PTMA dan '
              'non-PTMA, pendaftaran 25 Sep - 15 Okt 2025 (ditutup). Panduan lewat s.id yang belum terbaca.',
    }


ENTRIES = [
    osc_s2, bright,
    baznas_ppm('sarjana', 'S1', 5000000, 200),
    baznas_ppm('magister', 'S2', 10000000, 100),
    baznas_ppm('doktor', 'S3', 15000000, 200),
]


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
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(json.dumps(data, ensure_ascii=False, indent=4) + '\n')
    print(f'{len(ENTRIES)} entri batch D ditulis, total {len(data["scholarships"])}.')


if __name__ == '__main__':
    main(sys.argv[1])
