**Lightweight library that discovers available [PSR-6 Cache](https://www.php-fig.org/psr/psr-6/) implementations by searching for a list of well-known packages that implement the relevant interface, and returns an instance of the first one that is found.**

![coverage](https://raw.githubusercontent.com/psr-discovery/cache-implementations/coverlint/coverage.svg)

This package is part of the [PSR Discovery](https://github.com/psr-discovery) utility suite, which also supports [PSR-20 Clocks](https://github.com/psr-discovery/clock-implementations), [PSR-18 HTTP Clients](https://github.com/psr-discovery/http-client-implementations), [PSR-17 HTTP Factories](https://github.com/psr-discovery/http-factory-implementations), [PSR-16 Simple Caches](https://github.com/psr-discovery/simple-cache-implementations), [PSR-14 Event Dispatchers](https://github.com/psr-discovery/event-dispatcher-implementations), [PSR-11 Containers](https://github.com/psr-discovery/container-implementations) and [PSR-3 Logs](https://github.com/psr-discovery/log-implementations).

This is largely intended for inclusion in libraries like SDKs that wish to support PSR-6 Caches without requiring hard dependencies on specific implementations or demanding extra configuration by users.

-   [Requirements](#requirements)
-   [Implementations](#implementations)
-   [Installation](#installation)
-   [Usage](#usage)
-   [Handling Failures](#handling-failures)
-   [Singletons](#singletons)
-   [Mocking Priority](#mocking-priority)
-   [Preferring an Implementation](#preferring-an-implementation)
-   [Using a Specific Implementation](#using-a-specific-implementation)

## Requirements

-   PHP 8.2+
-   Composer 2.0+

Successful discovery requires the presence of a compatible implementation in the host application. This library does not install any implementations for you.

## Implementations

The following `psr/cache-implementation` implementations are discovered and instantiated automatically:

-   [beste/in-memory-cache](https://github.com/beste/in-memory-cache-php) ^1.1
-   [cache/apcu-adapter](https://github.com/php-cache/apcu-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/array-adapter](https://github.com/php-cache/array-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/void-adapter](https://github.com/php-cache/void-adapter) ^1.0 | ^2.0 | ^3.0
-   [tedivm/stash](https://github.com/tedious/Stash) ^0.16 | ^0.17 | ^0.18 | ^1.0

The following implementations can be discovered, but require manual instantiation due to their configuration requirements:

-   [apix/cache](https://github.com/apix/cache) ^1.2
-   [cache/chain-adapter](https://github.com/php-cache/chain-adapter) ^1.0 | ^2.0
-   [cache/doctrine-adapter](https://github.com/php-cache/doctrine-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/filesystem-adapter](https://github.com/php-cache/filesystem-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/memcache-adapter](https://github.com/php-cache/memcache-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/memcached-adapter](https://github.com/php-cache/memcached-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/mongodb-adapter](https://github.com/php-cache/mongodb-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/predis-adapter](https://github.com/php-cache/predis-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/redis-adapter](https://github.com/php-cache/redis-adapter) ^1.0 | ^2.0 | ^3.0
-   [laminas/laminas-cache](https://github.com/laminas/laminas-cache) ^3.0 | ^4.0
-   [matthiasmullie/scrapbook](https://github.com/matthiasmullie/scrapbook) ^1.0
-   [neos/cache](https://github.com/neos/cache) ^7.0 | ^8.0 | ^9.0
-   [phpfastcache/phpfastcache](https://github.com/TruCopilot/phpfastcache) ^9.0
-   [psx/cache](https://github.com/apioo/psx-cache) ^1.0
-   [symfony/cache](https://github.com/symfony/cache) ^3.1 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0
-   [symfony/symfony](https://github.com/symfony/symfony) ^3.1.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0

If [a particular implementation](https://packagist.org/providers/psr/cache-implementation) is missing that you'd like to see, please open a pull request adding support.

## Installation

```bash
composer require psr-discovery/cache-implementations
```

## Usage

```php
use PsrDiscovery\Discover;

// Return an instance of the first discovered PSR-6 Cache implementation, or null.
$cache = Discover::cache();

if ($cache !== null) {
    $item = $cache->getItem('foo');
    $item->set('bar');
    $cache->save($item);
}
```

Most cache libraries need configuration, such as a directory or a connection, and are not instantiated for you. When only such libraries are installed, as in a Laravel or Symfony application, `Discover::cache()` returns `null`. See [Handling Failures](#handling-failures).

You can also use `Discover::caches()` to retrieve an array with all discovered implementations. This is useful if you want to support implementations that can't be instantiated without configuration.

```php
use PsrDiscovery\Discover;

$caches = Discover::caches();

foreach ($caches as $cache) {
    echo sprintf('Discovered %s (supports %s)', $cache->getPackage(), $cache->getVersion());
}
```

## Handling Failures

If the library is unable to discover a suitable PSR-6 implementation, the `Discover::cache()` discovery method will simply return `null`. This allows you to handle the failure gracefully, for example by falling back to a default implementation.

Example:

```php
use PsrDiscovery\Discover;

$cache = Discover::cache();

if ($cache === null) {
    // No suitable Cache implementation was discovered.
    // Fall back to a default implementation.
    $cache = new DefaultCache();
}
```

## Singletons

By default, the `Discover::cache()` method will always return a new instance of the discovered implementation. If you wish to use a singleton instance instead, simply pass `true` to the `$singleton` parameter of the discovery method.

Example:

```php
use PsrDiscovery\Discover;

// $cache1 !== $cache2 (default)
$cache1 = Discover::cache();
$cache2 = Discover::cache();

// $cache1 === $cache2
$cache1 = Discover::cache(singleton: true);
$cache2 = Discover::cache(singleton: true);
```

## Mocking Priority

This library will give priority to searching for a known, available mocking library before searching for a real implementation. This is to allow for easier testing of code that uses this library.

The expectation is that these mocking libraries will always be installed as development dependencies, and therefore if they are available, they are intended to be used.

No PSR-6 mocking library is supported yet. Support for one from [psr-mock](https://github.com/psr-mock) is planned.

## Preferring an Implementation

If you wish to prefer a specific implementation over others, you can `prefer()` it by package name:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr6\Caches;

// Prefer a specific implementation of PSR-6 over others.
Caches::prefer('cache/array-adapter');

// Return an instance of Cache\Adapter\PHPArray\ArrayCachePool,
// or the next available from the list of candidates,
// Returns null if none are discovered.
$cache = Discover::cache();
```

This will cause the `cache()` method to return the preferred implementation if it is available, otherwise, it will fall back to the default behavior.

Note that assigning a preferred implementation will give it priority over the default preference of mocking libraries.

## Using a Specific Implementation

If you wish to skip discovery and supply the implementation yourself, pass an instance to `use()`:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr6\Caches;

// Use this instance instead of discovering one.
Caches::use(new \Symfony\Component\Cache\Adapter\ArrayAdapter());

// Returns the instance passed to use().
$cache = Discover::cache();

// Pass null to return to normal discovery.
Caches::use(null);
```

The `cache()` method returns that same instance on every call, with or without `singleton: true`, until you pass `null` to `use()`. `Caches::using()` returns the instance currently in use, or `null`.

---

This library is not produced or endorsed by, or otherwise affiliated with, the PHP-FIG.
