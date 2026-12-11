<?php

namespace App\Livewire\Admin;

use App\Contracts\AdminSearchServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Cari cepat (revisi 2026-12-11, Farhan): a search button in the admin topbar (also Ctrl/Cmd + K) that finds menus,
 * Pengaturan Situs keys (with the change dot), and scholarships. Results only come from AdminSearchServiceInterface.
 */
class QuickSearch extends Component
{
    /**
     * What the admin typed.
     */
    public string $query = '';

    /**
     * Render the button, the modal, and the current results.
     *
     * @param  AdminSearchServiceInterface  $search  The search service.
     */
    public function render(AdminSearchServiceInterface $search): View
    {
        $user = Auth::user();

        return view('livewire.admin.quick-search', [
            'results' => $user instanceof User ? $search->search($user, mb_substr($this->query, 0, 80)) : [],
        ]);
    }
}
