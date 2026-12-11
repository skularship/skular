<?php

namespace App\Support\SiteSettings;

use App\Models\Product;
use App\Support\PracticeLinks;
use App\Support\SiteSettings\SettingDefinition as D;
use Illuminate\Support\Str;

/**
 * Every setting of Pengaturan Situs (revisi 2026-12-05), grouped like the mentee menus. Only keys listed here can be
 * changed from the admin; anything else (AI models, API keys, legal texts, timers of graded tests) stays in code and
 * .env. Money settings (prices, Diamond, voucher chances, plan caps, AI quotas that cost provider money) are marked
 * so SiteSettingService holds them for the double approval.
 */
final class SettingRegistry
{
    /**
     * Tabs of the settings page, in the order of the mentee menus.
     *
     * @var array<string, string>
     */
    public const GROUPS = [
        'umum' => 'Umum & Loading',
        'daftar' => 'Daftar',
        'beasiswa' => 'Beasiswa',
        'latihan' => 'Latihan',
        'game' => 'Game',
        'misi' => 'Misi & EXP',
        'toko' => 'Toko & Diamond',
    ];

    /**
     * Build every definition. Keys of lists in config (loading lines, missions, shop items) and products come from
     * the current data, so a new mission or pack appears here without code.
     *
     * @param  iterable<Product>  $products  Products whose prices may be changed.
     * @return array<string, D> Keyed by setting key.
     */
    public static function definitions(iterable $products = []): array
    {
        $list = [
            ...self::general(),
            ...self::daftar(),
            ...self::beasiswa(),
            ...self::latihan(),
            ...self::game(),
            ...self::missions(),
            ...self::shop($products),
        ];

        $keyed = [];

        foreach ($list as $definition) {
            $keyed[$definition->key] = $definition;
        }

        return $keyed;
    }

    /**
     * Loading copy and the slang lines of long waits. Copy keys hold dots ("profiling.save"), so their setting key
     * is "loading.copy|profiling.save": the part after | is one array key of the config value before it.
     *
     * @return array<int, D>
     */
    private static function general(): array
    {
        $out = [];

        foreach (array_keys((array) config('loading.copy', [])) as $key) {
            $out[] = new D("loading.copy|{$key}", 'umum', 'Kalimat loading per aksi', self::humanize((string) $key), D::TYPE_TEXT, max_length: 120);
        }

        foreach (array_keys((array) config('loading.detail', [])) as $key) {
            $out[] = new D("loading.detail|{$key}", 'umum', 'Kalimat pendamping loading', self::humanize((string) $key), D::TYPE_TEXT, max_length: 160);
        }

        $slang_labels = ['general' => 'Umum', 'ai' => 'Saat AI bekerja', 'scholarship' => 'Saat riset beasiswa', 'matching' => 'Saat cek kecocokan', 'berkas' => 'Saat menyusun berkas'];

        foreach (array_keys((array) config('loading.slang', [])) as $key) {
            $out[] = new D("loading.slang.{$key}", 'umum', 'Kalimat tunggu yang berganti-ganti', $slang_labels[$key] ?? self::humanize((string) $key), D::TYPE_LIST, help: 'Satu kalimat per baris. Pakai "kamu", tanpa janji hasil atau persen palsu.', min: 1, max: 20, max_length: 120);
        }

        return $out;
    }

