<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\TestimonialKnowledgeSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    config(['pricing.enabled' => true, 'pricing.launching_until' => null]);
    Cache::forget('premium:mentee-count');
});

test('guests see the Toko page with a login banner, the best-value plan first and a price per day', function () {
    Testimonial::query()->delete();

    $response = $this->get(route('premium'))->assertOk()
        ->assertSee('premium-login-banner', false)
        ->assertSeeText('Masuk dulu ke akunmu untuk berlangganan.')
        ->assertSeeText('Paling hemat')
        ->assertSee('plan-per-day-pro_12bln', false)
        ->assertSee('data-test="premium-benefit-tryout-ielts"', false)
        ->assertSee('premium-emblem-pop', false)
        ->assertDontSee('premium-countdown', false)
        ->assertDontSee('premium-testimonials', false)
        ->assertDontSee('premium-social-proof', false);

    $html = $response->getContent();
    expect(strpos($html, 'data-test="plan-pro_12bln"'))->toBeLessThan(strpos($html, 'data-test="plan-pro_1bln"'));
});

test('the launching countdown is gone with the launching discount (keputusan 2026-12-05)', function () {
    config(['pricing.launching_until' => now()->addDays(3)->toIso8601String()]);

    $this->get(route('premium'))->assertOk()
        ->assertDontSee('premium-countdown', false)
        ->assertDontSeeText('Harga promo tinggal');
});

test('only active testimonials with the owner permission are shown', function () {
    Testimonial::factory()->create(['name' => 'Nadia S2', 'quote' => 'Checklist berkasnya bikin aku tenang.']);
    Testimonial::factory()->create(['name' => 'Tanpa Izin', 'has_permission' => false]);
    Testimonial::factory()->create(['name' => 'Disembunyikan', 'is_active' => false]);

    $this->get(route('premium'))->assertOk()
        ->assertSee('premium-testimonials', false)
        ->assertSeeText('Checklist berkasnya bikin aku tenang.')
        ->assertDontSeeText('Tanpa Izin')
        ->assertDontSeeText('Disembunyikan');
});

test('the mentee counter appears only above the configured minimum and is never inflated', function () {
    config(['pricing.social_proof_min' => 3]);
    User::factory()->count(2)->create();

    $this->get(route('premium'))->assertOk()->assertDontSee('premium-social-proof', false);

    Cache::forget('premium:mentee-count');
    User::factory()->count(12)->create();

    $this->get(route('premium'))->assertOk()
        ->assertSee('premium-social-proof', false)
        ->assertSeeText('10+');
});

test('signed-in mentees buy inside the app shell', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('premium'))->assertOk()
        ->assertSee('premium-page', false)
        ->assertSee('bottom-nav', false)
        ->assertDontSee('premium-login-banner', false);
});

test('a freshly paid order opens the purchase celebration on the status page', function () {
    $buyer = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => OrderStatus::Paid, 'paid_at' => now()]);

    $this->actingAs($buyer)->get(route('payment.status', $order))->assertOk()
        ->assertSee('payment-celebrate', false)
        ->assertSee('Yeay, kamu udah Pro!', false);

    $order->update(['paid_at' => now()->subDays(2)]);

    $this->actingAs($buyer)->get(route('payment.status', $order))->assertOk()
        ->assertDontSee('payment-celebrate', false);
});

test('the payment moments show a rotating real testimonial, never one without permission or its internal source', function () {
    Testimonial::factory()->create(['name' => 'Fariqa M.', 'quote' => 'Langkah demi langkahnya bikin aku tetap on track.', 'source' => 'Form testimoni BU 2026 (A02)']);
    Testimonial::factory()->create(['name' => 'Tanpa Izin', 'has_permission' => false]);
    $mentee = User::factory()->create();

    $this->actingAs($mentee)->get(route('premium'))->assertOk()
        ->assertSee('data-test="testimonial-rotator"', false)
        ->assertSee('Langkah demi langkahnya bikin aku tetap on track.')
        ->assertDontSee('Tanpa Izin')
        ->assertDontSee('Form testimoni BU 2026 (A02)');

    $this->actingAs($mentee)->get(route('payment.index'))->assertOk()
        ->assertSee('data-test="testimonial-rotator"', false)
        ->assertSeeText('tetap bisa digabung dengan voucher dan Lucky Draw');
});

test('without permitted testimonials the payment pages show no testimonial card', function () {
    Testimonial::query()->delete();
    Testimonial::factory()->create(['is_active' => false]);

    $this->actingAs(User::factory()->create())->get(route('payment.index'))->assertOk()
        ->assertDontSee('data-test="testimonial-rotator"', false);
});

test('the BU 2026 testimonials are live with censored names, awardees labelled, minors still off', function () {
    // Both data migrations ran in RefreshDatabase; running the seeder again adds nothing.
    (new TestimonialKnowledgeSeeder)->run();

    $knowledge = Testimonial::query()->where('source', 'like', 'Form testimoni BU 2026 (%')->get();
    $shown = Testimonial::query()->shown()->pluck('name');

    expect($knowledge)->toHaveCount(35)
        ->and($shown)->toHaveCount(33)->toContain('Te*** S.')->not->toContain('Tegar S.')
        ->and($knowledge->every(fn (Testimonial $row): bool => str_contains($row->name, '***')))->toBeTrue()
        ->and($knowledge->filter(fn (Testimonial $row): bool => str_starts_with((string) $row->context, 'Awardee BU 2026'))->count())->toBe(9)
        ->and($knowledge->filter(fn (Testimonial $row): bool => str_contains($row->source, '(C01)') || str_contains($row->source, '(C02)'))->every(fn (Testimonial $row): bool => ! $row->is_active))->toBeTrue();

    $this->get(route('premium'))->assertOk()
        ->assertSee('premium-testimonials', false)
        ->assertSeeText('Te*** S.')
        ->assertSeeText('Awardee BU 2026 · Politeknik Negeri Batam, D4');
});
