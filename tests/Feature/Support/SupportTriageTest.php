<?php

use App\Ai\Agents\SupportTriageAgent;
use App\Contracts\SupportTicketServiceInterface;
use App\Contracts\SupportTriageServiceInterface;
use App\Enums\AdminRole;
use App\Enums\ReportedField;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Filament\Resources\SupportTickets\Pages\ListSupportTickets;
use App\Livewire\Support\QuickReport;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipInfoReport;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * A structured answer of SupportTriageAgent.
 *
 * @return array<string, mixed>
 */
function fakeTriage(array $overrides = []): array
{
    return [
        'kind' => 'bug',
        'severity' => 'tinggi',
        'summary' => 'Tombol simpan di halaman esai error. Hubungi rahasia@contoh.id',
        'credible' => true,
        'reply' => 'Makasih, laporanmu sudah tercatat. Tim Skular akan cek ya.',
        'answered' => false,
        ...$overrides,
    ];
}

/**
 * A waiting ticket with structured evidence, as QuickReport stores it.
 *
 * @param  array<string, mixed>  $attributes
 */
function waitingTicket(User $user, array $attributes = []): SupportTicket
{
    return SupportTicket::factory()->for($user)->create([
        'category' => SupportTicketCategory::Confusing,
        'description' => "Aku bingung mulai dari mana.\n\nKonteks otomatis:\n- Halaman: Daftar",
        'page_url' => config('app.url').'/dashboard',
        'status' => SupportTicketStatus::New,
        'triage_status' => 'pending',
        ...$attributes,
    ]);
}

/**
 * An admin with the seeded permissions of the given role.
 */
function triageAdmin(): User
{
    (new RoleSeeder)->run();

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findByName(AdminRole::CoAdmin->value, 'web'));

    return $admin;
}

test('a report with browser errors is proven, sorted by AI from redacted words, and answered to the mentee', function () {
    SupportTriageAgent::fake([fakeTriage()])->preventStrayPrompts();
    $mentee = User::factory()->profiled()->create(['name' => 'Nama Rahasia', 'email' => 'nama.rahasia@contoh.id']);

    Livewire::actingAs($mentee)->test(QuickReport::class)
        ->call('send', 'error', 'Tombol simpan error, balas ke nama.rahasia@contoh.id atau 0812-3456-7890', [
            'url' => config('app.url').'/jalur/5/esai',
            'title' => 'Esai',
            'errors' => ['TypeError: blocks is undefined'],
            'failed' => ['HTTP 500 di /jalur/5/esai (10:00 WIB)'],
        ])
        ->assertReturned(true);

    $ticket = SupportTicket::query()->sole();
    expect($ticket->triage_status)->toBe('pending')
        ->and($ticket->evidence['errors'])->toBe(['TypeError: blocks is undefined']);

    expect(app(SupportTriageServiceInterface::class)->triage($ticket))->toBeTrue();
    $ticket->refresh();

    expect($ticket->verification)->toBe('terbukti')
        ->and($ticket->evidence['step'])->toBe('esai')
        ->and($ticket->triage_status)->toBe('done')
        ->and($ticket->triage_kind)->toBe('bug')
        ->and($ticket->triage_severity)->toBe('tinggi')
        ->and($ticket->triage_summary)->toContain('[email]')->not->toContain('rahasia@contoh.id')
        ->and($ticket->reply)->toBe('Makasih, laporanmu sudah tercatat. Tim Skular akan cek ya.')
        ->and($ticket->reply_source)->toBe('ai')
        ->and($mentee->refresh()->support_reply_unread_at)->not->toBeNull();

    SupportTriageAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'Esai / Motlet')
        && str_contains($prompt->prompt, 'TypeError')
        && ! str_contains($prompt->prompt, 'nama.rahasia@contoh.id')
        && ! str_contains($prompt->prompt, '3456')
        && ! str_contains($prompt->prompt, 'Nama Rahasia'));

    // Sorting twice is harmless.
    expect(app(SupportTriageServiceInterface::class)->triage($ticket))->toBeTrue();
});

test('the same report from several mentees becomes a pattern and points at the first open ticket', function () {
    config(['support.triage.enabled' => false]);
    $first = waitingTicket(User::factory()->create(), ['evidence' => ['step' => 'esai', 'path' => '/dashboard']]);
    $second = waitingTicket(User::factory()->create(), ['evidence' => ['step' => 'esai']]);

    app(SupportTriageServiceInterface::class)->triage($second);
    $second->refresh();

    expect($second->verification)->toBe('pola')
        ->and($second->duplicate_of_id)->toBe($first->id)
        ->and($second->verification_note)->toContain('2 mentee')
        ->and($second->triage_status)->toBe('pending');

    // "Bingung" taps on the same step count as the same report too.
    $alone = waitingTicket(User::factory()->create(), ['evidence' => ['step' => 'berkas']]);
    StepFeedback::query()->create([
        'user_id' => User::factory()->create()->id,
        'scholarship_application_id' => ScholarshipApplication::factory()->create()->id,
        'step_key' => 'berkas',
        'verdict' => 'confused',
    ]);

    app(SupportTriageServiceInterface::class)->triage($alone);

    expect($alone->refresh()->verification)->toBe('pola')
        ->and($alone->duplicate_of_id)->toBeNull();
});

