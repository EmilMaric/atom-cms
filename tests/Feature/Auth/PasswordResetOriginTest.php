<?php

use App\Actions\SendPasswordResetLink;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('password reset mail uses the configured origin despite an untrusted request host', function () {
    installHotel();
    setSetting('theme', 'atom');
    Mail::fake();
    config(['app.url' => 'https://hotel.example']);

    $user = User::factory()->create();

    // Staff send links from whatever host they reached housekeeping on.
    $this->get('http://untrusted.example/');
    app(SendPasswordResetLink::class)->execute($user);

    Mail::assertQueued(ResetPasswordMail::class, function (ResetPasswordMail $mail): bool {
        $html = $mail->render();

        expect($html)->toContain('https://hotel.example/reset-password/' . $mail->token)
            ->not->toContain('untrusted.example');

        return true;
    });
});

test('a queued password reset renders after switching to headless without a selected theme', function () {
    $queued = serialize(new ResetPasswordMail('queued-before-switch', 'Pecola'));
    config(['atom.mode' => 'headless', 'atom.frontend_url' => 'https://frontend.example.com']);
    $mail = unserialize($queued);
    expect($mail->render())->toContain('https://frontend.example.com/reset-password/queued-before-switch');
});
