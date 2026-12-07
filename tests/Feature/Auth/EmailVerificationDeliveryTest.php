<?php

use App\Enums\AdminRole;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Livewire\Settings\Profile;
use App\Models\User;
use App\Rules\DeliverableEmail;
use App\Support\EmailTypo;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/*
 * Verification email delivery (fix 2026-12-07): the hosting discards all mail of the domain for an hour after a few
 * failed deliveries, so typo addresses are refused, resends are limited, failures never break the page, a wrong
 * address can be fixed on the notice, and admins can resend the link.
 */

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

afterEach(function () {
    DeliverableEmail::resolveDnsUsing(null);
});

/**
 * Sign-up form data with the given email.
 *
 * @return array<string, string>
 */
function registrationData(string $email): array
{
    return [
        'name' => 'Rina Putri',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
        'age_confirmation' => '1',
    ];
}

/**
 * Make every email fail as if the SMTP server refused it.
 */
function breakMailer(): void
{
    Mail::extend('broken', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Expected response code "250/251/252" but got code "550".');
        }

        public function __toString(): string
        {
            return 'broken://';
        }
    });

    config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
}

test('typo domains of popular providers get a suggestion', function (string $typed, ?string $expected) {
    expect(EmailTypo::suggestion($typed))->toBe($expected);
})->with([
    ['rina@gmail.con', 'rina@gmail.com'],
    ['rina@gmail.comp', 'rina@gmail.com'],
    ['rina@gmial.com', 'rina@gmail.com'],
    ['rina@gmail.co.id', 'rina@gmail.com'],
    ['rina@yahoo.con', 'rina@yahoo.com'],
    ['rina@yaho.co.id', 'rina@yahoo.co.id'],
    ['rina@hotmial.com', 'rina@hotmail.com'],
    ['rina@gmail.com', null],
    ['rina@yahoo.co.id', null],
    ['rina@mail.com', null],
    ['rina@ymail.com', null],
    ['rina@ui.ac.id', null],
    ['rina@example.com', null],
]);

test('sign-up refuses a mistyped email domain with a suggestion', function () {
    Notification::fake();

    $this->post(route('register.store'), registrationData('rina@gmail.con'))
        ->assertSessionHasErrors(['email' => 'Sepertinya ada salah ketik. Maksud kamu rina@gmail.com?']);

    expect(User::query()->where('email', 'rina@gmail.con')->exists())->toBeFalse();
    Notification::assertNothingSent();
});

test('sign-up refuses a domain without mail server when the DNS check is on', function () {
    config(['auth.email_verification.check_dns' => true]);
    DeliverableEmail::resolveDnsUsing(fn (string $domain): bool => $domain !== 'kampus-tidak-ada.ac.id');

    $this->post(route('register.store'), registrationData('rina@kampus-tidak-ada.ac.id'))
        ->assertSessionHasErrors('email');

    $this->post(route('register.store'), registrationData('rina@ui.ac.id'))
        ->assertSessionHasNoErrors();
});

test('sign-up still succeeds when the verification email cannot be sent', function () {
    breakMailer();

    $this->post(route('register.store'), registrationData('rina@example.com'))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profiling', absolute: false));

    $this->assertAuthenticated();
});

test('the notice shows the address the link went to', function () {
    $user = User::factory()->unverified()->create(['email' => 'rina@example.com']);

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('rina@example.com')
        ->assertSee('Salah alamat email? Ganti di sini');
});

test('resending right after a send waits for the cooldown', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('status', 'verification-too-soon');

    Notification::assertSentToTimes($user, VerifyEmail::class, 1);

    $this->travel(61)->seconds();

    $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
    Notification::assertSentToTimes($user, VerifyEmail::class, 2);
});

test('resends stop at the hourly cap', function () {
    Notification::fake();
    config(['auth.email_verification.max_per_hour' => 2]);
    $user = User::factory()->unverified()->create();

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($user)->post(route('verification.send'));
        $this->travel(61)->seconds();
    }

    Notification::assertSentToTimes($user, VerifyEmail::class, 2);
});

test('a failed resend says so instead of claiming it was sent', function () {
    breakMailer();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->post(route('verification.send'))
        ->assertSessionHas('status', 'verification-failed');
});

test('an unverified mentee can fix a mistyped address and gets a new link', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['email' => 'rina@gmial.com']);

    $this->actingAs($user)->post(route('verification.email.update'), ['email' => 'rina@gmail.com'])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-email-changed');

    expect($user->fresh()->email)->toBe('rina@gmail.com')
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the corrected address is validated like sign-up', function () {
    Notification::fake();
    $taken = User::factory()->create(['email' => 'budi@example.com']);
    $user = User::factory()->unverified()->create(['email' => 'rina@example.com']);

    $this->actingAs($user)->post(route('verification.email.update'), ['email' => 'rina@gmail.con'])
        ->assertSessionHasErrors('email');
    $this->actingAs($user)->post(route('verification.email.update'), ['email' => $taken->email])
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('rina@example.com');
    Notification::assertNothingSent();
});

test('a verified mentee cannot change the address from the notice', function () {
    $user = User::factory()->create(['email' => 'rina@example.com']);

    $this->actingAs($user)->post(route('verification.email.update'), ['email' => 'lain@example.com'])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->email)->toBe('rina@example.com');
});

test('changing the email in settings sends a verification link to the new address', function () {
    Notification::fake();
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('email', 'baru@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the settings resend link respects the cooldown', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $component = Livewire::actingAs($user)->test(Profile::class);
    $component->call('resendVerificationNotification')->assertDispatched('toast', variant: 'info');
    $component->call('resendVerificationNotification')->assertDispatched('toast', variant: 'warning');

    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

test('an admin can resend the verification link of an unverified mentee', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    $mentee = User::factory()->unverified()->create();

    // The mentee's own send a moment ago does not block the admin.
    $mentee->sendEmailVerificationNotification();

    Livewire::actingAs($admin)
        ->test(ListUsers::class)
        ->callAction(TestAction::make('resendVerificationEmail')->table($mentee))
        ->assertNotified('Link verifikasi dikirim');

    Notification::assertSentToTimes($mentee, VerifyEmail::class, 2);
});
