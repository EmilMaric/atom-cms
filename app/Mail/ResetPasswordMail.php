<?php

namespace App\Mail;

use App\Support\FrontendUrls;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $token,
        public readonly string $username,
    ) {}

    /**
     * The subject names the hotel: a bare "Reset Password" is what phishing mail
     * looks like, and spam filters treat it that way.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Reset your :hotel password', ['hotel' => setting('hotel_name')]));
    }

    /**
     * A plain-text part next to the HTML one, which mail without one is marked
     * down for by spam filters.
     */
    public function content(): Content
    {
        return new Content(
            view: 'email.forgetPassword',
            text: 'email.forgetPassword-text',
            with: [
                'resetUrl' => app(FrontendUrls::class)->route('reset.password.get', ['token' => $this->token]),
                'username' => $this->username,
                'hotel' => setting('hotel_name'),
                'minutes' => (int) config('habbo.password_reset_token_time'),
            ],
        );
    }
}
