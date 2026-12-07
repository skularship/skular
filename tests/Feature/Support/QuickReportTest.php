<?php

/**
 * Floating "Laporkan" button (revisi 2026-12-05): on every app page, one tap + one choice stores a ticket with the
 * system-collected context, visible to admins as an aduan.
 */

use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Livewire\Support\QuickReport;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('shows the Laporkan button on app pages for signed-in mentees only', function (): void {
    $this->actingAs(User::factory()->profiled()->create())->get(route('dashboard'))->assertOk()
        ->assertSeeHtml('data-test="quick-report-button"');

    auth()->logout();
    $this->get(route('home'))->assertOk()->assertDontSeeHtml('data-test="quick-report-button"');
});

it('stores a quick report with the context the system collected', function (): void {
    $user = User::factory()->profiled()->create();

    Livewire::actingAs($user)->test(QuickReport::class)
        ->call('send', 'confusing', '', [
            'url' => rtrim((string) config('app.url'), '/').'/kenali-diri',
            'title' => 'Kenali diri',
            'screen' => '390x844',
            'errors' => ['TypeError: x is undefined'],
        ])
        ->assertReturned(true)
        ->assertDispatched('small-win');

    $ticket = SupportTicket::query()->sole();

    expect($ticket->user_id)->toBe($user->id)
        ->and($ticket->category)->toBe(SupportTicketCategory::Confusing)
        ->and($ticket->status)->toBe(SupportTicketStatus::New)
        ->and($ticket->subject)->toContain('Terlalu ribet')
        ->and($ticket->description)->toContain('390x844')
        ->and($ticket->description)->toContain('TypeError')
        ->and($ticket->page_url)->toEndWith('/kenali-diri');
});

it('refuses an unknown kind and keeps the daily limit', function (): void {
    $user = User::factory()->profiled()->create();
    $component = Livewire::actingAs($user)->test(QuickReport::class);

    $component->call('send', 'hack')->assertReturned(false);

    foreach (range(1, 5) as $i) {
        $component->call('send', 'design', "Warna tombol kurang kontras {$i}")->assertReturned(true);
    }

    $component->call('send', 'design', 'Satu lagi')->assertReturned(false)->assertHasErrors('report');
    expect(SupportTicket::query()->count())->toBe(5);
});

it('offers a WhatsApp link to the admin naming the ticket right after sending', function (): void {
    config(['services.support.whatsapp' => '6281234567890']);
    $user = User::factory()->profiled()->create();

    $component = Livewire::actingAs($user)->test(QuickReport::class)
        ->call('send', 'error', 'Tombol simpan nggak jalan', ['title' => 'Daftar'])
        ->assertReturned(true)
        ->assertSeeHtml('data-test="quick-report-urgent"');

    $ticket = SupportTicket::query()->sole();

    expect($component->get('urgent_url'))->toStartWith('https://wa.me/6281234567890?text=')
        ->and(rawurldecode((string) $component->get('urgent_url')))->toContain('#'.$ticket->id);
});

it('attaches a screenshot, keeps the page link on a www host and fills the urgent template', function (): void {
    Storage::fake('local');
    config(['services.support.whatsapp' => '6289604883024', 'app.url' => 'https://skularship.com']);
    $user = User::factory()->profiled()->create();

    $component = Livewire::actingAs($user)->test(QuickReport::class)
        ->set('shot', UploadedFile::fake()->image('layar.png', 800, 600))
        ->call('send', 'error', '', [
            'url' => 'https://www.skularship.com/scholarships',
            'referrer' => 'https://evil.example/x',
            'title' => 'Beasiswa',
            'focus' => 'Kartu beasiswa',
        ])
        ->assertReturned(true);

    $ticket = SupportTicket::query()->sole();
    $message = rawurldecode((string) $component->get('urgent_url'));

    expect($ticket->page_url)->toBe('https://www.skularship.com/scholarships')
        ->and($ticket->screenshot_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $ticket->screenshot_path))->toBeTrue()
        ->and($ticket->description)->toContain('Kartu beasiswa')->not->toContain('evil.example')
        ->and($component->get('shot'))->toBeNull()
        ->and($message)->toContain('URGENT')->toContain('#'.$ticket->id)->toContain('https://www.skularship.com/scholarships');
});

it('drops a page link that points to another site', function (): void {
    $user = User::factory()->profiled()->create();

    Livewire::actingAs($user)->test(QuickReport::class)
        ->call('send', 'other', 'x', ['url' => 'https://evil.example/kenali-diri'])
        ->assertReturned(true);

    expect(SupportTicket::query()->sole()->page_url)->toBeNull();
});
