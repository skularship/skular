<?php

use App\Contracts\DailyDigestServiceInterface;
use App\Enums\AdminRole;
use App\Enums\ReportedField;
use App\Enums\ReportStatus;
use App\Enums\SupportTicketStatus;
use App\Filament\Widgets\FixToday;
use App\Models\DailyDigest;
use App\Models\LiveMentorMessage;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipInfoReport;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * Objektif 3 (keputusan Farhan 2026-12-08 "Admin + agent malam"): the daily "5 hal yang perlu diperbaiki hari ini".
 */
function digestSignals(): User
{
    $mentee = User::factory()->create(['name' => 'Nama Rahasia', 'email' => 'rahasia@contoh.id']);
    $scholarship = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Ramai']);

    foreach (range(1, 2) as $index) {
        $user = $index === 1 ? $mentee : User::factory()->create();
        $application = ScholarshipApplication::factory()->for($user)->create(['scholarship_id' => $scholarship->id]);
        StepFeedback::query()->create(['user_id' => $user->id, 'scholarship_application_id' => $application->id, 'step_key' => 'syarat', 'verdict' => 'confused']);
    }

    SupportTicket::factory()->for($mentee)->create([
        'status' => SupportTicketStatus::New,
        'verification' => 'terbukti',
        'triage_status' => 'done',
        'triage_kind' => 'bug',
        'triage_severity' => 'tinggi',
        'triage_summary' => 'Tombol simpan esai error.',
    ]);
    ScholarshipInfoReport::query()->create(['scholarship_id' => $scholarship->id, 'field' => ReportedField::cases()[0], 'suggested_value' => 'x', 'status' => ReportStatus::New]);
    LiveMentorMessage::query()->create(['user_id' => $mentee->id, 'session_uuid' => (string) str()->uuid(), 'context_type' => 'page', 'question_chars' => 10, 'answer_chars' => 0, 'cost' => 1, 'status' => LiveMentorMessage::STATUS_FAILED, 'coin_reference' => 'live_mentor:digest']);

    return $mentee;
}

test('the digest ranks feedback and behaviour, keeps five, and never names a mentee', function () {
    digestSignals();

    $items = app(DailyDigestServiceInterface::class)->build(now('Asia/Jakarta'));

    expect($items)->toHaveCount(4)
        ->and(array_column($items, 'kind'))->toBe(['tiket', 'bingung', 'ai', 'info'])
        ->and($items[0]['view'])->toBe('teknis')
        ->and($items[1]['title'])->toContain('bikin bingung')
        ->and($items[3]['detail'])->toContain('Beasiswa Ramai')
        ->and(json_encode($items))->not->toContain('Nama Rahasia')->not->toContain('rahasia@contoh.id');

    SupportTicket::factory()->count(6)->create(['status' => SupportTicketStatus::New, 'verification' => 'pola', 'triage_severity' => 'rendah', 'triage_summary' => 'Hal kecil.']);

    expect(app(DailyDigestServiceInterface::class)->build(now('Asia/Jakarta')))->toHaveCount(DailyDigestServiceInterface::LIMIT)
        ->and(DailyDigest::query()->count())->toBe(1);
});

test('digest:daily stores today and the dashboard and the night agent read the same list', function () {
    digestSignals();
    config(['support.agent.token' => str_repeat('a', 40)]);

    $this->artisan('digest:daily')->expectsOutputToContain('4 hal tersimpan')->assertSuccessful();

    $this->getJson('/agent/support/digest', ['Authorization' => 'Bearer '.str_repeat('a', 40)])
        ->assertOk()
        ->assertJsonPath('items.0.kind', 'tiket')
        ->assertJsonCount(4, 'items');
    $this->getJson('/agent/support/digest', ['Authorization' => 'Bearer salah'])->assertUnauthorized();

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

    Livewire::actingAs($admin)->test(FixToday::class)
        ->assertSee('Perlu diperbaiki hari ini')
        ->assertSee('Tombol simpan esai error.')
        ->assertSee('bikin bingung');

    // The Konten view only lists what Aqilah's team acts on.
    session()->put('admin_focus.view', 'konten');
    Livewire::actingAs($admin)->test(FixToday::class)
        ->assertSee('bikin bingung')
        ->assertDontSee('Tombol simpan esai error.');
});

test('a ticket the AI has not summarised yet is named by where it happened, not by the mentee words', function () {
    SupportTicket::factory()->create([
        'description' => 'Nama saya Rahasia, tombolnya error',
        'status' => SupportTicketStatus::New,
        'verification' => 'terbukti',
        'triage_summary' => null,
        'evidence' => ['step' => 'syarat', 'path' => '/dashboard'],
    ]);

    $items = app(DailyDigestServiceInterface::class)->build(now('Asia/Jakarta'));

    expect($items[0]['title'])->toBe('Laporan mentee di langkah "'.config('journey.path.syarat.title').'"')
        ->and(json_encode($items))->not->toContain('Rahasia');
});
