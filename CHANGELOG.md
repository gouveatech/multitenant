# Changelog

All notable changes to this project are documented here.

## [Unreleased]

## [0.2.2] - 2026-12-28

- `LICENSE` now names this release among the versions it applies to. The license terms are unchanged.
- PHP code, APIs and behavior are unchanged.

## [0.2.1] — 2026-12-28

### Fixed

- Distributed examples now locate Composer's consumer autoloader when Multitenant is installed as a dependency.
- Added a regression test that executes all examples in an installed-package layout.
- The source-available license terms introduced in `v0.2.0` remain unchanged; public runtime APIs and dependencies did not change.

## 0.2.0 — 2026-12-28

### Changed

- The license is now source-available under MIT + Commons Clause 1.0 + GouveaTech Commercial Integration and Attribution Addendum 1.0. The published `v0.1.0` release remains under its original MIT terms.
- Runtime APIs and behavior are unchanged.

### Added

- Initial tenant identity, resolution, context, access guard, storage namespace and SQL scoping APIs.
