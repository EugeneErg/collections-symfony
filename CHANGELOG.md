# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.0] - 2026-12-03

### Added
- `CollectionDenormalizer`: builds `ImmutableList`, `ImmutableMap` and `ImmutableSet` subclasses with Symfony Serializer, nested collections and unions included; wrong data becomes `NotNormalizableValueException` with the path.
- `CollectionCaster`: `dump()` shows collection elements instead of internals; registered automatically when `symfony/var-dumper` is installed.

[Unreleased]: https://github.com/EugeneErg/collections-symfony/compare/1.0.0...HEAD
[1.0.0]: https://github.com/EugeneErg/collections-symfony/releases/tag/1.0.0
