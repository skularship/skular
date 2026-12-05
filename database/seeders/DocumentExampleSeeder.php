<?php

namespace Database\Seeders;

use App\Models\DocumentExample;
use Illuminate\Database\Seeder;

/**
 * Default "Contoh berkas": one fictional replica picture per kind of document (public/images/contoh-berkas, marked
 * CONTOH / SPESIMEN FIKTIF). Insert only: a row the team already edited in Filament is never overwritten.
 */
class DocumentExampleSeeder extends Seeder
{
    /**
     * Seed the examples.
     */
    public function run(): void
    {
        foreach (self::defaults() as $index => $row) {
            DocumentExample::query()->firstOrCreate(['key' => $row['key']], [
                ...$row,
                'image_path' => DocumentExample::ASSET_DIRECTORY.'/'.$row['key'].'.svg',
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Default examples: key, title, aliases (lowercase words a checklist may use), alt text and a short tip.
     *
     * @return array<int, array{key: string, title: string, aliases: array<int, string>, alt_text: string, note: string}>
     */
    public static function defaults(): array
    {
        return [
            ['key' => 'ktp', 'title' => 'KTP', 'aliases' => ['ktp', 'e-ktp', 'kartu tanda penduduk', 'identitas diri', 'kartu identitas'], 'alt_text' => 'Contoh KTP fiktif dengan NIK, nama, foto, dan tanda tangan', 'note' => 'Scan berwarna, keempat sudut kartu terlihat, tulisan terbaca jelas.'],
            ['key' => 'kartu-keluarga', 'title' => 'Kartu Keluarga', 'aliases' => ['kartu keluarga', 'kk'], 'alt_text' => 'Contoh Kartu Keluarga fiktif dengan tabel anggota keluarga', 'note' => 'Pakai KK terbaru yang sudah ada QR code, satu halaman penuh.'],
            ['key' => 'akta-kelahiran', 'title' => 'Akta Kelahiran', 'aliases' => ['akta kelahiran', 'akte kelahiran', 'akta lahir'], 'alt_text' => 'Contoh kutipan akta kelahiran fiktif', 'note' => 'Scan dokumen asli atau fotokopi yang dilegalisir bila diminta.'],
            ['key' => 'rapor', 'title' => 'Rapor', 'aliases' => ['rapor', 'raport', 'nilai rapor', 'report card'], 'alt_text' => 'Contoh rapor fiktif dengan tabel nilai mata pelajaran', 'note' => 'Biasanya semester 1 sampai 5, gabung jadi satu PDF urut semester.'],
            ['key' => 'ijazah', 'title' => 'Ijazah / SKL', 'aliases' => ['ijazah', 'skl', 'surat keterangan lulus', 'diploma'], 'alt_text' => 'Contoh ijazah fiktif dengan pas foto, cap, dan tanda tangan kepala sekolah', 'note' => 'Belum keluar? Pakai Surat Keterangan Lulus dari sekolah/kampus.'],
            ['key' => 'transkrip', 'title' => 'Transkrip Nilai', 'aliases' => ['transkrip', 'transcript', 'ipk', 'daftar nilai'], 'alt_text' => 'Contoh transkrip akademik fiktif dengan IPK', 'note' => 'Sering diminta legalisir: cap basah dan tanda tangan pejabat kampus.'],
            ['key' => 'paspor', 'title' => 'Paspor', 'aliases' => ['paspor', 'passport'], 'alt_text' => 'Contoh halaman identitas paspor fiktif', 'note' => 'Scan halaman identitas. Pastikan masa berlaku cukup sampai studi selesai.'],
            ['key' => 'sertifikat-bahasa', 'title' => 'Sertifikat Tes Bahasa', 'aliases' => ['ielts', 'toefl', 'toeic', 'duolingo', 'pte', 'sertifikat bahasa', 'skor bahasa', 'tes bahasa', 'english proficiency', 'language test'], 'alt_text' => 'Contoh laporan skor tes bahasa Inggris fiktif dengan skor per bagian', 'note' => 'Cek skor minimum dan masa berlakunya (umumnya 2 tahun).'],
            ['key' => 'surat-rekomendasi', 'title' => 'Surat Rekomendasi', 'aliases' => ['surat rekomendasi', 'rekomendasi', 'recommendation', 'referee', 'reference letter'], 'alt_text' => 'Contoh surat rekomendasi fiktif dengan kop, isi, dan tanda tangan', 'note' => 'Minta dari dosen/atasan yang benar-benar kenal kamu, pakai kop resmi.'],
            ['key' => 'sktm', 'title' => 'SKTM', 'aliases' => ['sktm', 'surat keterangan tidak mampu', 'keterangan tidak mampu'], 'alt_text' => 'Contoh Surat Keterangan Tidak Mampu fiktif dari desa', 'note' => 'Diurus di kelurahan/desa, biasanya butuh pengantar RT/RW.'],
            ['key' => 'surat-sehat', 'title' => 'Surat Keterangan Sehat', 'aliases' => ['surat sehat', 'keterangan sehat', 'surat keterangan sehat', 'bebas narkoba', 'medical certificate'], 'alt_text' => 'Contoh surat keterangan sehat fiktif dari puskesmas', 'note' => 'Dari puskesmas/rumah sakit pemerintah bila diminta, cek masa berlakunya.'],
            ['key' => 'pas-foto', 'title' => 'Pas Foto', 'aliases' => ['pas foto', 'pasfoto', 'foto formal', 'foto 3x4', 'foto 4x6', 'foto terbaru'], 'alt_text' => 'Contoh pas foto formal fiktif latar merah dan biru', 'note' => 'Ikuti warna latar dan ukuran yang diminta, wajah menghadap depan.'],
            ['key' => 'cv', 'title' => 'CV / Daftar Riwayat Hidup', 'aliases' => ['cv', 'curriculum vitae', 'daftar riwayat hidup', 'riwayat hidup', 'resume'], 'alt_text' => 'Contoh CV fiktif dua kolom dengan pendidikan dan pengalaman', 'note' => 'Maksimal 2 halaman, urut dari yang terbaru, tonjolkan dampak.'],
            ['key' => 'esai', 'title' => 'Esai / Motivation Letter', 'aliases' => ['esai', 'essay', 'motivation letter', 'motlet', 'personal statement', 'surat motivasi', 'study plan', 'rencana studi', 'statement of purpose'], 'alt_text' => 'Contoh kerangka esai beasiswa fiktif', 'note' => 'Tulis sendiri. Bangun dari ceritamu di langkah Daftar.'],
            ['key' => 'loa', 'title' => 'LoA (Letter of Acceptance)', 'aliases' => ['loa', 'letter of acceptance', 'surat penerimaan', 'offer letter', 'unconditional offer', 'conditional offer'], 'alt_text' => 'Contoh surat penerimaan kampus fiktif', 'note' => 'Bedakan unconditional dan conditional; cek mana yang diterima beasiswa.'],
            ['key' => 'sertifikat-prestasi', 'title' => 'Sertifikat Prestasi / Organisasi', 'aliases' => ['sertifikat prestasi', 'piagam', 'prestasi', 'penghargaan', 'sertifikat organisasi', 'sertifikat kegiatan', 'portofolio'], 'alt_text' => 'Contoh sertifikat juara lomba fiktif', 'note' => 'Pilih yang paling relevan dan terbaru, gabung jadi satu PDF.'],
            ['key' => 'slip-gaji', 'title' => 'Bukti Penghasilan Orang Tua', 'aliases' => ['slip gaji', 'penghasilan orang tua', 'surat keterangan penghasilan', 'gaji orang tua', 'bukti penghasilan'], 'alt_text' => 'Contoh surat keterangan penghasilan fiktif', 'note' => 'Slip gaji terakhir atau surat keterangan penghasilan dari kantor/desa.'],
            ['key' => 'surat-pernyataan', 'title' => 'Surat Pernyataan Bermeterai', 'aliases' => ['surat pernyataan', 'pakta integritas', 'surat komitmen', 'bermeterai', 'meterai'], 'alt_text' => 'Contoh surat pernyataan fiktif dengan meterai', 'note' => 'Pakai template dari penyelenggara bila ada; meterai ditempel lalu ditandatangani.'],
        ];
    }
}
