<?php

namespace App\Services;

use App\Contracts\ContentOverrideServiceInterface;
use App\Enums\AdminRole;
use App\Models\ContentChangeLog;
use App\Models\ContentOverride;
use App\Models\Scholarship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Admin Product: in-place edits of mentee-visible texts and scholarship info.
 *
 * Saving publishes immediately (no approval). Every save writes a
 * ContentChangeLog with the before and after values; Super Admin views them
 * rendered side by side in Filament and can restore the old version. Prices,
 * payments, roles, AI settings, mentee data and legal pages are not reachable
 * from here.
 */
class ContentOverrideService implements ContentOverrideServiceInterface
{
    /**
     * Session key of the "Lihat sebagai user" switch.
     */
    public const SESSION_KEY = 'content_edit_mode';

    /**
     * Maximum length of one overridden text.
     */
    public const MAX_LENGTH = 5000;

    /**
     * Overrides loaded for this request.
     *
     * @var array<string, string>|null
     */
    private ?array $overrides = null;

    /**
     * Get the visible text for an element key, or the default when nobody changed it.
     *
     * @param  string  $key  Element key.
     * @param  string  $default  The text from code or config.
     * @return string The text to show.
     */
    public function get(string $key, string $default): string
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * Whether the user may edit content in place (Admin Product or Super Admin).
     *
     * @param  User|null  $user  The signed-in user.
     * @return bool True for content editors.
     */
    public function canEdit(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        return $user->loadMissing('roles')->roles
            ->whereIn('name', [AdminRole::SuperAdmin->value, AdminRole::AdminProduct->value])
            ->isNotEmpty();
    }

    /**
     * Whether pencils and "+" are shown right now.
     *
     * @param  User|null  $user  The signed-in user.
     * @return bool True when the edit mode is on.
     */
    public function isEditing(?User $user): bool
    {
        return $this->canEdit($user) && (bool) session(self::SESSION_KEY, false);
    }

    /**
     * Turn the edit mode on or off for this session.
     *
     * @param  bool  $on  True to show pencils.
     */
    public function setEditing(bool $on): void
    {
        session([self::SESSION_KEY => $on]);
    }

