# Phase 4 — Guest Booking Flow with Availability: Design

Date: 2026-12-17
Project: The Banquet (Laravel 12, Blade, Tailwind, Alpine.js, SQLite)
Source of truth for project rules: `AGENTS.md`

## Intent and why

Visitors must be able to check whether a venue is free on a date, pick a package, and
reserve a time slot as a guest without creating an account, with the server preventing
double bookings even under simultaneous requests.

This is Phase 4 of the roadmap in `AGENTS.md` §3: "booking flow with date/slot
availability, server-side double-booking prevention, customer details." Phase 3 already
delivered the admin side that reviews these bookings (approve/reject/cancel, notes,
payments). Phase 5 will add online payment and auto-confirm; Phase 4 therefore creates
bookings in `pending_approval`, which holds the slot until an admin approves or rejects.

## Goals

- Approved venues show a 14-day availability calendar and a book CTA on their detail page.
- A guest-facing booking page (`/banquets/{banquet}/book`) collects date, slot choice
  (day / evening / full day), package, guest count, and customer details.
- Submitting creates a `pending_approval` booking with pricing snapshots and reserves the
  chosen slot(s) in `booking_slots` inside one DB transaction.
- Availability and booking submission both honour `booking_slots` and `blocked_dates`.
- Double bookings are impossible by the unique `(banquet_id, event_date, time_slot)`
  constraint; a lost race surfaces as a friendly validation error, not a 500.
- Full-day bookings reserve both `day` and `evening` slots on one booking row.
- A public confirmation page (`/bookings/{booking_code}`) shows the booking summary.
- The new booking appears in the existing admin booking queue with slot label "Full day"
  where applicable, and existing admin approve/reject/cancel actions release all slot rows.

## Non-goals (later phases)

- eSewa ePay v2 / Khalti initiation, verification, callbacks, auto-confirm (Phase 5).
- Payment records created by the guest flow (none are created in Phase 4).
- Email/SMS notifications to guests or admins.
- Customer accounts or login for guests.
- PWA, QR code, map/contact polish (Phase 6).

## Anti-goals (failure modes)

- Holding availability only in the browser or trusting a client-sent price.
- Relying on a read-then-write check without a database constraint (races must fail safely).
- Adding a `full_day` ledger row that overlaps `day`/`evening`.
- Letting a booked/rejected/cancelled booking block a slot it no longer holds.
- Allowing a guest to book an unapproved venue, an inactive package, or another venue's package.

## Constraints

- Locked stack from `AGENTS.md` §2: Laravel 12, Blade, Tailwind, Alpine.js, SQLite,
  no Vue/React/Livewire/Inertia.
- Thin controllers, validation in form requests, domain logic in actions/services,
  database transactions for booking + slot writes, enums for fixed sets, decimal money.
- Pricing formula per `AGENTS.md` §4.3:
  `total = (package.price_per_plate × guest_count) + (package.includes_hall ? 0 : banquet.hall_charge)`.
  Snapshot `package_rate`, `hall_charge`, `total_amount`, and `package_name` on the booking.
  Currency is NPR; use `Brick\Math\BigDecimal` as the existing seeder does.
- Time slots remain exactly `day` and `evening` (`App\Enums\TimeSlot`). There is no
  `full_day` ledger slot.
- Public routes stay guest-only and CSRF-protected.
- Existing Phase 1–3 behaviour and tests must keep passing; route names and admin URL
  shapes must not break.

## Approaches

Three ways to represent a full-day booking were considered:

1. **Chosen — drop the unique `booking_id` constraint on `booking_slots` and write two rows
   (day + evening) per full-day booking.** Add `bookings.full_day` boolean and make
   `bookings.time_slot` nullable (null when full day), add `Booking::slots()` HasMany.
   Trades a schema change for full-day support that is enforceably double-booking-proof
   with the existing `(banquet_id, event_date, time_slot)` unique index. Picked by the
   user.
2. **Keep one slot row per booking (`booking_id` unique) and book only day or evening.**
   No migration, but contradicts `AGENTS.md` §4.4 ("Full-day booking means both slots")
   and would need another migration later. Dropped.
