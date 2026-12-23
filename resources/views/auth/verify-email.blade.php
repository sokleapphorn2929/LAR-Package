@extends($authKitLayout)

@section('title', 'Verify your email')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <h1 class="authkit-title">Verify your email</h1>
        <p class="authkit-subtitle">
            We sent a verification link to
            <strong>{{ request()->user()->email ?? 'your email address' }}</strong>.
            Click the link in that email to confirm your address.
        </p>

        @include('auth-kit::partials.alerts')

        @if (auth_kit()->route('verification.send'))
            <form method="POST" action="{{ auth_kit()->route('verification.send') }}" class="authkit-form">
                @csrf
                <button type="submit" class="authkit-btn authkit-btn--primary authkit-btn--block">Resend verification email</button>
            </form>
        @endif

        @if (auth_kit()->route('logout'))
            <form method="POST" action="{{ auth_kit()->route('logout') }}" class="authkit-form authkit-form--spaced">
                @csrf
                <button type="submit" class="authkit-btn authkit-btn--ghost authkit-btn--block">Sign out</button>
            </form>
        @endif
    </div>
@endsection
