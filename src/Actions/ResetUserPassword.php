<?php

namespace LarPackage\AuthKit\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use LarPackage\AuthKit\Notifications\SecuritySettingChanged;
use LarPackage\AuthKit\Support\PasswordPolicy;

class ResetUserPassword implements ResetsUserPasswords
{
    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  \Illuminate\Foundation\Auth\User  $user
     * @param  array<string, mixed>  $input
     */
    public function reset($user, array $input): void
    {
        Validator::make($input, [
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('auth-kit.notifications.security_changes', true) && method_exists($user, 'notify')) {
            rescue(fn () => $user->notify(new SecuritySettingChanged('password', 'changed')));
        }
    }
}
