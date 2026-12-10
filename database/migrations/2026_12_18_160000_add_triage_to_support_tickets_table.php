<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback T2 (2026-12-08): every "Tanya / lapor" ticket is checked automatically (browser evidence, the same report
 * from other mentees, scholarship reports passed to the research AI), sorted by an AI, and answered back to the
 * mentee. The agent columns are for T3 (a nightly AI agent fixing verified reports on staging). Additive only.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->json('evidence')->nullable()->after('user_agent');
            $table->string('triage_status', 16)->nullable()->after('evidence');
            $table->unsignedTinyInteger('triage_attempts')->default(0)->after('triage_status');
            $table->string('triage_kind', 24)->nullable()->after('triage_attempts');
            $table->string('triage_severity', 8)->nullable()->after('triage_kind');
            $table->string('triage_summary', 300)->nullable()->after('triage_severity');
            $table->string('verification', 16)->nullable()->after('triage_summary');
            $table->string('verification_note', 300)->nullable()->after('verification');
            $table->foreignId('duplicate_of_id')->nullable()->after('verification_note')->constrained('support_tickets')->nullOnDelete();
            $table->timestamp('triaged_at')->nullable()->after('duplicate_of_id');
            $table->text('reply')->nullable()->after('triaged_at');
            $table->string('reply_source', 8)->nullable()->after('reply');
            $table->timestamp('replied_at')->nullable()->after('reply_source');
            $table->string('agent_status', 16)->nullable()->after('replied_at');
            $table->text('agent_note')->nullable()->after('agent_status');
            $table->string('agent_ref', 120)->nullable()->after('agent_note');
            $table->timestamp('agent_updated_at')->nullable()->after('agent_ref');

            $table->index(['triage_status', 'triage_attempts']);
            $table->index(['verification', 'status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            // Set when the team or Mentor AI answers a report, cleared when the mentee opens Tanya / lapor. Read from
            // the signed-in user, so the badge costs no extra query on every page.
            $table->timestamp('support_reply_unread_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('support_reply_unread_at');
        });

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropIndex(['triage_status', 'triage_attempts']);
            $table->dropIndex(['verification', 'status']);
            $table->dropConstrainedForeignId('duplicate_of_id');
            $table->dropColumn([
                'evidence', 'triage_status', 'triage_attempts', 'triage_kind', 'triage_severity', 'triage_summary',
                'verification', 'verification_note', 'triaged_at', 'reply', 'reply_source', 'replied_at',
                'agent_status', 'agent_note', 'agent_ref', 'agent_updated_at',
            ]);
        });
    }
};
