# Phase 6 — PWA Shell, Mobile Polish, Site QR Code, and Contact Polish: Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a manifest-backed PWA shell (no service worker), pure-PHP server-rendered QR code for the site URL on the contact page and super-admin dashboard, and a focused mobile/accessibility polish pass.

**Architecture:** One invokable `ManifestController` serves `/manifest.webmanifest`; static SVG/PNG icons live under `public/icons`; a partial adds PWA head tags to the public layout. A dependency-free `App\Support\Qr` encoder (byte mode, ECC M, versions 1–9) renders deterministic inline SVG through `App\Support\QrCode` and a `<x-qr-code>` Blade component, used by `/contact` and the super-admin dashboard. CSS/layout touch-ups handle safe areas, iOS input zoom, touch targets, lazy/async images, breadcrumb hit areas, and a mobile venue CTA bar. No schema, payment, or booking logic changes.

**Tech Stack:** Laravel 12, PHP 8.4, Blade, Tailwind 3, Alpine.js, SQLite, PHPUnit 11 (`php artisan test`), PHP Imagick/GD only as a one-time local icon generation tool (no runtime dependency).

**Spec:** `docs/superpowers/specs/2026-12-20-phase-6-mobile-pwa-qr-contact-design.md`

## Global Constraints

- Stack locked: Laravel 12, Blade only, Tailwind, Alpine.js, SQLite, Breeze Blade auth. **No Vue, React, Livewire, Inertia.** **No new Composer or npm packages.**
- No service worker, no offline cache, no `sw.js`, no service-worker registration.
- No new migrations, database columns, `.env` keys, or config files.
- Guest public pages stay guest-only; admin dashboard stays auth/role protected.
- Escape all Blade output. QR SVG output is generated from integers; its `aria-label`/`<title>` must be XML-escaped with `htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8')`.
- No secrets or internal paths rendered in public HTML.
- Workspace has a git repo, but **do not commit or push** during this phase unless the user asks. Verification is by Pint, PHPUnit, migration/seed, build, and route/schedule checks.
- Stop after Phase 6 and wait for **"next"** before any further work.

## Review Focus

- **QR scannability:** arbitrary site URLs up to 180 bytes must produce valid ISO/IEC 18004 symbols (correct version, RS codewords, interleaving, format bits, mask); an unscannable QR is the main failure mode. Tests pin version boundaries, finder/timing/format structure, and RS syndrome checks; dev-time decode validation is required before claiming success.
- **Quiet zone and contrast:** the SVG must include a 4-module white border and dark `#30140e` modules on `#ffffff`; dark-on-dark or clipped icons/maskable icons are failures.
- **Missing/incorrect icons:** manifest entries must point at real files with matching PNG dimensions and a valid non-empty `.ico`; a zero-byte favicon would ship a broken install/icon experience.
- **Stale state from caching:** no service worker or cache layer may be introduced; booking/payment pages must remain live server responses.
- **Mobile overlap/safe areas:** fixed venue CTA bar must not cover the footer/content and must respect `env(safe-area-inset-bottom)`; header/footer must respect top/bottom insets.
- **Admin scope leak:** site QR/share card appears only on the super-admin dashboard branch, never on banquet-admin dashboards or public pages other than `/contact`.
- **iOS input zoom:** controls under 16px on small screens trigger zoom; the global max-width rule must not break checkbox/radio sizing.

---

### Task 1: Pure-PHP QR encoder, SVG renderer, and Blade component

**Files:**
- Create: `app/Support/Qr/ReedSolomon.php`
- Create: `app/Support/Qr/QrEncoder.php`
- Create: `app/Support/QrCode.php`
- Create: `resources/views/components/qr-code.blade.php`
- Test: `tests/Unit/QrCodeTest.php`

**Interfaces:**
- `App\Support\Qr\ReedSolomon::encode(array $data, int $eccLength): array` — input list of byte ints (0–255), returns list of `$eccLength` ECC byte ints over GF(256) with primitive polynomial `0x11D`.
- `App\Support\Qr\QrEncoder::encode(string $text): array` — returns `list<list<bool>>` matrix (no quiet zone), `true` = dark. Supports Byte mode, ECC level M, versions 1–9; throws `InvalidArgumentException` for empty text or `strlen($text) > 180`.
- `App\Support\QrCode::matrix(string $text): array` — delegates to `QrEncoder::encode()`.
- `App\Support\QrCode::svg(string $text, string $label = 'QR code'): string` — returns a self-contained `<svg>` (role="img", aria-label, `<title>`, white rect, 4-module quiet zone, dark `#30140e` path, `shape-rendering="crispEdges"` on the svg); throws the same `InvalidArgumentException`s via `matrix()`.
- Blade `<x-qr-code :text="..." label="..." class="...">` — wrapper div with default `inline-block h-44 w-44 rounded-2xl bg-white p-2 ring-1 ring-stone-200`, merges attributes, renders `QrCode::svg()` raw.

