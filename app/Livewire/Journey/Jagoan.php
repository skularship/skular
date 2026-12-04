<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\JourneyExperience;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pick 3-6 Jagoan (/kenali-diri/jagoan), ESTAFET JagoanView. "Bantu pilih"
 * suggests by rule (no AI call): the most prestigious, the most complete and the
 * best connected stories, each with its reason; the mentee decides and locks.
 */
#[Title('Pilih jagoan')]
class Jagoan extends Component
{
    use CelebratesSmallWins;

    /**
     * Chosen experience ids in order.
     *
     * @var array<int, int>
     */
    public array $selected = [];

    /**
     * Ids suggested by "Bantu pilih".
     *
     * @var array<int, int>
     */
    public array $suggested = [];

    /**
     * Reasons shown on suggested cards (experience id => labels).
     *
     * @var array<int, array<int, string>>
     */
    public array $reasons = [];

    /**
     * Load the current Jagoan; send the mentee back when fewer than 5 experiences are complete.
     */
    public function mount(): void
    {
        $snapshot = app(JourneyServiceInterface::class)->snapshot($this->user());

        if (! $snapshot->unlocked['jagoan']) {
            $this->redirectRoute('journey.index', navigate: true);

            return;
        }

        $this->selected = $snapshot->champions->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * Add or remove one experience.
     *
     * @param  int  $id  Experience id.
     */
    public function toggle(int $id): void
    {
        if (in_array($id, $this->selected, true)) {
            $this->selected = array_values(array_diff($this->selected, [$id]));
            $this->dispatch('sfx', name: 'back');

            return;
        }

        if (count($this->selected) >= (int) config('journey.jagoan_max', 6)) {
            $this->addError('jagoan', __('Maksimal :max jagoan ya.', ['max' => config('journey.jagoan_max', 6)]));

            return;
        }

        $this->selected[] = $id;
        $this->dispatch('sfx', name: 'select');
    }

    /**
     * Suggest the most complete experiences.
     */
    public function suggest(): void
    {
        $journey = app(JourneyServiceInterface::class);
        $this->suggested = $journey->suggestedChampions($this->user());
        $this->reasons = $journey->championReasons($this->user());
        $this->selected = $this->suggested;
        $this->dispatch('sfx', name: 'ai');
    }

    /**
     * Lock the Jagoan.
     */
    public function save(): void
    {
        try {
            app(JourneyServiceInterface::class)->setChampions($this->user(), $this->selected);
        } catch (ValidationException $exception) {
            $this->addError('jagoan', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'success');
        $this->smallWin(__('Jagoanmu sudah terpilih!'));
        $this->redirectRoute('journey.index', navigate: true);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * Render the picker.
     *
     * @return View The livewire.journey.jagoan view.
     */
    public function render(): View
    {
        $snapshot = app(JourneyServiceInterface::class)->snapshot($this->user());
        $items = $snapshot->experiences->filter(fn (JourneyExperience $experience): bool => $experience->isComplete())->values();
        $labels = collect(app(JourneyContentServiceInterface::class)->categories())->pluck('label', 'key');
        $chosen = $items->filter(fn (JourneyExperience $experience): bool => in_array($experience->id, $this->selected, true));
        $top_category = $chosen->countBy('category')->sortDesc()->keys()->first();

        return view('livewire.journey.jagoan', [
            'snapshot' => $snapshot,
            'items' => $items,
            'labels' => $labels,
            'thread' => $top_category !== null
                ? __('Paling banyak dari :category. Cari benang merahnya di langkah 2.', ['category' => $labels[$top_category] ?? $top_category])
                : __('Pilih jagoan untuk melihatnya'),
            'min' => (int) config('journey.jagoan_min', 3),
            'max' => (int) config('journey.jagoan_max', 6),
        ]);
    }
}
