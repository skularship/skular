<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ScholarshipCalendarServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kalender Beasiswa (masukan mentee 2026-12-06): twelve months of the year with the scholarships that open, close
 * or usually open in each, so mentees can plan ahead. Free for every mentee.
 */
#[Title('Kalender Beasiswa')]
class Calendar extends Component
{
    /**
     * Shown year, kept within one year of today.
     */
    #[Url(as: 'tahun')]
    public int $year = 0;

    /**
     * Start on the current year.
     */
    public function mount(): void
    {
        $this->year = $this->clampYear($this->year === 0 ? now()->year : $this->year);
    }

    /**
     * Move one year back or forward.
     *
     * @param  int  $step  -1 or 1.
     */
    public function shiftYear(int $step): void
    {
        $this->year = $this->clampYear($this->year + ($step < 0 ? -1 : 1));
    }

    /**
     * Render the calendar.
     */
    public function render(ScholarshipCalendarServiceInterface $calendar): View
    {
        return view('livewire.scholarships.calendar', [
            'months' => $calendar->months($this->year, Auth::id() === null ? null : (int) Auth::id()),
            'current_month' => $this->year === now()->year ? now()->month : null,
            'can_back' => $this->year > now()->year - 1,
            'can_forward' => $this->year < now()->year + 1,
        ]);
    }

    private function clampYear(int $year): int
    {
        return max(now()->year - 1, min(now()->year + 1, $year));
    }
}
