# Phase 6 — PWA Shell, Mobile Polish, Site QR Code, and Contact Polish: Design

Date: 2026-12-20
Project: The Banquet (Laravel 12, Blade, Tailwind, Alpine.js, SQLite)
Source of truth for project rules: `AGENTS.md`

## Intent and why

Phases 1–5 built the marketplace, admin tools, guest booking flow, and online payments.
The site is mobile-first in layout but still lacks the finishing layer promised in
`AGENTS.md` §3 Phase 6: an installable/manifest-backed PWA shell, a mobile polish pass,
a QR code that opens the site, and a final pass over the contact page.

`/contact` already exists from Phase 2 with tap-to-call, WhatsApp, Viber, email, address,
and a Google Map embed. Phase 6 therefore adds the missing PWA metadata, a zero-dependency
QR code to the site URL (`route('home')`), a share surface on the contact page and the
super-admin dashboard, and a focused mobile/accessibility polish pass rather than a
redesign.

## Goals

- Serve a web app manifest at `GET /manifest.webmanifest` with
  `Content-Type: application/manifest+json`: name, short name, description, `start_url: "/"`,
  `scope: "/"`, `display: "standalone"`, brand colors, and 192/512 icons plus a 512 maskable
  icon.
- Add real site icons: `public/icons/icon.svg`, `icon-192.png`, `icon-512.png`,
  `icon-maskable-512.png`, `apple-touch-icon.png` (180×180), and a valid 32×32
  `public/favicon.ico` (the current file is a 0-byte placeholder).
- Add PWA/head metadata to the public layout: manifest link, `theme-color`,
  `application-name`, Apple/mobile web-app tags, apple-touch-icon, favicon links, and
  `viewport-fit=cover`.
- **No service worker and no offline caching.** Availability, booking, and payment state
  must always come live from the server; an offline cache would show stale slots/payment
  status. The manifest + icons give an app-like install/home-screen shell only.
- Generate the QR code server-side in pure PHP as an inline SVG string, with no new
  Composer/npm package, no JS runtime dependency, and no third-party network call.
  Support byte mode, error correction level M, versions 1–9 (up to 180 bytes), quiet zone,
  and automatic mask selection. Output is deterministic and self-contained.
- Show the site QR (`route('home')`) in a "Share The Banquet" panel on `/contact` and in a
  share card on the super-admin dashboard (not on banquet-admin dashboards). Display the
  site URL as text beside the QR.
- Mobile/accessibility polish:
  - `viewport-fit=cover`, safe-area insets for sticky header, footer bottom bar, and the
    venue mobile CTA bar; side insets on `body`.
  - Prevent iOS focus zoom: controls are at least 16px font on small viewports
    (including existing admin forms that use `text-sm`).
  - `touch-action: manipulation` for interactive controls and
    `-webkit-text-size-adjust: 100%`.
  - Breadcrumb links are at least 44px tall on mobile.
  - Venue detail gets a mobile-only sticky bottom action bar ("Check availability" +
    Call/WhatsApp/Enquire) with a spacer so it never covers footer/content.
  - Images below the fold use `loading="lazy"` + `decoding="async"`; the venue cover LCP
    image uses `fetchpriority="high"`.
  - Admin mobile sidebar button exposes `aria-expanded` / `aria-controls`.
- All behaviour covered by PHPUnit feature/unit tests; existing tests stay green.

## Non-goals

- Service worker, precaching, offline fallback, background sync, push notifications.
- New Composer or npm packages.
- Per-venue QR codes or printable flyer templates (site-level QR only; can be extended later).
- Visual redesign, new brand palette, or new pages.
- Backend/settings schema changes, new migrations, or new `.env` keys.
- Emails/SMS, refunds, or admin payment-verification features.
- Live external QR image services (privacy/uptime) or client-side QR JS libraries.

## Anti-goals (failure modes)

