<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Langkah 1 on one page (/kenali-diri, revisi 2026-12-07): the experience list with STAR+L, Jagoan picking on the
 * same cards (rule-based "Bantu pilih", no AI call), removing an experience (soft delete), the category collection,
 * and slim previous/next step buttons once the map is filled.
 */
#[Title('Kenali diri')]
class Index extends Component
{
    use CelebratesSmallWins;

    /**
     * Chosen Jagoan ids in order.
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
     * Load the current Jagoan.
     */
    public function mount(): void
    {
        $snapshot = app(JourneyServiceInterface::class)->snapshot($this->user());
        $this->selected = $snapshot->champions->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * Add or remove one experience from the Jagoan picks (saved with "Kunci jagoan").
     *
     * @param  int  $id  Experience id.
     */
    public function toggleJagoan(int $id): void
    {
        $this->resetErrorBag('jagoan');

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
     * Suggest Jagoan by rule (prestige, completeness, connection).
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
    public function saveJagoan(): void
    {
        try {
            app(JourneyServiceInterface::class)->setChampions($this->user(), $this->selected);
        } catch (ValidationException $exception) {
            $this->addError('jagoan', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'success');
        $this->smallWin(__('Jagoanmu sudah terpilih!'));
    }

    /**
     * Remove an experience from the list (soft delete, the text stays in the database).
     *
     * @param  int  $id  Experience id.
     */
    public function deleteExperience(int $id): void
    {
        app(JourneyServiceInterface::class)->deleteExperience($this->user(), $id);

        $this->selected = array_values(array_diff($this->selected, [$id]));
        $this->suggested = array_values(array_diff($this->suggested, [$id]));
        unset($this->reasons[$id]);
        $this->dispatch('sfx', name: 'back');
        $this->smallWin(__('Pengalaman dihapus dari daftar.'));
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
     * Render the page.
     *
     * @return View The livewire.journey.index view.
     */
    public function render(): View
    {
        $user = $this->user();
        $content = app(JourneyContentServiceInterface::class);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $categories = $content->categories();
        $collected = $snapshot->experiences->pluck('category')->filter()->unique()->values()->all();
        $saved = $snapshot->champions->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();

        $next_url = route('journey.map');

        foreach (array_keys($content->steps()['l2']['questions'] ?? []) as $key) {
            if (trim($snapshot->answer($key)) === '') {
                $next_url = route('journey.question', ['key' => $key]);

                break;
            }
        }

        return view('livewire.journey.index', [
            'snapshot' => $snapshot,
            'categories' => $categories,
            'collected' => $collected,
            'missing_category' => collect($categories)->first(fn (array $category): bool => ! in_array($category['key'], $collected, true)),
            'category_labels' => collect($categories)->pluck('label', 'key')->all(),
            'min' => (int) config('journey.min_experiences', 5),
            'jagoan_min' => (int) config('journey.jagoan_min', 3),
            'jagoan_max' => (int) config('journey.jagoan_max', 6),
            'jagoan_dirty' => $this->selected !== $saved,
            'next' => ['url' => $next_url, 'title' => (string) config('journey.path.nyambung.title', 'Jadikan Cerita yang Nyambung')],
        ]);
    }
}
