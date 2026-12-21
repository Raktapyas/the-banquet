# Demo Venue Visibility + Pexels Photos — Plan

Design: `docs/superpowers/specs/2026-12-21-demo-visibility-and-pexels-photos-design.md`
Date: 2026-12-21

## Task 1 — Curate and download 40 Pexels photos
- Search Pexels MCP for banquet halls, ballrooms, wedding venues, garden/farm venues,
  rooftop venues, hotel event spaces.
- Select 34 distinct covers (thematically matched to each venue name) + 2 gallery images
  each for Everest Banquet, Godawari Village Resort, Legacy Farms & Events.
- Download covers (`w=1200&h=800&fit=crop`) to `public/images/venues/{slug}.jpg` and gallery
  images (`w=900&h=675&fit=crop`) to `{slug}-1.jpg` / `{slug}-2.jpg`.
- Verify each file is a JPEG with expected dimensions and sane size.
- Write `public/images/venues/CREDITS.md` with filename, photographer, Pexels photo URL.

## Task 2 — Seeders, placeholders, AGENTS.md
- `BanquetSeeder`: seed `status` = approved when `app()->environment('local')`, otherwise
  pending; compute `cover_image` as `/images/venues/{slug}.jpg` for all 34; drop cover_image
  from `DEMO_DETAILS`; update docblock.
- `GallerySeeder`: new `/images/venues/{slug}-{n}.jpg` paths + descriptive alt text per
  featured venue; delete legacy `/images/demo/%` gallery rows for those venues.
- Delete `public/images/demo/`.
- Update admin form placeholders from `/images/demo/example.svg` to `/images/venues/example.jpg`.
- Add one clarifying sentence to `AGENTS.md` §8.1 about local-env approval seeding.

## Task 3 — Tests
- `SeederTest`: local environment seeds 34 approved venues; non-local (testing) still
  pending; every venue's `cover_image` file exists; all 6 gallery files exist; gallery
  alt text is non-placeholder; locally seeded `/banquets` renders venue names.

## Task 4 — Verification
- `vendor/bin/pint --test`
- `php artisan test`
- `php artisan migrate:fresh --seed --no-interaction`
- Check `/banquets` lists venues locally; check image files (`file`, dimensions, sizes).
- `npm run build`
- Report; no commit/push unless asked.
