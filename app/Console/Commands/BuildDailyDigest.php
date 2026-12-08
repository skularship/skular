<?php

namespace App\Console\Commands;

use App\Contracts\DailyDigestServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * `php artisan digest:daily`: store today's "5 hal yang perlu diperbaiki" (DailyDigestServiceInterface, objektif 3).
 * Scheduled 05:40 WIB, before the team starts; rule-based, so it costs no AI call.
 */
class BuildDailyDigest extends Command
{
    /**
     * @var string
     */
    protected $signature = 'digest:daily {--date= : Tanggal WIB (Y-m-d), default hari ini}';

    /**
     * @var string
     */
    protected $description = 'Susun 5 hal yang perlu diperbaiki hari ini dari feedback dan perilaku mentee';

    /**
     * Execute the console command.
     */
    public function handle(DailyDigestServiceInterface $digest): int
    {
        $option = $this->option('date');
        $date = is_string($option) && $option !== ''
            ? CarbonImmutable::parse($option, 'Asia/Jakarta')
            : CarbonImmutable::now('Asia/Jakarta');

        $items = $digest->build($date);
        $this->info(count($items)." hal tersimpan untuk {$date->toDateString()}.");

        foreach ($items as $index => $item) {
            $this->line(($index + 1).'. '.$item['title']);
        }

        return self::SUCCESS;
    }
}