    /**
     * Kenali diri and Jalur (menu Daftar).
     *
     * @return array<int, D>
     */
    private static function daftar(): array
    {
        $videos = [new D('journey.videos.placeholders_enabled', 'daftar', 'Video langkah', 'Tampilkan bingkai "video segera tayang"', D::TYPE_BOOLEAN, help: 'Muncul di langkah yang belum punya video aktif (Filament: Video langkah & Kelas).')];

        // Revisi 2026-12-10: one placeholder class title per step, changed without code.
        foreach (array_keys((array) config('journey.videos.placeholders', [])) as $key) {
            $step = (string) config('journey.path.'.$key.'.title', $key);
            $videos[] = new D("journey.videos.placeholders.{$key}", 'daftar', 'Video langkah', "Judul video: {$step}", D::TYPE_TEXT, help: 'Isi - (strip) untuk menyembunyikan bingkai di langkah ini.', max_length: 120);
        }

        $out = [
            ...$videos,
            new D('journey.min_experiences', 'daftar', 'Langkah 1: Ceritain Pengalaman', 'Minimal pengalaman sebelum lanjut', D::TYPE_INTEGER, min: 1, max: 20),
            new D('journey.jagoan_min', 'daftar', 'Langkah 1: Ceritain Pengalaman', 'Minimal pengalaman jagoan', D::TYPE_INTEGER, help: 'Tidak boleh lebih besar dari maksimal jagoan.', min: 1, max: 10),
            new D('journey.jagoan_max', 'daftar', 'Langkah 1: Ceritain Pengalaman', 'Maksimal pengalaman jagoan', D::TYPE_INTEGER, min: 1, max: 12),
            new D('journey.cheers', 'daftar', 'Langkah 1: Ceritain Pengalaman', 'Kalimat perayaan kecil', D::TYPE_LIST, help: 'Muncul setelah tiap bagian STAR+L. Satu kalimat per baris.', min: 1, max: 20, max_length: 80),
            new D('journey.ai.tidy_min_chars', 'daftar', 'Bantuan AI menulis', 'Minimal huruf sebelum "Rapikan dengan AI"', D::TYPE_INTEGER, min: 10, max: 500),
            new D('journey.ai.essay_tidy_min_sentences', 'daftar', 'Bantuan AI menulis', 'Minimal kalimat esai sebelum dirapikan', D::TYPE_INTEGER, min: 1, max: 10),
            new D('journey.ai.diamond_cost', 'daftar', 'Bantuan AI menulis', 'Diamond per Rapikan / Minta bantuan AI', D::TYPE_INTEGER, money: true, min: 0, max: 50, cost: 'Kurs Diamond ada di tab Toko & Diamond (bawaan Rp67,5). Pastikan di atas biaya AI per panggilan.'),
            new D('journey.ai.daily_limit', 'daftar', 'Bantuan AI menulis', 'Kuota bantuan AI per mentee per hari', D::TYPE_INTEGER, money: true, min: 0, max: 200, cost: 'Tiap permintaan = 1 panggilan AI berbayar. Kuota x jumlah mentee aktif x biaya per panggilan = biaya harian maksimal.'),
            new D('journey.originality.target_percent', 'daftar', 'Meter "Kata-katamu"', 'Target kata sendiri (jawaban panjang, %)', D::TYPE_INTEGER, help: 'Hanya peringatan, tidak memblokir simpan.', min: 0, max: 100),
            new D('journey.originality.short_target_percent', 'daftar', 'Meter "Kata-katamu"', 'Target kata sendiri (jawaban pendek, %)', D::TYPE_INTEGER, min: 0, max: 100),
        ];

        foreach (array_keys((array) config('journey.xp', [])) as $key) {
            $out[] = new D("journey.xp.{$key}", 'daftar', 'EXP tiap aksi di Daftar', self::humanize((string) $key), D::TYPE_INTEGER, min: 0, max: 500);
        }

        return $out;
    }

    /**
     * Beasiswa menu.
     *
     * @return array<int, D>
     */
    private static function beasiswa(): array
    {
        $ceiling = 12;

        return [
            new D('loading.matching_ms', 'beasiswa', 'Cek kecocokan', 'Lama animasi cek kecocokan (milidetik)', D::TYPE_INTEGER, help: '2000-4000 terasa pas. Lebih lama bikin mentee mengira macet.', min: 1500, max: 8000),
            new D('plans.free.max_scholarships', 'beasiswa', 'Batas Pilihanku per paket', 'Gratis', D::TYPE_INTEGER, money: true, min: 1, max: $ceiling, cost: 'Batas ini salah satu alasan upgrade ke Pro. Menaikkannya bisa menurunkan konversi.'),
            new D('plans.pro.max_scholarships', 'beasiswa', 'Batas Pilihanku per paket', 'Pro', D::TYPE_INTEGER, money: true, min: 1, max: $ceiling, cost: 'Tiap beasiswa memicu riset dan analisa AI. Cek biaya AI per beasiswa.'),
            new D('plans.max.max_scholarships', 'beasiswa', 'Batas Pilihanku per paket', 'Max (segera hadir)', D::TYPE_INTEGER, money: true, min: 1, max: $ceiling),
            new D('ai.scholarship_research.enabled', 'beasiswa', 'Riset dan analisa AI', 'Riset otomatis halaman resmi beasiswa', D::TYPE_BOOLEAN, money: true, cost: 'Satu panggilan AI per beasiswa per refresh.'),
            new D('ai.scholarship_research.refresh_days', 'beasiswa', 'Riset dan analisa AI', 'Jeda refresh riset (hari)', D::TYPE_INTEGER, money: true, min: 1, max: 60, cost: 'Makin pendek jedanya, makin sering panggilan AI.'),
            new D('ai.scholarship_analysis.enabled', 'beasiswa', 'Riset dan analisa AI', 'Analisa tahapan khusus oleh AI', D::TYPE_BOOLEAN, money: true, cost: 'Satu panggilan AI per beasiswa "Hanya informasi".'),
        ];
    }

