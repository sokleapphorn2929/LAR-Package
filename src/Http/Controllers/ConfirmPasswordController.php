<?php

namespace LarPackage\AuthKit\Http\Controllers;

use Illuminate\Routing\Controller;

class ConfirmPasswordController extends Controller
{
    /**
     * Return to the account screen after a successful password confirmation.
     */
    public function __invoke()
    {
        return redirect()->route('auth-kit.account');
    }
}
