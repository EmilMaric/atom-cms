<?php

use App\Actions\SendPasswordResetLink;
use App\Mail\ResetPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    installHotel();
    Mail::fake();
    $this->withoutMiddleware(ThrottleRequests::class);
});

function lastResetToken(): string
{
    return Mail::queued(ResetPasswordMail::class)->last()->token;
}

test('a reset link goes to the address saved on the account, spelled as saved', function () {
    $user = User::factory()->create(['mail' => 'Owner@Example.com']);

    app(SendPasswordResetLink::class)->execute($user);

    $mail = Mail::queued(ResetPasswordMail::class)->sole();

    expect(array_column($mail->to, 'address'))->toBe(['Owner@Example.com'])
        ->and(PasswordResetToken::pluck('email')->all())->toBe(['Owner@Example.com']);
});

test('a token stored for a look-alike address does not reset the account', function () {
    $victim = User::factory()->create(['mail' => 'victim@example.com']);

    PasswordResetToken::create([
        'email' => 'victim@exämple.com',
        'token' => PasswordResetToken::hashToken('look-alike-token'),
    ]);

    $this->post(route('reset.password.post', 'look-alike-token'), [
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ])->assertRedirect(route('welcome'));

    expect(Hash::check('password', $victim->fresh()->password))->toBeTrue();
});

test('a reset token only changes the password of the account it was issued for', function () {
    $owner = User::factory()->create(['mail' => 'owner@example.com']);
    $other = User::factory()->create(['mail' => 'other@example.com']);

    app(SendPasswordResetLink::class)->execute($owner);

    $this->post(route('reset.password.post', lastResetToken()), [
        'mail' => 'other@example.com',
        'email' => 'other@example.com',
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ])->assertRedirect(route('login'));

    expect(Hash::check('N3wPassword!', $owner->fresh()->password))->toBeTrue()
        ->and(Hash::check('password', $other->fresh()->password))->toBeTrue();
});

test('a new link replaces only the pending link of the same account', function () {
    $victim = User::factory()->create(['mail' => 'victim@example.com']);
    $lookAlike = User::factory()->create(['mail' => 'victim@exämple.com']);
    $send = app(SendPasswordResetLink::class);

    $send->execute($victim);
    $firstVictimToken = lastResetToken();

    // Another account whose address the column's collation treats as equal.
    $send->execute($lookAlike);

    $this->get(route('reset.password.get', $firstVictimToken))->assertOk();

    $send->execute($victim);
    $secondVictimToken = lastResetToken();

    $this->get(route('reset.password.get', $firstVictimToken))->assertRedirect(route('welcome'));
    $this->post(route('reset.password.post', $secondVictimToken), [
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ])->assertRedirect(route('login'));

    expect(Hash::check('N3wPassword!', $victim->fresh()->password))->toBeTrue()
        ->and(Hash::check('password', $lookAlike->fresh()->password))->toBeTrue();
});
