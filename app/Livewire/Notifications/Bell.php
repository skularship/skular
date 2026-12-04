<?php

namespace App\Livewire\Notifications;

use App\Contracts\NoticeServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The notification bell at the top right of the mentee app (revisi 2026-12-05, like a small inbox): a badge with
 * the unread count and a panel with Event, Promo, "Coba fitur baru" and Info entries. Opening the panel marks
 * everything as seen. The list is loaded only when opened, so the bell stays cheap on every page.
 */
class Bell extends Component
{
    /**
     * Whether the panel was opened (lazy list).
     */
    public bool $opened = false;

    /**
     * Open the panel: load the list and mark it as seen.
     */
    public function open(NoticeServiceInterface $notices): void
    {
        $this->opened = true;
        $notices->markSeen($this->user());
    }

    /**
     * Render the bell.
     *
     * @return View The livewire.notifications.bell view.
     */
    public function render(NoticeServiceInterface $notices): View
    {
        $user = $this->user();

        return view('livewire.notifications.bell', [
            'unread' => $this->opened ? 0 : $notices->unreadCount($user),
            'items' => $this->opened ? $notices->forUser($user) : collect(),
        ]);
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
}
