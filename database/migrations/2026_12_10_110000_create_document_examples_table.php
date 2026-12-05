<?php

use Database\Seeders\DocumentExampleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Contoh berkas" (revisi 2026-12-05): one example picture per kind of document (KTP, KK, rapor, ...), shared by
 * every scholarship whose checklist names that document. Aliases are the words a checklist may use for it. The
 * pictures are fictional replicas marked CONTOH. Loads the default set once (insert only, admin edits are kept).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('document_examples', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('title', 120);
            $table->json('aliases')->nullable();
            $table->string('image_path')->nullable();
            $table->string('alt_text', 200)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (! app()->runningUnitTests()) {
            (new DocumentExampleSeeder)->run();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_examples');
    }
};
