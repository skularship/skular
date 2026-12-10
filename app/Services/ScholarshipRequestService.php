<?php

namespace App\Services;

use App\Contracts\ScholarshipRequestServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\ReportStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stores "Beasiswa yang kamu cari tidak ada?" requests (plain text, rate limited) and the admin decision on them.
 */
class ScholarshipRequestService implements ScholarshipRequestServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function submit(User $user, array $input): ScholarshipRequest
    {
        $clean = [
            'name' => $this->plain($input['name'] ?? null, 200),
            'search' => $this->plain($input['search'] ?? null, 200),
            'level' => is_string($input['level'] ?? null) && $input['level'] !== '' ? $input['level'] : null,
            'link' => $this->plain($input['link'] ?? null, 500),
            'note' => $this->plain($input['note'] ?? null, self::MAX_NOTE_LENGTH),
        ];

        Validator::make($clean, [
            'name' => ['required', 'string', 'min:3', 'max:200'],
            'search' => ['nullable', 'string', 'max:200'],
            'level' => ['nullable', Rule::enum(EducationLevel::class)],
            'link' => ['nullable', 'url:http,https', 'max:500'],
            'note' => ['nullable', 'string', 'max:'.self::MAX_NOTE_LENGTH],
        ], [
            'name.required' => __('Tulis nama beasiswanya dulu ya.'),
            'name.min' => __('Nama beasiswanya kependekan.'),
            'link.url' => __('Tautannya harus diawali http:// atau https://.'),
        ])->validate();

        $name = (string) $clean['name'];
        $name_key = Scholarship::nameKey(Str::squish($name));

        $open = ScholarshipRequest::query()
            ->where('user_id', $user->id)
            ->where('name_key', $name_key)
            ->whereIn('status', array_map(fn (ReportStatus $status): string => $status->value, ReportStatus::openCases()))
            ->first();

        if ($open instanceof ScholarshipRequest) {
            return $open;
        }

        $today = ScholarshipRequest::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        if ($today >= self::DAILY_LIMIT) {
            throw ValidationException::withMessages([
                'name' => __('Kamu sudah mengirim :n permintaan hari ini. Coba lagi besok ya.', ['n' => self::DAILY_LIMIT]),
            ]);
        }

        return ScholarshipRequest::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'name_key' => $name_key,
            'search' => $clean['search'],
            'level' => $clean['level'],
            'link' => $clean['link'],
            'note' => $clean['note'],
            'status' => ReportStatus::New,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function demandFor(string $name_key): int
    {
        return ScholarshipRequest::query()
            ->where('name_key', $name_key)
            ->whereIn('status', array_map(fn (ReportStatus $status): string => $status->value, ReportStatus::openCases()))
            ->distinct()
            ->count('user_id');
    }

    /**
     * {@inheritDoc}
     */
    public function review(ScholarshipRequest $request, User $admin, ReportStatus $status, ?string $note = null, ?int $scholarship_id = null): int
    {
        $note = $this->plain($note, 1000);

        return ScholarshipRequest::query()
            ->where('name_key', $request->name_key)
            ->where(fn ($query) => $query
                ->whereKey($request->id)
                ->orWhereIn('status', array_map(fn (ReportStatus $open): string => $open->value, ReportStatus::openCases())))
            ->update(array_filter([
                'status' => $status->value,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'admin_note' => $note,
                'scholarship_id' => $scholarship_id,
                'updated_at' => now(),
            ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * Plain one-line text: tags stripped, whitespace collapsed, cut to a length; empty becomes null.
     *
     * @param  mixed  $value  Raw input.
     * @param  int  $max  Longest length kept.
     */
    private function plain(mixed $value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = Str::squish(strip_tags($value));

        return $text === '' ? null : Str::limit($text, $max, '');
    }
}