    /**
     * Latihan menu (Try Out, Tes IQ, AI mentors).
     *
     * @return array<int, D>
     */
    private static function latihan(): array
    {
        $official = [];

        // Revisi 2026-12-10: official test links in Daftar (Tes Bahasa) and /latihan, changed by the team without code.
        foreach (PracticeLinks::LABELS as $key => $label) {
            $official[] = new D("practice.official_urls|{$key}", 'latihan', 'Tautan tes resmi', "Situs resmi {$label}", D::TYPE_TEXT, help: 'Alamat lengkap diawali https://. Isi - (strip) untuk menyembunyikan tautan.', max_length: 300);
        }

        return [
            ...$official,
            new D('plans.free.tryout_free_attempts', 'latihan', 'Akun Gratis', 'Jatah Try Out akun Gratis', D::TYPE_INTEGER, money: true, min: 0, max: 20, cost: 'Writing/Speaking dinilai AI. Tiap attempt tambahan = biaya AI.'),
            new D('tryout.mentor.limit', 'latihan', 'Mentor AI', 'Pertanyaan mentor Try Out per mentee', D::TYPE_INTEGER, money: true, min: 0, max: 100, cost: 'Tiap pertanyaan = 1 panggilan AI.'),
            new D('iq.mentor.daily_limit', 'latihan', 'Mentor AI', 'Pertanyaan mentor Tes IQ per hari', D::TYPE_INTEGER, money: true, min: 0, max: 100, cost: 'Tiap pertanyaan = 1 panggilan AI.'),
            new D('ai.module_chat.limit', 'latihan', 'Mentor AI', 'Pertanyaan AI Mentor per modul', D::TYPE_INTEGER, money: true, min: 0, max: 50, cost: 'Tiap pertanyaan di luar saran admin = 1 panggilan AI.'),
            new D('live_mentor.price.base', 'latihan', 'Mentor AI', 'Live Mentor: Diamond per pertanyaan awal', D::TYPE_INTEGER, money: true, min: 1, max: 50, cost: '1 Diamond = Rp67,5. Tiap pertanyaan = 1 panggilan AI (2 bila mentor membuka profil). Pastikan di atas biaya AI per pertanyaan.'),
            new D('live_mentor.price.step', 'latihan', 'Mentor AI', 'Live Mentor: kenaikan Diamond per tingkat', D::TYPE_INTEGER, money: true, min: 0, max: 50, cost: 'Harga naik sebanyak ini tiap N pertanyaan di hari yang sama (reset tiap hari).'),
            new D('live_mentor.price.per_tier', 'latihan', 'Mentor AI', 'Live Mentor: pertanyaan per tingkat harga', D::TYPE_INTEGER, money: true, min: 1, max: 50, cost: 'Makin besar, makin banyak pertanyaan murah per hari (biaya AI ikut naik).'),
        ];
    }

