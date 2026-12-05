<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan Situs (revisi 2026-12-05): settings Admin Product changes without code. site_settings holds the live
 * overrides of config values (one row per config key, JSON value), site_setting_changes logs every change and holds
 * money proposals until the double approval (site_setting_approvals, one row per approver). Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191)->unique();
            $table->text('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('site_setting_changes', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191);
            $table->string('label');
            $table->string('group', 40);
            $table->boolean('is_money')->default(false);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('status', 20)->default('applied');
            $table->text('reason')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reverts_change_id')->nullable()->constrained('site_setting_changes')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['key', 'status']);
        });

        Schema::create('site_setting_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_setting_change_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['site_setting_change_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_setting_approvals');
        Schema::dropIfExists('site_setting_changes');
        Schema::dropIfExists('site_settings');
    }
};
