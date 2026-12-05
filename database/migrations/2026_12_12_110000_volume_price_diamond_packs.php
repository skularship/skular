<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Farhan 2026-12-05: 1 Diamond tetap Rp67,5 di dasar, tetapi makin banyak makin murah (diskon volume 5/10/15/20%
 * mulai 300/750/1.500/3.000 Diamond, config coins.custom.tiers), dan mentee bisa mengisi jumlah sesukanya.
 *
 * (1) Adds the product row the custom top-ups hang on (diamond_custom, never listed as a pack). (2) Re-fills the
 * Rp24.900 / 49.900 / 99.900 packs on the same curve (388 / 821 / 1.741 Diamond) so a pack is never dearer than the
 * same amount picked by hand. Only rows still holding the previous amount are touched (an admin change wins); every
 * change is written to site_setting_changes. Data-only and idempotent.
 */
return new class extends Migration
{
    /**
     * Apply the volume pricing.
     */
    public function up(): void
    {
        $now = now();
        $reason = 'Keputusan Farhan 2026-12-05: isi Diamond sesukamu dengan diskon volume; isi paket mengikuti kurva yang sama.';

        if (! DB::table('products')->where('code', 'diamond_custom')->exists()) {
            DB::table('products')->insert([
                'code' => 'diamond_custom',
                'name' => 'Diamond Skular',
                'price_normal' => 68,
                'price_launching' => null,
                'duration_days' => 0,
                'is_active' => true,
                'coin_amount' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (['diamond_238' => [368, 388], 'diamond_498' => [739, 821], 'diamond_1088' => [1480, 1741]] as $code => [$old, $new]) {
            $updated = DB::table('products')->where('code', $code)->where('coin_amount', $old)->update([
                'coin_amount' => $new,
                'name' => 'Diamond '.number_format($new, 0, ',', '.'),
                'updated_at' => $now,
            ]);

            if ($updated === 0) {
                continue;
            }

            DB::table('site_setting_changes')->insert([
                'key' => "product:{$code}:coin_amount",
                'label' => "{$code}: jumlah Diamond",
                'group' => 'toko',
                'is_money' => true,
                'old_value' => json_encode($old),
                'new_value' => json_encode($new),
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
     * Prices are not rolled back automatically: change them in Pengaturan Situs (double approval).
     */
    public function down(): void {}
};
