<?php

namespace Bankork\AuthTokenFallback\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Some hosts strip the Authorization header before PHP sees it. Clients may send the same value
 * ("Bearer <token>" or "Basic <base64 id:secret>") in a fallback header, X-Auth-Token by default.
 * A real Authorization header always wins: the fallback only fills a missing one.
 */
class SetAuthorizationHeader
{
    public const DEFAULT_HEADER = 'X-Auth-Token';

    public function __construct(private readonly Repository $config) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->config->get('auth-token-fallback.enabled', true)) {
            $this->restoreAuthorization($request);
        }

        return $next($request);
    }

    private function restoreAuthorization(Request $request): void
    {
        if ($this->hasValue($request->headers->get('Authorization'))) {
            return;
        }

        $fallback = $request->headers->get($this->config->get('auth-token-fallback.header', self::DEFAULT_HEADER));

        if (! $this->hasValue($fallback)) {
            return;
        }

        $request->headers->set('Authorization', $fallback);
        $request->server->set('HTTP_AUTHORIZATION', $fallback);

        if ($this->config->get('auth-token-fallback.fill_basic_auth', true)) {
            $this->fillBasicCredentials($request, $fallback);
        }
    }

    /**
     * Symfony's getUser() and getPassword() read PHP_AUTH_USER and PHP_AUTH_PW from the header bag,
     * which PHP only fills from a real Authorization header.
     */
    private function fillBasicCredentials(Request $request, string $authorization): void
    {
        if (stripos($authorization, 'basic ') !== 0 || $request->headers->has('PHP_AUTH_USER')) {
            return;
        }

        $decoded = base64_decode(substr($authorization, 6), true);

        if ($decoded === false || ! str_contains($decoded, ':')) {
            return;
        }

        [$user, $password] = explode(':', $decoded, 2);

        foreach (['PHP_AUTH_USER' => $user, 'PHP_AUTH_PW' => $password] as $key => $value) {
            $request->server->set($key, $value);
            $request->headers->set($key, $value);
        }
    }

    private function hasValue(mixed $header): bool
    {
        return is_string($header) && $header !== '';
    }
}