**Implementation facts (pinned):**
- Version byte capacities (ECC M): `[1=>14, 2=>26, 3=>42, 4=>62, 5=>84, 6=>106, 7=>122, 8=>152, 9=>180]`. Symbol size = `17 + 4 * version`.
- RS blocks (ECC codewords per block, groups `[blockCount, dataCodewords]`):
  `1=>[10,[[1,16]]]`, `2=>[16,[[1,28]]]`, `3=>[26,[[1,44]]]`, `4=>[18,[[2,32]]]`, `5=>[24,[[2,43]]]`, `6=>[16,[[4,27]]]`, `7=>[18,[[4,31]]]`, `8=>[22,[[2,38],[2,39]]]`, `9=>[22,[[3,36],[2,37]]]`.
- Byte-mode bitstream: `0100` + 8-bit length + bytes; terminator up to 4 zero bits; pad to byte; pad bytes `0xEC`/`0x11` alternating until data codeword count. Interleave data then ECC across blocks. Remainder bits = 0 before masking.
- Function patterns: timing row/col 6 (`i % 2 == 0` dark); finders centered at `(3,3)`, `(size-4,3)`, `(3,size-4)` using Chebyshev distance (dark at dist 0–1 and 3, light at dist 2 and 4 = separator); alignment centers: v2 `[6,18]`, v3 `[6,22]`, v4 `[6,26]`, v5 `[6,30]`, v6 `[6,34]`, v7 `[6,22,38]`, v8 `[6,24,42]`, v9 `[6,26,46]` (skip centers already marked function); reserve format areas before data placement; version info for v7–v9 (18-bit BCH generator `0x1F25`, placed at `size-11+i%3, intdiv(i,3)` and transposed).
- Format bits (ECC M format bits = `0`): `data = (0 << 3) | mask`; 10-iteration BCH with `0x537`; `bits = ((data << 10) | rem) ^ 0x5412`. Copy 1: bits 0–5 at `(x=8,y=i)`, bit6 `(8,7)`, bit7 `(8,8)`, bit8 `(7,8)`, bits 9–14 `(14-i,8)`. Copy 2: bits 0–7 `(size-1-i,8)`, bits 8–14 `(8,size-15+i)`, always-dark `(8,size-8)`.
- Mask formulas with row `y`, col `x`: 0 `(x+y)%2==0`; 1 `y%2==0`; 2 `x%3==0`; 3 `(x+y)%3==0`; 4 `(intdiv(y,2)+intdiv(x,3))%2==0`; 5 `(x*y)%2 + (x*y)%3 == 0`; 6 `((x*y)%2 + (x*y)%3)%2==0`; 7 `((x+y)%2 + (x*y)%3)%2==0`. Evaluate all 8 masks with a standard penalty score and choose the lowest (ties keep the lower mask).
- SVG: `viewBox="0 0 {$dim} {$dim}"`, `$dim = $size + 8` (4-module quiet zone). Draw one `<path>` using horizontal runs or per-module `M{x},{y}h1v1h-1z`; add `xmlns="http://www.w3.org/2000/svg"`, `class="block h-auto w-full"`, `role="img"`, `aria-label="{escaped}"`, `<title>{escaped}</title>`.

