# Issue: `/public/` Prefix vs. Document-Root Mismatch (Asset & Upload 404s)

| | |
|---|---|
| **Date** | 2026-07-09 |
| **Status** | ✅ Resolved (Option A applied 2026-07-09) — Option B deferred to future modernization |
| **Severity** | High (all CSS/JS assets and product images 404) |
| **Area** | Serving / asset URLs / file uploads |
| **Affected** | `resources/views/**` (asset/url calls), `app/Http/Controllers/**` (file `->move()` calls) |

> **Decision (2026-07-09):** We chose **Option A** (the `public/public` symlink)
> as the immediate fix — zero code risk, works under both `php artisan serve`
> and Docker/nginx. **Option B** (removing the `public/` convention across the
> codebase) is deliberately **deferred** to a future modernization pass, ideally
> bundled with the uploads-to-`storage/` migration
> ([`2026-07-09-uploads-in-public-vs-storage.md`](./2026-07-09-uploads-in-public-vs-storage.md)).
> Verified: `public/public → .` created; `GET /public/vendor/bootstrap/css/bootstrap.min.css`
> now returns **200** (was 404).

---

## Summary

Every asset and uploaded-image URL 404s because it is requested at
`/<host>/public/...` (e.g. `http://localhost:8000/public/vendor/bootstrap/css/bootstrap.min.css`),
but the web server's **document root is now `public/`**, so `/public/...`
resolves to the non-existent `public/public/...`.

This is **not** a change in how Laravel's `asset()` or `url()` helpers behave.
Those helpers are identical across Laravel 6 → 13 — they simply prepend
`APP_URL` to the literal string passed in. The word `public` is **hardcoded**
in the calls (`asset('public/vendor/...')`), a leftover from the legacy
CodeCanyon SalePro design that served the app from the **project root**.
Moving to Laravel's standard `public/` document root during the upgrade broke
the assumption the whole codebase was built on.

---

## Symptoms

- Opening the app renders unstyled HTML; browser console shows 404s such as:
  ```
  GET http://localhost:8000/public/vendor/bootstrap/css/bootstrap.min.css  404 (Not Found)
  ```
- Manually deleting `public/` from the URL loads the file correctly.
- Product/customer images and print popups are broken for the same reason.

---

## Root Cause

The legacy codebase assumes a single rule:

> **The URL prefix `/public/…` maps to the physical `public/…` directory.**

That was automatically true when the **document root was the project root**
(the original CodeCanyon deployment — evidenced by the root `.htaccess` that
rewrites all traffic to a root front controller).

The project was later migrated to Laravel's standard layout, where the
**document root is `public/`** (`nginx/default.conf:6` → `root /var/www/html/public;`,
and `php artisan serve` always serves from `public/`). This **broke the assumption**:

| Request | Doc root = project root (old) | Doc root = `public/` (now) |
|---|---|---|
| `/public/vendor/bootstrap.css` | → `{root}/public/vendor/bootstrap.css` ✅ | → `{root}/public/public/vendor/bootstrap.css` ❌ |
| `/public/images/product/x.jpg` | → `{root}/public/images/product/x.jpg` ✅ | → `{root}/public/public/images/product/x.jpg` ❌ |

> **Docker does not fix this.** Both `php artisan serve` (`:8000`) and the
> Docker nginx + php-fpm stack (`:9090`) use `public/` as the document root, so
> the 404 is identical under either. The deployment method is not the variable.

### The two-sided trap (why partial fixes created `public/public`)

Every file has **two independent paths that must agree**:

| | Where the file is **written** | The **URL** it is served at |
|---|---|---|
| Example | `->move('public/images/product')` (`ProductController@store:257`) | `url('public/images/product', $img)` (`ProductController@productData:132`) |

A previous attempt removed `public` from the **URL** side only (or wrapped the
write in `public_path('public/...')`, which already means `{root}/public/`).
The two sides stopped pointing at the same folder:

```
public_path('public/images/product')  =  {root}/public/ + public/images/product
                                       =  {root}/public/public/images/product   ← the "public/public" bug
```

