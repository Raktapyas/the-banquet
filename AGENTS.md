# The Banquet — Project Rules for AI Agents

> This file is the source of truth for The Banquet. Read it before changing code. If a request conflicts with this file, stop and ask before proceeding.

## 1. Product

**The Banquet** is a mobile-first banquet-hall booking website for **Kathmandu Valley only**. It aggregates many banquet venues, lets visitors compare venues and packages, check date/slot availability, book without an account, and pay online via **eSewa ePay v2** or **Khalti**. Venue owners manage their own listings; the platform owner manages the marketplace.

**Primary audience:** people in Kathmandu Valley booking weddings, parties, and corporate events, mostly on phones. The site must be fast, thumb-friendly, and work well on iPhone and Android browsers.

**Core promise:** find a real banquet, see real capacity/price/area, check a date, and book it without double-booking.

## 2. Non-Negotiable Stack

- **Laravel 12** (pinned `laravel/laravel:^12.0`)
- **Blade** templates only
- **Tailwind CSS**
- **Alpine.js**
- **SQLite** database
- **Laravel Breeze** Blade stack for authentication
- **PHP 8.4** runtime is available; Laravel 12 requires PHP 8.2+
- **No Vue, no React, no Livewire, no Inertia**
- No separate districts table. Districts are a PHP enum.
- No public customer accounts. The public booking flow is guest-only.
- No Google Maps scraping. Seed the supplied venue names only.

## 3. Phase Discipline

Implement **one phase at a time**. When a phase is complete, stop, report what changed, and wait for the user to say **“next.”** Do not start the next phase early.

### Phase 1 — Foundation (current phase)

Only this:

1. Scaffold Laravel 12 in this directory.
2. Install Breeze Blade auth, Tailwind, Alpine, and SQLite.
3. Remove public registration.
4. Add enums, migrations, models, relationships, casts, role middleware, and the base tenant policy.
5. Add demo seeders for the full venue list, roles, packages, gallery, settings, and a few bookings/payments.
6. Add tests for the district enum, seed data, roles, schema constraints, and auth routes.
7. Run migrations, seeders, tests, and the frontend build.

**Phase 1 explicitly does NOT include:** public pages, homepage district cards, venue listing/filtering, venue detail pages, booking flow, availability logic, eSewa/Khalti integration, admin dashboard, admin CRUD, PWA manifest, QR code, contact page, gallery page, or form requests. Those belong to later phases.

### Later phases (do not build until asked)

- Phase 2: public shell, homepage district cards with approved-venue counts, venue listing with district/capacity/price filters, venue detail with district badge.
- Phase 3: admin dashboard, role-scoped venue management, packages/gallery/blocked dates, booking approve/reject, payment records, site settings.
- Phase 4: booking flow with date/slot availability, server-side double-booking prevention, customer details.
- Phase 5: eSewa ePay v2 + Khalti sandbox integration, server-side verification, auto-confirm.
- Phase 6: PWA manifest, mobile polish, QR code to the site URL, contact page with tap-to-call/WhatsApp/Viber/Google Map.

## 4. Domain Model

### 4.1 `banquets` is the core entity

A **banquet** is a bookable venue/hall. There is **no separate `halls` table** in the current scope. Packages, bookings, payments, gallery images, and blocked dates all belong to a banquet.

A `banquet_admin` owns **one venue** via `users.banquet_id`. This follows the explicit instruction to scope users by `banquet_id`. If the business later needs one owner to manage multiple venues, that requires a pivot table and a new migration; do not silently change this.

### 4.2 District system

The site serves exactly three districts:

| Enum value | Display label |
|---|---|
| `kathmandu` | Kathmandu |
| `bhaktapur` | Bhaktapur |
| `lalitpur` | Lalitpur |

- Implement as `App\Enums\District` (string-backed PHP enum).
- `banquets.district` is **not-null and indexed**.
- Validate with `Rule::enum(District::class)`.
- Do **not** create a `districts` table.
- No other district is allowed, ever.
- Every venue card and venue detail page must show its district badge.
- Homepage has exactly three district category cards.
- Venue listing uses district chips/tabs: `/banquets?district=kathmandu`.

### 4.3 Pricing

A booking is a **banquet + package**:

```text
total = (package.price_per_plate × booking.guest_count)
      + (package.includes_hall ? 0 : banquet.hall_charge)
```

- `banquets.hall_charge` is the venue/hall charge.
- `packages.price_per_plate` is the per-guest catering rate.
- `packages.includes_hall` means the package is all-inclusive and the hall charge is waived.
- Snapshot `package_rate` and `hall_charge` on the booking so historical totals do not change when prices change.
- Store money as decimal columns, never floats.
- Currency is **NPR**.

### 4.4 Time slots

Fixed exclusive slots:

- `day`
- `evening`

Full-day booking means both slots. There is no overlapping `full_day` slot. This keeps double-booking prevention enforceable with a unique constraint.

### 4.5 Double-booking prevention

Use a `booking_slots` table as the active reservation ledger:

- Unique `(banquet_id, event_date, time_slot)`.
- A full-day booking writes **two** rows (day and evening) sharing the same `booking_id`; there is no unique constraint on `booking_id`. Single-slot bookings write one row.
- On `bookings`, `full_day` is a boolean (default false) and `time_slot` is nullable: full-day bookings have `full_day = true` and `time_slot = null`; single-slot bookings have `full_day = false` and `time_slot` set to `day` or `evening`.
- `event_date` on `bookings` and `booking_slots` is stored as a `Y-m-d` string so availability lookups and the unique index agree.
- Create the slot reservation when a booking starts holding a date.
- Delete the reservation when a booking is cancelled, rejected, or expires.
- Keep the booking row for history; deleting the slot row frees availability.

Do not rely only on a unique index on `bookings` because cancelled/rejected bookings must not block dates.

### 4.6 Booking statuses

Use these statuses:

- `pending_payment`
- `pending_approval`
- `confirmed`
- `rejected`
- `cancelled`
- `expired`

Verified online payment auto-confirms the booking. Admin approval/rejection covers manual/offline cases and exceptional review. A confirmed booking may still be cancelled by an admin with a recorded reason.

### 4.7 Payment records

Each payment attempt belongs to a booking and a banquet. Store provider, amount, currency, status, provider transaction identifiers, request/response payloads, and paid timestamp. Never trust a client-side payment success response; verify server-side before confirming a booking.

Payment statuses: `initiated`, `pending`, `success`, `failed`, `refunded`.

Providers: `esewa`, `khalti`.

## 5. Roles and Permissions

### `super_admin`

The platform owner. Can:

- Approve/verify venues.
- Create and manage `banquet_admin` accounts.
- See all bookings and payments across every venue.
- Manage global site settings.
- Manage any venue, package, gallery, or blocked date.

### `banquet_admin`

A venue owner. Can manage **only their own venue**:

- Own venue profile.
- Own packages.
- Own gallery.
- Own blocked dates.
- Own bookings and payment records.

Scope every query by `users.banquet_id`. Enforce with policies. A banquet admin must never see or mutate another venue’s data, even by guessing IDs.

### Public

No login. Can browse approved venues, check availability, create a guest booking, and pay. No customer account table.

## 6. Public Site Requirements

- Mobile-first responsive layout.
- Home: hero, three district cards with live counts of approved venues, featured venues, packages, gallery preview, contact CTA.
- Venues page (`/banquets`): district chips/tabs plus capacity and price filters.
- Venue detail: photos, area, district badge, capacity, hall charge, amenities, map, packages, availability calendar, book CTA.
- Packages page: Wedding / Party / Corporate.
- Gallery page.
- Contact page: tap-to-call `tel:` button, WhatsApp link, Viber link, Google Map embed, address.
- Every venue card and detail page shows the district badge.
- Use accessible, large tap targets. No hover-only interactions.
- Optimize images and avoid layout shift.

## 7. Admin Requirements (later phases)

- Breeze-protected login. Public registration disabled.
- Super admin dashboard: venue approvals, all bookings, all payments, site settings, admin account management.
- Banquet admin dashboard: own venue summary, bookings, packages, gallery, blocked dates.
- Booking management: approve/reject, view payment record, add internal notes.
- Calendar: block a whole date or one slot (`day`/`evening`).
- Venue form: district dropdown limited to the three enum values.
- CRUD for venues, packages, gallery, and site settings.
- Payment records list with provider, amount, status, transaction reference, booking.
- Thin controllers; validation in form requests; authorization in policies.

## 8. Seed Data Rules

### 8.1 Venue list

Seed these **34 real venue names** exactly, assigned to the district given by the user. Do not scrape Google Maps. Do not invent real phone numbers, coordinates, map URLs, or place IDs. Those fields stay `null` until the super admin fixes them in the admin panel.

All seeded venues start with **status `pending`** — except in the `local` environment, where seeding marks them `approved` so the demo site is populated. They become publicly visible only after approval.

#### Kathmandu — 19

1. Everest Banquet — Naxal
2. Royal Ballroom — Baneshwor
3. Grand Ballroom
4. Beauty Land Wedding Palace — Ratna Nagar
5. Le Seasons Banquet
6. Maha Laxmi Banquet — Sanepa
7. Hotel Tibet — Kathmandu
8. Hotel Yellow Pagoda
9. Hotel Chautari — Chabahil
10. Hotel Visoko — Tin Ku Hiti
11. Hotel Yellow Z — Thapathali
12. Hotel Ambassador by ACE — Thapathali
13. Goldfinch Banquet — Balaju
14. Aloft Kathmandu Thamel
15. Hotel Norbulinka — Boudha
16. Shangri-La Banquet
17. Everest Hotel — New Baneshwor
18. Indreni Foodland — Gairidhara
19. Maitighar Banquet & Catering

#### Lalitpur — 7

1. Godawari Village Resort
2. Hotel Himalaya
3. Maya Manor — Kupondole
4. Lord of Drinks & Foods — Nakhipot
5. Grand Kitchen & Events
6. Chappal Heights & Gardens
7. Mahabouddha Rooftop Venue

#### Bhaktapur — 8

