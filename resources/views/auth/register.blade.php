{{-- TODO (Aya): build this screen --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Register - LIU Lost &amp; Found</title>
</head>
<body>
    <h1>Register</h1>
    <p>Placeholder screen. Only {{ '@'.config('liu.email_domain') }} emails are accepted.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <input type="text" name="name" value="{{ old('name') }}" placeholder="Name" required>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="University email" required>
        <select name="member_type" required>
            @foreach (\App\Enums\MemberType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('member_type') === $type->value)>{{ ucfirst($type->value) }}</option>
            @endforeach
        </select>
        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="password_confirmation" placeholder="Confirm password" required>
        <button type="submit">Register</button>
    </form>

    @if ($errors->any())
        <p>{{ $errors->first() }}</p>
    @endif

    <a href="{{ route('login') }}">I already have an account</a>
</body>
</html>