test('a wrong scholarship info report is passed to the research AI once', function () {
    config(['support.triage.enabled' => false]);
    $scholarship = Scholarship::factory()->create();
    $ticket = waitingTicket(User::factory()->profiled()->create(), [
        'category' => SupportTicketCategory::Scholarship,
        'description' => "Deadline-nya sudah diundur ke 30 Mei.\n\nKonteks otomatis:\n- Halaman: Detail",
        'page_url' => config('app.url').'/scholarships/'.$scholarship->id,
    ]);
    $triage = app(SupportTriageServiceInterface::class);

    $triage->triage($ticket);
    $triage->triage($ticket->refresh());

    $report = ScholarshipInfoReport::query()->sole();
    expect($report->scholarship_id)->toBe($scholarship->id)
        ->and($report->field)->toBe(ReportedField::Other)
        ->and($report->suggested_value)->toBe('Deadline-nya sudah diundur ke 30 Mei.')
        ->and($report->note)->toBe('Dari Tanya / lapor #'.$ticket->id)
        ->and($ticket->refresh()->verification)->toBe('diteruskan');
});

test('a failed AI call keeps the check, is retried by support:triage, and stops at the attempt limit', function () {
    SupportTriageAgent::fake([
        fn () => throw new RuntimeException('boom'),
        fn () => throw new RuntimeException('boom'),
        fn () => throw new RuntimeException('boom'),
    ])->preventStrayPrompts();
    $ticket = waitingTicket(User::factory()->create(), ['evidence' => ['errors' => ['ReferenceError: x'], 'path' => '/dashboard'], 'category' => SupportTicketCategory::Error]);

    expect(app(SupportTriageServiceInterface::class)->triage($ticket))->toBeFalse();
    $ticket->refresh();
    expect($ticket->triage_status)->toBe('failed')
        ->and($ticket->triage_attempts)->toBe(1)
        ->and($ticket->verification)->toBe('terbukti')
        ->and($ticket->reply)->toBeNull();

    $this->artisan('support:triage')->assertSuccessful();
    $this->artisan('support:triage')->assertSuccessful();
    $this->artisan('support:triage')->assertSuccessful();

    expect($ticket->refresh()->triage_attempts)->toBe(3)
        ->and($ticket->triage_status)->toBe('failed');
});

test('an unclear report is marked doubtful and no answer is shown when auto reply is off', function () {
    config(['support.triage.auto_reply' => false]);
    SupportTriageAgent::fake([fakeTriage(['kind' => 'lainnya', 'severity' => 'rendah', 'credible' => false])])->preventStrayPrompts();
    $ticket = waitingTicket(User::factory()->create(), ['category' => SupportTicketCategory::Other]);

    app(SupportTriageServiceInterface::class)->triage($ticket);

    expect($ticket->refresh()->verification)->toBe('ragu')
        ->and($ticket->reply)->toBeNull()
        ->and($ticket->user->support_reply_unread_at)->toBeNull();
});

test('the team reply replaces the AI answer, shows a dot, and only its mentee sees it in Laporanmu', function () {
    SupportTriageAgent::fake([fakeTriage()])->preventStrayPrompts();
    $mentee = User::factory()->profiled()->create();
    $other = User::factory()->profiled()->create();
    $ticket = waitingTicket($mentee, ['category' => SupportTicketCategory::Error]);
    $admin = triageAdmin();

    app(SupportTicketServiceInterface::class)->reply($ticket, $admin, 'Sudah kami perbaiki, coba muat ulang ya.');
    app(SupportTriageServiceInterface::class)->triage($ticket);

    $ticket->refresh();
    expect($ticket->reply)->toBe('Sudah kami perbaiki, coba muat ulang ya.')
        ->and($ticket->reply_source)->toBe('admin')
        ->and($ticket->status)->toBe(SupportTicketStatus::InProgress);

    Livewire::actingAs($mentee->refresh())->test(QuickReport::class)
        ->assertSeeHtml('data-test="quick-report-unread"')
        ->call('loadInbox')
        ->assertSee('Sudah kami perbaiki, coba muat ulang ya.')
        ->assertSee('Lagi dicek')
        ->assertDontSeeHtml('data-test="quick-report-unread"');

    expect($mentee->refresh()->support_reply_unread_at)->toBeNull();

    Livewire::actingAs($other)->test(QuickReport::class)
        ->call('loadInbox')
        ->assertDontSee('Sudah kami perbaiki')
        ->assertSee('Belum ada laporan');
});

test('an admin answers a mentee from the ticket table', function () {
    $admin = triageAdmin();
    $ticket = waitingTicket(User::factory()->create());

    Livewire::actingAs($admin)
        ->test(ListSupportTickets::class)
        ->callAction(TestAction::make('reply')->table($ticket), ['reply' => 'Langkahnya ada di menu Daftar ya.'])
        ->assertHasNoActionErrors();

    expect($ticket->refresh()->reply)->toBe('Langkahnya ada di menu Daftar ya.')
        ->and($ticket->reply_source)->toBe('admin')
        ->and($ticket->user->support_reply_unread_at)->not->toBeNull();
});
