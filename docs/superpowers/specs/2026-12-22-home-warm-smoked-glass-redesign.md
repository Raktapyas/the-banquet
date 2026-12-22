# Home page — Warm Smoked Glass redesign

**Date:** 2026-12-22
**Status:** Approved, implementing
**Source:** `stitch_the_banquet_homepage_hero.zip` (Google Stitch export, hero desktop + mobile)

## Context

The previous home page adopted the first "Himalayan Editorial" Stitch export
(split hero, padded max-width sections). The new export introduces a tighter
"Warm Smoked Glass" direction: full-bleed photography, edge-to-edge bento
mosaics with 8–10px seams, restrained smoked-espresso glass, and a floating
glass navigation pill over the hero.

The export only contains the hero screen (desktop + mobile). The remaining
sections are rebuilt in the same visual system using the art direction already
agreed for prompts 2–8, so the page reads as one continuous flow with no large
empty bands.

## Approved decisions

1. **Hero:** full-bleed heritage-courtyard photo, left smoked-glass editorial
   panel, live stats, and an overlapping glass filter capsule bridging into the
   venue ticker. Matches the Stitch desktop and mobile screens.
2. **Navigation:** home uses a floating espresso-glass pill nav fixed over the
   hero (with a subtle scroll state); other public pages keep the existing
   sticky solid header. A shared footer refresh applies to all public pages.
3. **No gaps:** district, venue, package, and gallery sections are full-bleed
   with tight 8–10px seams and hairline gold dividers instead of wide gutters.
4. **Data preserved:** all copy, counts, prices, covers, links, and
   test-asserted strings stay driven by the existing controller data
   (`$districtCards`, `$featuredBanquets`, `$packages`, `$site`, `$contactLinks`).
   District filter pills remain links to `/banquets?district=…`.
5. **Stack locked:** Laravel 12, Blade, Tailwind 3.4, Alpine, SQLite. No new
   Composer/npm packages, no schema changes, no route changes.
6. **Motion:** CSS + IntersectionObserver + Alpine only. Scroll reveals, hero
   line reveal, nav scroll state, hover zoom/glass brighten/arrow nudge/sheen.
   Animate `transform`/`opacity`/`filter`; respect `prefers-reduced-motion`;
   content stays visible when JS is unavailable.
7. **Images:** new Stitch PNGs are converted to compressed JPEGs in
   `public/images/home/`. `image_1` has baked-in AI text in its bottom-left
   corner and is cropped to remove it before use.

## Sections

- **Hero** — `image_1` crop, smoked-glass panel, eyebrow chip, staggered H1,
  supporting line, stats, overlapping search capsule (`district`,
  `min_capacity`).
- **Ticker** — featured venue names/areas, CSS marquee (existing, reduced-motion
  safe).
- **Districts** — 7/5 bento mosaic: large Kathmandu tile with header + glass
  caption, stacked Lalitpur and Bhaktapur tiles, live `N approved venue(s)`
  chips.
- **Venues** — full-bleed 6-tile bento (8-col hero tile, four 4-col tiles, wide
  split card) with smoked-glass info overlays, DB covers/prices/capacity, and a
  hairline footer linking to the full directory. Empty state preserved.
- **Packages** — edge-to-edge triptych with hairline dividers; middle Party
  panel is smoked glass; DB starting prices; attached trust strip.
- **Gallery** — full-bleed 5-photo mosaic with 8px seams and an overlaid glass
  label.
- **CTA** — espresso→terracotta band with marigold headline, Call now, and
  Contact us.
- **Footer** — espresso-deep, full-bleed, brand/tagline, quick links, contact
  details, legal row; all existing links and data preserved.

## Accessibility and performance

- Minimum 44px targets; 48px form controls and primary CTAs.
- Contrast via scrims behind glass overlays; decorative overlays `aria-hidden`.
- Hero image eager with `fetchpriority="high"`; below-the-fold images lazy with
  width/height.
- Reveals only transform/opacity; one-time observation; no layout animation.
- `prefers-reduced-motion` disables reveals, hero line animation, marquee, and
  transitions.

## Out of scope

- Venue listing/detail, contact, booking, auth, and admin bodies.
- Route, controller, validation, schema, or payment changes.
- New dependencies.

## Verification

- `php artisan view:clear`
- `vendor/bin/pint --test`
- `php artisan test`
- `npm run build`
- Live render spot-check of `/` at 390/768/1440 (overflow, nav, logo fallback,
  empty state, filter submission).
