@extends($authKitLayout)

@section('title', 'Reset password')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Reset your password</h1>
        <p class="authkit-subtitle">Enter the email address for your account and we will send you a reset link.</p>

        @include('auth-kit::partials.alerts')

        <form method="POST" action="{{ route('password.email') }}" class="authkit-form">
            @csrf

            <div class="authkit-field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="you@example.com">
                @error('email')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Email password reset link</button>
        </form>

        @if (auth_kit()->route('login'))
            <p class="authkit-footnote">
                <a class="authkit-link" href="{{ auth_kit()->route('login') }}">Back to sign in</a>
            </p>
        @endif
    </div>
@endsection