    /**
     * Game menu and Skular Arena.
     *
     * @return array<int, D>
     */
    private static function game(): array
    {
        return [
            new D('game.seconds_per_question', 'game', 'Benar atau Mitos?', 'Detik per soal', D::TYPE_INTEGER, min: 5, max: 60),
            new D('game.hearts', 'game', 'Benar atau Mitos?', 'Jumlah nyawa', D::TYPE_INTEGER, min: 1, max: 10),
            new D('game.round_size', 'game', 'Benar atau Mitos?', 'Soal per ronde', D::TYPE_INTEGER, min: 5, max: 50),
            new D('game.min_statements', 'game', 'Benar atau Mitos?', 'Minimal soal aktif dari admin sebelum dipakai', D::TYPE_INTEGER, help: 'Di bawah angka ini, game memakai daftar soal bawaan.', min: 1, max: 100),
            new D('game.scholarship_quiz.max_scholarships', 'game', 'Kuis Beasiswa', 'Beasiswa yang dipakai', D::TYPE_INTEGER, min: 5, max: 200),
            new D('game.scholarship_quiz.per_scholarship', 'game', 'Kuis Beasiswa', 'Soal per beasiswa', D::TYPE_INTEGER, min: 1, max: 10),
            new D('game.scholarship_quiz.min_statements', 'game', 'Kuis Beasiswa', 'Minimal soal agar mode muncul', D::TYPE_INTEGER, min: 1, max: 50),
            new D('coins.arena.xp_per_match', 'game', 'Skular Arena', 'EXP per match selesai', D::TYPE_INTEGER, min: 0, max: 200),
            new D('coins.arena.xp_matches_per_day', 'game', 'Skular Arena', 'Match ber-EXP per hari', D::TYPE_INTEGER, min: 0, max: 50),
            new D('coins.arena.daily_free_coins', 'game', 'Skular Arena', 'Diamond gratis dari game per hari', D::TYPE_INTEGER, money: true, min: 0, max: 500, cost: 'Diamond gratis mengurangi alasan membeli paket Diamond.'),
            new D('coins.arena.max_spend', 'game', 'Skular Arena', 'Belanja terbesar sekali transaksi di game', D::TYPE_INTEGER, money: true, min: 1, max: 10000),
        ];
    }

    /**
     * Daily missions and small-action EXP of the Diamond + EXP badge.
     *
     * @return array<int, D>
     */
    private static function missions(): array
    {
        $out = [];

        foreach ((array) config('coins.missions', []) as $key => $mission) {
            $name = is_array($mission) ? (string) ($mission['title'] ?? $key) : (string) $key;
            $out[] = new D("coins.missions.{$key}.title", 'misi', "Misi: {$name}", 'Judul misi', D::TYPE_TEXT, max_length: 80);
            $out[] = new D("coins.missions.{$key}.hint", 'misi', "Misi: {$name}", 'Petunjuk', D::TYPE_TEXT, max_length: 140);
            $out[] = new D("coins.missions.{$key}.xp", 'misi', "Misi: {$name}", 'EXP saat diklaim', D::TYPE_INTEGER, min: 0, max: 500);
            // Revisi 2026-12-06 (Farhan): the team decides which events give Diamond and how many.
            $out[] = new D("coins.missions.{$key}.diamond", 'misi', "Misi: {$name}", 'Diamond pasti saat diklaim (0 = tanpa Diamond)', D::TYPE_INTEGER, money: true, min: 0, max: 100, cost: 'Diamond gratis per mentee per hari, mengurangi pembelian Diamond.');
        }

        return [
            ...$out,
            new D('coins.xp.browse', 'misi', 'EXP aksi kecil', 'EXP melihat Pilihanku', D::TYPE_INTEGER, min: 0, max: 100),
            new D('coins.xp.game_round', 'misi', 'EXP aksi kecil', 'EXP satu ronde game kuis', D::TYPE_INTEGER, min: 0, max: 100),
            new D('coins.xp.game_rounds_per_day', 'misi', 'EXP aksi kecil', 'Ronde ber-EXP per hari', D::TYPE_INTEGER, min: 0, max: 50),
            new D('coins.mission_diamond.chance', 'misi', 'Diamond dari misi (langka)', 'Peluang dapat Diamond per klaim (%)', D::TYPE_INTEGER, money: true, min: 0, max: 100, cost: 'Diamond gratis = nilai yang tidak dibayar. Jaga tetap kecil dan langka.'),
            new D('coins.mission_diamond.min', 'misi', 'Diamond dari misi (langka)', 'Diamond paling sedikit', D::TYPE_INTEGER, money: true, min: 0, max: 50),
            new D('coins.mission_diamond.max', 'misi', 'Diamond dari misi (langka)', 'Diamond paling banyak', D::TYPE_INTEGER, money: true, min: 0, max: 50),
            new D('coins.all_missions_bonus.min', 'misi', 'Diamond dari misi (langka)', 'Bonus semua misi: paling sedikit', D::TYPE_INTEGER, money: true, min: 0, max: 50),
            new D('coins.all_missions_bonus.max', 'misi', 'Diamond dari misi (langka)', 'Bonus semua misi: paling banyak', D::TYPE_INTEGER, money: true, min: 0, max: 50),
            new D('coins.report_fixed_reward', 'misi', 'Diamond dari laporan', 'Diamond saat laporan mentee ditandai Selesai', D::TYPE_INTEGER, money: true, min: 0, max: 50),
        ];
    }

