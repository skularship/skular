<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Farhan 2026-12-05: tambah paket receh Rp5.000 (74 Diamond) dan Rp15.000 (222 Diamond) pada kurs
 * 1 Diamond = Rp67,5 agar mentee bisa membeli Diamond dengan receh (Rp5.000 - Rp25.000).
 *
 * Additive & idempotent: produk lama tidak diubah/dihapus; penambahan dicatat ke site_setting_changes.
 */
return new class extends Migration
{
    /**
     * Add the micro-purchase Diamond packs (Rp5.000 and Rp15.000).
     */
    public function up(): void
    {
        $now = now();
        $reason = 'Keputusan Farhan 2026-12-05: paket Diamond receh Rp5.000 (74) dan Rp15.000 (222) pada kurs Rp67,5.';

        $packs = [
            ['diamond_74', 5000, (int) floor(5000 / 67.5)],
            ['diamond_222', 15000, (int) floor(15000 / 67.5)],
        ];

        foreach ($packs as [$code, $price, $diamonds]) {
            if (DB::table('products')->where('code', $code)->exists()) {
                continue;
            }

            DB::table('products')->insert([
                'code' => $code,
                'name' => 'Diamond '.number_format($diamonds, 0, ',', '.'),
                'price_normal' => $price,
                'price_launching' => null,
                'duration_days' => 0,
                'is_active' => true,
                'coin_amount' => $diamonds,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('site_setting_changes')->insert([
                'key' => "product:{$code}:coin_amount",
                'label' => "{$code}: jumlah Diamond",
                'group' => 'toko',
                'is_money' => true,
                'old_value' => json_encode(null),
                'new_value' => json_encode($diamonds),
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
     * Additive data migration: deactivate in Filament / Pengaturan Situs rather than deleting.
     */
    public function down(): void {}
};
