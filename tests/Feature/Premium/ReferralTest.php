<?php

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentException;
use App\Livewire\Premium\Referral;
use App\Mail\ReferralPayoutRequestedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReferralCommission;
use App\Models\ReferralPayout;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config([
        'pricing.enabled' => true,
        'services.midtrans.server_key' => 'SB-Mid-server-test',
        'services.midtrans.client_key' => 'SB-Mid-client-test',
    ]);

    Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-token'], 201)]);
});

test('every mentee gets one stable, cute code from their first name', function () {
    $user = User::factory()->create(['name' => 'Sinta Dewi']);

    $first = app(ReferralServiceInterface::class)->codeFor($user);
    $second = app(ReferralServiceInterface::class)->codeFor($user);

    expect($first->code)->toStartWith('SINTA')
        ->and($first->code)->toMatch('/^[A-Z0-9]{6,16}$/')
        ->and($second->id)->toBe($first->id);
});

test('a friend gets 10 percent off the current price and the order remembers the owner', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;

    $order = app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', strtolower($code));

    expect($order->amount)->toBe(135000)
        ->and($order->discount_amount)->toBe(15000)
        ->and($order->promo_code)->toBe($code)
        ->and($order->referrer_user_id)->toBe($owner->id);

    Http::assertSent(fn ($request) => ($request['transaction_details']['gross_amount'] ?? null) === 135000);
});

test('the same order is reused only with the same code', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;
    $checkout = app(CheckoutServiceInterface::class);

    $plain = $checkout->start($buyer, 'pro_12bln');
    $withCode = $checkout->start($buyer, 'pro_12bln', $code);

    expect($withCode->id)->not->toBe($plain->id)
        ->and($checkout->start($buyer, 'pro_12bln', $code)->id)->toBe($withCode->id);
});

test('an unknown code is refused', function () {
    expect(fn () => app(CheckoutServiceInterface::class)->start(User::factory()->create(), 'pro_12bln', 'SALAH12'))
        ->toThrow(PaymentException::class, 'tidak ditemukan');

    expect(Order::query()->count())->toBe(0);
});

test('your own code is refused', function () {
    $user = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($user)->code;

    expect(fn () => app(CheckoutServiceInterface::class)->start($user, 'pro_12bln', $code))
        ->toThrow(PaymentException::class, 'kodemu sendiri');

    expect(Order::query()->count())->toBe(0);
});

test('the monthly plan gets no referral discount', function () {
    $code = app(ReferralServiceInterface::class)->codeFor(User::factory()->create())->code;

    expect(fn () => app(CheckoutServiceInterface::class)->start(User::factory()->create(), 'pro_1bln', $code))
        ->toThrow(PaymentException::class, 'paket 12 bulan');

    expect(Order::query()->count())->toBe(0);
});

test('referral, voucher code and gacha stack, each on what is left', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;
    $voucher = UserVoucher::query()->create(['user_id' => $buyer->id, 'code' => 'HEMAT10', 'percent' => 10, 'source' => 'claim', 'expires_at' => now()->addDay()]);
    $boost = UserVoucher::query()->create(['user_id' => $buyer->id, 'code' => 'GACHA05', 'percent' => 5, 'source' => 'gacha', 'expires_at' => now()->addDay()]);

    $order = app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', $code, voucher_id: $voucher->id, boost_id: $boost->id);

    // 150.000 - 15.000 (referral) = 135.000, - 13.500 (voucher) = 121.500, - 6.075 (gacha) = 115.425.
    expect($order->amount)->toBe(115425)
        ->and($order->discount_amount)->toBe(34575)
        ->and($order->referrer_user_id)->toBe($owner->id)
        ->and($order->user_voucher_id)->toBe($voucher->id)
        ->and($order->gacha_voucher_id)->toBe($boost->id);
});

test('an account can use a referral code only once', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $code = app(ReferralServiceInterface::class)->codeFor($owner)->code;

    $order = app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', $code);
    $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

    expect(fn () => app(CheckoutServiceInterface::class)->start($buyer, 'pro_12bln', $code))
        ->toThrow(PaymentException::class, 'sudah pernah');
});

test('the billing page shows the mentee own code', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('payment.index'))->assertOk()
        ->assertSee(app(ReferralServiceInterface::class)->codeFor($user)->code);
});

/**
 * A paid order of the buyer made with the owner's code.
 */
function referredPaidOrder(User $owner, User $buyer, int $amount = 135000): Order
{
    return Order::factory()->create([
        'user_id' => $buyer->id,
        'product_id' => Product::query()->where('code', 'pro_12bln')->value('id'),
        'amount' => $amount,
        'referrer_user_id' => $owner->id,
        'status' => OrderStatus::Paid,
        'paid_at' => now(),
    ]);
}

