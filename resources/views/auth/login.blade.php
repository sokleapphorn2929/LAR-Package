@extends($authKitLayout)

@section('title', 'Sign in')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Sign in</h1>
        <p class="authkit-subtitle">Use a passkey, or sign in with your email and password. We may email you a 6-digit code; if an authenticator app is enabled, you will enter its code next.</p>

        @include('auth-kit::partials.alerts')

        @if (auth_kit()->passkeysEnabled() && auth_kit()->route('passkey.login'))
            <div class="authkit-passkey"
                 data-authkit-passkey-login
                 data-options-url="{{ auth_kit()->route('passkey.login-options') }}"
                 data-submit-url="{{ auth_kit()->route('passkey.login') }}"
                 data-remember-source="#login-remember"
                 data-autofill="{{ config('auth-kit.passkeys.autofill', false) ? 'true' : 'false' }}">
                <button type="button" class="authkit-btn authkit-btn--secondary authkit-btn--block" data-authkit-passkey-login-button>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="7" cy="12" r="4"/>
                        <path d="M11 12h9M17 12v3M20 12v2"/>
                    </svg>
                    Sign in with a passkey
                </button>
                <p class="authkit-error" data-authkit-passkey-error hidden role="alert"></p>
                <noscript>
                    <p class="authkit-hint">Passkeys need JavaScript. Use your email and password below.</p>
                </noscript>

                <div class="authkit-divider"><span>or</span></div>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="authkit-form">
            @csrf

            <div class="authkit-field">
                <label for="email">Email address</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       autocomplete="{{ auth_kit()->passkeysEnabled() ? 'username webauthn' : 'username' }}"
                       required
                       autofocus
                       placeholder="you@example.com">
                @error('email')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="authkit-field">
                <div class="authkit-label-row">
                    <label for="password">Password</label>
                    @if (auth_kit()->passwordResetEnabled() && auth_kit()->route('password.request'))
                        <a class="authkit-link authkit-link--small" href="{{ auth_kit()->route('password.request') }}">Forgot password?</a>
                    @endif
                </div>
                <input id="password"
                       name="password"
                       type="password"
                       autocomplete="current-password"
                       required
                       placeholder="Enter your password">
                @error('password')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="authkit-check">
                <input id="login-remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Remember this device for 30 days</span>
            </label>

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Sign in</button>
        </form>

        @if (auth_kit()->registrationEnabled() && auth_kit()->route('register'))
            <p class="authkit-footnote">
                Don't have an account?
                <a class="authkit-link" href="{{ auth_kit()->route('register') }}">Create one</a>
            </p>
        @endif
    </div>
@endsection
