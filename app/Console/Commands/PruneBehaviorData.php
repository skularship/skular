<?php

namespace App\Console\Commands;

use App\Models\PageView;
use Illuminate\Console\Command;

/**
 * Removes page views older than config('behavior.retention_days') (revisi 2026-12-05), as stated in the
 * Kebijakan Privasi. Runs daily from routes/console.php.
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

        $this->info("{$deleted} catatan kunjungan dihapus.");

        return self::SUCCESS;
    }
}