- [ ] **Step 1: Write failing unit tests in `tests/Unit/QrCodeTest.php`**

  Use `PHPUnit\Framework\Attributes\Test` and `Tests\TestCase`? Pure unit tests can extend `PHPUnit\Framework\TestCase` (no Laravel container needed). Cover at least:
  - `matrix_uses_expected_version_boundaries`: `strlen` 14 → 21, 15 → 25, 26 → 25, 27 → 29, 180 → 53.
  - `matrix_rejects_empty_text` and `matrix_rejects_text_over_180_bytes` → `InvalidArgumentException`.
  - `matrix_has_finder_patterns_timing_and_format_bits` for `https://thebanquet.test`: finder 7x7 at `(0,0)`, `(18,0)`, `(0,18)` (outer border dark, inner ring light, center 3x3 dark), separators light; row/col 6 alternation; format copy read from positions above, XOR `0x5412`, assert top 5 data bits have ECC M (`0`) and mask 0–7, and BCH remainder is valid.
  - `matrix_is_deterministic` (two calls equal; 8x8 `true` region? no, just equality).
  - `svg_contains_quiet_zone_role_title_and_dark_path`: `QrCode::svg('https://thebanquet.test', 'Scan <&" test')` contains `<svg`, `role="img"`, `viewBox="0 0 33 33"`, `Preserve` white rect, `<path`, `shape-rendering="crispEdges"`, escaped `Scan &lt;&amp;&quot; test` in both aria-label/title, and does not contain unescaped `<&"`.
  - `reed_solomon_returns_codewords_with_valid_syndromes`: choose a small data block (e.g., v1-M data `array_fill(0, 16, 0x10)` with 10 ECC), combine `data + ecc`, and verify for each root `α^i` (`i = 0..9`) that polynomial evaluation over GF(256) with primitive `0x11D` is `0`.

- [ ] **Step 2: Run the test to verify it fails**

  Run: `php artisan test tests/Unit/QrCodeTest.php`
  Expected: FAIL — classes not found.

- [ ] **Step 3: Implement `ReedSolomon`, `QrEncoder`, `QrCode`, and `<x-qr-code>`**

  Keep helper methods small/focused (GF multiply/exp table, generator polynomial, remainder, bitstream build, block split, interleave, function patterns, data placement, format/version bits, mask + penalty). Use pure integer math; no floats for module positions.

- [ ] **Step 4: Run the test to verify it passes**

  Run: `php artisan test tests/Unit/QrCodeTest.php`
  Expected: PASS.

- [ ] **Step 5: Dev-time scannability check (required before reporting Task 1 complete)**

  Render `QrCode::svg('https://thebanquet.test')` to an SVG file, rasterize it (PHP Imagick is available) to a PNG, and decode it with macOS Vision (Swift script using `VNDetectBarcodesRequest`) or another local decoder; confirm payload equals `https://thebanquet.test`. Do not add a test dependency on Swift/Imagick. Also run `vendor/bin/pint --test` on the new files.

---

### Task 2: Manifest route, PWA icons, and public head metadata

**Files:**
- Create: `app/Http/Controllers/Site/ManifestController.php`
- Modify: `routes/web.php` (add public manifest route + import)
- Create: `resources/views/partials/pwa-head.blade.php`
- Modify: `resources/views/layouts/public.blade.php` (include partial + viewport `viewport-fit=cover`)
- Create: `public/icons/icon.svg`, `public/icons/icon-192.png`, `public/icons/icon-512.png`, `public/icons/icon-maskable-512.png`, `public/icons/apple-touch-icon.png`
- Replace: `public/favicon.ico` (currently 0 bytes) with a valid 32×32 ICO (PNG payload)
- Test: `tests/Feature/ManifestTest.php`

**Interfaces:**
- `GET /manifest.webmanifest` named `manifest` → `App\Http\Controllers\Site\ManifestController::__invoke()` returns `JsonResponse` with `Content-Type: application/manifest+json`, body:
  ```json
  {
    "name": "The Banquet — Kathmandu Valley",
    "short_name": "The Banquet",
    "description": "Find and book banquet halls across Kathmandu, Lalitpur, and Bhaktapur.",
    "start_url": "/",
    "scope": "/",
    "display": "standalone",
    "background_color": "#fafaf9",
    "theme_color": "#30140e",
    "icons": [
      {"src": "/icons/icon-192.png", "sizes": "192x192", "type": "image/png", "purpose": "any"},
      {"src": "/icons/icon-512.png", "sizes": "512x512", "type": "image/png", "purpose": "any"},
      {"src": "/icons/icon-maskable-512.png", "sizes": "512x512", "type": "image/png", "purpose": "maskable"}
    ]
  }
  ```
  Use `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`.
