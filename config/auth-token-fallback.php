<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled
    |--------------------------------------------------------------------------
    |
    | Turn the fallback off without removing the package. It is harmless on
    | hosts that keep the Authorization header, so it can stay on everywhere.
    |
    */

    'enabled' => env('AUTH_TOKEN_FALLBACK_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Fallback header
    |--------------------------------------------------------------------------
    |
    | The header clients send the credential in, next to Authorization. Add it
    | to the headers your request logging redacts.
    |
    */

    'header' => env('AUTH_TOKEN_FALLBACK_HEADER', 'X-Auth-Token'),

    /*
    |--------------------------------------------------------------------------
    | Fill HTTP Basic credentials
    |--------------------------------------------------------------------------
    |
    | Laravel's auth.basic middleware and $request->getUser() read
    | PHP_AUTH_USER and PHP_AUTH_PW, not the Authorization header. When the
    | fallback carries "Basic <base64 user:password>", fill those as well.
    |
    */

    'fill_basic_auth' => env('AUTH_TOKEN_FALLBACK_FILL_BASIC_AUTH', true),

];
