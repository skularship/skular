<?php

namespace App\Filament\Resources\Users\Pages;

use App\Contracts\MenteeTrackServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * "Jejak mentee" (permintaan Farhan 2026-12-10): one mentee seen whole, profile and preferences, chosen scholarships
 * with their progress and confusing steps, behaviour (visits, pages, hours, sources, a recent timeline), purchases,
 * Diamond and tickets. Read-only; Super Admin only, like the other mentee behaviour pages.
 */
class TrackUser extends Page
{
    use InteractsWithRecord;

    protected static string $resource = UserResource::class;

    /**
     * @var view-string
     */
    protected string $view = 'filament.users.track-user';

    /**
     * Resolve the mentee and check access.
     *
     * @param  int|string  $record  User key from the route.
     */
    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->authorizeAccess();
    }

    /**
     * Re-check access on every Livewire request.
     */
    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    /**
     * Whether the signed-in admin may open mentee tracks (Super Admin only).
     */
    public static function canTrack(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(AdminRole::SuperAdmin->value);
    }

    /**
     * Page title: the mentee's name.
     */
    public function getTitle(): string|Htmlable
    {
        return 'Jejak mentee: '.$this->mentee()->name;
    }

    /**
     * Header buttons: back to the account form.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')->label('Ubah akun')->icon('heroicon-o-pencil-square')->color('gray')
                ->url(UserResource::getUrl('edit', ['record' => $this->mentee()->id])),
        ];
    }

    /**
     * View data: the whole track.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'track' => app(MenteeTrackServiceInterface::class)->profile($this->mentee()),
            'scholarship_url' => fn (int $id): string => ScholarshipResource::getUrl('edit', ['record' => $id]),
        ];
    }

    /**
     * The mentee of this page.
     */
    private function mentee(): User
    {
        $record = $this->getRecord();

        abort_unless($record instanceof User, 404);

        return $record;
    }

    /**
     * Only Super Admins see the track.
     */
    protected function authorizeAccess(): void
    {
        abort_unless(self::canTrack(), 403);
    }
}