    /**
     * Save a text override and log the before/after values.
     *
     * @param  User  $editor  Admin Product or Super Admin.
     * @param  string  $key  Element key.
     * @param  string  $value  New visible text (empty = back to default).
     * @param  string  $default  The code/config default, for the log.
     * @param  string|null  $page  Route name of the page.
     * @param  string|null  $label  Human label of the element.
     * @return ContentChangeLog The new log row.
     *
     * @throws AuthorizationException When the user may not edit.
     */
    public function saveText(User $editor, string $key, string $value, string $default, ?string $page, ?string $label): ContentChangeLog
    {
        $this->authorizeEditor($editor);

        $key = mb_substr(trim($key), 0, 191);
        $value = mb_substr(trim($value), 0, self::MAX_LENGTH);

        return DB::transaction(function () use ($editor, $key, $value, $default, $page, $label): ContentChangeLog {
            $existing = ContentOverride::query()->where('key', $key)->lockForUpdate()->first();
            $before = $existing instanceof ContentOverride ? $existing->value : $default;

            if ($value === '' || $value === $default) {
                $existing?->delete();
                $after = $default;
            } else {
                ContentOverride::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $editor->id]);
                $after = $value;
            }

            $this->overrides = null;

            return ContentChangeLog::query()->create([
                'user_id' => $editor->id,
                'page' => $page,
                'element_key' => $key,
                'element_label' => $label !== null ? mb_substr($label, 0, 191) : null,
                'subject_type' => 'text',
                'before' => ['text' => $before, 'default' => $default],
                'after' => ['text' => $after, 'default' => $default],
            ]);
        });
    }

    /**
     * Save mentee-visible scholarship info and log the before/after values.
     *
     * @param  User  $editor  Admin Product or Super Admin.
     * @param  Scholarship  $scholarship  The scholarship to change.
     * @param  array<string, mixed>  $data  Fields from editableScholarshipFields().
     * @param  string|null  $page  Route name of the page.
     * @return ContentChangeLog The new log row.
     *
     * @throws AuthorizationException When the user may not edit.
     */
    public function saveScholarship(User $editor, Scholarship $scholarship, array $data, ?string $page): ContentChangeLog
    {
        $this->authorizeEditor($editor);

        $fields = $this->editableScholarshipFields();
        $data = array_intersect_key($data, $fields);

        return DB::transaction(function () use ($editor, $scholarship, $data, $page): ContentChangeLog {
            $before = $this->scholarshipSnapshot($scholarship);

            $scholarship->fill($this->normaliseScholarshipData($data))->save();

            return ContentChangeLog::query()->create([
                'user_id' => $editor->id,
                'page' => $page,
                'element_key' => 'scholarship:'.$scholarship->id,
                'element_label' => mb_substr('Info beasiswa: '.$scholarship->scholarship_name, 0, 191),
                'subject_type' => 'scholarship',
                'subject_id' => $scholarship->id,
                'before' => $before,
                'after' => $this->scholarshipSnapshot($scholarship->refresh()),
            ]);
        });
    }

    /**
     * The scholarship fields Admin Product may change (all are shown to mentees).
     *
     * @return array<string, array{label: string, type: string}>
     */
    public function editableScholarshipFields(): array
    {
        return [
            'scholarship_name' => ['label' => 'Nama beasiswa', 'type' => 'text'],
            'institution' => ['label' => 'Penyelenggara', 'type' => 'text'],
            'note' => ['label' => 'Catatan untuk mentee', 'type' => 'textarea'],
            'key_benefits' => ['label' => 'Manfaat utama (satu per baris)', 'type' => 'lines'],
            'values_sought' => ['label' => 'Nilai yang dicari (satu per baris)', 'type' => 'lines'],
            'opening_date' => ['label' => 'Tanggal buka', 'type' => 'date'],
            'closing_date' => ['label' => 'Tanggal tutup', 'type' => 'date'],
            'link' => ['label' => 'Tautan situs resmi', 'type' => 'url'],
        ];
    }

    /**
     * Restore the "before" value of a logged change (Super Admin only).
     *
     * @param  User  $admin  Super Admin.
     * @param  ContentChangeLog  $log  The change to undo.
     * @return ContentChangeLog The new log row for the restore.
     *
     * @throws AuthorizationException When the user is not Super Admin.
     */
    public function revert(User $admin, ContentChangeLog $log): ContentChangeLog
    {
        if (! $admin->loadMissing('roles')->roles->contains('name', AdminRole::SuperAdmin->value)) {
            throw new AuthorizationException('Hanya Super Admin yang bisa mengembalikan versi sebelumnya.');
        }

        $before = $log->before ?? [];

        $restored = match ($log->subject_type) {
            'scholarship' => $this->saveScholarship(
                $admin,
                Scholarship::query()->findOrFail($log->subject_id),
                $before,
                $log->page,
            ),
            default => $this->saveText(
                $admin,
                $log->element_key,
                (string) ($before['text'] ?? ''),
                (string) ($before['default'] ?? ''),
                $log->page,
                $log->element_label,
            ),
        };

        $log->forceFill(['reverted_at' => now(), 'reverted_by' => $admin->id])->save();

        return $restored;
    }

    /**
     * Load every override once per request through the versioned content cache.
     *
     * @return array<string, string>
     */
    private function all(): array
    {
        if ($this->overrides !== null) {
            return $this->overrides;
        }

        /** @var array<string, string> $rows */
        $rows = ContentCache::remember('content_overrides', fn (): array => ContentOverride::query()
            ->pluck('value', 'key')
            ->map(fn (mixed $value): string => (string) $value)
            ->all());

        return $this->overrides = $rows;
    }

    /**
     * Refuse users that are neither Admin Product nor Super Admin.
     *
     * @throws AuthorizationException
     */
    private function authorizeEditor(User $user): void
    {
        if (! $this->canEdit($user)) {
            throw new AuthorizationException('Kamu tidak punya akses untuk mengubah konten.');
        }
    }

    /**
     * Capture the mentee-visible scholarship fields as plain values.
     *
     * @return array<string, mixed>
     */
    private function scholarshipSnapshot(Scholarship $scholarship): array
    {
        $snapshot = [];

        foreach (array_keys($this->editableScholarshipFields()) as $field) {
            $value = $scholarship->getAttribute($field);

            $snapshot[$field] = $value instanceof CarbonImmutable ? $value->toDateString() : $value;
        }

        return $snapshot;
    }

    /**
     * Turn editor input into model values (lines into arrays, blanks into null).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normaliseScholarshipData(array $data): array
    {
        $fields = $this->editableScholarshipFields();
        $clean = [];

        foreach ($data as $field => $value) {
            if ($fields[$field]['type'] === 'lines') {
                $lines = is_array($value) ? $value : preg_split('/\r?\n/', (string) $value);
                $clean[$field] = array_values(array_filter(array_map(fn (mixed $line): string => trim((string) $line), $lines ?: []), fn (string $line): bool => $line !== ''));

                continue;
            }

            $text = is_scalar($value) ? trim((string) $value) : '';

            if ($field === 'scholarship_name') {
                // The name is required on the model, so an empty value keeps the old one.
                if ($text !== '') {
                    $clean[$field] = mb_substr($text, 0, 255);
                }

                continue;
            }

            $clean[$field] = $text === '' ? null : $text;
        }

        return $clean;
    }
}