- A QR that does not scan because of wrong version tables, Reed-Solomon math, format bits,
  mask selection, or missing quiet zone.
- A QR that leaks user input into unescaped HTML/JS (labels must be XML-escaped; QR output
  contains only generated integers/path commands).
- Manifest icons referenced but missing, zero-byte favicon, wrong PNG dimensions, opaque
  maskable icon cropped by launchers, or manifest served with the wrong content type.
- Service worker caching stale booking/availability/payment responses.
- Mobile CTA bar covering page content or hidden behind the iOS home indicator.
- Admin form controls still triggering iOS zoom on mobile.
- Changing unrelated public routes, payment/booking behaviour, or seed data.

## Constraints

- Locked stack (`AGENTS.md` §2): Laravel 12, Blade, Tailwind, Alpine.js, SQLite,
  Breeze Blade auth; no Vue/React/Livewire/Inertia. No new Composer/npm packages.
- Guest public routes stay public; manifest route is public GET; admin dashboard remains
  auth-protected and role-scoped.
- Escape all Blade output; QR SVG is generated from validated integers and an escaped label.
- No new migrations or database columns. No new secrets or `.env` variables.
- Workspace has a git repo now, but the Phase 6 workflow does not commit/push unless the
  user asks. Verification: `vendor/bin/pint --test`, `php artisan test`,
  `php artisan migrate:fresh --seed`, `npm run build`, route/schedule sanity checks.
- Stop after Phase 6 and report what changed/verified/remains; wait for **"next"** before
  starting anything else.

## Approaches considered

1. **Chosen — Server-rendered pure-PHP QR + Laravel manifest route + static PNG/SVG icons.**
   No new dependencies. QR SVG is inline HTML (works with JS disabled/printing), the
   manifest is tested through Laravel, icons are versioned static assets. Trade-off: we own
   a small QR encoder (~3 files) with tests and a one-time icon generation.
2. **Composer QR package (`bacon/bacon-qr-code` or `chillerlan/php-qrcode`).**
   Less QR code to own, but adds dependencies (and transitive packages) to a deliberately
   lean stack; Phase 5 avoided new packages, and a site-URL QR is well-bounded. Rejected.
3. **Client-side QR JS (e.g., CDN or npm library).**
   Adds runtime JS, an external dependency/CSP surface, and fails without JS or in print
   flows. Rejected.

For the PWA layer, a manifest route + icons + no service worker was chosen over adding a
service worker: booking and payment state must be live, and offline caching is explicitly
out of scope.

## The design

### 1. Manifest and icons

- Route: `GET /manifest.webmanifest` named `manifest`, handled by
  `App\Http\Controllers\Site\ManifestController` (single-action invokable), returning
  `response()->json($manifest, 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)`.
- Manifest values:
  - `name`: `The Banquet — Kathmandu Valley`
  - `short_name`: `The Banquet`
  - `description`: `Find and book banquet halls across Kathmandu, Lalitpur, and Bhaktapur.`
  - `start_url`: `/`
  - `scope`: `/`
  - `display`: `standalone`
  - `background_color`: `#fafaf9` (stone-50)
  - `theme_color`: `#30140e` (brand-950)
  - `icons`:
    - `/icons/icon-192.png` (`192x192`, `image/png`, purpose `any`)
    - `/icons/icon-512.png` (`512x512`, `image/png`, purpose `any`)
    - `/icons/icon-maskable-512.png` (`512x512`, `image/png`, purpose `maskable`)
- Static files under `public/icons/`:
  - `icon.svg` — brand-950 rounded square with amber sparkles mark (matches header logo).
  - `icon-192.png` — rasterized from `icon.svg`, transparent rounded corners.
  - `icon-512.png` — same, 512×512.
  - `icon-maskable-512.png` — full-bleed square background with glyph confined to the
    central ~70% safe zone.
  - `apple-touch-icon.png` — 180×180 full-bleed square background, glyph centered.
  - `public/favicon.ico` — valid 32×32 ICO containing a PNG of the mark.
  - A reproducible generator script may live outside the committed app (or under
    `scripts/` if added); tests verify files exist, are PNG, and have required dimensions.
