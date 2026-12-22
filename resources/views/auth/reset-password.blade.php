@extends($authKitLayout)

@section('title', 'Choose a new password')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Choose a new password</h1>
        <p class="authkit-subtitle">{{ auth_kit()->passwordHint() }}</p>

        @include('auth-kit::partials.alerts')

        <form method="POST" action="{{ route('password.update') }}" class="authkit-form">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <div class="authkit-field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email', request()->query('email')) }}" autocomplete="username" required placeholder="you@example.com">
                @error('email')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="authkit-field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="password-hint" placeholder="Create a strong password">
                <p class="authkit-hint" id="password-hint">{{ auth_kit()->passwordHint() }}</p>
                @error('password')
                    <p class="authkit-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="authkit-field">
                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Repeat your password">
            </div>

            <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Reset password</button>
        </form>
    </div>
@endsection
