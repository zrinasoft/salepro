# Issue: Uploads Stored in `public/` (Git Noise) Instead of `storage/`

| | |
|---|---|
| **Date** | 2026-07-09 |
| **Status** | Open — awaiting decision on fix |
| **Severity** | Medium (developer-experience / repo hygiene; not a runtime break) |
| **Area** | File uploads / storage strategy / git hygiene |
| **Affected** | `app/Http/Controllers/**` (all `->move('public/...')` calls), `.gitignore`, `public/` upload dirs |
| **Related** | [`2026-07-09-public-prefix-document-root-mismatch.md`](./2026-07-09-public-prefix-document-root-mismatch.md) |

---

## Summary

Every user upload (product images, logos, supporting documents, etc.) is
written directly into the web-served `public/` directory via raw filesystem
`->move()` calls. Because those upload directories are **not** in `.gitignore`,
newly uploaded files show up as untracked changes in `git status`, cluttering
the repo. Laravel's standard approach — the `Storage` facade writing to
`storage/app/public` (which is gitignored) — exists in the project but is
**completely unused**.

This is a **repo-hygiene / architecture** concern, not a runtime bug. The app
works; the annoyance is git noise and non-idiomatic storage handling.

---

## Why the project does this

It is **legacy CodeCanyon convention, not a deliberate design decision.**
The controllers move uploads straight into the public web root:

```php
// app/Http/Controllers/ProductController.php:257
$image->move('public/images/product', $imageName);
```

They bypass Laravel's `Storage` facade / disk abstraction entirely
(`0` controllers reference `Storage::` / `storage_path()`). This was the
simplest approach and worked when the app was served from the project root.

Notably, **Laravel's correct plumbing already exists in this repo but is unused:**

- `config/filesystems.php` defines a `public` disk rooted at `storage/app/public`.
- `public/storage → storage/app/public` symlink exists (from `php artisan storage:link`)
  and **is already gitignored** (`.gitignore:6`).

So the intended flow — `Storage::disk('public')->put(...)` → files land in
`storage/app/public` (gitignored) → served at `/storage/...` — is fully wired
up; nothing calls it.

---

## Why the files land in `git status`

Only `/public/build`, `/public/hot`, and `/public/storage` are ignored
(`.gitignore:4-6`). The upload directories are tracked, and several already
contain committed files:

| Directory | Tracked files |
|---|---|
| `public/stock_count` | 106 |
| `public/images` | 43 |
| `public/documents` | 20 |
| `public/images/product` | 18 |
| `public/product` | 10 |
| `public/sale` | 3 |
| `public/quotation` | 2 |
| `public/purchase` | 1 |
| `public/transfer` | 1 |

### ⚠️ Critical distinction: demo/seed assets vs. runtime uploads

Most of the currently-tracked files are **demo / seed images** that ship with
the product (e.g. the default `zummXD2dvAtI.png`, sample product photos
referenced by the demo SQL dump under `database/source/`). **These must stay in
git** or fresh installs render broken images. The problem is only the
**runtime uploads** — files created while using the app — landing in the same
folders and appearing as untracked noise.

Any fix must **keep the demo assets tracked** while ignoring runtime uploads.

---

## Full list of upload target directories

All directories written to by controller `->move()` calls (all under `public/`):

```
public/images/biller        public/documents/adjustment
public/images/brand         public/documents/delivery
public/images/category      public/documents/purchase
public/images/employee      public/documents/sale
public/images/product       public/documents/transfer
public/images/supplier      public/purchase/documents
public/logo                 public/quotation/documents
public/product/files        public/return/documents
public/stock_count/         public/sale/documents
```

---

## Two separate concerns — do not conflate them

### Concern 1 — Git noise (cheap, safe, low-risk)

You do **not** need to migrate to `storage/` to stop git from tracking uploads.
Just gitignore the runtime upload directories. Caveats:

- `.gitignore` does **not** untrack already-committed files — existing demo
  images stay tracked (good).
- Do **not** `git rm --cached` those folders blindly — that would drop the demo
  images the seed data depends on and break fresh clones.
- Preferred approach: ignore the upload dirs but **allowlist** (`!`) the known
  demo/seed files, or place per-directory `.gitignore` files.

### Concern 2 — Migrate uploads to `storage/` + `Storage` facade (larger, defer)

Rewrite the ~18 distinct `->move('public/...')` targets to the `public` disk
(`Storage::disk('public')->putFileAs(...)`), migrate existing files, and update
every URL that references them.

- This is **entangled** with the related `/public/` prefix document-root issue.
  If Option B there (strip the `public/` convention) is ever done, migrating to
  the storage disk is the natural extension — **do them together**.
- As a **standalone, rushed change right now it is not worth it** and is riskier:
  it touches uploads, URLs, and display/print paths simultaneously.

---

## Solutions

### Option A — Targeted `.gitignore` for upload dirs (recommended now) ⭐

Ignore runtime uploads while preserving committed demo/seed assets. Example
top-level `.gitignore` additions (illustrative — exact allowlist to be confirmed
by auditing which files are demo assets vs. runtime uploads):

```gitignore
# User uploads — keep dirs, ignore runtime files, preserve demo/seed assets
/public/images/product/*
/public/images/biller/*
/public/images/brand/*
/public/images/category/*
/public/images/employee/*
/public/images/supplier/*
/public/logo/*
/public/product/files/*
/public/documents/**
/public/purchase/documents/*
/public/quotation/documents/*
/public/return/documents/*
/public/sale/documents/*
/public/stock_count/*
# ...then re-include known demo/seed files:
# !/public/images/product/zummXD2dvAtI.png
```

**Pros**
- Small, safe, reversible; solves the actual annoyance (git noise).
- No code changes, no file migration, no runtime risk.

**Cons**
- Requires a careful audit to separate demo/seed files (keep) from runtime
  uploads (ignore) before finalizing the allowlist.
- Uploads still live in `public/` (architecture unchanged).

### Option B — Migrate to Laravel `storage/` disk (defer, bundle with modernization)

Move all uploads to `storage/app/public` via the `Storage` facade; serve via the
existing `/storage` symlink.

**Pros**
- Idiomatic Laravel; uploads are gitignored by default (`storage/app/public` is
  outside the tree that gets committed); clean separation of code and user data.

**Cons**
- ~18 distinct write targets + all their URLs to change; existing files must be
  migrated; broad testing required.
- Best done **together** with the `/public/` prefix fix (Option B of the related
  issue), not as a separate rushed effort.

---

## Recommendation

1. **Now:** apply **Option A** — a targeted `.gitignore` that silences runtime
   upload noise while keeping the demo/seed assets committed. Before writing the
   rules, audit each upload dir to classify demo assets (keep) vs. runtime
   uploads (ignore).
2. **Later:** fold **Option B** (storage-disk migration) into the modernization
   pass alongside the related `/public/` document-root fix — not standalone.

---

## References

- `app/Http/Controllers/ProductController.php:257` — `->move('public/images/product', …)`
- `config/filesystems.php:51-55` — unused `public` disk → `storage/app/public`
- `.gitignore:4-6` — only `build` / `hot` / `storage` ignored under `public/`
- `public/storage` — symlink to `storage/app/public` (gitignored)
- Related issue: [`2026-07-09-public-prefix-document-root-mismatch.md`](./2026-07-09-public-prefix-document-root-mismatch.md)
