<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan Farhan 2026-12-08 malam (Beasiswa Garuda): the AI reads the newest booklet of a scholarship (or last
 * year's): from the official site, else found on the internet ("booklet beasiswa X tahun Y-1"), else uploaded by a
 * mentee. Each booklet read is one row (the PDF and its text on the private disk), never deleted. Additive.
 */
return new class extends Migration
{
    /**
     * Create the table and the search stamp.
     */
    public function up(): void
    {
        if (! Schema::hasTable('scholarship_booklets')) {
            Schema::create('scholarship_booklets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                // official | web | mentee
                $table->string('source', 20);
                $table->string('url', 2048)->nullable();
                $table->string('path')->nullable();
                $table->string('text_path')->nullable();
                $table->string('original_name')->nullable();
                $table->unsignedSmallInteger('year')->nullable();
                // ready | rejected
                $table->string('status', 20)->default('ready');
                $table->string('note')->nullable();
                $table->unsignedInteger('chars')->default(0);
                $table->timestamps();

                $table->index(['scholarship_id', 'status']);
            });
        }

        if (! Schema::hasColumn('scholarships', 'booklet_searched_at')) {
            Schema::table('scholarships', function (Blueprint $table): void {
                $table->timestamp('booklet_searched_at')->nullable();
            });
        }
    }

    /**
     * Drop the table and the stamp.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_booklets');
        Schema::table('scholarships', fn (Blueprint $table) => $table->dropColumn('booklet_searched_at'));
    }
};
