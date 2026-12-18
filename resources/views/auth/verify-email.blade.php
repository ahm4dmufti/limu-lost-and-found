{{-- TODO (Aya): build this screen --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Verify your email - LIU Lost &amp; Found</title>
</head>
<body>
    <h1>Verify your email</h1>
    <p>Placeholder screen. We sent a verification link to your email address.</p>

    @if (session('status') === 'verification-link-sent')
        <p>A new verification link has been sent.</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit">Resend verification email</button>
    </form>
</body>
</html>
