@extends($authKitLayout)

@section('title', 'Recovery codes')

@section('content')
    <div class="authkit-card authkit-card--narrow">
        @include('auth-kit::partials.brand')

        <a class="authkit-back" href="{{ route('auth-kit.account') }}">← Back to account</a>

        <h1 class="authkit-title">Recovery codes</h1>
        <p class="authkit-subtitle">Each code can be used once if you lose access to your authenticator app. Store them offline and keep them private.</p>

        @include('auth-kit::partials.alerts')

        @if (count($recoveryCodes))
            <ul class="authkit-codes authkit-codes--wide">
                @foreach ($recoveryCodes as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
        @else
            <p class="authkit-hint">No recovery codes are stored for this account.</p>
        @endif

        <form method="POST"
              action="{{ route('two-factor.regenerate-recovery-codes') }}"
              class="authkit-form authkit-form--spaced"
              data-confirm="Generate a new set of recovery codes? All existing recovery codes will stop working.">
            @csrf
            <button type="submit" class="authkit-btn authkit-btn--secondary authkit-btn--block">Generate new recovery codes</button>
        </form>
    </div>
@endsection
