@extends($authKitLayout)

@section('title', 'Create account')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Create your account</h1>
        <p class="authkit-subtitle">Start with a strong password. You can add an authenticator app and passkeys right after.</p>

        @include('auth-kit::partials.alerts')

        <form method="POST" action="{{ route('register.store') }}" class="authkit-form">
            @csrf

            <div class="authkit-field">
                <label for="name">Name</label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name') }}"
                       autocomplete="name"
                       required
                       autofocus
                       placeholder="Your name">
                @error('name')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="authkit-field">
                <label for="email">Email address</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       autocomplete="username"
                       required
                       placeholder="you@example.com">
                @error('email')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="authkit-field">
                <label for="password">Password</label>
                <input id="password"
                       name="password"
                       type="password"
                       autocomplete="new-password"
                       required
                       aria-describedby="password-hint"
                       placeholder="Create a strong password">
                <p class="authkit-hint" id="password-hint">{{ auth_kit()->passwordHint() }}</p>
                @error('password')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="authkit-field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       autocomplete="new-password"
                       required
                       placeholder="Repeat your password">
            </div>

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Create account</button>
        </form>

        @if (auth_kit()->route('login'))
            <p class="authkit-footnote">
                Already have an account?
                <a class="authkit-link" href="{{ auth_kit()->route('login') }}">Sign in</a>
            </p>
        @endif
    </div>
@endsection
