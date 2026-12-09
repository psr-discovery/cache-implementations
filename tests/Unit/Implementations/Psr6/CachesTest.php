<?php

declare(strict_types=1);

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