test('a code can be renamed three times while nobody paid with it, then it is fixed', function () {
    $owner = User::factory()->create();
    $referrals = app(ReferralServiceInterface::class);
    $referrals->codeFor($owner);

    expect($referrals->changeCode($owner, 'farhan ganteng')->code)->toBe('FARHANGANTENG')
        ->and($referrals->changesLeft($owner))->toBe(2);

    expect(fn () => $referrals->changeCode($owner, 'SKULARHEMAT'))->toThrow(ValidationException::class)
        ->and(fn () => $referrals->changeCode($owner, 'a!'))->toThrow(ValidationException::class);

    $other = User::factory()->create();
    expect(fn () => $referrals->changeCode($other, 'FARHANGANTENG'))->toThrow(ValidationException::class);

    referredPaidOrder($owner, User::factory()->create());

    expect($referrals->changesLeft($owner))->toBe(0)
        ->and(fn () => $referrals->changeCode($owner, 'FARHANKEREN'))->toThrow(ValidationException::class);
});

test('only a Pro owner earns 5 percent of the paid amount, once per order', function () {
    $owner = User::factory()->create();
    $referrals = app(ReferralServiceInterface::class);

    expect($referrals->recordCommission(referredPaidOrder($owner, User::factory()->create())))->toBeNull();

    Subscription::query()->create(['user_id' => $owner->id, 'plan' => 'pro_12bln', 'active_until' => now()->addMonth()]);
    $order = referredPaidOrder($owner, User::factory()->create(), 135000);

    $commission = $referrals->recordCommission($order);
    $referrals->recordCommission($order);

    expect($commission->amount)->toBe(6750)
        ->and(ReferralCommission::query()->count())->toBe(1)
        ->and($referrals->earnings($owner))->toMatchArray(['earned' => 6750, 'available' => 6750, 'closings' => 1]);
});

test('the payment webhook credits the commission of a Pro referrer', function () {
    config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
    $owner = User::factory()->create();
    Subscription::query()->create(['user_id' => $owner->id, 'plan' => 'pro_12bln', 'active_until' => now()->addMonth()]);
    $order = referredPaidOrder($owner, User::factory()->create());
    $order->forceFill(['status' => OrderStatus::Pending, 'paid_at' => null])->save();

    $payload = [
        'order_id' => $order->order_id,
        'status_code' => '200',
        'gross_amount' => number_format($order->amount, 2, '.', ''),
        'transaction_status' => 'settlement',
        'payment_type' => 'qris',
    ];
    $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.$payload['gross_amount'].'SB-Mid-server-test');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect(ReferralCommission::query()->where('referrer_user_id', $owner->id)->value('amount'))->toBe(6750);
});

test('a payout needs the minimum, takes the whole balance, tells the team, and a rejection gives it back', function () {
    Mail::fake();
    config(['referral.payout_min' => 10000]);
    $owner = User::factory()->create();
    Subscription::query()->create(['user_id' => $owner->id, 'plan' => 'pro_12bln', 'active_until' => now()->addMonth()]);
    $referrals = app(ReferralServiceInterface::class);
    $referrals->recordCommission(referredPaidOrder($owner, User::factory()->create()));

    expect(fn () => $referrals->requestPayout($owner, 'GoPay', 'Sinta Dewi', '081234567890'))->toThrow(ValidationException::class);

    $referrals->recordCommission(referredPaidOrder($owner, User::factory()->create()));
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    $payout = $referrals->requestPayout($owner, 'GoPay', 'Sinta Dewi', '0812-3456-7890');

    expect($payout->amount)->toBe(13500)
        ->and($payout->account_number)->toBe('081234567890')
        ->and($referrals->earnings($owner)['available'])->toBe(0)
        ->and(fn () => $referrals->requestPayout($owner, 'GoPay', 'Sinta Dewi', '081234567890'))->toThrow(ValidationException::class);
    Mail::assertQueued(ReferralPayoutRequestedMail::class, fn (ReferralPayoutRequestedMail $mail): bool => $mail->hasTo($admin->email));

    $referrals->resolvePayout($payout, ReferralPayout::STATUS_REJECTED, $admin, 'Nomor salah');

    expect($referrals->earnings($owner)['available'])->toBe(13500)
        ->and(fn () => $referrals->resolvePayout($payout, ReferralPayout::STATUS_PAID, $admin))->toThrow(ValidationException::class);
});

test('Paket dan Tagihan shows the code, the Pro pitch, and lets a mentee rename it', function () {
    $user = User::factory()->create(['name' => 'Bima Sakti']);

    $this->actingAs($user)->get(route('payment.index'))->assertOk()->assertSee('data-test="billing-referral"', false);

    Livewire::actingAs($user)->test(Referral::class)
        ->assertSee('data-test="referral-pro-pitch"', false)
        ->set('new_code', 'bimajagoan')
        ->call('changeCode')
        ->assertHasNoErrors()
        ->assertSee('BIMAJAGOAN');
});
