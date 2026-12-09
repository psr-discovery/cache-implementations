<?php

declare(strict_types=1);

use Psr\Cache\CacheItemPoolInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr6\Caches;

beforeEach(function (): void {
    foreach ([Caches::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'singleton', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons'] as $property) {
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
