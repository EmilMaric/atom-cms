{{-- Plain text, so values are printed as they are: escaping would show HTML entities in the mail. --}}
{!! __('Hi :username,', ['username' => $username]) !!}

{!! __('A staff member at :hotel sent you this link so you can choose a new password for your account.', ['hotel' => $hotel]) !!}

{!! $resetUrl !!}

{!! __('The link works once, for :minutes minutes.', ['minutes' => $minutes]) !!}

{!! __('If you did not expect this email, you can ignore it: your password stays the same.') !!}

{!! $hotel !!}
