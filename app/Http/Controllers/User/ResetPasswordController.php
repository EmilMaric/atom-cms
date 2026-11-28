<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\PasswordResetToken;
use App\Support\FrontendUrls;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The page a password reset email links to. Staff send those emails from
 * housekeeping (App\Actions\SendPasswordResetLink); there is no public form to
 * request one.
 */
class ResetPasswordController extends Controller
{
    public function showResetPassword(string $token): View|RedirectResponse
    {
        if (! $this->validToken($token)) {
            return $this->expired();
        }

        return view('auth.passwords.reset', ['token' => $token]);
    }

    public function submitResetPassword(ResetPasswordRequest $request, string $token): RedirectResponse|JsonResponse
    {
        $prt = $this->validToken($token);
        $owner = $prt?->owner();

        if ($prt === null || $owner === null) {
            $prt?->delete();

            if ($request->expectsJson()) {
                return response()->json(['code' => 'invalid_reset_token', 'message' => __('This token has expired!')], 422);
            }

            return $this->expired();
        }

        $owner->changePassword($request->password);
        $prt->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Your password has been successfully reset!')]);
        }

        return redirect(app(FrontendUrls::class)->route('login'))->with('success', __('Your password has been successfully reset!'));
    }

    private function validToken(string $token): ?PasswordResetToken
    {
        $prt = PasswordResetToken::where('token', PasswordResetToken::hashToken($token))->first();

        if ($prt !== null && $prt->hasExpired()) {
            $prt->delete();

            return null;
        }

        return $prt;
    }

    /**
     * Back to the login page: a used or expired link can only be replaced by
     * staff sending a new one.
     */
    private function expired(): RedirectResponse
    {
        return to_route('welcome')->withErrors(['message' => __('This token has expired!')]);
    }
}
