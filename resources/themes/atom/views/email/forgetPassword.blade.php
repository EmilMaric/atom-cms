<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Reset your :hotel password', ['hotel' => $hotel]) }}</title>
</head>
<body>
<p>{{ __('Hi :username,', ['username' => $username]) }}</p>
<p>{{ __('A staff member at :hotel sent you this link so you can choose a new password for your account.', ['hotel' => $hotel]) }}</p>
<p><a href="{{ $resetUrl }}">{{ __('Choose a new password') }}</a></p>
<p>{{ __('The link works once, for :minutes minutes. If the button does not work, copy this address into your browser:', ['minutes' => $minutes]) }}<br>{{ $resetUrl }}</p>
<p>{{ __('If you did not expect this email, you can ignore it: your password stays the same.') }}</p>
<p>{{ $hotel }}</p>
</body>
</html>
