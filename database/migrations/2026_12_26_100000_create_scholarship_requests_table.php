<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Beasiswa yang kamu cari tidak ada?" (revisi 2026-12-10, Farhan): mentees ask the team to add a scholarship they
 * searched for and did not find. Reviewed in Filament (Beasiswa > Permintaan beasiswa).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('scholarship_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 200);
            $table->string('name_key', 200)->index();
            $table->string('search', 200)->nullable();
            $table->string('level', 20)->nullable();
            $table->string('link', 500)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_requests');
    }
};