3. **Add a `full_day` value to `booking_slots.time_slot` (and `TimeSlot` enum).** Would
   require overlapping-ledger checks in application code (full_day vs day/evening), which
   the unique index cannot express. Contradicts the "no overlapping `full_day` slot" rule.
   Dropped.

## The design

### 1. Schema migration

One new migration, e.g. `2026_12_17_000010_allow_full_day_bookings.php`:

- `booking_slots`: drop the unique index on `booking_id`
  (`$table->dropUnique(['booking_id'])`). Keep `(banquet_id, event_date, time_slot)` unique
  and keep the FK/index on `booking_id`.
- `bookings`:
  - add `full_day` boolean, default `false`, not null, placed after `time_slot`;
  - change `time_slot` to nullable (still enum-constrained to `day`/`evening` for non-null
    values). For full-day bookings `full_day = true` and `time_slot = null`; for single-slot
    bookings `full_day = false` and `time_slot` is `day` or `evening`.
- `down()` reverses both changes (acceptable that nulls are not recoverable on SQLite).
- Verify `migrate:fresh` works on SQLite; if `->change()` misbehaves on SQLite, adjust the
  migration (still a migration, not an edit of the Phase 1 migration).

### 2. Models and enums

- `App\Models\Booking`:
  - add `full_day` to `$fillable`; cast `'full_day' => 'boolean'`;
  - replace `slot(): HasOne` with `slots(): HasMany` (ordered by `time_slot` or id);
  - add `isFullDay(): bool` and `slotLabel(): string` returning `'Full day'` or
    `$this->time_slot->label()` (null-safe).
- `App\Models\BookingSlot`: unchanged (one row per reserved `TimeSlot`).
- New enum `App\Enums\SlotOption` (string-backed, uses `HasOptions`): cases
  `Day = 'day'`, `Evening = 'evening'`, `FullDay = 'full_day'`; `label()` returns
  `Day` / `Evening` / `Full day`; `slots(): array` returns `[TimeSlot::Day]`,
  `[TimeSlot::Evening]`, or `[TimeSlot::Day, TimeSlot::Evening]`. This is a form-level
  choice only; the ledger still stores only `TimeSlot` rows.
- Existing `BookingSlot` casts and `TimeSlot` enum are untouched.

### 3. Pricing calculator

