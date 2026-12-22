<?php

namespace LarPackage\AuthKit\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use LarPackage\AuthKit\Support\AuthKit;
use LarPackage\AuthKit\Support\PasswordPolicy;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     * @return \Illuminate\Foundation\Auth\User
     */
    public function create(array $input)
    {
        $model = AuthKit::userModel();
        $email = Str::lower((string) ($input['email'] ?? ''));

        $input['email'] = $email;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique($model, 'email'),
            ],
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ])->validate();

        return $model::create([
            'name' => $input['name'],
            'email' => $email,
            'password' => Hash::make($input['password']),
        ]);
    }
}