- `resources/views/partials/pwa-head.blade.php`: manifest link (`route('manifest')`), theme-color `#30140e`, application-name `The Banquet`, mobile-web-app-capable `yes`, apple-mobile-web-app-capable `yes`, apple-mobile-web-app-title `The Banquet`, apple-mobile-web-app-status-bar-style `black-translucent`, favicon links (`asset('favicon.ico')` sizes `any`, SVG `asset('icons/icon.svg')`), apple-touch-icon `asset('icons/apple-touch-icon.png')`.
- Icon art: 512×512 viewBox, rounded rect (`rx=112`) with brand-950 `#30140e` background (maskable/apple: full-bleed `rect` + subtle radial/linear gradient `#592a21` → `#30140e`; glyph stroke `#fcd34d`), amber sparkles path copied from `resources/views/components/icon.blade.php` (`sparkles`), scaled to ~70% of icon centered (maskable glyph inside central safe zone ~70% diameter). `icon.svg` = rounded version; PNGs rasterized with Imagick (set depth 8, png32) at 192/512/512/180; favicon 32×32 wrapped in an ICO header (ICONDIR + ICONDIRENTRY + PNG bytes).
- No `public/sw.js` and no `navigator.serviceWorker` registration anywhere.

- [ ] **Step 1: Write failing feature tests in `tests/Feature/ManifestTest.php`**

  `use RefreshDatabase;` setUp seed `SiteSettingSeeder`. Tests:
  - `manifest_is_served_as_json_with_required_fields`: GET `/manifest.webmanifest` → 200, header `Content-Type` starts with `application/manifest+json`, JSON exactly checks `name`, `short_name`, `description`, `start_url` `/`, `scope` `/`, `display` `standalone`, `background_color` `#fafaf9`, `theme_color` `#30140e`, and 3 icon entries with src/sizes/type/purpose as above.
  - `manifest_icons_exist_with_expected_dimensions`: `getimagesize(public_path('icons/icon-192.png'))` = 192×192 PNG, icon-512 = 512×512, maskable = 512×512, apple-touch = 180×180; `filesize(public_path('favicon.ico')) > 0` and first bytes are valid ICO header (reserved 0, type 1, count ≥1); `file_get_contents(public_path('icons/icon.svg'))` contains `<svg` and `viewBox="0 0 512 512"`.
  - `public_pages_include_pwa_head_metadata`: GET `/` and `/contact` → assertSee manifest URL, `rel="manifest"`, `name="theme-color"`, `content="#30140e"`, `apple-touch-icon`, `/icons/icon.svg`, `favicon.ico`, `width=device-width, initial-scale=1, viewport-fit=cover`. Also assert `/` does not contain `serviceWorker` or `sw.js`.
  - `manifest_route_is_public`: GET without auth still 200 (covered by first test; keep explicit if desired).

- [ ] **Step 2: Run to verify failure**

  Run: `php artisan test tests/Feature/ManifestTest.php`
  Expected: FAIL (404/route missing, files missing).

- [ ] **Step 3: Implement controller, route, partial, layout include, icons**

  Generate icons using a one-off `php -r`/temporary PHP script (Imagick/GD); verify `file`/`getimagesize` output. Add route `Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');` in the public section of `routes/web.php`.

- [ ] **Step 4: Run tests and Pint**

  Run: `php artisan test tests/Feature/ManifestTest.php && vendor/bin/pint --test app/Http/Controllers/Site/ManifestController.php routes/web.php tests/Feature/ManifestTest.php`
  Expected: PASS/clean.

---

### Task 3: Contact page and super-admin dashboard QR share surfaces

**Files:**
- Modify: `resources/views/site/contact.blade.php` (add share section below existing grid)
- Modify: `resources/views/admin/dashboard.blade.php` (add share card inside `@if ($isSuperAdmin)` only)
- Test: `tests/Feature/PublicSiteTest.php` (add contact QR test)
- Test: `tests/Feature/Admin/AdminAccessTest.php` (add share visibility tests)

**Interfaces:**
- Consumes `<x-qr-code :text="route('home')" label="..." class="..." />` from Task 1.
- Contact section (inside existing max-w container after the map grid):
  `<section class="mt-10 grid gap-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:grid-cols-[auto_1fr] sm:items-center sm:p-6" aria-labelledby="share-heading">` with QR (`class="h-44 w-44 justify-self-center sm:justify-self-start"`), eyebrow `Share The Banquet`, `<h2 id="share-heading">Scan to open the site on your phone</h2>`, blurb "Point your phone camera at the code to open The Banquet. Share it with friends or add it to event invites.", and the site URL as `<a href="{{ route('home') }}" ...>{{ route('home') }}</a>`.
- Super-admin dashboard: add a share card (after stats or before recent bookings) with QR `class="h-40 w-40 shrink-0"`, eyebrow `Share The Banquet`, `<h2 id="share-site-heading">QR code for the public site</h2>`, blurb about flyers/cards/venue signage, and site URL text. Must be inside the `@if ($isSuperAdmin)` branch only.