1. RMB Banquet
2. Dreamer's Banquet
3. Legacy Farms & Events
4. HBH Riverside Botanical Resort
5. Ilaki Realm — Thimi
6. Hotel Sanu Sukuti — Thimi
7. Hotel Anola
8. Pavilion Himalayas

### 8.2 Demo accounts

- 1 `super_admin`.
- 3 `banquet_admin` accounts, one for each demo venue:
  - **Everest Banquet** (Kathmandu)
  - **Godawari Village Resort** (Lalitpur)
  - **Legacy Farms & Events** (Bhaktapur)
- The other 31 venues remain unclaimed until the super admin creates owners.
- Demo password comes from `DEMO_ADMIN_PASSWORD`, default `password` for local demo only. Document credentials in the final report.

### 8.3 Placeholder data policy

Only the venue **name, area, and district** are real. Capacity, price range, hall charge, amenities, descriptions, and photos are demo placeholders until verified. Make that obvious in code comments and the final report. Do not present placeholder phone numbers or coordinates as real.

### 8.4 Other seed data

- 3 packages per demo venue (Wedding, Party, Corporate) = 9 packages.
- A few placeholder gallery images for demo venues.
- Global site settings: site name, phone, address, WhatsApp, Viber, email, map embed.
- 3 demo bookings and matching payment records covering confirmed/pending/rejected states.
- Seeders must be idempotent (`updateOrCreate`), so `db:seed` can run twice without duplicates.

## 9. Data Model Summary

- `users`: Breeze columns + `role` enum + nullable `banquet_id`.
- `banquets`: name, slug, area, district enum indexed, capacity, price_range, hall_charge, phone, latitude, longitude, map_url, place_id, status enum, description, amenities JSON, cover_image, timestamps, soft deletes.
- `packages`: banquet_id, name, slug, type enum, description, price_per_plate, includes_hall, features JSON, image_path, is_active, sort_order, timestamps, soft deletes.
- `bookings`: booking_code, banquet_id, package_id nullable, package_name snapshot, customer name/phone/email, event_date, time_slot nullable (null when full_day), full_day boolean, guest_count, package_rate, hall_charge, total_amount, status, notes, expires_at, confirmed_at, cancelled_at, timestamps.
- `booking_slots`: banquet_id, booking_id, event_date, time_slot, unique active slot `(banquet_id, event_date, time_slot)`; a full-day booking owns two rows (day + evening).
- `payments`: banquet_id, booking_id, provider, amount, currency, status, transaction_uuid, provider transaction id/pidx, request_payload JSON, response_payload JSON, paid_at, timestamps.
- `blocked_dates`: banquet_id, date, time_slot nullable (null = whole day), reason, created_by, unique banquet/date.
- `gallery_images`: banquet_id, path, alt_text, sort_order, is_active.
- `site_settings`: key unique, value nullable.

All child tables cascade or restrict appropriately. Never allow a banquet admin to cross tenant boundaries.

## 10. Engineering Rules

- Controllers stay thin. Put validation in form requests, authorization in policies, reusable domain logic in services/actions.
- Use Laravel conventions and Eloquent relationships.
- Use enums for fixed sets: district, role, banquet status, package type, time slot, booking status, payment provider, payment status.
- Cast enums, dates, decimals, booleans, and JSON correctly.
- Validate at boundaries. Reject unknown districts and invalid slot/status transitions.
- Use database transactions for booking + slot reservation + payment updates.
- Never auto-confirm a booking from a client callback. Verify with the provider server-side.
- Store secrets in `.env`; never commit sandbox/production keys.
- Escape output in Blade. Use CSRF protection. Do not trust IDs from the client for tenant scoping.
- Tests follow Arrange–Act–Assert, one behavior per test, descriptive names.
- Critical business logic needs tests: district enum, pricing formula, slot uniqueness, tenant scoping, payment verification, booking status transitions.
- Prefer small focused classes/functions over large “god” controllers or models.
- Do not add Vue/React/Livewire or any SPA layer.

## 11. Commands

```bash
# install (already scaffolded after Phase 1)
composer install
npm install

# local setup
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed

# run
php artisan serve
npm run dev

# verify
php artisan test
npm run build
```

## 12. Definition of Done for Phase 1

- Laravel 12 app runs in this directory.
- Breeze Blade auth works at `/login`.
- `/register` is disabled/removed.
- SQLite is configured and migrated.
- All enums, migrations, models, relationships, casts, role middleware, and base tenant policy exist.
- `php artisan migrate:fresh --seed` succeeds.
- Seed counts: 34 banquets, 19 Kathmandu, 7 Lalitpur, 8 Bhaktapur, 1 super admin, 3 banquet admins, 9 packages.
- All seeded banquets are `pending`.
- Tests pass.
- `npm run build` passes.
- No Phase 2+ UI or booking/payment integration has been started.

## 13. Communication Rules

- Report what changed, what was verified, and what remains.
- Do not claim something works without running the command and seeing it pass.
- If a test fails, stop, report the failure, propose the fix, and wait for approval before changing unrelated behavior.
- Do not start the next phase until the user says **“next.”**
