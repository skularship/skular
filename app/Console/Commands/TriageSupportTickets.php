<?php

namespace App\Console\Commands;

use App\Contracts\SupportTriageServiceInterface;
use Illuminate\Console\Command;

/**
 * Checks and sorts "Tanya / lapor" tickets the instant triage after sending did not finish (Feedback T2,
 * 2026-12-08): new ones, and failed ones under config('support.triage.max_attempts'). Runs every 5 minutes.
 */
class TriageSupportTickets extends Command
{
    /**
     * @var string
     */
    protected $signature = 'support:triage {--limit= : Tiket per putaran}';

    /**
     * @var string
     */
    protected $description = 'Cek otomatis dan pilah laporan Tanya / lapor yang belum dipilah';

    /**
     * Execute the console command.
     */
    public function handle(SupportTriageServiceInterface $triage): int
    {
        $limit = is_numeric($this->option('limit')) ? (int) $this->option('limit') : (int) config('support.triage.batch', 10);
        $done = $triage->triagePending($limit);

        $this->info("{$done} laporan selesai dipilah.");

        return self::SUCCESS;
    }
}