- [ ] **Step 1: Write failing tests**

  In `PublicSiteTest`: `contact_page_shows_a_share_qr_for_the_site_url` — GET `/contact`; assertOk; assertSee 'Share The Banquet', 'Scan to open the site on your phone', `<svg`, `aria-label="QR code to open The Banquet"`, route('home') escaped? (assertSee `route('home')` false or text). Use exact label passed by view.
  In `AdminAccessTest`: `super_admin_dashboard_shows_a_site_qr_share_card` — actingAs super admin GET dashboard; assertSee 'Share The Banquet', 'QR code for the public site', `<svg`, route('home'). And `banquet_admin_dashboard_does_not_show_the_site_qr_share_card` — actingAs banquet admin GET dashboard; assertOk; assertDontSee 'QR code for the public site', assertDontSee 'Share The Banquet'.

- [ ] **Step 2: Run tests to verify failure**

  Run: `php artisan test tests/Feature/PublicSiteTest.php --filter=share tests/Feature/Admin/AdminAccessTest.php --filter=qr` (or run the two files)
  Expected: new assertions FAIL.

- [ ] **Step 3: Implement contact share section and super-admin share card**

  Keep existing contact behaviour/copy untouched. Ensure only super-admin branch has share card.

- [ ] **Step 4: Run tests**

  Run: `php artisan test tests/Feature/PublicSiteTest.php tests/Feature/Admin/AdminAccessTest.php`
  Expected: PASS.

---

