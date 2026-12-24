# Laravel Auth Token Fallback

[![Tests](https://github.com/bankork/laravel-auth-token-fallback/actions/workflows/tests.yml/badge.svg)](https://github.com/bankork/laravel-auth-token-fallback/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/bankork/laravel-auth-token-fallback.svg)](https://packagist.org/packages/bankork/laravel-auth-token-fallback)
[![License](https://img.shields.io/packagist/l/bankork/laravel-auth-token-fallback.svg)](LICENSE.md)

Some hosts (often cPanel servers) strip the `Authorization` header before PHP sees it. Every Bearer call then returns 401, and Basic client credentials on Passport's `/oauth/token` fail with `invalid_request` ("Check the `client_id` parameter"). Custom headers get through.

This package lets clients send the same credential a second time in `X-Auth-Token`. It puts the value back into `Authorization` before anything else reads the request, so Passport, Sanctum, JWT packages and `$request->bearerToken()` work as normal.

| Laravel | PHP |
|---|---|
| 10 | 8.1 to 8.3 |
| 11 | 8.2 to 8.4 |
| 12 | 8.2 to 8.5 |
| 13 | 8.3 to 8.5 |

## How it works

1. **The client** sends the credential in both `Authorization` and `X-Auth-Token`.
2. **The host** strips `Authorization`, but `X-Auth-Token` gets through.
3. **The middleware** runs first on every request. If `Authorization` is missing or empty and `X-Auth-Token` is present, it copies the value across.

**Why it's safe:**

- **A real `Authorization` header always wins.** The fallback only fills a missing header. It never replaces one.
- **The value is copied as it is** (`Bearer <token>` or `Basic <base64 id:secret>`), and your auth package checks it exactly as before. It is the same credential under another name, so it opens no new way in.

## Installation

```bash
composer require bankork/laravel-auth-token-fallback
```

That's all you need. The service provider is discovered automatically and adds the middleware to the **start of the global middleware stack**. It covers every route, including those outside the `api` group such as `/oauth/token`.

**Already have your own copy of this middleware?** Remove it and its registration in `bootstrap/app.php` or `app/Http/Kernel.php`, so the fallback runs only once.

Publishing the config is optional:

```bash
php artisan vendor:publish --tag=auth-token-fallback-config
```

| Key | Env | Default | What it does |
|---|---|---|---|
| `enabled` | `AUTH_TOKEN_FALLBACK_ENABLED` | `true` | Turns the fallback off without removing the package |
| `header` | `AUTH_TOKEN_FALLBACK_HEADER` | `X-Auth-Token` | The header clients send the credential in |
| `fill_basic_auth` | `AUTH_TOKEN_FALLBACK_FILL_BASIC_AUTH` | `true` | Also fills `PHP_AUTH_USER` and `PHP_AUTH_PW` from a `Basic` value |

### HTTP Basic auth

Laravel's `auth.basic` middleware and `$request->getUser()` / `$request->getPassword()` don't read the `Authorization` header. They read `PHP_AUTH_USER` and `PHP_AUTH_PW`, which PHP only fills from a real header. When the fallback carries `Basic <base64 user:password>`, the package fills those too. Set `fill_basic_auth` to `false` to turn this off.

## Keep the token out of your logs

If you log request headers, redact the fallback header next to `authorization`. Otherwise live tokens end up in your logs or database. This is the step that's easiest to forget.

```php
$secretHeaders = ['authorization', strtolower(config('auth-token-fallback.header'))];
```

## Make every client send it

The middleware only helps if clients send the header.

**Browser or SPA (axios):**

```js
api.interceptors.request.use((config) => {
  const token = getToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
    config.headers['X-Auth-Token'] = `Bearer ${token}`;
  }
  return config;
});
```

**Swagger UI** (`requestInterceptor`, for example in `resources/views/vendor/l5-swagger/index.blade.php`). This also covers the token request from the Authorize dialog:

```js
requestInterceptor: function (request) {
    if (request.headers.Authorization) {
        request.headers['X-Auth-Token'] = request.headers.Authorization;
    }
    return request;
},
```

**Laravel calling an API on another server:**

```php
Http::withToken($token)->withHeaders(['X-Auth-Token' => "Bearer {$token}"])->get($url);
```

**Postman:** set the auth on the folder or collection to API Key, added to the header, with key `X-Auth-Token` and value `Bearer {{access_token}}`.

**CORS:** if a browser app on another domain calls your API, allow `X-Auth-Token` in `config/cors.php` under `allowed_headers`. `['*']` already allows it.

## Things to watch for

- **Check first that the host really strips the header.** Call a test script with `curl -u test:test` and see whether `HTTP_AUTHORIZATION` arrives. Try the `.htaccess` fixes first (`CGIPassAuth On`, or `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`). Use this package on hosts where those don't work.
- **It is harmless where the header isn't stripped,** so you can leave it on in every environment.
- **It runs first unless something else is added before it.** Another package that also adds global middleware to the front of the stack can run before it. Make sure nothing that authenticates or logs requests runs ahead of it.

## Testing

```bash
composer test
```

This repository uses SHA-256 git object IDs. Cloning it, or installing with `composer require --prefer-source`, needs git 2.29 or newer. Normal installs download a zip and are not affected.

## License

MIT. See [LICENSE.md](LICENSE.md).
