<?php

use App\Actions\SendPasswordResetLink;
use App\Mail\ResetPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('a reset link works once and only its hash is stored', function () {
    installHotel();
    Mail::fake();

    // The flow needs more requests than the stacked guest throttles allow.
    $this->withoutMiddleware(ThrottleRequests::class);

    $user = User::factory()->create();

    app(SendPasswordResetLink::class)->execute($user);

    $token = Mail::queued(ResetPasswordMail::class)->sole()->token;

    // The stored token is hashed - a database leak must not yield a usable link.
    expect(PasswordResetToken::whereKey($token)->exists())->toBeFalse()
        ->and(PasswordResetToken::whereKey(PasswordResetToken::hashToken($token))->exists())->toBeTrue();

    $this->get(route('reset.password.get', $token))->assertOk();

    $this->post(route('reset.password.post', $token), [
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('password');

    expect(PasswordResetToken::whereKey(PasswordResetToken::hashToken($token))->exists())->toBeTrue()
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $this->post(route('reset.password.post', $token), [
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ])->assertRedirect(route('login'));

    expect(Hash::check('N3wPassword!', $user->fresh()->password))->toBeTrue();

    // The token is consumed and cannot be replayed.
    $this->post(route('reset.password.post', $token), [
        'password' => 'An0therPass!',
        'password_confirmation' => 'An0therPass!',
    ])->assertRedirect(route('welcome'))->assertSessionHasErrors('message');

    expect(Hash::check('N3wPassword!', $user->fresh()->password))->toBeTrue();
});

test('an expired token is rejected and deleted', function () {
    installHotel();

    $user = User::factory()->create();

    PasswordResetToken::create([
        'email' => $user->mail,
        'token' => PasswordResetToken::hashToken('expired-token'),
        'created_at' => now()->subMinutes((int) config('habbo.password_reset_token_time') + 1),
    ]);

    $this->get(route('reset.password.get', 'expired-token'))
        ->assertRedirect(route('welcome'))
        ->assertSessionHasErrors('message');

    expect(PasswordResetToken::count())->toBe(0);
});

test('there is no public form to request a reset link', function () {
    installHotel();
    Mail::fake();

    $user = User::factory()->create();

    $this->get('/forgot-password')->assertNotFound();
    $this->post('/forgot-password', ['mail' => $user->mail])->assertNotFound();
    $this->postJson('/forgot-password', ['mail' => $user->mail])->assertNotFound();

    Mail::assertNothingQueued();

    expect(PasswordResetToken::count())->toBe(0);
});

test('the reset mail names the hotel and the account, and has a plain-text part', function () {
    installHotel();
    setSetting('hotel_name', 'Hobba Hotel');
    Mail::fake();

    $user = User::factory()->create(['username' => 'Pecola']);

    app(SendPasswordResetLink::class)->execute($user);

    $mail = Mail::queued(ResetPasswordMail::class)->sole();
    $link = '/reset-password/' . $mail->token;
    $minutes = (string) config('habbo.password_reset_token_time');

    $mail->assertHasSubject('Reset your Hobba Hotel password');

    expect($mail->render())->toContain('Pecola', 'Hobba Hotel', $link, $minutes . ' minutes');

    foreach (['Pecola', 'Hobba Hotel', $link, $minutes . ' minutes'] as $expected) {
        $mail->assertSeeInText($expected);
    }

    $mail->assertDontSeeInText('<');
});
