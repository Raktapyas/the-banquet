# Admin Media Uploads + Super Admin Stealth: Design

Date: 2026-12-22
Project: The Banquet (Laravel 12, Blade, Tailwind, Alpine.js, SQLite)
Source of truth for project rules: `AGENTS.md`

## Intent

Let admins manage real images from the dashboard instead of typing paths, and make
super admins invisible to banquet admins.

Two capabilities:

1. Upload a real cover photo for a venue, reusing the existing `banquets.cover_image`
   column and the existing gallery storage disk.
2. Upload a site-wide logo in Site settings, stored as a `site_settings` key and rendered
   wherever the brand appears.

Neither needs a migration or a new `.env` key.

## Part A — Venue cover photo upload

- Venue create/edit form becomes `multipart/form-data`.
- Add `cover_image_file` picker: JPG, JPEG, PNG, or WebP, max 4 MB.
- Keep the existing path/URL text field as a fallback. An upload overrides the path.
- Show the current cover preview in the form (only when a cover exists).
- Store uploads with `Storage::disk('public')->store('gallery', 'public')` and save
  `/storage/gallery/...` in `cover_image` — same disk/folder as gallery uploads.
- On update, delete the old cover file only when it is a `/storage/...` upload and it is
  being replaced, changed, or cleared. Never delete seeded `/images/...` files or
  external URLs.
- Super admins can upload for any venue; banquet admins only for their own venue. The
  existing policies remain the authority.
- Fix the duplicate `</thead>` in `resources/views/admin/banquets/index.blade.php`.

## Part B — Site logo upload

- New `site_settings` key `site_logo`. It is not seeded, so the existing 8-setting
  seeder/count tests stay green.
- Site settings form becomes `multipart/form-data`.
- Brand card gets:
  - current logo preview on a light plate (so it reads in the dark admin UI);
  - `site_logo_file` picker: JPG, JPEG, PNG, or WebP, max 4 MB;
  - "Remove current logo" checkbox.
- Validation: add `site_logo_file` and `remove_site_logo` to
  `UpdateSiteSettingsRequest`. Exclude both from the generic settings loop.
- Upload stores under `branding/` on the public disk and saves
  `/storage/branding/...` as `site_logo`.
- Replacing a logo deletes the old `/storage/...` file. Removing a logo deletes the file
  and the `site_logo` row.
- Rendering: when a logo is set, it replaces the sparkles icon + "The Banquet" wordmark:
  - public header (light background; height-constrained, aspect preserved);
  - public footer and admin sidebar (dark backgrounds; logo sits on a light `surface`
    plate so it stays legible);
  - login/guest page.
  - Without a logo, the current sparkles + "The Banquet" lockup remains as fallback.
- Add `SiteSetting::logoUrl(): ?string` to centralize URL resolution.

## Part C — Super admin stealth mode

- Blocked dates table:
  - super admins see the real creator name;
  - banquet admins see `You` for their own blocks and `The Banquet Team` for anything
    blocked by a super admin.
- `BlockedDateController@index` eager-loads `createdBy` only for super admins.
- Change the venue edit hint from "controlled by a super admin's approval" to
  "controlled by The Banquet team's approval."
- Audit result: every other admin route already scopes or forbids banquet admins from
  super-admin data (`/admin/settings`, `/admin/admins`, other venues, bookings, payments,
  packages, gallery). No other super admin name is rendered to them.

## Non-goals

- No migrations, schema changes, new `.env` keys, or new packages.
- No per-venue logo.
- No favicon or PWA icon changes.
- No booking, payment, or role-rule changes.
- No git commit/push unless the user asks.

## Risks and edge cases

- Only delete `/storage/...` files. Seeded `/images/...` assets and external URLs are safe.
- Uploads need the `public/storage` symlink. Run `php artisan storage:link` locally; the
  same command is required on deploy. `public/storage` is gitignored.
- `SiteSetting::count()` tests must stay at 8 — do not seed a logo.
- Reject SVG uploads (script risk). Raster formats only.
- Existing tests and test-asserted strings stay intact.

## Verification

- New feature tests for cover upload/replace/clear, invalid files, and role scoping.
- New feature tests for logo upload/replace/remove, invalid files, public/admin/login
  rendering, and forbidden access for banquet admins.
- New feature tests for blocked-date creator masking.
- `vendor/bin/pint --test`, full `php artisan test` (baseline 484 passed / 3891
  assertions), `npm run build`.
- `php artisan storage:link`, then a live render check of the fallback and uploaded
  logo/cover with Playwright; clean up temporary uploads afterward.
