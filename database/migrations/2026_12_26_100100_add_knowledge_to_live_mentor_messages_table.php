<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan Farhan 2026-12-10: every Live Mentor question becomes knowledge. The topic (keyword match, no AI) and the
 * question with names, emails, phone numbers and links masked (App\Support\TextRedactor) feed the mentee's own mentor
 * ("sering bertanya soal ...") and the admin's aggregate. Answers are still not stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_mentor_messages', function (Blueprint $table): void {
            $table->string('topic', 40)->nullable()->after('template_key');
            $table->text('question_text')->nullable()->after('topic');
            $table->index(['topic', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('live_mentor_messages', function (Blueprint $table): void {
            $table->dropIndex(['topic', 'created_at']);
            $table->dropColumn(['topic', 'question_text']);
        });
    }
};
