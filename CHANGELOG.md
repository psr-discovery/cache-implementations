# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.7.0] - 2026-12-13

### Added

-   `phpfastcache/phpfastcache` 9.0 and 9.1 are recognised: the range is `^9.0` instead of `^9.2`, as in the PSR-16 registry. Both releases implement PSR-6 as 9.2 does.

## [1.6.0] - 2026-12-13

### Changed

-   `laminas/laminas-cache` is recognised at `^3.0 | ^4.0`. The `^2.8` term is gone: no 2.x release installs on PHP 8.2, the oldest PHP this package supports.

## [1.5.0] - 2026-12-12

### Removed

-   The candidate for `psr-mock/cache-implementation`. No package of that name has been published, so it never matched. It returns when the package exists.

### Fixed

-   `cache/apcu-adapter` is no longer built when the APCu extension is not loaded. `Discover::cache()` returned a pool whose first `save()` failed with `Call to undefined function apcu_store()`; it now moves on to the next candidate. `Discover::caches()` still lists the package.

## [1.4.0] - 2026-12-09

### Added

-   Support for [`beste/in-memory-cache`](https://github.com/beste/in-memory-cache-php) `^1.1`. Release 1.0 needs a clock passed to its constructor.
-   Support for [`phpfastcache/phpfastcache`](https://github.com/TruCopilot/phpfastcache) `^9.2`, among the candidates that need configuration.

### Changed

-   `neos/cache` is supported at `^7.0 | ^8.0 | ^9.0` instead of `^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0 | ^9.0`. Release 4 has no PSR-6 pool, and releases 5 and 6 cannot be installed on PHP 8.2, which this package requires.

## [1.3.0] - 2026-12-08

### Added

-   `Caches::using()` returns the instance set with `use()`, and `Discover::cache()` now returns that instance instead of ignoring it.
-   Support for newer releases: the `cache/*-adapter` packages 2 and 3 (`cache/chain-adapter` 2), `symfony/cache` and `symfony/symfony` 8, and `neos/cache` 9.

### Changed

-   Require `psr-discovery/discovery` `^1.3`, which is what makes `Discover` honour `use()`.
-   `Caches::singleton()` and `Discover::cache(singleton: true)` now return the same instance. Each used to keep its own.
-   `add()`, `prefer()` and `set()` no longer clear an instance set with `use()`. It stays in use until `use(null)`.
-   `tedivm/stash` is supported at `^0.16 | ^0.17 | ^0.18 | ^1.0` instead of `^0.14`. The older releases cannot be installed on PHP 8.2, which this package requires.

### Fixed

-   `Caches::prefer()` no longer discards the default candidates when it is the first call made to the registry.
-   The README's "Using a Specific Implementation" example passed a package name to `use()`, which accepts an instance.
-   `Caches::allCandidates()` listed `tedivm/stash` a second time with a builder that returns `null`, replacing the working entry. The duplicate is gone.
-   `Caches::allCandidates()` and `Discover::caches()` now reflect `add()`, `prefer()` and `set()` calls made after the list was first read.

## [1.2.0] - 2024-12-05

### Added

-   Expand `laminas/laminas-cache` support to also include `^4.0`
-   Expand `neos/cache` support to also include `^5.0 | ^6.0| ^7.0| ^8.0`

### Changed

-   Bump minimum supported PHP version to 8.2.

## [1.1.1] - 2024-03-04

### Changed

-   Bump minimum supported PHP version to 8.1.

## [1.1.0] - 2024-03-04

### Added

-   Support Symfony 7.0 components — [\@JanMikes](https://github.com/JanMikes) ([\#4](https://github.com/psr-discovery/cache-implementations/pull/4))

## [1.0.0] - 2023-03-27

### Added

-   First release.
