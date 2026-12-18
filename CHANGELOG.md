# Change Log for Oxid eSales Consistency Check Component

All notable changes to this project will be documented in this file.
The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [3.2.0] - Unreleased

### Added
- Support for PHP 8.6
- Console command `oe:consistency_check:check-product-seo-urls-without-context` to find fixed product SEO URLs saved for a category, vendor or manufacturer whose standard URL is missing that context

### Changed
- Update component to work with OXID eShop 7.7
- Updated `phpunit/phpunit` from `^11.4` to `^13.4` (dev dependency)

### Removed
- Support for PHP 8.3

## [3.1.0] - 2026-10-20

### Added
- Changes from v3.0.1

### Changed
- Update component to work with OXID eShop 7.6

## [3.0.1] - 2026-10-20

### Added
- Changes from v2.0.2

## [3.0.0] - 2026-05-04

### Added
- New console command `oe:consistency_check:export-by-filter` for exporting data matching specific filter criteria
- Extensible filter system with `FilterInterface` for custom export filters
- `deprecated-credentials` filter to identify users with outdated password hashes (MD5, SHA512)

### Changed
- Updated to work with OXID eShop 7.5.x
- Minimum PHP version is now 8.3, tested up to PHP 8.5
- Logger configuration centralized into `Shared\Infrastructure\Logger`; ImageManager, SeoUrl and ExportByFilter now use the shared logger

### Removed
- Service IDs `OxidEsales\ConsistencyCheck\ImageManager\Logger`, its `Factory`, and its `Configuration` were removed from the DI container. They are replaced by `OxidEsales\ConsistencyCheck\Shared\Infrastructure\Logger`.

## [2.0.2] - 2026-10-20

### Added
- Changes from v1.0.1

### Fixed
- `oe:consistency_check:move-unused-images` now inserts the missing path separator between the destination directory and the image path, so images are moved to the correct target (e.g. `out/pictures/backup/out/pictures/master/...` instead of `out/pictures/backupout/pictures/master/...`)

## [2.0.1] - 2026-02-16

### Changed
- Path parameters (`app.log_file_path`, `app.export_directory_path`) now support both relative (`source` path) and absolute paths
- Default paths for `app.log_file_path` and `app.export_directory_path` changed from absolute (`/var/www/source/...`) to relative (`log/...`, `export`)

### Fixed
- SEO URL duplicate check now falls back to default suffix when an empty string is provided
- Default image entity directory paths changed from `/out/pictures/...` to `out/pictures/...` to be correctly resolved as relative paths

## [2.0.0] - 2026-01-15

### Added
- SEO URL consistency checking functionality
- Console command `oe:consistency_check:check-unused-seo-urls` to detect orphaned SEO URLs
- Console command `oe:consistency_check:check-duplicate-seo-urls` to detect SEO URLs with collision suffixes
- Console command `oe:consistency_check:delete-seo-urls` for batch deletion from CSV file
- CSV export functionality for SEO URL check results
- Support for OXID SEO types with reference tables (oxarticle, oxcategory, oxmanufacturer, oxvendor, oxcontent)
- Generic CSV export/import services in `Export/` domain for reusability
- `ExportFileNameGenerator` service for timestamped export filenames

### Changed
- Update component to work with OXID eShop 7.4
- Renamed `ImageManager/DataTransferObject` directory to `ImageManager/Dto` for naming consistency
- Removed `FileSystemUtils::getAbsolutePath()` wrapper method; `ImageManagerService` now uses `PathResolverInterface` directly
- `ImageManagerService` requires `PathResolverInterface` instance instead of `FileSystemUtilsInterface`
- `FileSystemUtils` requires `PathResolverInterface` instance instead of eShop `ContextInterface`

### Removed
- `FileSystemUtilsInterface::getAbsolutePath` method

## [1.0.1] - 2026-10-20

### Fixed
- Corrected the typo in the manufacturer thumbnail image entity service ID (`...manufacturer.oxthumbail` → `...manufacturer.oxthumbnail`). The entity is collected by tag, so behaviour is unchanged; shops overriding this service by its ID must update their configuration.

## [1.0.0] - 2025-06-11

## Added
- Improved documentation in README explaining how to configure custom log path and avoid permission errors.
- OXID SDK recipe for development setup.

## [1.0.0-rc.1] - 2025-05-13
- Initial release

[3.2.0]: https://github.com/OXID-eSales/consistency-check-tool/compare/v3.1.0...b-7.7.x
[3.1.0]: https://github.com/OXID-eSales/consistency-check-tool/compare/v3.0.1...v3.1.0
[3.0.1]: https://github.com/OXID-eSales/consistency-check-tool/compare/v3.0.0...v3.0.1
[3.0.0]: https://github.com/OXID-eSales/consistency-check-tool/compare/v2.0.2...v3.0.0
[2.0.2]: https://github.com/OXID-eSales/consistency-check-tool/compare/v2.0.1...v2.0.2
[2.0.1]: https://github.com/OXID-eSales/consistency-check-tool/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/OXID-eSales/consistency-check-tool/compare/v1.0.0...v2.0.0
[1.0.1]: https://github.com/OXID-eSales/consistency-check-tool/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/OXID-eSales/consistency-check-tool/compare/v1.0.0-rc.1...v1.0.0
[1.0.0-rc.1]: https://github.com/OXID-eSales/consistency-check-tool/releases/tag/v1.0.0-rc.1