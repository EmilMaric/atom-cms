<?php

namespace App\Actions;

use App\Mail\ResetPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendPasswordResetLink
{
    /**
     * Email the user a link to choose a new password. Staff send these from
     * housekeeping; there is no public form, so nobody else can make the hotel
     * send mail. A new link replaces the account's pending one.
     *
     * Only the hash of the token is stored, so a database read cannot reveal a
     * usable link. Tokens are matched to the address byte for byte, because the
     * mail column's collation may also match look-alike addresses.
     */
    public function execute(User $user): void
    {
        $token = Str::uuid()->toString();

        PasswordResetToken::where('email', $user->mail)->get()
            ->filter(fn (PasswordResetToken $row): bool => $row->email === $user->mail)
            ->each->delete();

        PasswordResetToken::create([
            'email' => $user->mail,
            'token' => PasswordResetToken::hashToken($token),
        ]);

        Mail::to($user->mail)->queue(new ResetPasswordMail($token, $user->username));
    }
}
