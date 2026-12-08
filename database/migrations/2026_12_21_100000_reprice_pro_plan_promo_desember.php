<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Farhan 2026-12-08: Pro 12 bulan turun ke Rp150.000 (harga dasar) agar mentee percaya dulu; closing
 * target Rp25.000-75.000 lewat diskon bertumpuk (Promo Desember, config('voucher.boost'), lantai
 * config('pricing.min_pro_price')). Diamond tidak diubah (ada biaya variabel).
 *
 * Data-only and idempotent: the row is updated in place and the change is written to site_setting_changes
 * (status applied) so it shows in Pengaturan Situs > Riwayat and can be reverted with the usual double approval.
 */
return new class extends Migration
{
    /**
     * Apply the new Pro price.
     */
    public function up(): void
    {
        $now = now();
        $old = DB::table('products')->where('code', 'pro_12bln')->value('price_normal');

        if ($old === null || (int) $old === 150000) {
            return;
        }

        DB::table('products')->where('code', 'pro_12bln')->update(['price_normal' => 150000, 'updated_at' => $now]);

        DB::table('site_setting_changes')->insert([
            'key' => 'product:pro_12bln:price_normal',
            'label' => 'Pro 12 bulan: harga normal (Rp)',
            'group' => 'toko',
            'is_money' => true,
            'old_value' => json_encode((int) $old),
            'new_value' => json_encode(150000),
            'status' => 'applied',
            'reason' => 'Keputusan Farhan 2026-12-08: harga dasar Pro Rp150.000, closing Rp25.000-75.000 lewat diskon bertumpuk.',
            'decision_note' => 'Diterapkan lewat migration saat deploy.',
            'applied_at' => $now,
            'decided_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Prices are not rolled back automatically: revert them in Pengaturan Situs (double approval).
     */
    public function down(): void {}
};
