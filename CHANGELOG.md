# Changelog

All notable changes to **SalePro** are documented in this file.

SalePro began life as a **legacy Laravel 6 application** (originally scaffolded around Laravel 6.2 on PHP 7.2). This file reconstructs the history from the git log, focusing on the multi-year effort to bring the codebase up to a modern, supported Laravel release.

The format is loosely based on [Keep a Changelog](https://keepachangelog.com/), grouped by the framework-upgrade milestones that shaped the project.

---

## [Unreleased]

### 2026-07-10 - Pre-printed invoice layout overlay (overprint)

**Summary:** `gen_invoice` can now render onto a shop's pre-printed bill paper instead of the plain white receipt, switchable with one config value.

**What prompted the change:**
- A shop uses custom pre-printed bill books (Ahmad Battery layout) and wants sale data
  printed into the existing cells, not a generic thermal receipt.

**Problem solved:**
- New `config/invoice.php` (`INVOICE_LAYOUT` env) switches `SaleController@genInvoice`
  between the classic `sale.invoice` and the new `sale.invoice_custom` view — old receipts
  restore instantly by flipping one variable (default stays `default`).
- `sale.invoice_custom` shows `public/invoice-layout.jpeg` as an on-screen alignment
  background and overlays only the data that exists on the paper: item qty / description /
  rate / amount, total, date, customer name. No payment/paid-by, barcode, or QR.
- Printing outputs text only (background removed) so it lands on the physical pre-printed
  paper; all coordinates are % of the sheet with a CSS-variable tuning block. Paper defaults
  to A6 (matches the scan aspect), configurable in mm.

### Fixed
- **Asset & upload 404s** (unstyled app, broken images). After moving to
  Laravel's standard `public/` document root, the legacy hardcoded `/public/…`
  URL prefix resolved to the non-existent `public/public/…`. Fixed with a
  self-referential `public/public → .` symlink so the prefix resolves under
  both `php artisan serve` and Docker/nginx, with zero code changes.
  See `docs/issues/2026-07-09-public-prefix-document-root-mismatch.md`.
  *(Deferred: removing the `public/` convention codebase-wide — Option B.)*

### Added
- Project guide in `CLAUDE.md` documenting architecture, conventions, and Docker/DB setup.
- Laravel Boost tooling for AI-assisted development.
- This `CHANGELOG.md`.
- Issue write-ups under `docs/issues/` documenting the `/public/` document-root
  mismatch and the uploads-in-`public/`-vs-`storage/` git-noise concern.

---

## Laravel 13 / PHP 8.4 — 2026-07

**Summary:** Reached the current, actively-supported framework line and the PHP 8.4 runtime.

**What prompted the change:**
- Stay on a supported Laravel release and modern PHP for security and package compatibility.

### Changed
- Upgraded framework from Laravel 12 to **Laravel 13** (`^13.19`).
- Bumped PHP requirement to **8.4** and updated all dependencies.
- Reworked asset URL handling and reverted the experimental `public/` URL changes back to a known-good state.

### Fixed
- Repaired form markup that broke after removing `laravelcollective/html`.
- Fixed the database seeder to import cleanly from the SQL dump.

---

## Laravel 12 / dependency cleanup — 2026-03

**Summary:** Upgraded to Laravel 12 and shed legacy frontend/HTML dependencies.

**What prompted the change:**
- Remove abandoned packages that blocked further upgrades and modernize the tooling.

### Changed
- Upgraded framework to **Laravel 12**.
- Adopted **pnpm** as the package manager (added `pnpm-lock.yaml`).
- Applied strict comparisons and general cleanup (e.g. `CategoryController`).

### Removed
- `laravelcollective/html` (Form/HTML facade usage replaced with plain Blade markup).
- `spatie/laravel-html`.
- Other unused classes and imports.

---

## Laravel 11 — 2025-02 → 2025-07

**Summary:** Pushed to Laravel 11 and reorganized the application structure.

**What prompted the change:**
- Continue closing the gap to the latest framework line.

### Changed
- Upgraded framework to **Laravel 11** (initial upgrade landed with known issues, subsequently stabilized).
- Moved Models into a dedicated `app/Models` directory.
- Relocated the `index.php` entry point.
- Added SQL dump import as the database initialization path.
- Added a `RandomizeTimestamps` helper for seed data.

### Fixed
- HTML form rendering issues surfaced by the framework bump.
- Merged the parallel `laravel-10` / `laravel-11` upgrade branches together.

---

## Laravel 10 — 2025-02

**Summary:** Upgraded to Laravel 10 and trimmed deprecated dependencies.

### Changed
- Upgraded framework to **Laravel 10**.
- Updated `app/Http/Kernel.php` and route definitions for the new structure.

### Removed
- `doctrine/dbal`.
- `fruitcake/laravel-cors` (superseded by framework CORS handling).

---

## Laravel 9 / PHP 8.1 — 2025-02

**Summary:** Upgraded to Laravel 9 and moved to the PHP 8.1 runtime.

### Changed
- Upgraded framework to **Laravel 9**.
- Raised PHP to **8.1** and updated packages to their latest compatible versions.

---

## Laravel 7 → 8 — 2025-02

**Summary:** First steps off the legacy Laravel 6 base.

### Changed
- Upgraded framework from Laravel 6 to **Laravel 7**, then **Laravel 8**.
- Refactored routes to the Laravel 8 route-registration style.
- Added/updated model factories.

---

## Dockerization — 2025-02

**Summary:** Made the legacy app runnable in a reproducible container environment.

**What prompted the change:**
- Provide a consistent local setup for a project without one.

### Added
- Docker Compose stack (`app` php-fpm, `nginx`, `mysql`) with persisted MySQL data.
- Database backup / SQL dump wired into the seeder and container startup.

### Fixed
- Seeder and Docker configuration so the schema and demo data import on first boot.

---

## Initial import — 2022-10-24

**Summary:** Legacy SalePro POS / inventory / HRM application imported into version control.

- Baseline: **Laravel 6.2 on PHP 7.2**.
- Server-rendered Blade + jQuery + Bootstrap 4 + Vue 2 frontend.
- Full POS, inventory, purchasing, sales, HRM, and accounting feature set shipped as-is.
