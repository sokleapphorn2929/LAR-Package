<?php

namespace LarPackage\AuthKit\Support;

use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    /**
     * Build the password rule from the package configuration.
     */
    public static function rule(): Password
    {
        $config = config('auth-kit.password', []);

        $rule = Password::min((int) ($config['min'] ?? 12));

        if (! empty($config['mixed_case'])) {
            $rule->mixedCase();
        }

        if (! empty($config['numbers'])) {
            $rule->numbers();
        }

        if (! empty($config['symbols'])) {
            $rule->symbols();
        }

        if (! empty($config['uncompromised'])) {
            $rule->uncompromised();
        }

        return $rule;
    }
}