- Head metadata partial `resources/views/partials/pwa-head.blade.php`, included in
  `layouts/public.blade.php`:
  - `<link rel="manifest" href="{{ route('manifest') }}">`
  - `<meta name="theme-color" content="#30140e">`
  - `<meta name="application-name" content="The Banquet">`
  - `<meta name="mobile-web-app-capable" content="yes">`
  - `<meta name="apple-mobile-web-app-capable" content="yes">`
  - `<meta name="apple-mobile-web-app-title" content="The Banquet">`
  - `<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">`
  - `<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">`
  - `<link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">`
  - `<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">`
- Public layout viewport becomes
  `width=device-width, initial-scale=1, viewport-fit=cover`.
- Auth/guest/admin layouts do not include the manifest (the PWA is the public site). No
  `sw.js` or service worker registration is added.

### 2. QR code generator

- Public facade: `App\Support\QrCode`
  - `public static function svg(string $text, string $label = 'QR code'): string`
    - Returns an inline `<svg>` with `role="img"`, `aria-label` and `<title>` (XML-escaped
      label), white background, 4-module quiet zone, crisp edges, and a single `<path>` of
      dark modules. `viewBox` is `0 0 (N + 8) (N + 8)` for an `N`-module symbol.
    - Throws `InvalidArgumentException` for empty text or text over 180 bytes.
  - `public static function matrix(string $text): array`
    - Returns `list<list<bool>>` for the symbol without quiet zone (`true` = dark).
- Internals under `App\Support\Qr`:
  - `QrEncoder::encode(string $text): array` — picks version 1–9 (ECC level M), builds byte
    mode data codewords, splits into RS blocks, Reed-Solomon encodes, interleaves, builds
    the matrix with finder/timing/alignment/format/version modules, and selects the lowest
    penalty mask (0–7). Byte capacities: `[1=>14, 2=>26, 3=>42, 4=>62, 5=>84, 6=>106, 7=>122, 8=>152, 9=>180]`.
  - `ReedSolomon::encode(array $data, int $eccLength): array` — GF(256) with primitive
    polynomial `0x11D`, generator built from powers of α, returns ECC codewords (list<int>).
- Blade component `resources/views/components/qr-code.blade.php`:
  - Props: `text`, `label` (default `'QR code'`), plus merged `$attributes` (size classes).
  - Default classes: `inline-block h-44 w-44 rounded-2xl bg-white p-2 ring-1 ring-stone-200`.
  - Renders `QrCode::svg(...)` raw (generated markup only; label escaped inside `svg()`).
- Placement:
  - Contact page: a "Share The Banquet" panel below the contact/map grid, QR to
    `route('home')`, heading "Scan to open the site on your phone", short blurb, and the
    site URL text.
  - Super-admin dashboard: a "Share The Banquet" card (visible only in the
    `$isSuperAdmin` branch) with QR to `route('home')`, heading "QR code for the public
    site", blurb for flyers/cards/signage, and site URL text.
  - Banquet-admin dashboards do not show the share QR.

### 3. Contact page polish

- Keep existing tap-to-call, WhatsApp, Viber, email, address, and map embed behaviour and
  copy intact.
- Add the share QR section described above with semantic `<section aria-labelledby>`.
- On narrow screens the QR card stacks above its text; on `sm+` it sits side by side.
- Email link stays `break-all`; all action cards remain at least 64px tall.

### 4. Mobile polish pass

