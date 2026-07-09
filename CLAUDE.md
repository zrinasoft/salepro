
# Project Guide (SalePro)

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

SalePro is a POS / inventory-management / HRM web application. A single admin app covers: catalog (products, variants, batches, brands, categories, units, taxes), inventory across multiple warehouses, purchasing, sales, POS, quotations, sales/purchase returns, stock counts, transfers between warehouses, customers/suppliers, expenses & accounting, gift cards & coupons, and an HRM module (employees, attendance, payroll, holidays, departments). There is no public API surface — everything is server-rendered Blade behind auth.

**Recent changes:** Read the latest 3-5 entries in `CHANGELOG.md` for context on recent work.

## Changelog

Update `CHANGELOG.md` after significant changes.

```markdown
### YYYY-MM-DD - Brief Title

**Summary:** One-line description.

**What prompted the change:**
- Motivation or problem

**Problem solved:**
- What this enables
```

Keep entries compact (10-20 lines), focus on *why* not *what*.

---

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
Curated by Laravel maintainers; follow closely. Where these conflict with the project section above, the project section wins.

**Stack:** PHP 8.4, laravel/framework v13, laravel/prompts v0, laravel/boost v2, laravel/mcp v0, phpunit v12, Vue 2.

**Conventions:** Match sibling files' structure/approach/naming. Descriptive names (`isRegisteredForDiscounts`, not `discount()`). Reuse existing components before writing new ones. Don't add base folders or dependencies without approval. Only create docs when explicitly asked. Be concise. Activate any relevant `**/skills/**` skill when working in its domain.

**Boost MCP tools** (prefer over shell/file-reads): `database-query` (read-only SQL), `database-schema` (inspect tables), `get-absolute-url` (resolve project URLs before sharing), `browser-logs` (recent logs only). `search-docs` — use before code changes; version-specific, auto-scoped by installed packages. Pass a `packages` array to narrow; use broad topic queries (`['rate limiting', 'routing']`); don't put package names in the query. Syntax: words = auto-stemmed AND; `"quoted"` = exact phrase; multiple `queries=[...]` = OR.

**Artisan/Tinker:** Run Artisan directly (`php artisan route:list` with `--method`/`--name`/`--path`/`--except-vendor`; `config:show app.name`); pass `--no-interaction`. Use `make:` commands for new files (`make:class` for generic classes). Tinker for in-app debugging — single-quote the script, don't create models without approval, prefer Artisan/tests.

**PHP:** Curly braces on all control structures. Constructor property promotion; no empty zero-arg `__construct()` unless private. Explicit return types and param type hints. TitleCase enum keys. PHPDoc (with array-shape types) over inline comments.

**Laravel:** Prefer named routes / `route()`. For APIs, default to Eloquent API Resources + versioning unless existing routes do otherwise. New models → also make factories/seeders (ask first).

**Testing (PHPUnit):** `make:test --phpunit {name}` (add `--unit` for unit; most tests are feature). Convert any Pest tests to PHPUnit. Use factories (check for custom states) and `fake()`/`$this->faker` per existing convention. Cover happy/failure/edge paths. Run the changed test after editing (`php artisan test --compact --filter=testName`); never delete tests without approval. Full suite: `php artisan test --compact`.
</laravel-boost-guidelines>
