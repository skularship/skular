<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Farhan 2026-12-05: (1) kurs Diamond menjadi Rp67,5 per Diamond: harga paket tetap (Rp9.900 / 24.900 /
 * 49.900 / 99.900), jumlah Diamond = floor(harga / 67,5); (2) diskon launching 50% dihapus (price_launching null),
 * yang tersisa hanya diskon bertumpuk kode voucher + Lucky Draw; (3) Pro 12 bulan naik ke Rp250.000.
 *
 * Data-only and idempotent: rows are updated in place (no product is deleted), and each change is written to
 * site_setting_changes (status applied) so it shows in Pengaturan Situs > Riwayat and can be reverted through the
 * usual double approval. The rate history lives in config('coins.rate_log').
 */
return new class extends Migration
{
    /**
     * Apply the new prices.
     */
    public function up(): void
    {
        $now = now();
        $reason = 'Keputusan Farhan 2026-12-05: kurs Diamond Rp67,5, diskon launching dihapus, Pro 12 bulan Rp250.000.';

        $changes = [
            ['pro_12bln', 'price_normal', 250000, 'Pro 12 bulan: harga normal (Rp)'],
            ['pro_12bln', 'price_launching', null, 'Pro 12 bulan: harga launching (Rp)'],
            ['pro_1bln', 'price_launching', null, 'Pro 1 bulan: harga launching (Rp)'],
        ];

        foreach (['diamond_88' => 9900, 'diamond_238' => 24900, 'diamond_498' => 49900, 'diamond_1088' => 99900] as $code => $price) {
            $changes[] = [$code, 'coin_amount', (int) floor($price / 67.5), "{$code}: jumlah Diamond"];
        }

        foreach ($changes as [$code, $column, $value, $label]) {
            $old = DB::table('products')->where('code', $code)->value($column);

            if (! DB::table('products')->where('code', $code)->exists() || $old === $value) {
                continue;
            }

            $values = [$column => $value, 'updated_at' => $now];

            if ($column === 'coin_amount') {
                $values['name'] = 'Diamond '.number_format((int) $value, 0, ',', '.');
            }

            DB::table('products')->where('code', $code)->update($values);

            DB::table('site_setting_changes')->insert([
                'key' => "product:{$code}:{$column}",
                'label' => $label,
                'group' => 'toko',
                'is_money' => true,
                'old_value' => json_encode($old),
                'new_value' => json_encode($value),
                'status' => 'applied',
                'reason' => $reason,
                'decision_note' => 'Diterapkan lewat migration saat deploy.',
                'applied_at' => $now,
                'decided_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Prices are not rolled back automatically: revert them in Pengaturan Situs (double approval).
     */
    public function down(): void {}
};
