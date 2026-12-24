<?php

use Bankork\AuthTokenFallback\Http\Middleware\SetAuthorizationHeader;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Requests carry no Authorization header unless a test sends one, as on a host that strips it.
 * The probe route sits in no middleware group, like Passport's /oauth/token.
 */
beforeEach(function () {
    Route::get('/probe', fn (Request $request) => [
        'authorization' => $request->header('Authorization'),
        'bearer' => $request->bearerToken(),
        'user' => $request->getUser(),
        'password' => $request->getPassword(),
    ]);
});

function basic(string $credentials): string
{
    return 'Basic '.base64_encode($credentials);
}

it('registers the middleware first in the global stack', function () {
    $globalMiddleware = (fn () => $this->middleware)->call(app(Kernel::class));

    expect($globalMiddleware[0])->toBe(SetAuthorizationHeader::class);
});

it('copies a bearer token from X-Auth-Token into Authorization', function () {
    $this->getJson('/probe', ['X-Auth-Token' => 'Bearer abc123'])
        ->assertJson(['authorization' => 'Bearer abc123', 'bearer' => 'abc123']);
});

it('keeps a real Authorization header when both are sent', function () {
    $this->getJson('/probe', ['Authorization' => 'Bearer real', 'X-Auth-Token' => 'Bearer fallback'])
        ->assertJson(['authorization' => 'Bearer real', 'bearer' => 'real']);
});

it('fills an Authorization header that arrives empty', function () {
    $this->getJson('/probe', ['Authorization' => '', 'X-Auth-Token' => 'Bearer abc123'])
        ->assertJson(['authorization' => 'Bearer abc123']);
});

it('ignores an empty fallback header', function () {
    $this->getJson('/probe', ['X-Auth-Token' => ''])->assertJson(['authorization' => null]);
});

it('reads the fallback from the configured header name', function () {
    config(['auth-token-fallback.header' => 'X-Api-Auth']);

    $this->getJson('/probe', ['X-Api-Auth' => 'Bearer abc123', 'X-Auth-Token' => 'Bearer other'])
        ->assertJson(['authorization' => 'Bearer abc123']);
});

it('does nothing when disabled', function () {
    config(['auth-token-fallback.enabled' => false]);

    $this->getJson('/probe', ['X-Auth-Token' => 'Bearer abc123'])->assertJson(['authorization' => null]);
});

it('fills the HTTP Basic user and password from a Basic fallback', function () {
    $this->getJson('/probe', ['X-Auth-Token' => basic('client-1:se:cret')])
        ->assertJson(['user' => 'client-1', 'password' => 'se:cret']);
});

it('leaves the HTTP Basic credentials empty when the Basic value cannot be decoded', function (string $value) {
    $this->getJson('/probe', ['X-Auth-Token' => $value])
        ->assertJson(['authorization' => $value, 'user' => null, 'password' => null]);
})->with([
    'not base64' => 'Basic !!!',
    'no colon' => basic('client-1'),
]);

it('leaves the HTTP Basic credentials empty when filling them is turned off', function () {
    config(['auth-token-fallback.fill_basic_auth' => false]);

    $this->getJson('/probe', ['X-Auth-Token' => basic('client-1:secret')])
        ->assertJson(['authorization' => basic('client-1:secret'), 'user' => null]);
});
