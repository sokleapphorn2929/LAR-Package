@extends($authKitLayout)

@section('title', 'Two-factor authentication')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Two-factor authentication</h1>
        <p class="authkit-subtitle">Enter the 6-digit code from your authenticator app to finish signing in.</p>

        @include('auth-kit::partials.alerts')

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="authkit-form">
            @csrf

            <div class="authkit-field">
                <label for="code">Authentication code</label>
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

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Verify and sign in</button>
        </form>

        <details class="authkit-details">
            <summary>Use a recovery code instead</summary>
            <form method="POST" action="{{ route('two-factor.login.store') }}" class="authkit-form">
                @csrf
                <div class="authkit-field">
                    <label for="recovery_code">Recovery code</label>
                    <input id="recovery_code"
                           name="recovery_code"
                           type="text"
                           autocomplete="off"
                           required
                           placeholder="xxxxxxxx-xxxxxxxx">
                    @error('recovery_code')
                        <p class="authkit-error">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="authkit-btn authkit-btn--secondary authkit-btn--block">Sign in with recovery code</button>
            </form>
        </details>

        @if (auth_kit()->route('login'))
            <p class="authkit-footnote">
                <a class="authkit-link" href="{{ auth_kit()->route('login') }}">Use a different account</a>
            </p>
        @endif
    </div>
@endsection