    /**
     * Toko: the shop switch, prices, Diamond packs and shop, vouchers and gacha.
     *
     * @param  iterable<Product>  $products  Products whose prices may be changed.
     * @return array<int, D>
     */
    private static function shop(iterable $products): array
    {
        $plans = [];
        $out = [
            new D('pricing.enabled', 'toko', 'Toko', 'Toko dan pembayaran aktif', D::TYPE_BOOLEAN, money: true, help: 'Nyalakan hanya bila kunci Midtrans production sudah terpasang.', cost: 'Mematikan Toko menghentikan semua pembelian.'),
            new D('pricing.launching_until', 'toko', 'Toko', 'Promo launching berakhir', D::TYPE_DATETIME, money: true, help: 'Sejak 2026-12-05 diskon launching dihapus (harga launching semua paket kosong); yang berlaku diskon bertumpuk kode voucher + Lucky Draw. Tanggal ini hanya berpengaruh bila ada paket yang diberi harga launching lagi.', nullable: true, cost: 'Selama promo, paket dijual dengan harga launching.'),
            new D('pricing.min_pro_price', 'toko', 'Toko', 'Harga Pro paling murah setelah semua diskon (Rp)', D::TYPE_INTEGER, money: true, help: 'Referral, voucher, dan Lucky Draw bertumpuk tidak pernah membuat pesanan Pro di bawah angka ini (keputusan Farhan 2026-12-08: closing Rp25.000-75.000).', min: 0, max: 1000000, cost: 'Di bawah biaya Midtrans + biaya AI satu mentee Pro aktif = rugi per penjualan.'),
            new D('referral.commission_percent', 'toko', 'Referral', 'Komisi pemilik kode Pro (% dari pembayaran teman)', D::TYPE_INTEGER, money: true, help: 'Hanya pemilik kode yang sedang Pro saat pembayaran teman masuk. Teman tetap dapat diskon 10%.', min: 0, max: 30, cost: 'Dipotong dari pendapatan setiap penjualan lewat kode referral.'),
            new D('referral.payout_min', 'toko', 'Referral', 'Pencairan komisi mulai dari (Rp)', D::TYPE_INTEGER, money: true, help: 'Tim mentransfer manual dari menu Pencairan referral.', min: 10000, max: 5000000),
            new D('pricing.social_proof_min', 'toko', 'Toko', 'Tampilkan jumlah mentee mulai dari', D::TYPE_INTEGER, help: 'Di bawah angka ini kalimat "N+ pejuang beasiswa" disembunyikan.', min: 0, max: 100000),
            new D('coins.rate_idr', 'toko', 'Kurs Diamond (internal)', 'Nilai 1 Diamond (Rp)', D::TYPE_DECIMAL, money: true, help: 'Dasar harga Isi Diamond sesukamu (sebelum diskon volume) dan kurs di tabel Produk. Isi paket Diamond tidak ikut berubah; ubah jumlahnya per produk bila perlu. Tidak pernah tampil ke mentee. Boleh pakai koma, mis. 67,5.', min: 10, max: 1000, cost: 'Kurs lebih kecil = Diamond lebih murah bagi mentee. Bandingkan dengan biaya AI per panggilan dan fee coach di Tukar Diamond.'),
            new D('coins.pack_tags', 'toko', 'Paket Diamond', 'Label paket (dari yang termurah)', D::TYPE_LIST, help: 'Tanpa kurs Rupiah atau angka bonus.', min: 1, max: 8, max_length: 30),
        ];

        $custom_code = (string) config('coins.custom.product_code', 'diamond_custom');

        foreach ($products as $product) {
            // The custom top-up row only carries orders; its price comes from the volume settings below.
            if ($product->code === $custom_code) {
                continue;
            }

            $is_pack = $product->coin_amount !== null;
            $section = $is_pack ? 'Harga paket Diamond' : 'Harga paket Pro';
            $name = $product->name.($product->is_active ? '' : ' (nonaktif)');

            if (! $is_pack) {
                $plans[$product->code] = $product->name;
            }

            $out[] = new D("product:{$product->code}:price_normal", 'toko', $section, "{$name}: harga normal (Rp)", D::TYPE_INTEGER, money: true, min: 1000, max: 10000000, cost: 'Biaya Midtrans dipotong dari tiap pembayaran. Untuk paket kecil, margin bersihnya paling tipis.');

            if ($is_pack) {
                $out[] = new D("product:{$product->code}:coin_amount", 'toko', $section, "{$name}: jumlah Diamond", D::TYPE_INTEGER, money: true, min: 1, max: 100000, cost: 'Makin banyak Diamond per Rupiah, makin murah harga Tukar Diamond yang sebenarnya.');
            } else {
                $out[] = new D("product:{$product->code}:price_launching", 'toko', $section, "{$name}: harga launching (Rp)", D::TYPE_INTEGER, money: true, help: 'Kosong sejak 2026-12-05 (diskon launching dihapus). Mengisinya menghidupkan lagi promo launching untuk paket ini.', min: 1000, max: 10000000, nullable: true);
            }

            $out[] = new D("product:{$product->code}:is_active", 'toko', $section, "{$name}: dijual", D::TYPE_BOOLEAN, money: true);
        }

        if ($plans !== []) {
            $out[] = new D('pricing.default_plan', 'toko', 'Toko', 'Paket yang terpilih otomatis', D::TYPE_SELECT, options: $plans);
        }

        $section = 'Isi Diamond sesukamu';
        $out[] = new D('coins.custom.enabled', 'toko', $section, 'Mentee bisa isi jumlah Diamond sendiri', D::TYPE_BOOLEAN, money: true);
        $out[] = new D('coins.custom.min', 'toko', $section, 'Jumlah paling sedikit', D::TYPE_INTEGER, money: true, help: 'Sekitar Rp5.000 agar biaya Midtrans tidak memakan pembayaran.', min: 1, max: 100000);
        $out[] = new D('coins.custom.max', 'toko', $section, 'Jumlah paling banyak', D::TYPE_INTEGER, money: true, min: 1, max: 1000000);

        foreach ((array) config('coins.custom.tiers', []) as $index => $tier) {
            $label = 'Diskon volume '.((int) $index + 1);
            $out[] = new D("coins.custom.tiers.{$index}.from", 'toko', $section, "{$label}: mulai dari (Diamond)", D::TYPE_INTEGER, money: true, min: 1, max: 1000000);
            $out[] = new D("coins.custom.tiers.{$index}.discount", 'toko', $section, "{$label}: diskon (%)", D::TYPE_INTEGER, money: true, min: 0, max: 50, cost: '1 Diamond = Rp67,5 di dasar. Harga setelah diskon tetap harus di atas biaya AI per bantuan (3 Diamond).');
        }

        $out[] = new D('coins.retake.tryout', 'toko', 'Ulangi paket pakai Diamond (Pro)', 'Harga ulangi satu paket Try Out untuk Pro (Diamond, 0 = mati)', D::TYPE_INTEGER, money: true, min: 0, max: 100000, cost: 'Satu attempt ulang memakai penilaian AI Writing/Speaking berbayar.');
        $out[] = new D('coins.retake.tryout_non_pro', 'toko', 'Ulangi paket pakai Diamond (tanpa Pro)', 'Harga ulangi satu paket Try Out tanpa Pro (Diamond)', D::TYPE_INTEGER, money: true, min: 1, max: 100000, cost: 'Satu attempt ulang memakai penilaian AI Writing/Speaking berbayar.');
        $out[] = new D('coins.unlock.tryout_review', 'toko', 'Buka hasil Try Out pakai Diamond', 'Harga buka hasil + pembahasan satu sesi untuk non-Pro (Diamond, 0 = mati)', D::TYPE_INTEGER, money: true, min: 0, max: 100000, cost: 'Membuka hasil juga menjalankan penilaian AI Writing/Speaking berbayar.');
        $out[] = new D('coins.unlock.application', 'toko', 'Buka Esai + Checklist satu beasiswa', 'Harga buka Esai dan Checklist Berkas satu beasiswa untuk non-Pro (Diamond, 0 = mati)', D::TYPE_INTEGER, money: true, min: 0, max: 100000, cost: 'Membuka bantuan AI esai yang berbayar.');
        $out[] = new D('plans.free.vault_files', 'toko', 'Setoran Berkas akun Gratis', 'Berkas yang boleh disimpan gratis ("Taruh di Skular")', D::TYPE_INTEGER, money: true, help: 'Pakai ulang berkas yang sudah tersimpan tidak menghitung jatah. 0 = Setoran Berkas hanya Pro.', min: 0, max: 50, cost: 'Biaya penyimpanan file (maks 5 MB per berkas). Makin besar jatahnya, makin kecil dorongan upgrade ke Pro.');
        $out[] = new D('coins.non_pro_multiplier', 'toko', 'Harga Diamond tanpa Pro', 'Semua harga Diamond adalah harga Pro; tanpa Pro dikali angka ini (2 = 2x lipat, 1 = sama)', D::TYPE_INTEGER, money: true, min: 1, max: 10, cost: 'Angka lebih kecil berarti pemakaian AI tanpa Pro jadi lebih murah.');
        $out[] = new D('coins.rescue.enabled', 'toko', 'Diskon saat Diamond kurang', 'Tawarkan diskon beli Diamond saat saldo tidak cukup', D::TYPE_BOOLEAN, money: true);
        $out[] = new D('coins.rescue.percent', 'toko', 'Persen diskon saat Diamond kurang', 'Diskon beli Diamond di slide saat saldo kurang (%)', D::TYPE_INTEGER, money: true, min: 1, max: 50, cost: 'Mengurangi pendapatan per paket Diamond.');
        $out[] = new D('coins.rescue.valid_minutes', 'toko', 'Masa berlaku diskon Diamond kurang', 'Berapa menit diskon itu berlaku', D::TYPE_INTEGER, money: true, min: 5, max: 1440);
        $out[] = new D('coins.rescue.per_day', 'toko', 'Diskon Diamond kurang per hari', 'Maksimal diskon baru per akun per hari', D::TYPE_INTEGER, money: true, min: 0, max: 10);

        foreach ((array) config('coins.shop', []) as $key => $item) {
            $name = is_array($item) ? (string) ($item['title'] ?? $key) : (string) $key;
            $section = "Tukar Diamond: {$name}";
            $out[] = new D("coins.shop.{$key}.title", 'toko', $section, 'Nama item', D::TYPE_TEXT, max_length: 80);
            $out[] = new D("coins.shop.{$key}.description", 'toko', $section, 'Keterangan', D::TYPE_TEXTAREA, max_length: 300);
            $out[] = new D("coins.shop.{$key}.cost", 'toko', $section, 'Harga (Diamond)', D::TYPE_INTEGER, money: true, min: 1, max: 100000, cost: self::shopCost((string) $key));

            if (is_array($item) && array_key_exists('amount', $item)) {
                $out[] = new D("coins.shop.{$key}.amount", 'toko', $section, 'Tambahan kuota AI', D::TYPE_INTEGER, money: true, min: 1, max: 100, cost: 'Tiap kuota = 1 panggilan AI berbayar.');
            }
        }

        return [
            ...$out,
            new D('voucher.min_percent', 'toko', 'Voucher dan Lucky Draw', 'Diskon voucher paling kecil (%)', D::TYPE_INTEGER, money: true, min: 0, max: 50),
            new D('voucher.max_percent', 'toko', 'Voucher dan Lucky Draw', 'Diskon voucher paling besar (%)', D::TYPE_INTEGER, money: true, min: 0, max: 80, cost: 'Skenario terburuk satu pesanan: voucher maksimal, lalu Lucky Draw dari sisa harga, lalu biaya Midtrans.'),
            new D('voucher.spins_per_day', 'toko', 'Voucher dan Lucky Draw', 'Kesempatan Lucky Draw per hari', D::TYPE_INTEGER, money: true, min: 0, max: 20),
            new D('voucher.spin_valid_hours', 'toko', 'Voucher dan Lucky Draw', 'Hadiah Lucky Draw berlaku (jam)', D::TYPE_INTEGER, money: true, min: 1, max: 168),
            new D('voucher.spin_weights', 'toko', 'Voucher dan Lucky Draw', 'Peluang hasil Lucky Draw', D::TYPE_WEIGHTS, money: true, help: 'Persen diskon dan bobotnya. Tidak pernah zonk: 0% diabaikan. Peluang dihitung dari bobot dibagi total, dan ditampilkan ke mentee.', min: 0, max: 50, cost: 'Naikkan bobot diskon besar = rata-rata diskon naik.'),
            new D('voucher.nudge.interval_minutes', 'toko', 'Kode diskon ajakan Pro', 'Jeda antar kode (menit)', D::TYPE_INTEGER, money: true, min: 1, max: 1440),
            new D('voucher.nudge.per_day', 'toko', 'Kode diskon ajakan Pro', 'Kode maksimal per hari', D::TYPE_INTEGER, money: true, min: 0, max: 20),
            new D('voucher.nudge.valid_hours', 'toko', 'Kode diskon ajakan Pro', 'Kode berlaku (jam)', D::TYPE_INTEGER, money: true, min: 1, max: 168),
            new D('voucher.nudge.weights', 'toko', 'Kode diskon ajakan Pro', 'Peluang persen kode', D::TYPE_WEIGHTS, money: true, min: 1, max: 50, cost: 'Persen di atas batas voucher maksimal tetap dipotong ke batas itu.'),
            // Promo Desember (keputusan Farhan 2026-12-08): replaces the values above until the end date, Pro only.
            new D('voucher.boost.until', 'toko', 'Promo Desember (Pro)', 'Promo berakhir (WIB)', D::TYPE_DATETIME, money: true, help: 'Sampai tanggal ini angka promo di bawah menggantikan angka voucher biasa. Kosong = promo mati. Diamond tidak ikut.', nullable: true, cost: 'Selama promo, rata-rata diskon Pro naik besar.'),
            new D('voucher.boost.max_percent', 'toko', 'Promo Desember (Pro)', 'Diskon voucher paling besar selama promo (%)', D::TYPE_INTEGER, money: true, min: 0, max: 80),
            new D('voucher.boost.spins_per_day', 'toko', 'Promo Desember (Pro)', 'Kesempatan Lucky Draw Pro per hari', D::TYPE_INTEGER, money: true, min: 0, max: 20),
            new D('voucher.boost.spin_weights', 'toko', 'Promo Desember (Pro)', 'Peluang Lucky Draw Pro', D::TYPE_WEIGHTS, money: true, min: 0, max: 80, cost: 'Bertumpuk dengan voucher; lantai harga Pro tetap berlaku.'),
            new D('voucher.boost.nudge.weights', 'toko', 'Promo Desember (Pro)', 'Peluang persen kode diskon dadakan', D::TYPE_WEIGHTS, money: true, min: 1, max: 80),
            new D('voucher.boost.surprise.weights', 'toko', 'Promo Desember (Pro)', 'Peluang persen voucher kejutan', D::TYPE_WEIGHTS, money: true, min: 1, max: 80),
        ];
    }

    /**
     * Cost note of one Diamond shop item.
     */
    private static function shopCost(string $key): string
    {
        return match ($key) {
            'coaching' => 'Cocokkan dengan fee coach per sesi + waktu admin. 1 Diamond kira-kira Rp92-113 tergantung paket.',
            'private_event' => 'Cocokkan dengan fee pembicara dibagi jumlah kursi.',
            'ai_boost' => 'Cocokkan dengan biaya AI x jumlah tambahan kuota.',
            default => 'Cek biaya nyata item ini sebelum mengubah harga.',
        };
    }

    /**
     * Readable label from a config key such as "profiling.save" or "starl_required".
     */
    private static function humanize(string $key): string
    {
        return Str::ucfirst(str_replace(['.', '_'], [' · ', ' '], $key));
    }
}
