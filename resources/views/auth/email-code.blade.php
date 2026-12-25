@extends($authKitLayout)

@section('title', 'Check your email')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Check your email</h1>
        <p class="authkit-subtitle">
            Enter the 6-digit sign-in code we sent to <strong>{{ $email }}</strong>.
        </p>

        @include('auth-kit::partials.alerts')

        @if ($requiresTwoFactor)
            <p class="authkit-hint">
                After this email code, you will also enter the 6-digit code from your authenticator app.
            </p>
        @endif

        <form method="POST" action="{{ route('auth-kit.email-code.verify') }}" class="authkit-form">
            @csrf

            <div class="authkit-field">
                <label for="code">Sign-in code</label>
                <input id="code"
                       name="code"
                       type="text"
                       inputmode="numeric"
                       autocomplete="one-time-code"
                       pattern="[0-9]*"
                       maxlength="6"
                       required
                       autofocus
                       placeholder="123456">
                @error('code')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">
                {{ $requiresTwoFactor ? 'Continue to authenticator app' : 'Verify and sign in' }}
            </button>
        </form>

        <div class="authkit-passkey">
            @if ($cooldownRemaining > 0)
                <p class="authkit-hint">
                    You can request another code in {{ $cooldownRemaining }} seconds.
                    Reload this page to update the timer.
                </p>
                <button type="button" class="authkit-btn authkit-btn--secondary authkit-btn--block" disabled>Send a new code</button>
            @else
                <form method="POST" action="{{ route('auth-kit.email-code.resend') }}">
                    @csrf
                    <button type="submit" class="authkit-btn authkit-btn--secondary authkit-btn--block">Send a new code</button>
                </form>
            @endif
            <p class="authkit-hint">
                The code expires after {{ (int) ceil(config('auth-kit.email_otp.expires_after', 600) / 60) }} minutes
                and can only be used once. Check your spam folder if it is missing.
            </p>
        </div>

        @if (auth_kit()->route('login'))
            <p class="authkit-footnote">
                <a class="authkit-link" href="{{ auth_kit()->route('login') }}">Use a different account</a>
            </p>
        @endif
    </div>
@endsection
