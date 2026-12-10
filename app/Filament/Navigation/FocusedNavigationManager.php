<?php

namespace App\Filament\Navigation;

use App\Models\User;
use App\Support\AdminFocus;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationManager;
use Illuminate\Support\Facades\Auth;

/**
 * Filament's navigation, narrowed to the menu groups of the admin's current view (AdminFocus, objektif 6).
 * Bound in AppServiceProvider in place of Filament's own NavigationManager.
 */
class FocusedNavigationManager extends NavigationManager
{
    /**
     * Build the navigation, then keep only the groups of the current view.
     *
     * @return array<NavigationGroup>
     */
    public function get(): array
    {
        $user = Auth::user();

        return AdminFocus::filter(parent::get(), $user instanceof User ? $user : null);
    }
}
