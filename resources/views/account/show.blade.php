@extends($authKitLayout)

@section('title', 'Account security')

@section('content')
    <div class="authkit-card authkit-card--wide">
        <header class="authkit-account-header">
            <div>
                <p class="authkit-eyebrow">Account</p>
                <h1 class="authkit-title">{{ $user->name ?? $user->email }}</h1>
                <p class="authkit-subtitle">{{ $user->email }}</p>
            </div>
            @if (auth_kit()->route('logout'))
                <form method="POST" action="{{ auth_kit()->route('logout') }}">
                    @csrf
                    <button type="submit" class="authkit-btn authkit-btn--ghost">Sign out</button>
                </form>
            @endif
        </header>

        @include('auth-kit::partials.alerts')

        @if ($confirmRequired && ! $passwordConfirmed)
            <div class="authkit-notice">
                <p>For your security, confirm your password before changing two-factor or passkey settings.</p>
                <a class="authkit-btn authkit-btn--secondary" href="{{ route('auth-kit.account.confirm-password') }}">Confirm password</a>
            </div>
        @endif

        @if (auth_kit()->emailOtpEnabled())
            <p class="authkit-hint">
                Password sign-ins require a 6-digit code sent to your verified email address. If an
                authenticator app is enabled, you will then enter its code as well. Passkey sign-ins skip both steps.
            </p>
        @endif

        <section class="authkit-section" id="two-factor">
            <div class="authkit-section__head">
                <div>
                    <h2>Authenticator app</h2>
                    <p class="authkit-hint">Use time-based 6-digit codes from Google Authenticator, Authy, 1Password, or a similar app.</p>
                </div>
                @if ($twoFactorAvailable)
                    <span class="authkit-badge {{ $twoFactorEnabled ? 'authkit-badge--ok' : 'authkit-badge--off' }}">
                        {{ $twoFactorEnabled ? 'Enabled' : ($twoFactorPending ? 'Pending' : 'Off') }}
                    </span>
                @endif
            </div>

            @if (! $twoFactorAvailable)
                <p class="authkit-hint">
                    Two-factor authentication is unavailable. Enable Fortify's two-factor feature and add the
                    <code>TwoFactorAuthenticatable</code> trait to your user model.
                </p>
            @elseif ($twoFactorPending && ! $passwordConfirmed)
                <p class="authkit-hint">
                    Confirm your password (above) to continue setting up two-factor authentication.
                </p>
            @elseif ($twoFactorPending)
                <p class="authkit-hint">Scan this QR code with your authenticator app, then enter the 6-digit code to finish setup.</p>

                <div class="authkit-setup">
                    <div class="authkit-qr">
                        {!! $qrSvg !!}
                    </div>

                    <div class="authkit-setup__side">
                        <p class="authkit-hint">Can't scan it? Enter this setup key manually:</p>
                        <code class="authkit-secret">{{ $secretKey }}</code>

                        <form method="POST" action="{{ route('two-factor.confirm') }}" class="authkit-inline-form">
                            @csrf
                            <label for="two_factor_code">6-digit code</label>
                            <div class="authkit-inline-row">
                                <input id="two_factor_code"
                                       name="code"
                                       type="text"
                                       inputmode="numeric"
                                       autocomplete="one-time-code"
                                       pattern="[0-9]*"
                                       maxlength="6"
                                       required
                                       placeholder="123456">
                                <button type="submit" class="authkit-btn authkit-btn--primary" @disabled(! $passwordConfirmed)>Confirm</button>
                            </div>
                            @error('code')
                                <p class="authkit-error">{{ $message }}</p>
                            @enderror
                        </form>

                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="authkit-btn authkit-btn--ghost" @disabled(! $passwordConfirmed)>Cancel setup</button>
                        </form>
                    </div>
                </div>
            @elseif ($twoFactorEnabled)
                <p class="authkit-hint">
                    Two-factor authentication is protecting your sign-in. Keep your recovery codes somewhere safe and offline.
                </p>

                @if (count($recoveryCodes))
                    <div class="authkit-alert authkit-alert--warning">
                        <strong>Save your recovery codes now.</strong>
                        Each code works once. You can see them again later after confirming your password.
                    </div>
                    <ul class="authkit-codes">
                        @foreach ($recoveryCodes as $code)
                            <li><code>{{ $code }}</code></li>
                        @endforeach
                    </ul>
                @endif

                <div class="authkit-actions">
                    <a class="authkit-btn authkit-btn--secondary" href="{{ route('auth-kit.account.recovery-codes') }}">View recovery codes</a>

                    <form method="POST"
                          action="{{ route('two-factor.disable') }}"
                          data-confirm="Disable two-factor authentication? Your account will be protected by password only.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="authkit-btn authkit-btn--danger" @disabled(! $passwordConfirmed)>Disable 2FA</button>
                    </form>
                </div>
            @else
                <p class="authkit-hint">Add an extra layer of security to your account. You will scan a QR code with an authenticator app.</p>
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button type="submit" class="authkit-btn authkit-btn--primary" @disabled(! $passwordConfirmed)>Set up authenticator app</button>
                </form>
            @endif
        </section>

        <section class="authkit-section" id="passkeys">
            <div class="authkit-section__head">
                <div>
                    <h2>Passkeys</h2>
                    <p class="authkit-hint">Sign in with your fingerprint, face, or device PIN instead of a password.</p>
                </div>
                @if ($passkeyAvailable)
                    <span class="authkit-badge {{ $passkeys->isNotEmpty() ? 'authkit-badge--ok' : 'authkit-badge--off' }}">
                        {{ $passkeys->count() }} {{ $passkeys->count() === 1 ? 'passkey' : 'passkeys' }}
                    </span>
                @endif
            </div>

            @if (! $passkeyAvailable)
                <p class="authkit-hint">
                    Passkeys are unavailable. Enable Fortify's passkeys feature, implement
                    <code>Laravel\Fortify\Contracts\PasskeyUser</code>, use <code>PasskeyAuthenticatable</code>,
                    and run the included migration.
                </p>
            @else
                @if ($passkeys->isEmpty())
                    <p class="authkit-hint">No passkeys yet. Add your first one to enable passwordless sign-in.</p>
                @else
                    <ul class="authkit-list">
                        @foreach ($passkeys as $passkey)
                            <li class="authkit-list__item">
                                <div>
                                    <strong class="authkit-list__title">{{ $passkey->name }}</strong>
                                    <span class="authkit-hint">
                                        {{ $passkey->authenticator ?: 'Passkey' }}
                                        · added {{ optional($passkey->created_at)->toFormattedDateString() ?? 'recently' }}
                                        · last used {{ $passkey->last_used_at ? $passkey->last_used_at->diffForHumans() : 'never' }}
                                    </span>
                                </div>

                                <form method="POST"
                                      action="{{ route('passkey.destroy', $passkey) }}"
                                      data-confirm="Remove the passkey '{{ $passkey->name }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="authkit-btn authkit-btn--ghost authkit-btn--small" @disabled(! $passwordConfirmed)>Remove</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="authkit-passkey"
                     data-authkit-passkey-register
                     data-options-url="{{ route('passkey.registration-options') }}"
                     data-submit-url="{{ route('passkey.store') }}"
                     data-confirm-url="{{ route('auth-kit.account.confirm-password') }}">
                    <label for="passkey_name">Passkey name</label>
                    <div class="authkit-inline-row">
                        <input id="passkey_name"
                               data-authkit-passkey-name
                               type="text"
                               maxlength="80"
                               placeholder="e.g. My laptop"
                               autocomplete="off">
                        <button type="button"
                                class="authkit-btn authkit-btn--primary"
                                data-authkit-passkey-register-button
                                @disabled(! $passwordConfirmed)>Add passkey</button>
                    </div>
                    <p class="authkit-hint">A passkey is stored on your device or password manager. Your fingerprint, face, or PIN protects it.</p>
                    <p class="authkit-error" data-authkit-passkey-error hidden role="alert"></p>
                    <noscript>
                        <p class="authkit-hint">Adding a passkey needs JavaScript.</p>
                    </noscript>
                </div>
            @endif
        </section>
    </div>
@endsection
