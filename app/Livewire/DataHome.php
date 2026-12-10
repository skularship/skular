<?php

namespace App\Livewire;

use App\Contracts\DataHomeServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Rumah Data" (route data.home, Langkah v2 Manajemen Database): one page with everything the mentee fills once and
 * reuses for every chosen scholarship, each with a plain status (never a score) and a link to where it is edited.
 */
#[Title('Rumah Data')]
class DataHome extends Component
{
    /**
     * Render the data items of the signed-in mentee.
     *
     * @param  DataHomeServiceInterface  $data  Builds the items from the mentee's own data.
     * @return View The livewire.data-home view.
     */
    public function render(DataHomeServiceInterface $data): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $items = $data->items($user);

        return view('livewire.data-home', [
            'items' => $items,
            'ready' => count(array_filter($items, fn (array $item): bool => $item['status'] === 'siap')),
        ]);
    }
}
