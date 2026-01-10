# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-01-10

### Added
- Support for external configuration files (JSON/PHP)
- Automatic trigger on `composer install` and `composer update` events
- PHP 8.2+ support with modern syntax and typed properties
- Comprehensive test suite with Pest PHP 2.0
- GitHub Actions workflow for automated testing
- Unit and Feature test structure with auto-generated fixtures

### Changed
- **Breaking**: Minimum PHP version raised from 7.4 to 8.2
- Upgraded from PHPUnit to Pest PHP 2.0 for testing
- Modernized codebase with typed properties and return types

### Fixed
- NPM scoped packages support (e.g., `@element-plus/icons-vue`)

## [1.0.0] - 2023-11

### Added
- Initial release
- Download assets (JS/CSS/NPM/GitHub) to project paths
- NPM package type with automatic URL construction
- GitHub package type with release archive support
- Generic URL package type for direct downloads
- Composer dependency checking (`dep` option)
- File filtering with `only_files` option
- Atomic file operations with backup/restore on failure
- `composer assets-download` command
- Automatic detection of zip/tar.gz/tgz compression formats
- CLAUDE.md documentation for architecture guidance

[2.0.0]: https://github.com/krissss/composer-assets-plugin/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/krissss/composer-assets-plugin/releases/tag/v1.0.0
