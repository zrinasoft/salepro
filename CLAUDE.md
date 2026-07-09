# Project Guide (SalePro)

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

SalePro is a POS / inventory-management / HRM web application. A single admin app covers: catalog (products, variants, batches, brands, categories, units, taxes), inventory across multiple warehouses, purchasing, sales, POS, quotations, sales/purchase returns, stock counts, transfers between warehouses, customers/suppliers, expenses & accounting, gift cards & coupons, and an HRM module (employees, attendance, payroll, holidays, departments). There is no public API surface — everything is server-rendered Blade behind auth.

## Reality vs. the Boost block above

The auto-generated Boost guidelines are partly inaccurate for this legacy project. Where they conflict, **this section wins**:

- **No Vite.** The frontend is compiled with **Laravel Mix / webpack** (`webpack.mix.js`), not Vite. Ignore the "Vite manifest" advice. Assets build to `public/js` and `public/css`.
- **Frontend stack is legacy:** Vue **2**, jQuery, Bootstrap 4, Sass. Build with `pnpm run dev` (development) or `pnpm run prod` (production). `pnpm-lock.yaml` is the lockfile; the `package.json` scripts are npm-style but run under pnpm.
- **Laravel 10 structure on Laravel 13.** Middleware registers in `app/Http/Kernel.php`, providers in `app/Providers/`, exceptions in `app/Exceptions/Handler.php`, console/schedule in `app/Console/Kernel.php`. There is no `bootstrap/app.php` app config.

## Commands

- **Backend:** `composer install`, then app runs via Docker (below) or `php artisan serve`.
- **Frontend build:** `pnpm install` then `pnpm run dev` / `pnpm run prod` (see above).
- **Tests:** `php artisan test --compact` (PHPUnit, runs against sqlite `:memory:` per `phpunit.xml`). Only stub `ExampleTest`s exist today — there is effectively no test coverage.

## Docker & database setup (important)

`docker-compose.yml` defines `app` (php-fpm), `nginx` (exposes app on **http://localhost:9090**), and `mysql` (host port **3307** → 3306, database `pos`, root/root).

**The database is NOT initialized with `migrate --seed`.** The schema and data live in SQL dumps under `database/source/`:
- `dummy/saleprodownload.sql` — full schema **with demo data** (auto-imported by the mysql container via `docker-entrypoint-initdb.d` on first boot, and also what `DatabaseSeeder` imports).
- `fresh/salepro.sql` — clean schema, no demo data.

To initialize manually, **import the appropriate dump into an empty `pos` database**. The `migrations` folder (121 files) reflects history but is not the source of truth for a working DB.

Note: `docker/Dockerfile` pins `php:8.3-fpm` while `composer.json` requires PHP `^8.4` — expect to reconcile this if building the image.

## Architecture & conventions

- **Fat controllers, no service layer.** ~44 resource controllers in `app/Http/Controllers` hold nearly all business logic directly (stock adjustment, payment handling, invoice generation, etc.). There are no Form Request classes — validation is inline in the controllers. Follow this existing pattern; don't introduce a service/repository layer without discussion.
- **Routing:** almost everything is in `routes/web.php` (single large file), mostly `Route::resource` plus many custom AJAX endpoints. `api.php` is essentially unused. Search endpoints follow a `lims_*_search` naming convention (e.g. `products/lims_product_search`).
- **Auth & access:** all app routes sit under the `auth` middleware; most also require the custom **`active`** middleware (`App\Http\Middleware\Active`) which redirects inactive users to `/dashboard`. Authorization uses **spatie/laravel-permission** alongside the custom `Roles` model; permissions are assigned per-role via `RoleController@setPermission`.
- **Models (`app/Models`, ~58):** legacy Eloquent style — relations declared with string class references (`$this->belongsTo('App\Models\Customer')`), not `::class`. Watch the **irregular names**: `Product_Sale`, `Product_Warehouse`, `Product_Supplier` (underscored pivots-as-models), `Returns` and `Roles` (pluralized). The `Product ↔ Warehouse` quantities are the core inventory state and are mutated on every sale/purchase/adjustment/transfer/return.
- **Payments:** a base `Payment` model plus per-method detail models `PaymentWith{Cheque,CreditCard,GiftCard,Paypal}` (separate 1:1 detail tables, not Eloquent polymorphism). External integrations: Stripe (`stripe/stripe-php`), PayPal (`srmklive/paypal`), Twilio SMS (`twilio/sdk`), Excel import/export (`maatwebsite/excel`), barcodes (`milon/barcode`), thermal printing (`rawilk/laravel-printing`).
- **Settings** are database-backed singletons: `GeneralSetting`, `PosSetting`, `HrmSetting`, `RewardPointSetting` — read these (not config files) for runtime behavior/feature toggles.
- **Views:** server-rendered Blade under `resources/views/`, one folder per domain (`sale`, `purchase`, `product`, `report`, …). `resources/views/layout` / `layouts` hold the shells. UI is driven by **jQuery + Blade** (e.g. the POS is `checkout.blade.php`). Vue 2 is wired into `resources/js/app.js` but effectively unused — only the stock `ExampleComponent.vue` ships.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- phpunit/phpunit (PHPUNIT) - v12
- vue (VUE) - v2

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `pnpm run build`, `pnpm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `pnpm run build` or ask the user to run `pnpm run dev` or `composer run dev`.

=== phpunit/core rules ===

# PHPUnit

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `php artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should cover all happy paths, failure paths, and edge cases.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files; these are core to the application.

## Running Tests

- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).

</laravel-boost-guidelines>
