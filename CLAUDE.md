# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/cache-implementations` is the PSR-6 (Cache) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/cache-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.3` and read from `vendor/psr-discovery/discovery`.

The other seven `*-implementations` repos share this layout, tooling and config file for file. `psr-discovery/all` is a metapackage that requires all eight.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # fails below 90% line coverage, writes coverage/clover.xml; needs pcov or xdebug
composer pest:mutate     # mutation testing, not part of composer test
vendor/bin/pest tests/Unit/Implementations/Psr6/CachesTest.php
vendor/bin/pest --filter "keeps the default candidates"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # src and tests, dry run; composer phpcs:fix applies
```

- Tests are in `tests/Unit/Implementations/Psr6/CachesTest.php`. The registry and `Discover` keep process-global static state and Pest runs in random order, so `beforeEach` resets both by reflection. Keep that when adding tests.
- The implementations the registry can build are dev dependencies, so the suite runs the real builders. For each package in the `installed implementations` dataset, a test builds the candidate, prefers it, and expects `Discover::cache()` to return the same class. That fails for a wrong class name, a wrong constructor call, and a version range that excludes the installed release. Not covered this way: the candidates that need configuration, which are never built. `cache/apcu-adapter` is in the dataset only when the APCu extension is loaded, which it is not in CI or under `mise`; without it another test prefers the package and expects `Discover::cache()` to pass over it.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- `mise.toml` pins PHP 8.2, the version CI lints and analyses on. Run `mise trust` once in this checkout.
- php-cs-fixer formats `src/` and `tests/`. Rector, PHPStan and Psalm only look at `src/`.
- `composer pest:coverage` fails below 90% line coverage and writes the Clover report CI reads, `coverage/clover.xml` (gitignored). The suite covers every line of `src/`; the minimum leaves a contribution some room and is not the target. `composer pest:mutate` runs Pest's mutation testing and is not part of `composer test` or CI.
- `phpunit.xml.dist` fails the run on a risky test and on a warning raised by this repo's own code. Pest 3 ignores PHPUnit's `failOnDeprecation`: a test that triggers a deprecation is counted as `deprecated` and the exit code stays 0. `vendor/bin/pest --display-deprecations` shows where each one comes from. On PHP 8.4 and newer, older releases of the implementations raise some.
- CI (`.github/workflows/ci.yml`) runs on pull requests and pushes to `1.x`: the tests on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, each with the lowest and the highest versions the constraints allow; then on PHP 8.2 the coverage job, PHPStan, Psalm, Rector, php-cs-fixer, `composer validate --strict` and `composer-normalize --dry-run` (keep `composer.json` in normalized key order). That last command is the standalone `ergebnis/composer-normalize` tool, which `setup-php` installs in CI; it is not a dev dependency, so it is not in `vendor/bin`. A last job, `Required`, fails unless every other job succeeded. It is the only status check branch protection on `1.x` requires, so the job matrix can change without touching the protection rules. On pull requests one more job, `Integration`, calls the workflow of `psr-discovery/integration-tests` with the pull request's commit: it installs that commit into applications built on Laravel, Symfony, the Auth0 SDK and others, on each of those PHP versions, and checks what is discovered there. `Required` does not wait for it, so a failure there informs the review and does not block the merge.
- The `Coverage` job runs `composer pest:coverage` and passes the Clover report to `evansims/coverlint`, which writes the job summary and fails the job below 90%. Its weights count lines only, so its score is the line coverage Pest prints. The step also runs after a failed test run, as long as a report was written. The action is pinned to the commit of a release, which pins the binary it downloads too; Dependabot moves the pin. On a push to `1.x` the `Coverage badge` job commits the badge coverlint drew as `coverage.svg` to the orphan `coverlint` branch, and the README shows that file. `Required` does not wait for that job.
- The dev tools are the newest majors that run on PHP 8.2: Pest 3 (PHPUnit 11), PHPStan 2, Psalm 7, Rector 2 and php-cs-fixer 3. Pest 4 needs PHP 8.3. Checked on PHP 8.6: pest, phpstan, psalm and rector work, and php-cs-fixer stops because it knows PHP syntax only up to 8.5 (`PHP_CS_FIXER_IGNORE_ENV=1` overrides that).

## Architecture

Two files hold everything: `src/Implementations/Psr6/Caches.php` (`final class Caches extends Implementation implements CachesContract`) and its interface `src/Contracts/Implementations/Psr6/CachesContract.php`. Keep them in sync.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `Caches`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose. None is offered yet: `psr-mock/cache-implementation` is not published (its repository holds a licence and a README), so its candidate was removed in 1.5.0, and a comment at the top of `candidates()` marks where it goes when the package exists.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn (): null => null`). Here it adds 16 such entries (`symfony/cache`, `laminas/laminas-cache`, the `cache/*-adapter` family and others), far more than the 5 buildable ones. `Discover` keeps the collection object it is first given, so `add()`, `prefer()` and `set()` rebuild that object in place through `refreshExtendedCandidates()`.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::cache()`, `Discover::cache(singleton: true)` and `Discover::caches()` in the core, unless `use()` supplied an instance. The registry keeps no singleton of its own, so `Caches::singleton()` and `Discover::cache(singleton: true)` return the same object.
- `add()`, `prefer()` and `set()` change the candidates collection and rebuild the `allCandidates()` list. They leave an instance set with `use()` in place.
- `use(?CacheItemPoolInterface $instance)` pins an instance and `using()` returns it. `Discover::cache()` asks `using()` before it looks at any candidate, so the pinned instance is returned there too, with or without `singleton: true`. `use(null)` returns to discovery.

What the core does with this class, and what follows from it:

- `Discover` builds the name of the registry class, `Implementations\Psr6\Caches` below its own namespace, and calls `using()`, `candidates()` and `allCandidates()` on it. The name is not a literal, so a build whose namespace a prefixing tool renamed still finds its registry. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. The analysers cannot see a wrong class name or constructor argument in a builder. The `installed implementations` tests can, but only for packages in `require-dev`; for anything else, check the upstream source at the lowest and the highest version of the range.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the matched candidate per interface until the candidate list changes. A `prefer()`, `add()` or `set()` made after a discovery takes effect on the next `Discover::cache()` call and replaces its singleton.
- `Discover` also keeps the collection object it first received. A test that resets only the registry's private statics changes what `Caches::candidates()` returns but not what `Discover` iterates, and tests run in random order. That is why `beforeEach` here resets `Discover`'s statics too.

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `refreshExtendedCandidates()` (needs configuration, builder returns null; these are what `allCandidates()` adds to `candidates()`). Position sets priority. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`, passing constructor dependencies as named arguments when needed. One differs: `cache/apcu-adapter` throws unless `extension_loaded('apcu')`, because the package only suggests the extension and its pool fails on the first `save()` without it. `Discover` treats a builder that throws as no match and moves on. The builder stays a single expression so that line coverage is 100% whether or not the extension is loaded.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.
4. Update the expected package lists in the "priority order" and `allCandidates()` tests. If the package can be installed next to the others, also add it to `require-dev` with the same range (written with `||`, as `composer-normalize` wants) and to the `installed implementations` dataset.

## Conventions

Enforced by php-cs-fixer (`src/` and `tests/`) and rector (`src/`), so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end). Static closures are not enforced in `tests/`, where Pest binds each test closure to the test case. Psalm reports a method that overrides or implements another without `#[Override]`.

Commit subjects in the history use `feat:`, `fix:`, `chore:`, `docs:`, `change:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`.
