<?php

namespace App\Contracts;

use App\Exceptions\SiteSettingException;
use App\Models\SiteSettingChange;
use App\Models\User;
use App\Support\SiteSettings\SettingDefinition;
use Carbon\CarbonImmutable;

/**
 * Pengaturan Situs (revisi 2026-12-05): settings Admin Product changes without code. Normal settings take effect at
 * once and are logged; money settings become proposals that only take effect after the double approval.
 */
interface SiteSettingServiceInterface
{
    /**
     * Put the stored overrides into the runtime config (called once per boot; silent when the table is missing).
     */
    public function applyOverrides(): void;

    /**
     * Every setting that may be changed, keyed by setting key.
     *
     * @return array<string, SettingDefinition>
     */
    public function definitions(): array;

    /**
     * The definition of one setting, or null when it may not be changed.
     *
     * @param  string  $key  Setting key.
     */
    public function definition(string $key): ?SettingDefinition;

    /**
     * The live value of a setting.
     *
     * @param  string  $key  Setting key.
     */
    public function current(string $key): mixed;

    /**
     * The value from code (config file / .env) before any override; null for product columns.
     *
     * @param  string  $key  Setting key.
     */
    public function default(string $key): mixed;

    /**
     * Whether a config setting currently differs from its value in code.
     *
     * @param  string  $key  Setting key.
     */
    public function isOverridden(string $key): bool;

    /**
     * Validate and shape one submitted value.
     *
     * @param  SettingDefinition  $definition  The setting.
     * @param  mixed  $value  Raw form value.
     * @return mixed The normalised value.
     *
     * @throws SiteSettingException When the value breaks a rule.
     */
    public function normalize(SettingDefinition $definition, mixed $value): mixed;

    /**
     * Save changed values: normal ones at once, money ones as proposals.
     *
     * @param  User  $user  The admin saving.
     * @param  array<string, mixed>  $values  Raw values keyed by setting key (unchanged ones are ignored).
     * @param  string|null  $reason  Why; required when a money setting changes.
     * @return array{applied: int, proposed: int}
     *
     * @throws SiteSettingException When the admin may not save or a value is refused.
     */
    public function save(User $user, array $values, ?string $reason = null): array;

    /**
     * Approve a money proposal; it takes effect once enough different approvers agreed.
     *
     * @param  User  $user  The approver.
     * @param  SiteSettingChange  $change  The pending proposal.
     * @return SiteSettingChange The proposal after the approval (applied, still pending, or stale).
     *
     * @throws SiteSettingException When the user may not approve it.
     */
    public function approve(User $user, SiteSettingChange $change): SiteSettingChange;

    /**
     * Reject a money proposal.
     *
     * @param  User  $user  The approver.
     * @param  SiteSettingChange  $change  The pending proposal.
     * @param  string  $note  Why it was rejected.
     *
     * @throws SiteSettingException When the user may not reject it.
     */
    public function reject(User $user, SiteSettingChange $change, string $note): SiteSettingChange;

    /**
     * Withdraw an own proposal.
     *
     * @param  User  $user  The proposer.
     * @param  SiteSettingChange  $change  The pending proposal.
     *
     * @throws SiteSettingException When it is not the user's pending proposal.
     */
    public function cancel(User $user, SiteSettingChange $change): SiteSettingChange;

    /**
     * Put back the value from before an applied change (money: as a new proposal).
     *
     * @param  User  $user  The admin.
     * @param  SiteSettingChange  $change  The applied change.
     * @param  string|null  $reason  Why; required for money settings.
     * @return SiteSettingChange The new change.
     *
     * @throws SiteSettingException When it cannot be reverted.
     */
    public function revert(User $user, SiteSettingChange $change, ?string $reason = null): SiteSettingChange;

    /**
     * Whether the user may approve or reject this proposal now.
     *
     * @param  User  $user  The admin.
     * @param  SiteSettingChange  $change  The proposal.
     */
    public function canApprove(User $user, SiteSettingChange $change): bool;

    /**
     * How many different approvers a money change needs right now: the target from config, but never more than
     * the approvers that exist (the proposer excluded), so one approver is enough until a second one is added.
     *
     * @param  SiteSettingChange|null  $change  The proposal, to leave its proposer out of the count.
     */
    public function approvalsRequired(?SiteSettingChange $change = null): int;

    /**
     * Number of money proposals waiting for approval.
     */
    public function pendingCount(): int;

    /**
     * Settings that changed recently: applied within `site_settings.recent_days` days, or a proposal still waiting.
     * Used for the dots on Pengaturan Situs and in the admin quick search (revisi 2026-12-11).
     *
     * @return array<string, array{at: CarbonImmutable, by: string|null, pending: bool}> Keyed by setting key, newest change.
     */
    public function recentChanges(): array;

    /**
     * Setting keys changed by someone else since the admin last opened Pengaturan Situs (within the recent window).
     *
     * @param  User  $user  The admin.
     * @return list<string>
     */
    public function unseenKeys(User $user): array;

    /**
     * Remember that the admin has seen every change up to now.
     *
     * @param  User  $user  The admin.
     */
    public function markSeen(User $user): void;

    /**
     * A value as short readable text for tables and previews.
     *
     * @param  mixed  $value  Decoded value.
     */
    public function display(mixed $value): string;
}
