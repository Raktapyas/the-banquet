# Himalayan Editorial home page — Stitch design applied

**Date:** 2026-12-21
**Status:** Implemented
**Source:** `stitch_the_banquet_kathmandu.zip` (Google Stitch export)

## Context

The Google Stitch export contains a full "Himalayan Editorial" design system and
four screen variants. The production homepage needed to adopt that direction
while staying inside the locked Laravel 12 + Blade + Tailwind + Alpine stack and
keeping the existing search, venue, package, and contact behaviour.

## Approved decisions

1. **Hero:** split-screen — headline and search card on the left, full-bleed
   chandelier-lit banquet hall photo on the right. Mobile stacks the photo under
   the copy.
2. **Scope:** home page plus the shared public header, footer, colours, and
   typography. Venue listing, venue detail, contact, and booking bodies keep
   their existing layouts.
3. **Photos:** Pexels covers remain on venue cards so home, listing, and detail
   pages show the same photo per venue. Stitch images are used for the hero,
   the three district cards, and the gallery preview mosaic.

## Design tokens

Added to `tailwind.config.js` without removing existing `brand-*` or
`font-display` tokens (admin and older public pages keep working):

- Colours: `primary #592A21`, `espresso #30140E`, `surface #F7F1E6`,
  `surface-container*`, `on-surface*`, `marigold-gold #E8A23A`,
  `terracotta #D67E59`, `himalayan-pine #2E4A3B`, `gold-hairline #D4A359`,
  `outline*`, `pine-tint`.
- Type: `font-headline` = Fraunces, `font-title/body/label/eyebrow` = Figtree,
  plus the Stitch `text-display-*`, `text-headline-*`, `text-title-*`,
  `text-body-*`, `text-label-*`, and `text-eyebrow` scale.
- Spacing: `gutter-*`, `section`, `page-margin`.
- Motion: `duration-state-change`, `duration-card-reveal`,
  `ease-state-change`, `ease-card-reveal`.

Fonts are loaded from Bunny Fonts in `layouts/public.blade.php`: Figtree,
Fraunces, Noto Serif Devanagari, and Playfair Display (kept for existing
`font-display` headings).

## Home page mapping

`resources/views/site/home.blade.php`:

- **Header/footer:** moved to the shared `layouts/public.blade.php` so every
  public page sits in the new shell. Login/Dashboard, district links, phone,
  WhatsApp, email, and address remain data-driven from `$site` and
  `$contactLinks`.
- **Hero:** copy is static; search form submits `GET /banquets` with `district`
  and `min_capacity`. Stat row uses the live approved-venue total.
- **Ticker:** featured venue names/areas from `$featuredBanquets`, duplicated
  for the CSS marquee and stopped under `prefers-reduced-motion`.
- **District cards:** exactly three, driven by `$districtCards`, with
  `N approved venue(s)` text preserved for existing tests.
- **Venues:** the Stitch asymmetric 8/4 + 4/4/4 + wide layout is used when six
  or more featured venues exist; fewer venues fall back to an even grid. Cards
  use `$banquet->coverImageUrl()`, district, area, capacity, and
  `active_packages_min_price_per_plate`. The empty state still says
  "Venues are being verified".
- **Packages:** three occasion cards with starting prices from
  `$minPriceByType`; the middle card is the highlighted variant. CTAs link to
  the contact page with a `package` query hint.
- **Gallery:** Stitch image mosaic (feast, marigold, courtyard, garden, hall).
- **Contact band:** phone CTA from `$contactLinks['tel']`, plus the contact page
  link.

`HomeController` no longer queries `gallery_images`; the home gallery is now
the curated Stitch mosaic.

## Images

Compressed JPEGs live in `public/images/home/` (3.4 MB total). Credits and usage
are recorded in `public/images/home/CREDITS.md`. They are illustrative design
assets, not photos of the named venues.

## Accessibility and motion

- Minimum 44px targets for links/buttons; 48px form controls and primary CTAs.
- Decorative images/overlays are `aria-hidden`; content images have descriptive
  alt text.
- Hero image is eager with `fetchpriority="high"`; below-the-fold images are
  lazy and carry width/height attributes.
- Marquee pauses on hover and is disabled under `prefers-reduced-motion`.
- Devanagari accent "स्वागतम्" uses `lang="ne"` and Noto Serif Devanagari.

## Out of scope

- Redesigning venue listing, venue detail, contact, booking, auth, or admin
  bodies.
- Changing booking, availability, payment, schema, or route behaviour.
- Adding Composer/npm packages or moving off compiled Tailwind.

## Verification

- `vendor/bin/pint --test` — passed.
- `php artisan test` — 484 passed (3891 assertions).
- `npm run build` — passed.
- Live render check with headless WebKit: `/` 200, all home images 200
  `image/jpeg`, no console errors, no horizontal overflow at 390/768/1440,
  mobile menu toggles, hero search submits to
  `/banquets?district=lalitpur&min_capacity=200`.
- Shared shell checked live on `/banquets`, `/banquets/everest-banquet`, and
  `/contact` — 200, no overflow, no console errors.
