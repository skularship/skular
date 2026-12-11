<?php

namespace App\Services;

use App\Contracts\SiteSettingServiceInterface;
use App\Enums\AdminRole;
use App\Exceptions\SiteSettingException;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\SiteSettingApproval;
use App\Models\SiteSettingChange;
use App\Models\User;
use App\Support\SiteSettings\SettingDefinition;
use App\Support\SiteSettings\SettingRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Pengaturan Situs (revisi 2026-12-05). Stored overrides are put into the runtime config at boot, so every feature
 * keeps reading config() as before. Normal settings take effect at once; money settings wait until
 * approvalsRequired() different approvers (never the proposer) agreed: the config target, capped by the approvers
 * that exist (Farhan's decision 2026-12-05: one approver until a Co-Admin joins, then two automatically), and are refused as
 * "Kedaluwarsa" when the live value changed in the meantime. Every change is logged in site_setting_changes.
 */
class SiteSettingService implements SiteSettingServiceInterface
{
    /**
     * Values from code captured before an override replaced them.
     *
     * @var array<string, mixed>
     */
    private array $defaults = [];

    /**
     * Memoized definitions of this request.
     *
     * @var array<string, SettingDefinition>|null
     */
    private ?array $definitions = null;

    /**
     * {@inheritDoc}
     */
    public function applyOverrides(): void
    {
        try {
            /** @var array<string, mixed> $overrides */
            $overrides = Cache::rememberForever($this->cacheKey(), fn (): array => SiteSetting::query()
                ->get(['key', 'value'])
                ->mapWithKeys(fn (SiteSetting $setting): array => [$setting->key => $setting->value])
                ->all());
        } catch (Throwable) {
            // No table yet (fresh install, before migrate): run on the values from code.
            return;
        }

        foreach ($overrides as $key => $value) {
            $this->setConfig((string) $key, $value);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function definitions(): array
    {
        return $this->definitions ??= SettingRegistry::definitions(
            Product::query()->orderByRaw('coin_amount is not null')->orderBy('price_normal')->get(),
        );
    }

    /**
     * {@inheritDoc}
     */
    public function definition(string $key): ?SettingDefinition
    {
        return $this->definitions()[$key] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function current(string $key): mixed
    {
        if (str_starts_with($key, 'product:')) {
            [, $code, $column] = array_pad(explode(':', $key, 3), 3, '');

            return Product::query()->where('code', $code)->value($column);
        }

        return $this->readConfig($key);
    }

    /**
     * {@inheritDoc}
     */
    public function default(string $key): mixed
    {
        if (str_starts_with($key, 'product:')) {
            return null;
        }

        return array_key_exists($key, $this->defaults) ? $this->defaults[$key] : $this->readConfig($key);
    }

    /**
     * {@inheritDoc}
     */
    public function isOverridden(string $key): bool
    {
        return array_key_exists($key, $this->defaults) && ! $this->same($this->defaults[$key], $this->readConfig($key));
    }

    /**
     * {@inheritDoc}
     */
    public function normalize(SettingDefinition $definition, mixed $value): mixed
    {
        $fail = fn (string $message): SiteSettingException => new SiteSettingException("{$definition->label}: {$message}");

        if ($definition->nullable && ($value === null || $value === '' || $value === [])) {
            return null;
        }

        switch ($definition->type) {
            case SettingDefinition::TYPE_BOOLEAN:
                return in_array($value, [true, 1, '1', 'true', 'on'], true);

            case SettingDefinition::TYPE_INTEGER:
                if (is_string($value)) {
                    $value = trim(str_replace(['.', ' '], '', $value));
                }

                if (! is_int($value) && ! (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) && ! (is_float($value) && floor($value) === $value)) {
                    throw $fail('isi dengan angka bulat.');
                }

                $number = (int) $value;
                $this->assertRange($definition, $number, $fail);

                return $number;

            case SettingDefinition::TYPE_DECIMAL:
                // Accept "67,5" (Indonesian) as well as "67.5"; thousand dots are not used for these small numbers.
                $raw = is_string($value) ? str_replace([' ', ','], ['', '.'], trim($value)) : $value;

                if (! is_int($raw) && ! is_float($raw) && ! (is_string($raw) && preg_match('/^-?\d+(\.\d{1,2})?$/', $raw) === 1)) {
                    throw $fail('isi dengan angka, maksimal dua angka di belakang koma.');
                }

                $decimal = round((float) $raw, 2);

                if ($definition->min !== null && $decimal < $definition->min) {
                    throw $fail("paling kecil {$definition->min}.");
                }

                if ($definition->max !== null && $decimal > $definition->max) {
                    throw $fail("paling besar {$definition->max}.");
                }

                return $decimal;

            case SettingDefinition::TYPE_TEXT:
            case SettingDefinition::TYPE_TEXTAREA:
                $text = trim(strip_tags(is_scalar($value) ? (string) $value : ''));

                if ($text === '') {
                    throw $fail('tidak boleh kosong.');
                }

                if (mb_strlen($text) > $definition->max_length) {
                    throw $fail("maksimal {$definition->max_length} huruf.");
                }

                return $text;

            case SettingDefinition::TYPE_LIST:
                $lines = [];

                $raw_lines = is_array($value) ? $value : (preg_split('/\R/', is_scalar($value) ? (string) $value : '') ?: []);

                foreach ($raw_lines as $line) {
                    $line = is_array($line) ? (string) (reset($line) ?: '') : (is_scalar($line) ? (string) $line : '');
                    $line = trim(strip_tags($line));

                    if ($line === '') {
                        continue;
                    }

                    if (mb_strlen($line) > $definition->max_length) {
                        throw $fail("tiap baris maksimal {$definition->max_length} huruf.");
                    }

                    $lines[] = $line;
                }

                if ($definition->min !== null && count($lines) < $definition->min) {
                    throw $fail("isi minimal {$definition->min} baris.");
                }

                if ($definition->max !== null && count($lines) > $definition->max) {
                    throw $fail("maksimal {$definition->max} baris.");
                }

                return $lines;

            case SettingDefinition::TYPE_WEIGHTS:
                return $this->normalizeWeights($definition, $value, $fail);

            case SettingDefinition::TYPE_DATETIME:
                if (! is_string($value) || trim($value) === '') {
                    throw $fail('isi tanggal dan jam.');
                }

                try {
                    return CarbonImmutable::parse($value, (string) config('app.timezone'))->toIso8601String();
                } catch (Throwable) {
                    throw $fail('format tanggal tidak dikenali.');
                }

            case SettingDefinition::TYPE_SELECT:
                $choice = is_scalar($value) ? (string) $value : '';

                if (! array_key_exists($choice, $definition->options)) {
                    throw $fail('pilihan tidak tersedia.');
                }

                return $choice;
        }

        throw $fail('jenis isian tidak dikenali.');
    }

    /**
     * {@inheritDoc}
     */
    public function save(User $user, array $values, ?string $reason = null): array
    {
        if (! $user->can('Update:SiteSetting')) {
            throw new SiteSettingException('Kamu belum punya izin mengubah Pengaturan Situs.');
        }

        $changes = [];

        foreach ($values as $key => $raw) {
            $definition = $this->definition((string) $key);

            if (! $definition instanceof SettingDefinition) {
                throw new SiteSettingException('Ada pengaturan yang tidak dikenali. Muat ulang halaman lalu coba lagi.');
            }

            $value = $this->normalize($definition, $raw);

            if ($this->same($value, $this->current($definition->key))) {
                continue;
            }

            $changes[$definition->key] = [$definition, $value];
        }

        $this->assertConsistent($changes);

        $money = array_filter($changes, fn (array $change): bool => $change[0]->money);
        $reason = trim((string) $reason);

        if ($money !== []) {
            $this->assertReason($reason);

            $waiting = SiteSettingChange::query()
                ->whereIn('key', array_keys($money))
                ->where('status', SiteSettingChange::STATUS_PENDING)
                ->pluck('label')
                ->all();

            if ($waiting !== []) {
                throw new SiteSettingException('Masih ada usulan yang menunggu persetujuan untuk: '.implode(', ', $waiting).'. Tunggu diputuskan atau batalkan dulu.');
            }
        }

        DB::transaction(function () use ($changes, $user, $reason): void {
            foreach ($changes as [$definition, $value]) {
                $this->record($user, $definition, $value, $reason !== '' ? $reason : null);
            }
        });

        $this->forgetCache();

        return ['applied' => count($changes) - count($money), 'proposed' => count($money)];
    }

    /**
     * {@inheritDoc}
     */
    public function approve(User $user, SiteSettingChange $change): SiteSettingChange
    {
        $result = DB::transaction(function () use ($user, $change): SiteSettingChange {
            /** @var SiteSettingChange $locked */
            $locked = SiteSettingChange::query()->whereKey($change->getKey())->lockForUpdate()->firstOrFail();

            $this->assertCanDecide($user, $locked);

            SiteSettingApproval::query()->create([
                'site_setting_change_id' => $locked->id,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);

            $count = SiteSettingApproval::query()->where('site_setting_change_id', $locked->id)->count();

            if ($count < $this->approvalsRequired($locked)) {
                return $locked;
            }

            $definition = $this->definition($locked->key);

            // The live value moved since the proposal (another change, a deploy): approving would overwrite it blindly.
            if (! $definition instanceof SettingDefinition || ! $this->same($locked->old_value, $this->current($locked->key))) {
                $locked->forceFill(['status' => SiteSettingChange::STATUS_STALE, 'decided_by' => $user->id, 'decided_at' => now()])->save();

                return $locked;
            }

            $this->write($definition, $locked->new_value, $user);
            $locked->forceFill([
                'status' => SiteSettingChange::STATUS_APPLIED,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'applied_at' => now(),
            ])->save();

            return $locked;
        });

        $this->forgetCache();

        return $result->refresh();
    }

    /**
     * {@inheritDoc}
     */
    public function reject(User $user, SiteSettingChange $change, string $note): SiteSettingChange
    {
        $note = trim($note);

        if ($note === '') {
            throw new SiteSettingException('Tulis alasan penolakan supaya pengusul tahu apa yang perlu diubah.');
        }

        return DB::transaction(function () use ($user, $change, $note): SiteSettingChange {
            /** @var SiteSettingChange $locked */
            $locked = SiteSettingChange::query()->whereKey($change->getKey())->lockForUpdate()->firstOrFail();

            $this->assertCanDecide($user, $locked);

            $locked->forceFill([
                'status' => SiteSettingChange::STATUS_REJECTED,
                'decision_note' => $note,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ])->save();

            return $locked;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function cancel(User $user, SiteSettingChange $change): SiteSettingChange
    {
        return DB::transaction(function () use ($user, $change): SiteSettingChange {
            /** @var SiteSettingChange $locked */
            $locked = SiteSettingChange::query()->whereKey($change->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== SiteSettingChange::STATUS_PENDING || $locked->proposed_by !== $user->id) {
                throw new SiteSettingException('Hanya usulanmu sendiri yang masih menunggu yang bisa dibatalkan.');
            }

            $locked->forceFill(['status' => SiteSettingChange::STATUS_CANCELLED, 'decided_by' => $user->id, 'decided_at' => now()])->save();

            return $locked;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function revert(User $user, SiteSettingChange $change, ?string $reason = null): SiteSettingChange
    {
        if (! $user->can('Update:SiteSetting')) {
            throw new SiteSettingException('Kamu belum punya izin mengubah Pengaturan Situs.');
        }

        if ($change->status !== SiteSettingChange::STATUS_APPLIED) {
            throw new SiteSettingException('Hanya perubahan yang sudah berlaku yang bisa dikembalikan.');
        }

        $definition = $this->definition($change->key);

        if (! $definition instanceof SettingDefinition) {
            throw new SiteSettingException('Pengaturan ini sudah tidak bisa diubah dari admin.');
        }

        $value = $change->old_value;

        if ($this->same($value, $this->current($change->key))) {
            throw new SiteSettingException('Nilainya sudah sama dengan sebelum perubahan itu.');
        }

        $reason = trim((string) $reason) !== '' ? trim((string) $reason) : "Kembalikan perubahan #{$change->id}";

        if ($definition->money) {
            $this->assertReason($reason);

            if (SiteSettingChange::query()->where('key', $change->key)->where('status', SiteSettingChange::STATUS_PENDING)->exists()) {
                throw new SiteSettingException('Masih ada usulan yang menunggu untuk pengaturan ini.');
            }
        }

        $new = DB::transaction(fn (): SiteSettingChange => $this->record($user, $definition, $value, $reason, $change->id));

        $this->forgetCache();

        return $new;
    }

    /**
     * {@inheritDoc}
     */
    public function canApprove(User $user, SiteSettingChange $change): bool
    {
        return $change->status === SiteSettingChange::STATUS_PENDING
            && $change->proposed_by !== $user->id
            && $user->can('Approve:SiteSettingChange')
            && ! $change->approvals()->where('user_id', $user->id)->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function approvalsRequired(?SiteSettingChange $change = null): int
    {
        $target = max(1, (int) config('site_settings.money_approvals', 2));

        $approvers = User::query()
            ->whereHas('roles', fn (Builder $role): Builder => $role
                ->where('name', AdminRole::SuperAdmin->value)
                ->orWhereHas('permissions', fn (Builder $permission): Builder => $permission->where('name', 'Approve:SiteSettingChange')))
            ->when($change?->proposed_by !== null, fn (Builder $query): Builder => $query->whereKeyNot($change?->proposed_by))
            ->count();

        return max(1, min($target, $approvers));
    }

    /**
     * {@inheritDoc}
     */
    public function pendingCount(): int
    {
        return SiteSettingChange::query()->where('status', SiteSettingChange::STATUS_PENDING)->count();
    }

    /**
     * {@inheritDoc}
     */
    public function recentChanges(): array
    {
        $since = CarbonImmutable::now()->subDays(max(1, (int) config('site_settings.recent_days', 7)));
        $changes = SiteSettingChange::query()
            ->with('proposer:id,name')
            ->where(fn (Builder $query): Builder => $query
                ->where('status', SiteSettingChange::STATUS_PENDING)
                ->orWhere(fn (Builder $applied): Builder => $applied->where('status', SiteSettingChange::STATUS_APPLIED)->where('created_at', '>=', $since)))
            ->orderByDesc('id')
            ->get(['id', 'key', 'status', 'proposed_by', 'created_at', 'applied_at']);
        $recent = [];

        foreach ($changes as $change) {
            if (isset($recent[$change->key])) {
                continue;
            }

            $recent[$change->key] = [
                'at' => CarbonImmutable::parse($change->applied_at ?? $change->created_at ?? 'now'),
                'by' => $change->proposer?->name,
                'pending' => $change->status === SiteSettingChange::STATUS_PENDING,
            ];
        }

        return $recent;
    }

    /**
     * {@inheritDoc}
     */
    public function unseenKeys(User $user): array
    {
        $since = CarbonImmutable::now()->subDays(max(1, (int) config('site_settings.recent_days', 7)));

        if ($user->site_settings_seen_at !== null && $user->site_settings_seen_at->greaterThan($since)) {
            $since = CarbonImmutable::parse($user->site_settings_seen_at);
        }

        return array_values(SiteSettingChange::query()
            ->whereIn('status', [SiteSettingChange::STATUS_APPLIED, SiteSettingChange::STATUS_PENDING])
            ->where('created_at', '>', $since)
            ->where(fn (Builder $query): Builder => $query->whereNull('proposed_by')->orWhere('proposed_by', '!=', $user->id))
            ->distinct()
            ->pluck('key')
            ->map(fn (mixed $key): string => (string) $key)
            ->unique()
            ->all());
    }

    /**
     * {@inheritDoc}
     */
    public function markSeen(User $user): void
    {
        $user->forceFill(['site_settings_seen_at' => now()])->saveQuietly();
    }

    /**
     * {@inheritDoc}
     */
    public function display(mixed $value): string
    {
        return match (true) {
            $value === null => '(kosong)',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_int($value) => number_format($value, 0, ',', '.'),
            is_float($value) => rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ','),
            is_array($value) && array_is_list($value) => implode(' | ', array_map(fn (mixed $line): string => is_scalar($line) ? (string) $line : '', $value)),
            is_array($value) => implode(', ', array_map(fn (int|string $key, mixed $weight): string => "{$key}%: ".(is_scalar($weight) ? (string) $weight : ''), array_keys($value), $value)),
            is_scalar($value) => (string) $value,
            default => '-',
        };
    }

    /**
     * Log one change and apply it now, or keep it pending when it is a money setting.
     */
    private function record(User $user, SettingDefinition $definition, mixed $value, ?string $reason, ?int $reverts = null): SiteSettingChange
    {
        $change = new SiteSettingChange([
            'key' => $definition->key,
            'label' => $definition->section.' · '.$definition->label,
            'group' => $definition->group,
            'is_money' => $definition->money,
            'reason' => $reason,
            'proposed_by' => $user->id,
            'reverts_change_id' => $reverts,
        ]);
        $change->old_value = $this->current($definition->key);
        $change->new_value = $value;

        if ($definition->money) {
            $change->status = SiteSettingChange::STATUS_PENDING;
            $change->save();

            return $change;
        }

        $this->write($definition, $value, $user);
        $change->status = SiteSettingChange::STATUS_APPLIED;
        $change->applied_at = CarbonImmutable::now();
        $change->save();

        return $change;
    }

    /**
     * Make a value live: a product column, or a stored config override (removed when it equals the code value).
     */
    private function write(SettingDefinition $definition, mixed $value, User $user): void
    {
        if ($definition->isProduct()) {
            [, $code, $column] = explode(':', $definition->key, 3);
            Product::query()->where('code', $code)->firstOrFail()->forceFill([$column => $value])->save();

            return;
        }

        $default = $this->default($definition->key);

        if ($this->same($value, $default)) {
            SiteSetting::query()->where('key', $definition->key)->delete();
        } else {
            $setting = SiteSetting::query()->firstOrNew(['key' => $definition->key]);
            $setting->value = $value;
            $setting->updated_by = $user->id;
            $setting->save();
        }

        $this->setConfig($definition->key, $value);
    }

    /**
     * Set one config value, remembering the value from code the first time.
     */
    private function setConfig(string $key, mixed $value): void
    {
        if (str_starts_with($key, 'product:')) {
            return;
        }

        [$path, $item] = array_pad(explode('|', $key, 2), 2, null);

        if (! config()->has($path) || ($item !== null && ! array_key_exists($item, (array) config($path)))) {
            return;
        }

        if (! array_key_exists($key, $this->defaults)) {
            $this->defaults[$key] = $this->readConfig($key);
        }

        if ($item === null) {
            config([$path => $value]);

            return;
        }

        $parent = (array) config($path);
        $parent[$item] = $value;
        config([$path => $parent]);
    }

    /**
     * Read a config value; "path|item" reads one array key that itself holds dots.
     */
    private function readConfig(string $key): mixed
    {
        [$path, $item] = array_pad(explode('|', $key, 2), 2, null);

        if ($item === null) {
            return config($path);
        }

        $parent = config($path);

        return is_array($parent) ? ($parent[$item] ?? null) : null;
    }

    /**
     * Refuse pairs that would contradict each other after the save (min above max).
     *
     * @param  array<string, array{0: SettingDefinition, 1: mixed}>  $changes
     *
     * @throws SiteSettingException
     */
    private function assertConsistent(array $changes): void
    {
        $value = fn (string $key): mixed => array_key_exists($key, $changes) ? $changes[$key][1] : $this->current($key);

        foreach ([
            ['journey.jagoan_min', 'journey.jagoan_max', 'Minimal jagoan tidak boleh lebih besar dari maksimalnya.'],
            ['coins.mission_diamond.min', 'coins.mission_diamond.max', 'Diamond misi paling sedikit tidak boleh lebih besar dari paling banyak.'],
            ['coins.all_missions_bonus.min', 'coins.all_missions_bonus.max', 'Bonus semua misi paling sedikit tidak boleh lebih besar dari paling banyak.'],
            ['voucher.min_percent', 'voucher.max_percent', 'Diskon voucher paling kecil tidak boleh lebih besar dari paling besar.'],
        ] as [$low, $high, $message]) {
            if ((array_key_exists($low, $changes) || array_key_exists($high, $changes)) && (int) $value($low) > (int) $value($high)) {
                throw new SiteSettingException($message);
            }
        }

        foreach ($changes as $key => [$definition, $new]) {
            if (str_ends_with($key, ':price_launching') && $new !== null) {
                $normal = $value(str_replace(':price_launching', ':price_normal', $key));

                if (is_numeric($normal) && (int) $new >= (int) $normal) {
                    throw new SiteSettingException("{$definition->label}: harga launching harus lebih murah dari harga normal.");
                }
            }
        }
    }

    /**
     * @throws SiteSettingException When the reason of a money change is too short.
     */
    private function assertReason(string $reason): void
    {
        $min = (int) config('site_settings.reason_min_chars', 10);

        if (mb_strlen($reason) < $min) {
            throw new SiteSettingException("Perubahan uang butuh alasan minimal {$min} huruf, supaya penyetuju paham konteksnya.");
        }
    }

    /**
     * @throws SiteSettingException When the user may not decide on this proposal.
     */
    private function assertCanDecide(User $user, SiteSettingChange $change): void
    {
        if ($change->status !== SiteSettingChange::STATUS_PENDING) {
            throw new SiteSettingException('Usulan ini sudah diputuskan.');
        }

        if ($change->proposed_by === $user->id) {
            throw new SiteSettingException('Pengusul tidak bisa menyetujui atau menolak usulannya sendiri.');
        }

        if (! $user->can('Approve:SiteSettingChange')) {
            throw new SiteSettingException('Hanya Super Admin atau Co-Admin yang bisa memutuskan perubahan uang.');
        }

        if ($change->approvals()->where('user_id', $user->id)->exists()) {
            throw new SiteSettingException('Kamu sudah menyetujui usulan ini. Tunggu penyetuju berikutnya.');
        }
    }

    /**
     * Shape chance weights: rows of {percent, weight} or a percent => weight map.
     *
     * @param  callable(string): SiteSettingException  $fail
     * @return array<int, int>
     *
     * @throws SiteSettingException
     */
    private function normalizeWeights(SettingDefinition $definition, mixed $value, callable $fail): array
    {
        if (! is_array($value)) {
            throw $fail('isi minimal satu baris peluang.');
        }

        $weights = [];

        foreach ($value as $key => $row) {
            [$percent, $weight] = is_array($row) ? [$row['percent'] ?? null, $row['weight'] ?? null] : [$key, $row];

            if (! is_numeric($percent) || ! is_numeric($weight)) {
                throw $fail('isi persen dan bobot dengan angka.');
            }

            $percent = (int) $percent;
            $weight = (int) $weight;
            $this->assertRange($definition, $percent, $fail);

            if ($weight < 0 || $weight > 1000) {
                throw $fail('bobot harus 0 sampai 1000.');
            }

            if (array_key_exists($percent, $weights)) {
                throw $fail("persen {$percent}% muncul dua kali.");
            }

            $weights[$percent] = $weight;
        }

        if (array_sum($weights) <= 0) {
            throw $fail('total bobot harus lebih dari 0.');
        }

        ksort($weights);

        return $weights;
    }

    /**
     * @param  callable(string): SiteSettingException  $fail
     *
     * @throws SiteSettingException
     */
    private function assertRange(SettingDefinition $definition, int $number, callable $fail): void
    {
        if ($definition->min !== null && $number < $definition->min) {
            throw $fail("paling kecil {$definition->min}.");
        }

        if ($definition->max !== null && $number > $definition->max) {
            throw $fail("paling besar {$definition->max}.");
        }
    }

    /**
     * Compare two values the way they are stored (JSON), so 5 and "5" or reordered maps are not a change.
     */
    private function same(mixed $a, mixed $b): bool
    {
        $shape = function (mixed $value) use (&$shape): mixed {
            if (is_array($value)) {
                if (! array_is_list($value)) {
                    ksort($value);
                }

                return array_map($shape, $value);
            }

            return is_numeric($value) ? (string) (0 + $value) : $value;
        };

        return json_encode($shape($a)) === json_encode($shape($b));
    }

    /**
     * Drop the cached overrides so the next request reads the table again.
     */
    private function forgetCache(): void
    {
        Cache::forget($this->cacheKey());
    }

    /**
     * Cache key of the overrides.
     */
    private function cacheKey(): string
    {
        return (string) config('site_settings.cache_key', 'site_settings.overrides.v1');
    }
}
