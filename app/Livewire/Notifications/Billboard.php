<?php

namespace App\Livewire\Notifications;

use App\Contracts\NoticeServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * In-app notice board (revisi 2026-12-06, "papan iklan berjalan"): the same notices as the bell (team notices and
 * the mentee's next event), shown open in one box that slides to the next notice by itself. Loaded lazily after the
 * page, so it never adds queries to the first render; the mentee can hide it for the rest of the browser session.
 */
#[Lazy]
class Billboard extends Component
{
    /**
     * Empty placeholder while the board loads (no layout jump: the board slides in when ready).
     */
    public function placeholder(): string
    {
        return '<div aria-hidden="true"></div>';
    }

    /**
     * Render the board.
     *
     * @return View The livewire.notifications.billboard view.
     */
    public function render(NoticeServiceInterface $notices): View
    {
        $user = Auth::user();

        return view('livewire.notifications.billboard', [
            'items' => $user instanceof User ? $notices->forUser($user, 6) : collect(),
        ]);
    }
}
