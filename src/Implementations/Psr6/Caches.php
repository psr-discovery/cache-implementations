<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr6;

use Override;
use Psr\Cache\CacheItemPoolInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr6\CachesContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;
use RuntimeException;

use function extension_loaded;

final class Caches extends Implementation implements CachesContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?CacheItemPoolInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        self::$candidates->add(CandidateEntity::create(
            package: 'psr-mock/cache-implementation',
            version: '^1.0',
            builder: static fn (string $class = '\PsrMock\Psr6\Cache'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cache/array-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Cache\Adapter\PHPArray\ArrayCachePool'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'tedivm/stash',
            version: '^0.16 | ^0.17 | ^0.18 | ^1.0',
            builder: static fn (string $class = '\Stash\Pool'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cache/apcu-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Cache\Adapter\Apcu\ApcuCachePool'): object => extension_loaded('apcu') ? new $class() : throw new RuntimeException('cache/apcu-adapter needs the APCu extension.'),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cache/void-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Cache\Adapter\Void\VoidCachePool'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'beste/in-memory-cache',
            version: '^1.1',
            builder: static fn (string $class = '\Beste\Cache\InMemoryCache'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?CacheItemPoolInterface
    {
        if (self::$using instanceof CacheItemPoolInterface) {
            return self::$using;
        }

        return Discover::cache();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::caches();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?CacheItemPoolInterface
    {
        if (self::$using instanceof CacheItemPoolInterface) {
            return self::$using;
        }

        return Discover::cache(singleton: true);
    }

    #[Override]
    public static function use(?CacheItemPoolInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?CacheItemPoolInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'symfony/cache',
            version: '^3.1 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'symfony/symfony',
            version: '^3.1.4 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'laminas/laminas-cache',
            version: '^2.8 | ^3.0 | ^4.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/filesystem-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/redis-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/predis-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/memcached-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'matthiasmullie/scrapbook',
            version: '^1.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'neos/cache',
            version: '^7.0 | ^8.0 | ^9.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'apix/cache',
            version: '^1.2',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/chain-adapter',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/doctrine-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/memcache-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'psx/cache',
            version: '^1.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/mongodb-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'phpfastcache/phpfastcache',
            version: '^9.2',
            builder: static fn (): null => null,
        ));
    }
}
