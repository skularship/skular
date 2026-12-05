<?php

namespace App\Livewire\Settings;

use App\Contracts\LiveMentorServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * "Gaya jawaban Mentor AI" card in Pengaturan (revisi 2026-12-05): the same answer-style form as the Live Mentor's
 * first-open setup (length, tone, format, examples, a short note), saved through LiveMentorServiceInterface.
 */
class MentorPreferences extends Component
{
    /**
     * Answer-style form.
     *
     * @var array{length: string, tone: string, format: string, examples: string, note: string}
     */
    public array $prefs = ['length' => 'singkat', 'tone' => 'santai', 'format' => 'poin', 'examples' => 'ya', 'note' => ''];

    /**
     * Whether the mentee already chose a style.
     */
    public bool $is_set = false;

    /**
     * Load the stored style (or the defaults).
     */
    public function mount(LiveMentorServiceInterface $mentor): void
    {
        $preferences = $mentor->preferences($this->user());
        $this->prefs = array_intersect_key($preferences, $this->prefs);
        $this->is_set = $preferences['is_set'];
    }

    /**
     * Save the style (values outside config('live_mentor.preferences') fall back to the defaults).
     */
    public function save(LiveMentorServiceInterface $mentor): void
    {
        $preferences = $mentor->savePreferences($this->user(), $this->prefs);
        $this->prefs = array_intersect_key($preferences, $this->prefs);
        $this->is_set = true;
        $this->dispatch('sfx', name: 'success');
        $this->dispatch('toast', variant: 'success', text: __('Gaya jawaban mentor tersimpan.'));
    }

    /**
     * Render the card.
     *
     * @return View The livewire.settings.mentor-preferences view.
     */
    public function render(LiveMentorServiceInterface $mentor): View
    {
        return view('livewire.settings.mentor-preferences', [
            'hidden' => ! $mentor->enabled(),
            'options' => (array) config('live_mentor.preferences', []),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
