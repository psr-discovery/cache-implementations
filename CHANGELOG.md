# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

-   `Caches::prefer()` no longer discards the default candidates when it is the first call made to the registry.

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
