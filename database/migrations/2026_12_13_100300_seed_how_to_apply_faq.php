<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "Gimana cara daftar beasiswa pakai Skular?" FAQ (revisi 2026-12-06 malam: mentees kept asking). Data only,
 * idempotent: skipped when the question already exists; uses the first active category (or creates "Umum").
 */
return new class extends Migration
{
    private const QUESTION = 'Gimana cara daftar beasiswa pakai Skular?';

    public function up(): void
    {
        if (DB::table('faqs')->where('question', self::QUESTION)->exists()) {
            return;
        }

        $category_id = DB::table('faq_categories')->where('is_active', true)->orderBy('sort_order')->value('id')
            ?? DB::table('faq_categories')->insertGetId([
                'name' => 'Umum',
                'slug' => 'umum',
                'sort_order' => 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('faqs')->insert([
            'faq_category_id' => $category_id,
            'question' => self::QUESTION,
            'answer' => "Skular nggak daftarin atas namamu. Skular bikin kamu siap, lalu kamu daftar sendiri di situs resminya.\n\n"
                ."1. Pilih beasiswa di menu Beasiswa.\n"
                ."2. Baca Syarat Pendaftar-nya: kamu boleh daftar atau belum.\n"
                ."3. Penuhi syaratnya bareng Skular: berkas, esai, skor tes, latihan wawancara.\n"
                ."4. Ambil Paket Daftar: salin, unduh, atau simpan PDF semua hasilmu.\n"
                ."5. Daftar di situs resmi beasiswanya, lalu tandai \"Aku sudah submit\" dan catat hasil tiap tahap.\n"
                .'6. Mau daftar beasiswa lain? Cerita, benang merah, arah, dan berkas umummu kepakai lagi. Tinggal isi yang kurang.',
            'is_published' => true,
            'is_featured' => true,
            'sort_order' => 0,
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('faqs')->where('question', self::QUESTION)->delete();
    }
};