### Task 4: Mobile polish pass (safe areas, input zoom, touch targets, lazy images, sticky venue CTA)

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/layouts/public.blade.php` (header safe-area top, footer bottom safe-area)
- Modify: `resources/views/layouts/admin.blade.php` (mobile sidebar aria attributes/id)
- Modify: `resources/views/site/banquets/show.blade.php` (breadcrumb min-h-11, cover fetchpriority, gallery decoding async, mobile sticky CTA bar + spacer)
- Modify: `resources/views/site/bookings/create.blade.php` (breadcrumb min-h-11)
- Modify: `resources/views/components/venue-card.blade.php` (decoding async)
- Modify: `resources/views/site/home.blade.php` (gallery img decoding async)
- Test: `tests/Feature/PublicSiteTest.php` (venue mobile actions + breadcrumb tap target)

**Implementation facts (pinned):**
- `app.css` `@layer base`:
  - `html { -webkit-text-size-adjust: 100%; scroll-padding-top: 5rem; }`
  - `a, button, [role='button'], summary, input[type='submit'], input[type='button'] { touch-action: manipulation; }`
  - `@supports (padding: env(safe-area-inset-left)) { body { padding-left: env(safe-area-inset-left); padding-right: env(safe-area-inset-right); } }`
  - `@media (max-width: 639px) { input:not([type='checkbox']):not([type='radio']):not([type='hidden']), select, textarea { font-size: 16px !important; } }` with a short comment: prevents iOS focus zoom.
- `layouts/public.blade.php`: header `<header ... class="... pt-[env(safe-area-inset-top)]">`; footer bottom bar container replaces `py-5` with `pt-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]`.
- `layouts/admin.blade.php`: mobile open button gets `:aria-expanded="sidebarOpen.toString()"` and `aria-controls="admin-sidebar"`; mobile overlay `<aside>` gets `id="admin-sidebar"`.
- `site/banquets/show.blade.php`: breadcrumb links `min-h-8` → `min-h-11`; cover `<img ... fetchpriority="high">`; gallery `<img ... decoding="async">`. At end of content (after main container), add:
  ```blade
  <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-stone-200 bg-white/95 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] backdrop-blur lg:hidden" aria-label="Venue booking actions">
      <div class="mx-auto flex max-w-2xl gap-2.5">
          <a href="{{ route('bookings.create', $banquet) }}" class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 text-sm font-semibold text-white shadow-sm hover:bg-brand-800">
              <x-icon name="calendar" class="h-5 w-5" />
              Check availability
          </a>
          @if ($telHref)
              <a href="{{ $telHref }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                  <x-icon name="phone" class="h-5 w-5" />
                  Call
              </a>
          @elseif ($whatsappHref)
              <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                  <x-icon name="chat" class="h-5 w-5" />
                  WhatsApp
              </a>
          @else
              <a href="{{ $inquiryUrl }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-brand-700 ring-1 ring-stone-300 hover:bg-stone-50">
                  Enquire
              </a>
          @endif
      </div>
  </nav>
  <div class="h-24 lg:hidden" aria-hidden="true"></div>
  ```
- `site/bookings/create.blade.php`: breadcrumb links `min-h-8` → `min-h-11`.
- `components/venue-card.blade.php`, `site/home.blade.php` gallery, `site/banquets/show.blade.php` gallery: add `decoding="async"` to images already `loading="lazy"`.

- [ ] **Step 1: Write failing test additions in `PublicSiteTest`**

  - `venue_detail_shows_a_mobile_booking_action_bar`: approved venue with phone `+977-9800000001`, assertSee `aria-label="Venue booking actions"`, 'Check availability', `tel:+9779800000001`, `lg:hidden`, `env(safe-area-inset-bottom)`.
  - `venue_detail_uses_the_site_phone_in_the_mobile_action_bar_when_venue_has_none`: existing fallback venue; assert `tel:+9779800000000` within response (existing test already asserts; add assert mobile nav).
  - `venue_and_booking_pages_use_thumb_sized_breadcrumb_links`: approved venue GET show and GET booking create; assertSee `inline-flex min-h-11 items-center rounded hover:text-brand-700` (or assert no `min-h-8` in breadcrumb? Keep exact class string).
  - `venue_detail_cover_prioritizes_the_lcp_image`: approved venue with `cover_image` set to `/images/demo/...svg`; assertSee `fetchpriority="high"`.

- [ ] **Step 2: Run tests to verify failure**

  Run: `php artisan test tests/Feature/PublicSiteTest.php`
  Expected: new tests FAIL.

- [ ] **Step 3: Implement all mobile polish edits**

  Apply CSS and Blade changes exactly as pinned. Do not alter payment/booking logic or PHP actions.

- [ ] **Step 4: Run tests, Pint, and build**

  Run: `php artisan test tests/Feature/PublicSiteTest.php && vendor/bin/pint --test resources/css/app.css 2>/dev/null; npm run build`
  (Pint checks PHP; for Blade/CSS verify via build + tests.)
  Expected: PASS and Vite build succeeds.

---

### Task 5: Full verification and Phase 6 report

**Files:**
- Create: `.superpowers/sdd/2026-12-20-phase-6-mobile-pwa-qr-contact/task-5-report.md` (in the ignored SDD folder; not committed)
- Optionally update `.superpowers/sdd/2026-12-20-phase-6-mobile-pwa-qr-contact/progress.md` ledger.

- [ ] **Step 1: Run full verification**

  ```bash
  vendor/bin/pint --test
  php artisan test
  php artisan migrate:fresh --seed --no-interaction
  npm run build
  php artisan route:list --path=manifest
  php artisan route:list --path=bookings
  php artisan schedule:list
  ```
  Expected: Pint passed; all tests pass (baseline 459 + new tests); migrations/seeding clean; Vite build succeeds; manifest route listed as GET public; booking/payment routes and schedule unchanged (`bookings:expire` every minute, `payments:reconcile` every 10 min).

- [ ] **Step 2: Verify files and scope**

  - `file public/favicon.ico public/icons/*.png` and PHP `getimagesize` dimensions correct.
  - No `public/sw.js`, no `serviceWorker` string in `resources/`.
  - `git status --short` (read-only) confirms only expected Phase 6 files + docs; `.superpowers`/`.env` etc. not staged/tracked. Do not commit/push.
  - Confirm AGENTS.md untouched.

- [ ] **Step 3: Write report**

  Record: changed files, test counts/assertions, build/Pint/migrate results, QR decode check payload, route/schedule output, any minor deferred issues, manual browser checks remaining (real phone install/QR scan). Then stop and wait for the user.

## Self-review notes

- Spec coverage: manifest route/icons/head (Task 2), no-SW check (Tasks 2/5), QR encoder/component (Task 1), contact/admin placement (Task 3), mobile polish + safe areas + input zoom + CTA bar + admin aria (Task 4), tests/verification (all tasks, Task 5).
- Type consistency: `QrCode::svg(string, string): string`, `QrCode::matrix(string): array`, `QrEncoder::encode(string): array`, `ReedSolomon::encode(array, int): array` match across tasks.
- Review Focus coverage: QR scannability (Task 1 boundary/structure tests + Swift decode step), quiet zone/contrast (Task 1 SVG test), icons/favicon (Task 2), no cache (Task 2/5), safe-area CTA (Task 4 tests + CSS), admin scope (Task 3 tests), iOS zoom (Task 4 CSS + build).
