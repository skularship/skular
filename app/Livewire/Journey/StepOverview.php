<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Overview before a Kenali Diri step (/kenali-diri/langkah/{step}, revisi 2026-12-05): a picture of the result the
 * mentee is about to build (Langkah 2: Ikigai circles and the SWOT grid; Langkah 3: the arah line and the SMART plan;
 * Langkah 5: interview cards), the list of sub-steps they can jump between, then "Mulai!". Read-only.
 */
#[Title('Kenali diri')]
class StepOverview extends Component
{
    /**
     * Step key: l2, l3a, l3b or l5.
     */
    #[Locked]
    public string $step = '';

    /**
     * Check the step exists.
     */
    public function mount(string $step): void
    {
        abort_unless(isset(app(JourneyContentServiceInterface::class)->steps()[$step]), 404);

        $this->step = $step;
    }

    /**
     * Render the overview.
     *
     * @return View The livewire.journey.step-overview view.
     */
    public function render(): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $step = app(JourneyContentServiceInterface::class)->steps()[$this->step];
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $keys = array_keys($step['questions']);
        $first_open = collect($keys)->first(fn (string $key): bool => $snapshot->answer($key) === '') ?? $keys[0] ?? null;

        return view('livewire.journey.step-overview', [
            'info' => $step,
            'snapshot' => $snapshot,
            'keys' => $keys,
            'open' => (bool) ($snapshot->unlocked[$this->step] ?? false),
            'started' => collect($keys)->contains(fn (string $key): bool => $snapshot->answer($key) !== ''),
            'start_url' => $first_open !== null ? route('journey.question', ['key' => $first_open]) : route('journey.index'),
            // Restricted -> solusi: a locked step always points at the step that opens it.
            'unlock_url' => match ($this->step) {
                'l3a' => route('journey.step', ['step' => 'l2']),
                'l3b' => route('journey.step', ['step' => 'l3a']),
                default => route('journey.index'),
            },
            'path_step' => match ($this->step) {
                'l2' => 'nyambung',
                'l3a', 'l3b' => 'mimpi',
                'l5' => 'wawancara',
                default => null,
            },
        ]);
    }
}