So uploads landed in `public/public/...` while the `<img>` looked elsewhere.
**Lesson:** the write path and the URL path must be changed *together and
consistently*, or files are stored in one place and referenced from another.

There is a second write-side fragility: `->move('public/images/product')` uses
a **relative** path resolved against PHP's current working directory.
Under `artisan serve` the CWD is the project root (so it happens to work);
under nginx + php-fpm the CWD is often `/`, so the same relative `move()` can
fail or write to the wrong location.

---

## Scope

- **~263** hardcoded `'public/'` string references across `app/` + `resources/views/`.
- **18** view files use `asset('public/...')`.
- **54** `url('public/...')` references (views + controllers).
- **35** `->move('public/...')` calls in controllers.

---

## Solutions

Both options restore the same rule (`/public/…` → physical `public/…`); they
differ in *where* the rule is satisfied — the server, or the code.

### Option A — Rewire the server (zero code changes) ⭐ recommended first step

Satisfy the app's assumption at the filesystem level with a single
self-referential symlink inside `public/`:

```
public/public  →  .        # points back at public/ itself
```

Now `/public/vendor/bootstrap.css` → doc root `public/` + `public/vendor/...`
= `public/public/vendor/...` → follows the symlink → `public/vendor/...` ✅.

**Command:**
```bash
cd public && ln -s . public
```

**Pros**
- Zero code edits; low risk; reversible with one `rm`.
- Fixes **both** the read side (CSS/JS/images) **and** the write side
  (uploads/storage) at once — everything already lives under `public/`.
- Works **identically** under `php artisan serve` and Docker/nginx.
- No recursion risk (a URL has only one `public` segment after the doc root).
- Git can commit the symlink, so it survives clone/deploy.

**Cons**
- Non-idiomatic / cosmetically ugly; keeps the legacy `public/` convention
  rather than fully standardizing.
- Some backup/scanning tools dislike self-referential symlinks (resolves fine
  for normal serving).

> An nginx `location ^~ /public/ { alias /var/www/html/public/; }` achieves the
> same effect **but only for Docker**, not `artisan serve`. The symlink is
> preferred because it covers both.

### Option B — Remove the `public/` convention everywhere (the "proper" fix)

Make the code match the standard `public/` document root. **Both sides, together:**

| Concern | Before | After |
|---|---|---|
| Asset URL | `asset('public/vendor/…')` | `asset('vendor/…')` |
| Image URL | `url('public/images/product', $x)` | `asset('images/product/'.$x)` |
| File write | `->move('public/images/product')` | `->move(public_path('images/product'))` |

Note: **no** `public/` inside `public_path()`, and `public_path()` also removes
the CWD fragility (fixes the fpm write problem).

**Pros**
- Idiomatic, secure, matches the Laravel standard; robust under php-fpm.
- No symlink; clean long-term.

**Cons**
- **~263 edits** across app + views — mechanical but large.
- Every write/URL pair must stay in sync (exactly what broke the last attempt).
- Requires an asset rebuild (`pnpm run dev`/`prod`) and click-through testing of
  uploads, image display, and print popups.

---

## Recommendation

1. ✅ **Done (2026-07-09):** applied **Option A** (the symlink) to get the app
   fully working under both `artisan serve` and Docker with zero code risk.
   Created via `cd public && ln -s . public`; verified the previously-404ing
   asset URL now returns **200**.
2. **Later (optional):** perform **Option B** as a deliberate, reviewed codemod
   to fully modernize. The symlink can stay harmlessly in place until then and
   be removed once Option B is complete and verified — ideally together with the
   uploads-to-`storage/` migration in the related issue.

---

## References

- `app/Http/Controllers/ProductController.php:132` — `url('public/images/product', …)`
- `app/Http/Controllers/ProductController.php:257` — `->move('public/images/product', …)`
- `resources/views/customer_index.blade.php:477` — `asset('public/vendor/bootstrap/…')`
- `nginx/default.conf:6` — `root /var/www/html/public;`
- `.htaccess` (project root) — legacy "serve-from-root" front-controller rewrite
- Related git history: `fd5d1f5` / `4cc4682` (partial fixes), `a5d4c79` / `ee30fa0` (reverts)