New small class `App\Services\PricingCalculator` (or `App\Support`, builder's call) with a
method returning a quote array for a package + banquet + guest count:
`package_rate`, `hall_charge` (0 when `includes_hall`), `total_amount`. Uses
`BigDecimal` with scale 2, `HALF_UP`, mirroring the demo seeder's maths. It does not persist
anything.

### 4. Availability service

New class `App\Services\AvailabilityService` (name builder's call) that answers, for a
banquet and date:

- which of `day` and `evening` are free: free means no `booking_slots` row for
  `(banquet_id, event_date, time_slot)` and no `blocked_dates` row for the date blocking
  that slot or the whole day (`time_slot = null` blocks both);
- `isOptionAvailable(Banquet, CarbonInterface $date, SlotOption $option): bool` — full day
  is available only when both slots are free;
- `calendar(Banquet, CarbonInterface $start, int $days = 14): array` keyed by `Y-m-d`,
  each entry holding booleans for `day`, `evening`, `full_day`, computed with a bounded
  number of queries for the whole range (query booked slots and blocked dates for the
  range once each, not per day).

Dates before today (app timezone / `today()`) are never available. Date comparisons for
`event_date`/`date` must work with SQLite's stored date format (the app already
standardised `BlockedDate::date` to `Y-m-d`; match values consistently, e.g. `whereDate`
or `Y-m-d` strings).

### 5. Booking creation action

New `App\Actions\Bookings\CreateBooking`:

1. Accepts the approved banquet, the resolved package (must belong to the banquet and be
   active), and validated input (event_date, SlotOption, guest_count, customer fields).
2. Inside `DB::transaction`:
   - re-check availability for the chosen option (throws `SlotUnavailableException` if not
     free);
   - compute the pricing quote via the calculator;
   - generate a booking code `TB-` + 8 uppercase alphanumeric characters, retrying on an
     existing code;
   - insert the booking with status `pending_approval`, `full_day`, nullable `time_slot`,
     package snapshot fields, pricing snapshot, customer fields, `expires_at = null`;
   - insert one `booking_slots` row per `TimeSlot` in `SlotOption::slots()`.
3. Catch `Illuminate\Database\UniqueConstraintViolationException` from the slot inserts and
   convert it to `SlotUnavailableException` so the transaction rolls back (no orphan
   booking) and the guest sees a validation error.
4. Return the booking.

New exception `App\Exceptions\SlotUnavailableException` (message suitable for guests,
e.g. "That date and time is no longer available. Please choose another date or slot.").

Existing `RejectBooking` and `CancelBooking` change `$booking->slot()->delete()` to
`$booking->slots()->delete()` so both full-day rows are released. `ApproveBooking` is
unchanged (slots already hold the reservation).

### 6. Routes and controllers

Public routes in `routes/web.php` (no auth middleware):

- `GET  /banquets/{banquet}/book` → `Site\BookingController@create`, name `bookings.create`
- `POST /banquets/{banquet}/book` → `Site\BookingController@store`, name `bookings.store`,
  throttled (e.g. `throttle:10,1`)
- `GET  /bookings/{booking:booking_code}` → `Site\BookingController@show`, name
  `bookings.show` (explicit `booking_code` binding; admin routes keep id binding)

Controller rules:

- `create`: 404 unless `$banquet->isApproved()`. Reads optional `date` and `slot` query
  params (invalid values ignored, not fatal). Date defaults to tomorrow (or the first
  valid query date); slot preselects when given. Loads active packages and availability
  for the chosen date.
- `store`: 404 unless approved; uses `StoreBookingRequest`; resolves the selected package
  scoped to the banquet; calls `CreateBooking`; catches `SlotUnavailableException` and
  returns back with input and a `slot` field error; on success redirects to
  `bookings.show` with a success flash.
- `show`: loads booking with banquet and package by `booking_code`.

### 7. Validation (`App\Http\Requests\Public\StoreBookingRequest`)

- `package_id`: required, integer, must be an existing active package of this banquet
  (validate with a `Rule::exists` scoped by `banquet_id` and `is_active`, or after-hook
  check against the loaded relation); no soft-deleted packages.
- `event_date`: required, `date_format:Y-m-d`, `after_or_equal:today`, and at most two
  years ahead (`before_or_equal` today + 2 years).
- `slot`: required, `Rule::enum(SlotOption::class)`.
- `guest_count`: required, integer, `min:1`, `max:{banquet.capacity}`.
- `customer_name`: required, string, max 120.
- `customer_phone`: required, string, max 30, digits/space/`+`/`-`/parentheses, at least 7
  digits.
- `customer_email`: nullable, email, max 190.
- Authorization returns true (guest route).

Availability is deliberately checked in the action inside the transaction, not only in the
form request, so the race-safe decision is made once. The form page still shows
availability to guide the guest.

### 8. Views (Blade + Tailwind, mobile-first, Alpine where it helps)

- **Venue detail (`site/banquets/show.blade.php`)**:
  - Add an "Availability" section with a 14-day calendar (date, Day status, Evening status;
    unavailable days visually distinct, not hover-only). Each day links to the booking
    page with `?date=YYYY-MM-DD` preselected.
  - Replace the sidebar's primary emphasis with a "Check availability & book" CTA linking
    to `bookings.create`; keep call/WhatsApp/enquiry as secondary actions.
- **Booking page (`site/bookings/create.blade.php`)**:
  - Venue summary (name, district badge, capacity, hall charge) and progress context.
  - Date input (`min` today, `max` +2 years) with a plain GET "Check availability" button
    that reloads the page with `?date=` so availability reflects the chosen date (works
    without JS).
  - Slot radio group (Day / Evening / Full day) showing availability for the chosen date;
    unavailable options are disabled with a clear text note.
  - Package radio list of active packages (per-plate rate, hall included or + hall charge);
    preselect `?package=` if provided and valid.
  - Guest count input bounded by capacity.
  - Customer fields (name, phone, optional email).
  - Estimated total via Alpine (`x-data`) as progressive enhancement using package rate,
    includes_hall, hall charge, guest count; server is the source of truth.
  - If the venue has no active packages, show a message with contact CTA instead of the form.
- **Confirmation page (`site/bookings/show.blade.php`)**:
  - Booking code, status, venue (with district badge), package name snapshot, event date,
    slot label ("Full day" or Day/Evening), guest count, pricing breakdown, customer name,
    masked phone/email, venue/site contact, and a "What happens next" note (venue will
    review and confirm).
  - `noindex,nofollow` meta (add a small `@stack('meta')` or equivalent yield to
    `layouts/public.blade.php` if needed).
- **Admin booking display updates**: replace `->time_slot->label()` with `->slotLabel()`
  in `admin/bookings/show`, `admin/bookings/index`, `admin/dashboard`, and
  `admin/payments/show`; the admin booking detail lists the active slot rows from
  `$booking->slots` (or shows "No active slot reservation").

### 9. Seeders and test fixtures

- `DemoBookingSeeder`: upsert slots keyed by `booking_id` + `time_slot` and remove stale
  rows for non-holding statuses, so it stays idempotent under the new schema.
- `InteractsWithAdminFixtures::makeBooking`: create one slot row for single-slot bookings
  and two rows when `full_day` is true; existing tests keep working.

### 10. Tests (Arrange–Act–Assert, one behaviour per test)

- `tests/Unit/PricingCalculatorTest`: hall charge waived when `includes_hall`; added when
  not; decimal scaling/precision; zero hall charge.
- `tests/Unit/SlotOptionTest`: labels and slot mappings for day, evening, full day.
- `tests/Feature/AvailabilityTest` (service-level against the DB): free date; booked day
  slot unavailable; blocked whole day makes both unavailable; blocked single slot; full
  day only available when both free; past date unavailable; range query marks each day.
- `tests/Feature/BookingFlowTest`:
  - venue detail shows calendar and book CTA;
  - booking page renders for guests and reflects date availability (unavailable option
    disabled);
  - book page 404 for unapproved venue;
  - guest creates day booking → `pending_approval`, correct pricing/package snapshots,
    one slot row, redirect to confirmation;
  - evening booking reserves only evening;
  - full-day booking has `full_day = true`, `time_slot = null`, two slot rows;
  - includes_hall package total excludes hall charge (integration);
  - confirmation page shows code, venue, date, slot label, total; contact masked;
  - validation failures: past date, date too far ahead, invalid slot, guest count 0 or
    above capacity, inactive package, package from another venue, invalid email, missing
    name, bad phone;
  - double-booking failures: day already booked; evening booked blocks full day; blocked
    whole day; blocked single slot; full day blocked when one slot blocked — each shows a
    `slot` error and persists no booking or slots;
  - same date day + evening back-to-back both succeed;
  - admin can approve a newly created booking (integration with Phase 3).
- Update `SchemaTest`: two slot rows allowed per booking; duplicate
  `(banquet_id, event_date, time_slot)` still rejected; `full_day` cast; nullable
  `time_slot`.
- Update `SeederTest` and existing admin tests for `slots()` where they referenced `slot`.

## Left to the builder

- Exact Blade/Tailwind styling, component decomposition (`x-booking-calendar`, status
  badge reuse, etc.), copy, icon choices, and accessible labelling.
- Class/file naming where this doc says "builder's call"; exact error message wording.
- Whether to set/keep the app timezone and how `today()` is derived (must be consistent
  between availability and validation).
- Exact migration mechanics for SQLite column changes, and index names.
- Any small refactors needed to avoid repeating `Booking::slotLabel()` logic in views.
- Test file split/details beyond the listed behaviours.
