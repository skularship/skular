<?php

use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Models\User;

beforeEach(function () {
    config(['support.agent.token' => str_repeat('a', 40)]);
});

/**
 * Headers of the nightly repair agent.
 *
 * @return array<string, string>
 */
function agentHeaders(?string $token = null): array
{
    return ['Authorization' => 'Bearer '.($token ?? str_repeat('a', 40)), 'Accept' => 'application/json'];
}

/**
 * An open ticket the automatic check proved.
 *
 * @param  array<string, mixed>  $attributes
 */
function provenTicket(array $attributes = []): SupportTicket
{
    return SupportTicket::factory()->for(User::factory()->create(['name' => 'Nama Rahasia']))->create([
        'category' => SupportTicketCategory::Error,
        'description' => "Tombol simpan error, hubungi rahasia@contoh.id\n\nKonteks otomatis:\n- Halaman: Esai\n- Layar: 390x664\n- Perangkat: iOS, layar sentuh",
        'page_url' => config('app.url').'/jalur/5/esai',
        'status' => SupportTicketStatus::New,
        'evidence' => ['path' => '/jalur/{id}/esai', 'step' => 'esai', 'errors' => ['TypeError: blocks is undefined'], 'checks' => ['Browser mencatat 1 error atau request gagal di halaman ini.']],
        'verification' => 'terbukti',
        'triage_status' => 'done',
        'triage_severity' => 'tinggi',
        'triage_summary' => 'Tombol simpan esai error.',
        ...$attributes,
    ]);
}

test('the agent endpoints do not exist without a token and refuse a wrong one', function () {
    config(['support.agent.token' => null]);
    $this->getJson('/agent/support/tickets', agentHeaders())->assertNotFound();

    config(['support.agent.token' => str_repeat('a', 40)]);
    $this->getJson('/agent/support/tickets', agentHeaders(str_repeat('b', 40)))->assertUnauthorized();
    $this->getJson('/agent/support/tickets')->assertUnauthorized();
});

test('the queue holds open proven tickets only, worst first, redacted and without the mentee', function () {
    $proven = provenTicket();
    $repeat = provenTicket(['duplicate_of_id' => $proven->id, 'verification' => 'pola']);
    $pattern = provenTicket(['verification' => 'pola', 'triage_severity' => 'sedang']);
    provenTicket(['verification' => 'belum']);
    provenTicket(['status' => SupportTicketStatus::Resolved]);
    provenTicket(['agent_status' => 'diperbaiki_staging']);
    $stale = provenTicket(['agent_status' => 'dikerjakan', 'agent_updated_at' => now()->subDay(), 'triage_severity' => 'rendah']);

    $response = $this->getJson('/agent/support/tickets?limit=10', agentHeaders())->assertOk();
    $tickets = collect($response->json('tickets'));

    expect($tickets->pluck('id')->all())->toBe([$proven->id, $pattern->id, $stale->id])
        ->and($tickets->first()['repeats'])->toBe(1)
        ->and($tickets->first()['step_title'])->toBe('Tulis Esai / Motlet-mu')
        ->and($tickets->first()['device'])->toBe(['Layar' => '390x664', 'Perangkat' => 'iOS, layar sentuh'])
        ->and($tickets->first()['words'])->toBe('Tombol simpan error, hubungi [email]')
        ->and($tickets->first()['errors'])->toBe(['TypeError: blocks is undefined'])
        ->and($tickets->pluck('id'))->not->toContain($repeat->id);

    expect($response->getContent())->not->toContain('rahasia@contoh.id')->not->toContain('Nama Rahasia')->not->toContain('user_id');
});

test('the agent reports progress but can never resolve a ticket', function () {
    $ticket = provenTicket();

    $this->postJson("/agent/support/tickets/{$ticket->id}", ['status' => 'dikerjakan'], agentHeaders())->assertOk();
    expect($ticket->refresh()->agent_status)->toBe('dikerjakan')
        ->and($this->getJson('/agent/support/tickets', agentHeaders())->json('tickets'))->toBe([]);

    $this->postJson("/agent/support/tickets/{$ticket->id}", [
        'status' => 'diperbaiki_staging',
        'ref' => 'a1b2c3d',
        'note' => 'Blok esai kosong sekarang aman. Cek: buka /jalur/{id}/esai lalu simpan tanpa isi.',
    ], agentHeaders())->assertOk()->assertJson(['agent_status' => 'diperbaiki_staging', 'status' => 'in_progress']);

    $ticket->refresh();
    expect($ticket->agent_ref)->toBe('a1b2c3d')
        ->and($ticket->agent_note)->toContain('Blok esai kosong')
        ->and($ticket->status)->toBe(SupportTicketStatus::InProgress)
        ->and($ticket->resolved_at)->toBeNull();

    $this->postJson("/agent/support/tickets/{$ticket->id}", ['status' => 'resolved'], agentHeaders())->assertUnprocessable();
    $this->postJson("/agent/support/tickets/{$ticket->id}", ['status' => 'butuh_manusia', 'ref' => 'x; rm -rf /'], agentHeaders())->assertUnprocessable();

    $ticket->forceFill(['status' => SupportTicketStatus::Resolved])->save();
    $this->postJson("/agent/support/tickets/{$ticket->id}", ['status' => 'dikerjakan'], agentHeaders())->assertUnprocessable();
});