- `resources/css/app.css` base/utility additions:
  - `html { -webkit-text-size-adjust: 100%; scroll-padding-top: 5rem; }`
  - `a, button, [role='button'], summary, input[type='submit'], input[type='button'] { touch-action: manipulation; }`
  - `@supports (padding: env(safe-area-inset-left)) { body { padding-left: env(...); padding-right: env(...); } }`
  - At `max-width: 639px`, non-checkbox/radio/hidden form controls get `font-size: 16px !important`
    to stop iOS Safari focus zoom (public forms already use `text-base`; admin forms use
    `text-sm` and benefit from the global counter-zoom rule).
- `layouts/public.blade.php`:
  - Header adds `pt-[env(safe-area-inset-top)]`; inner row remains `h-16`.
  - Footer bottom bar uses `pt-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]` instead
    of symmetric `py-5`.
- `layouts/admin.blade.php`: mobile sidebar open button gets `:aria-expanded` and
  `aria-controls="admin-sidebar"`; mobile overlay `<aside>` gets `id="admin-sidebar"`.
- Breadcrumbs in `site/banquets/show.blade.php` and `site/bookings/create.blade.php`
  change `min-h-8` links to `min-h-11` for thumb-sized targets.
- Venue detail (`site/banquets/show.blade.php`):
  - Cover image gets `fetchpriority="high"`.
  - Add mobile-only fixed bottom action bar (`lg:hidden`) with "Check availability" plus
    Call (if tel), else WhatsApp (if available), else Enquire; safe-area bottom padding;
    `z-30`; semantic `<nav aria-label="Venue booking actions">`. Add `h-24 lg:hidden` spacer
    so page content/footer is not covered.
- Images: add `decoding="async"` to lazy images in `components/venue-card.blade.php`,
  `site/home.blade.php` gallery preview, and `site/banquets/show.blade.php` gallery.
- No changes to booking/payment logic, routes other than manifest, seeders, or schema.

## Testing and verification

- Unit `tests/Unit/QrCodeTest.php`:
  - version boundary matrix sizes (14 → v1 21, 15 → v2 25, 26 → v2, 27 → v3 29,
    180 → v9 53, 181 → `InvalidArgumentException`), empty string rejected.
  - finder patterns present at three corners, timing pattern alternates on row/column 6,
    format bits carry ECC M + a valid mask, deterministic output for the same input.
  - SVG has `role="img"`, escaped `aria-label`/`<title>`, `viewBox` includes 4-module
    quiet zone, white background rect, dark path; label with `<&"` is escaped.
  - `ReedSolomon::encode()` parity checks against a known vector / zero-syndrome
    verification over the generator roots.
- Feature `tests/Feature/ManifestTest.php`:
  - `GET /manifest.webmanifest` returns 200, `application/manifest+json`, fields and icon
    entries as specified, `start_url` `/`, `scope` `/`, `display` `standalone`.
  - Icon files exist and `getimagesize()` matches 192/512/512/180 PNGs and 32×32 ICO;
    `icon.svg` contains `<svg`.
  - Public pages (`/`, `/contact`, an approved venue, booking create/show) include manifest
    link, theme-color, apple-touch-icon, favicon links, and `viewport-fit=cover`.
  - Manifest route remains public; no `/sw.js` file is added.
- Feature `PublicSiteTest.php` additions:
  - Contact page shows "Share The Banquet", QR `<svg` with QR label, and site URL.
  - Venue detail shows the mobile booking action bar (Check availability + Call/Enquire)
    and safe-area CTA markup; breadcrumb links include `min-h-11`.
- Feature `AdminAccessTest.php` additions:
  - Super-admin dashboard shows "Share The Banquet" / QR for `route('home')`.
  - Banquet-admin dashboard does not show the site share QR.
- Manual/verification commands: `vendor/bin/pint --test`, `php artisan test`,
  `php artisan migrate:fresh --seed`, `npm run build`, `php artisan route:list --path=manifest`
  (plus public routes unchanged), `php artisan schedule:list` unchanged.
- QR manual validation: render generated SVG to PNG and decode the payload with macOS
  Vision/another decoder to confirm the site URL scans; keep this as a dev-time check, not a
  CI dependency.
