<?php

namespace App\Console\Commands;

use App\Contracts\StepAnalyticsServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Writes the daily completion snapshot of every Daftar step (P1 2026-12-08, objektif 3). Runs 23:50 WIB from
 * routes/console.php; --date rewrites one past WIB date (the counts are always taken from today's state).
 */
class SnapshotStepCompletion extends Command
{
    /**
     * @var string
     */
    protected $signature = 'steps:snapshot {--date= : Tanggal WIB (Y-m-d), default hari ini}';

    /**
     * @var string
     */
    protected $description = 'Simpan snapshot harian penyelesaian tiap langkah Daftar';

    /**
     * Execute the console command.
     */
    public function handle(StepAnalyticsServiceInterface $analytics): int
    {
        $option = $this->option('date');
        $date = is_string($option) && $option !== ''
            ? CarbonImmutable::parse($option, 'Asia/Jakarta')
            : CarbonImmutable::now('Asia/Jakarta');

        $rows = $analytics->snapshot($date);
        $this->info("{$rows} langkah tersimpan untuk {$date->toDateString()}.");

        return self::SUCCESS;
    }
}
