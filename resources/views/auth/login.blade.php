{{-- TODO (Aya): build this screen --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Log in - LIU Lost &amp; Found</title>
</head>
<body>
    <h1>Log in</h1>
    <p>Placeholder screen.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Log in</button>
    </form>

    @if ($errors->any())
        <p>{{ $errors->first() }}</p>
    @endif

    <a href="{{ route('register') }}">Create an account</a>
</body>
</html>
