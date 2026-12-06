<?php

namespace App\Console\Commands;

use App\Contracts\SkularDashboardSyncInterface;
use Illuminate\Console\Command;

/**
 * Sends new visits, sign-ups, activations and purchases to dashboard.skularship.com (revisi 2026-12-06); with
 * --snapshot also the daily total of mentees and active Pro. The first run sends the whole history. Scheduled in
 * routes/console.php; does nothing until SKULAR_DASHBOARD_URL and SKULAR_DASHBOARD_KEY are set.
 */
class SyncSkularDashboard extends Command
{
    /**
     * @var string
     */
    protected $signature = 'dashboard:sync {--snapshot : Kirim juga snapshot total mentee dan Pro aktif}';

    /**
     * @var string
     */
    protected $description = 'Sinkron perilaku mentee ke dashboard.skularship.com';

    /**
     * Execute the console command.
     */
    public function handle(SkularDashboardSyncInterface $sync): int
    {
        if (! $sync->isConfigured()) {
            $this->warn('Sinkron dashboard dilewati: SKULAR_DASHBOARD_URL / SKULAR_DASHBOARD_KEY belum diisi.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($sync->sync() as $type => $outcome) {
            $failed = $failed || is_string($outcome);
            $this->line(is_int($outcome) ? "{$type}: {$outcome} event terkirim" : "{$type}: {$outcome}");
        }

        if ($this->option('snapshot')) {
            $ok = $sync->snapshot();
            $failed = $failed || ! $ok;
            $this->line($ok ? 'snapshot: terkirim' : 'snapshot: gagal');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
