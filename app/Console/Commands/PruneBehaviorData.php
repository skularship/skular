<?php

namespace App\Console\Commands;

use App\Models\LiveMentorMessage;
use App\Models\PageView;
use App\Models\StepEvent;
use Illuminate\Console\Command;

/**
 * Removes page views and step events older than config('behavior.retention_days') (revisi 2026-12-05), as stated in the
 * Kebijakan Privasi, and clears the masked Live Mentor question text older than live_mentor.knowledge.retention_days
 * (revisi 2026-12-10; the topic stays for the aggregate). Runs daily from routes/console.php.
 */
class PruneBehaviorData extends Command
{
    /**
     * @var string
     */
    protected $signature = 'behavior:prune';

    /**
     * @var string
     */
    protected $description = 'Hapus catatan kunjungan halaman yang melewati masa simpan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $before = now()->subDays(max(30, (int) config('behavior.retention_days', 395)));
        $deleted = 0;

        do {
            $batch = PageView::query()->where('viewed_at', '<', $before)->limit(5000)->delete();
            $deleted += $batch;
        } while ($batch > 0);

        // Step events (P1 2026-12-08) are activity notes too: same retention as stated in the Kebijakan Privasi.
        do {
            $batch = StepEvent::query()->where('created_at', '<', $before)->limit(5000)->delete();
            $deleted += $batch;
        } while ($batch > 0);

        $cleared = LiveMentorMessage::query()
            ->whereNotNull('question_text')
            ->where('created_at', '<', now()->subDays(max(30, (int) config('live_mentor.knowledge.retention_days', 180))))
            ->update(['question_text' => null]);

        $this->info("{$deleted} catatan kunjungan dihapus, {$cleared} teks pertanyaan mentor dikosongkan.");

        return self::SUCCESS;
    }
}
