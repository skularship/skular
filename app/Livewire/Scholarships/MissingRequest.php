<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ScholarshipRequestServiceInterface;
use App\Enums\EducationLevel;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * "Beasiswa yang kamu cari tidak ada?" (revisi 2026-12-10, Farhan): a small button under the scholarship search (list
 * and calendar) that opens a short form, prefilled with the search, asking the team to add the scholarship.
 */
class MissingRequest extends Component
{
    use CelebratesSmallWins;

    /**
     * What the mentee searched for (prefills the name).
     */
    public string $search = '';

    /**
     * Where it sits: list | empty | calendar.
     */
    public string $place = 'list';

    /**
     * Scholarship name the mentee is looking for.
     */
    public string $name = '';

    /**
     * Jenjang the mentee looks for (EducationLevel value or empty).
     */
    public string $level = '';

    /**
     * Optional link the mentee found.
     */
    public string $link = '';

    /**
     * Optional note.
     */
    public string $note = '';

    /**
     * Whether the request was sent.
     */
    public bool $sent = false;

    /**
     * Prefill the name from the search and the jenjang from Profil Diri.
     */
    public function mount(string $search = '', string $place = 'list'): void
    {
        $this->search = mb_substr(trim($search), 0, 200);
        $this->place = in_array($place, ['list', 'empty', 'calendar'], true) ? $place : 'list';
        $this->name = $this->search;
        $this->level = $this->user()?->desired_level->value ?? '';
    }

    /**
     * Send the request to the team.
     */
    public function send(ScholarshipRequestServiceInterface $requests): void
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return;
        }

        $requests->submit($user, [
            'name' => $this->name,
            'search' => $this->search,
            'level' => $this->level,
            'link' => $this->link,
            'note' => $this->note,
        ]);

        $this->sent = true;
        $this->dispatch('sfx', name: 'success');
        $this->smallWin(__('Makasih! Tim Skular bakal cek beasiswanya.'));
    }

    /**
     * Render the button and form.
     */
    public function render(): View
    {
        return view('livewire.scholarships.missing-request', [
            'levels' => EducationLevel::cases(),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
