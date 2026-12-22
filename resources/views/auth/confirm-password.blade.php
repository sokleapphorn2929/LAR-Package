@extends($authKitLayout)

@section('title', 'Confirm password')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Confirm your password</h1>
        <p class="authkit-subtitle">This is a secure area. Please confirm your password before continuing.</p>

        @include('auth-kit::partials.alerts')

        @if (auth_kit()->passkeysEnabled() && auth_kit()->hasPasskeys(request()->user()) && auth_kit()->route('passkey.confirm'))
            <div class="authkit-passkey"
                 data-authkit-passkey-confirm
                 data-options-url="{{ auth_kit()->route('passkey.confirm-options') }}"
                 data-submit-url="{{ auth_kit()->route('passkey.confirm') }}">
                <button type="button" class="authkit-btn authkit-btn--secondary authkit-btn--block" data-authkit-passkey-confirm-button>
                    Confirm with a passkey
                </button>
                <p class="authkit-error" data-authkit-passkey-error hidden role="alert"></p>

                <div class="authkit-divider"><span>or</span></div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.confirm.store') }}" class="authkit-form">
            @csrf

            <div class="authkit-field">
                <label for="password">Password</label>
                <input id="password"
                       name="password"
                       type="password"
                       autocomplete="current-password"
                       required
                       autofocus
                       placeholder="Enter your password">
                @error('password')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Confirm</button>
        </form>

        @if (auth_kit()->route('auth-kit.account'))
            <p class="authkit-footnote">
                <a class="authkit-link" href="{{ auth_kit()->route('auth-kit.account') }}">Cancel</a>
            </p>
        @endif
    </div>
@endsection
