<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Kenali diri hub (/kenali-diri), ESTAFET KenaliDiriView: experience stepper,
 * category collection, the mentee's experiences with STAR+L, and the Langkah
 * 2/3 cards that unlock one after another.
 */
#[Title('Kenali diri')]
class Index extends Component
{
    /**
     * Render the hub.
     *
     * @return View The livewire.journey.index view.
     */
    public function render(): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $content = app(JourneyContentServiceInterface::class);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $categories = $content->categories();
        $collected = $snapshot->experiences->pluck('category')->filter()->unique()->values()->all();

        $tones = [
            'l2' => ['bg' => 'bg-sky-soft', 'ink' => 'text-sky-ink', 'ring' => 'teal', 'icon' => 'map'],
            'l3a' => ['bg' => 'bg-coral-soft', 'ink' => 'text-coral-ink', 'ring' => 'brand', 'icon' => 'flag'],
            'l3b' => ['bg' => 'bg-leaf-soft', 'ink' => 'text-leaf-ink', 'ring' => 'leaf', 'icon' => 'arrow-trending-up'],
            'l5' => ['bg' => 'bg-honey-soft', 'ink' => 'text-honey-ink', 'ring' => 'brand', 'icon' => 'chat-bubble-left-right'],
        ];

        $steps = [];

        foreach ($content->steps() as $step_key => $step) {
            $progress = $snapshot->step_progress[$step_key] ?? ['done' => 0, 'total' => 0];
            $first = collect(array_keys($step['questions']))->first(fn (string $key): bool => $snapshot->answer($key) === '');
            $complete = $progress['total'] > 0 && $progress['done'] >= $progress['total'];

            $steps[] = [
                ...$step,
                'progress' => $progress,
                'open' => (bool) ($snapshot->unlocked[$step_key] ?? false),
                'complete' => $complete,
                'percent' => $progress['total'] > 0 ? (int) round($progress['done'] / $progress['total'] * 100) : 0,
                'url' => match (true) {
                    $complete && $step_key === 'l2' => route('journey.map'),
                    $first !== null => route('journey.question', ['key' => $first]),
                    default => route('profile.self'),
                },
                'tone' => $tones[$step_key] ?? $tones['l2'],
            ];
        }

        return view('livewire.journey.index', [
            'snapshot' => $snapshot,
            'categories' => $categories,
            'collected' => $collected,
            'missing_category' => collect($categories)->first(fn (array $category): bool => ! in_array($category['key'], $collected, true)),
            'category_labels' => collect($categories)->pluck('label', 'key')->all(),
            'min' => (int) config('journey.min_experiences', 5),
            'steps' => $steps,
            'content' => $content,
        ]);
    }
}
