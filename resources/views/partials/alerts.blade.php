@php
    $authKitStatusMessages = [
        'two-factor-authentication-enabled' => 'Scan the QR code with your authenticator app, then confirm with a 6-digit code.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is enabled. Save your recovery codes in a safe place.',
        'two-factor-authentication-disabled' => 'Two-factor authentication has been disabled.',
        'recovery-codes-generated' => 'New recovery codes were generated. Previous codes no longer work.',
        'passkey-registered' => 'Passkey registered.',
        'passkey-deleted' => 'Passkey removed.',
        'verification-link-sent' => 'A new verification link has been sent to your email address.',
        'email-code-sent' => 'A new sign-in code has been sent to your email address.',
    ];
@endphp

@if (session('status'))
    <div class="authkit-alert authkit-alert--success" role="status">
        {{ $authKitStatusMessages[session('status')] ?? session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="authkit-alert authkit-alert--error" role="alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="authkit-alert authkit-alert--error" role="alert">
        <ul class="authkit-alert__list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
