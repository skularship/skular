<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit log of what admins gave or took away by hand (revisi 2026-12-06): Pro turned on/extended or switched off,
 * and Diamond sent to one mentee or many at once. Append only; the Diamond itself lives in coin_transactions.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->integer('amount')->nullable();
            $table->string('reason', 300);
            $table->string('batch', 40)->nullable()->index();
            $table->timestamp('pro_until_before')->nullable();
            $table->timestamp('pro_until_after')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_grants');
    }
};
