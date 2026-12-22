# Home Warm Smoked Glass Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild the public home page in the new Stitch "Warm Smoked Glass" direction while preserving all existing data, behaviour, and tests.

**Architecture:** Blade + Tailwind rewrite of `layouts/public.blade.php` (home-only floating glass nav, refreshed footer), `site/home.blade.php` (hero, bento districts/venues, triptych packages, gallery mosaic, CTA), plus CSS glass/reveal utilities and a small IntersectionObserver script. New Stitch imagery is compressed into `public/images/home/`.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS 3.4, Alpine.js, SQLite, vanilla JS/CSS.

**Spec:** `docs/superpowers/specs/2026-12-22-home-warm-smoked-glass-redesign.md`

## Global Constraints

- No new Composer or npm packages; no schema or route changes.
- Preserve every test-asserted string (`2 approved venues`, `0 approved venues`, `Venues are being verified`, `Login`, logo URL, route links).
- No `/register` link anywhere on public pages.
- Escape output; real data only for counts, prices, covers, and contact details.
- Respect `prefers-reduced-motion`; content visible without JS.
- Do not commit or push unless asked.

## Review Focus

- Hero filter must still submit `GET /banquets` with `district` and `min_capacity`.
- Empty state must render when there are zero approved venues and still show `0 approved venues` in district chips.
- Fewer than six featured venues must not break the bento grid.
- Uploaded site logo and sparkles fallback must both render in the floating nav and footer.
- Reveals must not leave content hidden when JS fails or reduced motion is on.

## Tasks

### Task 1: Image assets

**Files:**
- Replace/Create: `public/images/home/*.jpg`
- Modify: `public/images/home/CREDITS.md`

- [ ] Convert Stitch PNGs to compressed JPEGs; crop `image_1` left edge to remove baked-in text; write hero/district/gallery files.
- [ ] Update credits table.

### Task 2: CSS + motion script

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.js`

- [ ] Add `.glass-espresso`, `.glass-cream`, `.sheen`, reveal states, hero line keyframes, reduced-motion overrides.
- [ ] Add IntersectionObserver reveal initializer with no-JS / reduced-motion fallback.

### Task 3: Public shell

**Files:**
- Modify: `resources/views/layouts/public.blade.php`

- [ ] Add home-only fixed floating glass nav with Alpine scroll state and mobile menu.
- [ ] Refresh footer to Stitch espresso layout, preserving all links/data.
- [ ] Add head inline motion-ready flag.

### Task 4: Home page

**Files:**
- Modify: `resources/views/site/home.blade.php`

- [ ] Hero, ticker, districts bento, venues bento + empty state, packages triptych + trust strip, gallery mosaic, CTA.
- [ ] Add `data-reveal` attributes and hero line classes.

### Task 5: Verify

- [ ] `php artisan view:clear && vendor/bin/pint --test && php artisan test && npm run build`
- [ ] Spot-check `/` and other public pages for regressions.
