<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the Admin Product tables.
     *
     * content_overrides stores in-place edits of texts shown to mentees (one
     * row per element key, value = the visible text). content_change_logs keeps
     * a before/after snapshot of every save by Admin Product, so Super Admin
     * can see both versions rendered side by side and restore the old one.
     */
    public function up(): void
    {
        Schema::create('content_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191)->unique();
            $table->text('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('content_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Page route name where the edit happened, e.g. "journey.index".
            $table->string('page', 120)->nullable();
            // Element key, e.g. "journey.steps.l2.questions.swot.s.title" or "scholarship:5".
            $table->string('element_key', 191);
            $table->string('element_label', 191)->nullable();
            // text (content override) | scholarship
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('reverted_at')->nullable();
            $table->foreignId('reverted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['element_key', 'created_at']);
        });
    }

    /**
     * Drop the Admin Product tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_change_logs');
        Schema::dropIfExists('content_overrides');
    }
};
