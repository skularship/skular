<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ScholarshipCalendarServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kalender Beasiswa (masukan mentee 2026-12-06; keputusan Farhan 2026-12-08: layout like a real wall calendar). One
 * month at a time: a Monday-Sunday grid with the scholarships that open (green) or close (red) on each day, the ones
 * that usually open this month (estimate), and on phones an agenda list under a compact grid. Months move from last
 * January to next December.
 */
#[Title('Kalender Beasiswa')]
class Calendar extends Component
{
    /**
     * Shown year (URL ?tahun=).
     */
    #[Url(as: 'tahun')]
    public int $year = 0;

    /**
     * Shown month 1-12 (URL ?bulan=).
     */
    #[Url(as: 'bulan')]
    public int $month = 0;

    /**
     * Start on the current month unless the URL says otherwise.
     */
    public function mount(): void
    {
        $this->year = $this->year === 0 ? now()->year : $this->year;
        $this->month = $this->month === 0 ? now()->month : $this->month;
        $this->clamp();
    }

    /**
     * Move one month back (-1) or forward (+1).
     */
    public function shiftMonth(int $step): void
    {
        $index = $this->year * 12 + ($this->month - 1) + ($step < 0 ? -1 : 1);
        $this->year = intdiv($index, 12);
        $this->month = $index % 12 + 1;
        $this->clamp();
    }

    /**
     * Back to this month.
     */
    public function today(): void
    {
        $this->year = now()->year;
        $this->month = now()->month;
    }

    /**
     * Kept for old links/tests: move a whole year.
     */
    public function shiftYear(int $step): void
    {
        $this->year += $step < 0 ? -1 : 1;
        $this->clamp();
    }

    /**
     * Render the month.
     */
    public function render(ScholarshipCalendarServiceInterface $calendar): View
    {
        $index = $this->year * 12 + $this->month - 1;

        return view('livewire.scholarships.calendar', [
            'calendar' => $calendar->month($this->year, $this->month, Auth::id() === null ? null : (int) Auth::id()),
            'is_this_month' => $this->year === now()->year && $this->month === now()->month,
            'can_back' => $index > $this->minIndex(),
            'can_forward' => $index < $this->maxIndex(),
            'weekdays' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
        ]);
    }

    /**
     * Keep the month between January last year and December next year.
     */
    private function clamp(): void
    {
        $this->month = max(1, min(12, $this->month));
        $index = max($this->minIndex(), min($this->maxIndex(), $this->year * 12 + $this->month - 1));
        $this->year = intdiv($index, 12);
        $this->month = $index % 12 + 1;
    }

    /**
     * January of last year as a month index (year * 12 + month - 1).
     */
    private function minIndex(): int
    {
        return (now()->year - 1) * 12;
    }

    /**
     * December of next year as a month index.
     */
    private function maxIndex(): int
    {
        return (now()->year + 1) * 12 + 11;
    }
}
