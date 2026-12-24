# Changelog

All notable changes to this package are documented here. It follows [Semantic Versioning](https://semver.org).

## [1.0.0] - Unreleased

### Added

- `SetAuthorizationHeader` middleware: copies `X-Auth-Token` into a missing or empty `Authorization` header. A real `Authorization` header always wins.
- Registered automatically at the start of the global middleware stack.
- Configurable header name and an `enabled` switch.
- Fills `PHP_AUTH_USER` and `PHP_AUTH_PW` from a `Basic` fallback, so `auth.basic` and `$request->getUser()` work too.
- Support for Laravel 10, 11, 12 and 13.
