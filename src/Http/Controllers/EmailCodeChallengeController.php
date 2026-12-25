<?php

namespace LarPackage\AuthKit\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use LarPackage\AuthKit\Support\AuthKit;
use LarPackage\AuthKit\Support\EmailOtpService;
use RuntimeException;

class EmailCodeChallengeController extends Controller
{
    public function __construct(
        protected EmailOtpService $otp,
    ) {
    }

    /**
     * Show the email sign-in code form.
     */
    public function show(Request $request)
    {
        $challenge = $this->challenge($request);

        if ($challenge === null) {
            return redirect()->route('login');
        }

        $user = $this->challengedUser($challenge);

        if ($user === null) {
            $request->session()->forget('auth_kit.email_otp');

            return redirect()->route('login');
        }

        return view('auth-kit::auth.email-code', [
            'email' => $this->otp->emailFor($user) ?? '',
            'cooldownRemaining' => $this->otp->cooldownRemaining($user),
            'requiresTwoFactor' => $this->requiresTwoFactor($user),
        ]);
    }

    /**
     * Verify the emailed code and sign the user in.
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $challenge = $this->challenge($request);

        if ($challenge === null) {
            return redirect()->route('login')
                ->withErrors(['code' => 'Your sign-in session has expired. Please sign in again.']);
        }

        $user = $this->challengedUser($challenge);

        if ($user === null) {
            $request->session()->forget('auth_kit.email_otp');

            return redirect()->route('login');
        }

        if (! $this->otp->requiresChallenge($user)) {
            $request->session()->forget('auth_kit.email_otp');

            return redirect()->route('login')->withErrors([
                Fortify::username() => 'Please sign in again with your authenticator app or password.',
            ]);
        }

        if (! $this->otp->verify($user, (string) $validated['code'])) {
            return back()->withErrors(['code' => 'That code is invalid or has expired.']);
        }

        $request->session()->forget('auth_kit.email_otp');

        if ($this->requiresTwoFactor($user)) {
            $request->session()->forget('auth_kit.mfa_verified_at');
            $request->session()->put([
                'login.id' => $user->getAuthIdentifier(),
                'login.remember' => (bool) ($challenge['remember'] ?? false),
            ]);

            TwoFactorAuthenticationChallenged::dispatch($user);

            $target = route('two-factor.login');

            return $request->wantsJson()
                ? response()->json(['redirect' => $target])
                : redirect()->to($target);
        }

        $guard = Auth::guard(config('fortify.guard', 'web'));

        if (! $guard instanceof StatefulGuard) {
            throw new RuntimeException('The configured authentication guard is not stateful.');
        }

        $guard->login($user, (bool) ($challenge['remember'] ?? false));

        $request->session()->regenerate();
        $request->session()->put('auth_kit.mfa_verified_at', time());

        $response = redirect()->intended(Fortify::redirects('login'));

        return $request->wantsJson()
            ? response()->json(['redirect' => $response->getTargetUrl()])
            : $response;
    }

    /**
     * Send a new code to the challenged user, respecting the cooldown.
     */
    public function resend(Request $request)
    {
        $challenge = $this->challenge($request);

        if ($challenge === null) {
            return redirect()->route('login');
        }

        $user = $this->challengedUser($challenge);

        if ($user === null) {
            $request->session()->forget('auth_kit.email_otp');

            return redirect()->route('login');
        }

        if (! $this->otp->requiresChallenge($user)) {
            $request->session()->forget('auth_kit.email_otp');

            return redirect()->route('login')->withErrors([
                Fortify::username() => 'Please sign in again.',
            ]);
        }

        $result = $this->otp->send($user);

        if ($result['sent']) {
            return back()->with('status', 'email-code-sent');
        }

        if ($result['reason'] === 'cooldown') {
            return back()->with(
                'error',
                'Please wait '.max(1, (int) $result['retry_after']).' seconds before requesting another code.'
            );
        }

        return back()->with('error', 'We could not send a new code. Please try again later.');
    }

    /**
     * @return array{user_id: mixed, remember?: bool}|null
     */
    protected function challenge(Request $request): ?array
    {
        $challenge = $request->session()->get('auth_kit.email_otp');

        if (! is_array($challenge) || ! array_key_exists('user_id', $challenge)) {
            return null;
        }

        return $challenge;
    }

    protected function challengedUser(array $challenge): ?Authenticatable
    {
        $model = AuthKit::userModel();

        return $model::find($challenge['user_id']);
    }

    protected function requiresTwoFactor(Authenticatable $user): bool
    {
        return AuthKit::twoFactorEnabled()
            && method_exists($user, 'hasEnabledTwoFactorAuthentication')
            && $user->hasEnabledTwoFactorAuthentication();
    }
}
