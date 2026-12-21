# Demo Venue Visibility + Pexels Photos: Design

Date: 2026-12-21
Project: The Banquet (Laravel 12, Blade, Tailwind, Alpine.js, SQLite)
Source of truth for project rules: `AGENTS.md`

## Intent and why

Two demo-readiness problems surfaced when testing the site over the LAN:

1. `/banquets` (and the home page district counts) is empty because all 34 seeded venues
   are `pending` and the public site only shows `approved` venues (`AGENTS.md` §8.1).
   The site needs to be demonstrable locally without manually approving 34 venues first.
2. Venue covers and galleries are placeholder SVG gradients, and only 3 of 34 venues have
   any image at all. Real-looking banquet/hall photos from Pexels make the demo credible.

This is a post-Phase-6 demo-readiness change, not a new roadmap phase.

## Part A — Seed approved only in the local environment

- `BanquetSeeder` sets `status` to `approved` when `app()->environment('local')`, and
  keeps `pending` in every other environment (including `testing` and production).
- Nothing else about seeded venues changes: phone, coordinates, map URL, and place ID
  stay `null`; demo capacity/price/amenities/descriptions stay placeholders.
- Add one sentence to `AGENTS.md` §8.1 noting that local seeding approves venues so the
  demo site is populated; production/staging still start pending and require approval.
- Tests run with `APP_ENV=testing`, so the existing "every venue is pending" test stays
  green; new tests cover the local branch.

## Part B — Pexels photos as local static covers and galleries

- Curate 40 distinct Pexels photos via the Pexels MCP search:
  - 34 venue covers: `public/images/venues/{slug}.jpg`
  - 2 gallery photos for each of the 3 featured venues (Everest Banquet, Godawari Village
    Resort, Legacy Farms & Events): `public/images/venues/{slug}-1.jpg`, `{slug}-2.jpg`
- Download the Pexels CDN variants at fixed crops and compression:
  - covers: `auto=compress&cs=tinysrgb&w=1200&h=800&fit=crop`
  - gallery: `auto=compress&cs=tinysrgb&w=900&h=675&fit=crop`
- Pick images by theme from the search result title/alt: ballrooms for ballrooms/hotels,
  outdoor lawn/garden/farm for resorts and farm venues, rooftop for rooftop venues,
  decorated reception halls for the rest. Photos are **illustrative demo imagery**, not
  claims to be the real venue.
- `BanquetSeeder` sets every venue's `cover_image` to `/images/venues/{slug}.jpg` (computed
  from the venue slug; no per-venue cover entry needed in `DEMO_DETAILS`).
- `GallerySeeder` points the 3 featured venues at `/images/venues/{slug}-{n}.jpg` and gives
  each image descriptive alt text; it also removes any legacy `/images/demo/%` gallery rows
  for those venues so re-seeding an existing DB does not leave dead entries.
- Remove the old `public/images/demo/` placeholder SVGs and update the admin form
  placeholders from `/images/demo/...svg` to `/images/venues/...jpg`.
- Record attribution in `public/images/venues/CREDITS.md`: filename, photographer, and
  Pexels photo URL for every downloaded image (Pexels license does not require attribution,
  but credits keep the source auditable).

## Goals

- After `php artisan migrate:fresh --seed` with `APP_ENV=local`, `/banquets` lists all 34
  venues, each with a local JPEG cover, and the home page district counts show
  19 / 7 / 8 approved.
- The 3 featured venues each have a 2-image gallery of real Pexels JPEGs on their detail pages.
- All images are local static files under `public/images/venues/` and render through the
  existing `cover_image` / gallery `path` fields with **no schema change**.
- Seeding in `testing` (and any non-local environment) still produces 34 `pending` venues.
- Tests assert local seeds approved, all seeded cover/gallery files exist on disk, and a
  locally seeded `/banquets` page shows the venues.

## Non-goals

- No migrations, schema changes, new models, or new `.env` keys.
- No runtime Pexels API integration or remote hot-linking; no admin upload UI changes.
- No changes to booking, availability, payment, PWA, or QR flows.
- No real venue photography, real phone numbers, coordinates, or verified venue facts.
- No git commit/push unless the user asks.

## Anti-goals (failure modes)

- Seeding venues approved in production. Must be guarded by `app()->environment('local')`.
- Broken or remote-dependent image paths: every seeded cover and gallery file must exist
  in `public/images/venues/` and pass a JPEG/dimension check.
- Removing `public/images/demo/` while any seeded row still points there.
- Oversized images bloating the repo: aim for ~100–250 KB per file, total under ~8 MB.
- Picking irrelevant or non-venue photos (e.g. food close-ups, portraits, unrelated stock) —
  each selection must be reviewed for alt/title fit and the downloaded file spot-checked.

## Risks

- 40 curated downloads take a few tool calls; if a chosen Pexels photo fails to download or
  is poor quality, swap it for another result from the same search.
- Repo grows by a few MB of static JPEGs; acceptable for a demo, documented in credits.
- Local-only approval is a deliberate deviation from `AGENTS.md` §8.1's original blanket
  rule; the rule text is updated to reflect the local exception so future agents are not
  surprised.

## Verification

- `vendor/bin/pint --test`
- `php artisan test` (new SeederTest coverage; all existing suites stay green)
- `php artisan migrate:fresh --seed --no-interaction`
- Assert `/banquets` returns 200 and lists venue names with `APP_ENV=local` (feature test
  and/or request check), and district counts are 19 / 7 / 8.
- `file`/`sips` check dimensions and JPEG type for all 40 images; verify sizes are sane.
- `npm run build` (unchanged, sanity check).
