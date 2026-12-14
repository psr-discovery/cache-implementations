<?php

declare(strict_types=1);

use Cache\Adapter\PHPArray\ArrayCachePool;
use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Psr\Cache\CacheItemPoolInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr6\Caches;

beforeEach(function (): void {
    foreach ([Caches::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    Caches::prefer('cache/void-adapter');

    $packages = array_keys(Caches::candidates()->all());

    expect($packages[0] ?? null)->toBe('cache/void-adapter');
    expect($packages)->toContain('cache/array-adapter');
});

it('reports the instance passed to use() through using()', function (): void {
    $instance = mock(CacheItemPoolInterface::class);
    Caches::use($instance);

    expect(Caches::using())->toBe($instance);
});

it('makes Discover::cache() return the instance passed to use()', function (): void {
    $instance = mock(CacheItemPoolInterface::class);
    Caches::use($instance);

    expect(Discover::cache())->toBe($instance);
});

it('keeps tedivm/stash buildable in allCandidates()', function (): void {
    expect(Caches::allCandidates()->get('tedivm/stash'))->toBe(Caches::candidates()->get('tedivm/stash'));
});

it('offers laminas/laminas-cache only at the releases that install on PHP 8.2', function (): void {
    $version = Caches::allCandidates()->get('laminas/laminas-cache')?->getVersion() ?? '';

    expect(Semver::satisfies('3.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('4.4.1', $version))->toBeTrue()
        ->and(Semver::satisfies('2.13.2', $version))->toBeFalse();
});

it('lists phpfastcache/phpfastcache from 9.0', function (): void {
    $version = Caches::allCandidates()->get('phpfastcache/phpfastcache')?->getVersion() ?? '';

    expect(Semver::satisfies('9.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('9.2.4', $version))->toBeTrue()
        ->and(Semver::satisfies('8.1.4', $version))->toBeFalse();
});

it('offers neos/cache only at the releases that implement PSR-6 and install on PHP 8.2', function (): void {
    $version = Caches::allCandidates()->get('neos/cache')?->getVersion() ?? '';

    expect(Semver::satisfies('9.2.5', $version))->toBeTrue()
        ->and(Semver::satisfies('7.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('6.3.21', $version))->toBeFalse()
        ->and(Semver::satisfies('5.3.28', $version))->toBeFalse()
        ->and(Semver::satisfies('4.0.2', $version))->toBeFalse();
});

it('adds to the list allCandidates() already returned', function (): void {
    $all = Caches::allCandidates();

    Caches::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $all = Caches::allCandidates();

    Caches::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('cache/array-adapter'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $all = Caches::allCandidates();

    Caches::prefer('cache/void-adapter');

    expect(array_key_first($all->all()))->toBe('cache/void-adapter');
});

it('keeps the candidates that need configuration when set() is called', function (): void {
    $all = Caches::allCandidates();

    Caches::set(CandidatesCollection::create());

    expect($all->has('symfony/cache'))->toBeTrue();
});

it('shares its singleton with Discover', function (): void {
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(CacheItemPoolInterface::class)),
    ]));

    expect(Caches::singleton())->toBe(Discover::cache(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    $instance = mock(CacheItemPoolInterface::class);
    Caches::use($instance);

    Caches::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    Caches::prefer('vendor/custom');
    Caches::set(CandidatesCollection::create());

    expect(Caches::using())->toBe($instance);
});

dataset('installed implementations', [
    'cache/array-adapter',
    'tedivm/stash',
    ...(\extension_loaded('apcu') ? ['cache/apcu-adapter'] : []),
    'cache/void-adapter',
    'beste/in-memory-cache',
]);

it('passes over cache/apcu-adapter when the APCu extension is not loaded', function (): void {
    Caches::prefer('cache/apcu-adapter');

    expect(Discover::cache())->toBeInstanceOf(ArrayCachePool::class);
})->skip(\extension_loaded('apcu'), 'The APCu extension is loaded.');

it('lists cache/apcu-adapter whether or not the APCu extension is loaded', function (): void {
    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), Discover::caches());

    expect($packages)->toContain('cache/apcu-adapter');
});

it('lists its candidates in priority order', function (): void {
    expect(array_keys(Caches::candidates()->all()))->toBe([
        'cache/array-adapter',
        'tedivm/stash',
        'cache/apcu-adapter',
        'cache/void-adapter',
        'beste/in-memory-cache',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(Caches::allCandidates()->all()))->toBe([
        ...array_keys(Caches::candidates()->all()),
        'symfony/cache',
        'symfony/symfony',
        'laminas/laminas-cache',
        'cache/filesystem-adapter',
        'cache/redis-adapter',
        'cache/predis-adapter',
        'cache/memcached-adapter',
        'matthiasmullie/scrapbook',
        'neos/cache',
        'apix/cache',
        'cache/chain-adapter',
        'cache/doctrine-adapter',
        'cache/memcache-adapter',
        'psx/cache',
        'cache/mongodb-adapter',
        'phpfastcache/phpfastcache',
    ]);
});

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (Caches::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = Caches::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    Caches::prefer($package);

    expect($built)->toBeInstanceOf(CacheItemPoolInterface::class)
        ->and(Discover::cache())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('returns the same candidates collection on every call', function (): void {
    expect(Caches::candidates())->toBe(Caches::candidates())
        ->and(Caches::allCandidates())->toBe(Caches::allCandidates());
});

it('discovers a candidate passed to add() once it is preferred', function (): void {
    $instance = mock(CacheItemPoolInterface::class);
    Caches::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    Caches::prefer('pestphp/pest');

    expect(Caches::discover())->toBe($instance);
});

it('discovers only from the candidates passed to set()', function (): void {
    $instance = mock(CacheItemPoolInterface::class);
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect(Caches::discover())->toBe($instance);
});

it('discovers nothing when no candidate is installed', function (): void {
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect(Caches::discover())->toBeNull()
        ->and(Caches::singleton())->toBeNull();
});

it('builds a new instance on every discover() call', function (): void {
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(CacheItemPoolInterface::class)),
    ]));

    expect(Caches::discover())->toBeInstanceOf(CacheItemPoolInterface::class)->not->toBe(Caches::discover());
});

it('returns one instance from singleton()', function (): void {
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(CacheItemPoolInterface::class)),
    ]));

    expect(Caches::singleton())->toBeInstanceOf(CacheItemPoolInterface::class)->toBe(Caches::singleton());
});

it('returns the instance passed to use() from discover() and singleton()', function (): void {
    $instance = mock(CacheItemPoolInterface::class);
    Caches::use($instance);

    expect(Caches::discover())->toBe($instance)
        ->and(Caches::singleton())->toBe($instance);
});

it('returns to discovery when use() is given null', function (): void {
    $discovered = mock(CacheItemPoolInterface::class);
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    Caches::use(mock(CacheItemPoolInterface::class));
    Caches::use(null);

    expect(Caches::using())->toBeNull()
        ->and(Caches::discover())->toBe($discovered);
});

it('lists the installed candidates through discoveries()', function (): void {
    Caches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), Caches::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
});
