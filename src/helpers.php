<?php

use LarPackage\AuthKit\Support\AuthKit;

if (! function_exists('auth_kit')) {
    /**
     * Access the Auth Kit view/route helper.
     */
    function auth_kit(): AuthKit
    {
        return new AuthKit;
    }
}
