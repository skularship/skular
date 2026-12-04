<?php

namespace App\Livewire\Track\Concerns;

use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Loads the signed-in mentee's own application for the Jalur pages.
 *
 * @property int $application_id
 */
trait LoadsOwnApplication
{
    /**
     * The mentee's application with its scholarship; other mentees' rows are 404.
     */
    protected function application(): ScholarshipApplication
    {
        return ScholarshipApplication::query()
            ->with('scholarship')
            ->where('user_id', $this->mentee()->id)
            ->findOrFail($this->application_id);
    }

    /**
     * The signed-in mentee.
     */
    protected function mentee(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
