# Phase 4 — Guest Booking Flow Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Let a guest check venue availability and reserve a day, evening, or full-day slot with validated customer details, pricing snapshots, and server-enforced double-booking prevention.

**Architecture:** Extend the existing reservation ledger so a full-day booking writes both `day` and `evening` `booking_slots` rows under the untouched `(banquet_id, event_date, time_slot)` unique index. A new `AvailabilityService` derives free slots from `booking_slots` + `blocked_dates`; a `PricingCalculator` snapshots prices; `CreateBooking` writes the booking and its slot rows in one transaction and maps ledger conflicts to a guest-facing `SlotUnavailableException`. Public Blade pages sit on three guest routes; admin views switch to `Booking::slots()` / `slotLabel()`.

**Tech Stack:** Laravel 12, Blade, Tailwind, Alpine.js, SQLite, PHPUnit, Brick\Math\BigDecimal.

**Spec:** `docs/superpowers/specs/2026-12-17-phase-4-guest-booking-design.md`

## Global Constraints

- Locked stack: Laravel 12, Blade, Tailwind, Alpine.js, SQLite; no Vue/React/Livewire/Inertia.
- Public booking flow is guest-only; `/register` stays 404.
- Time slots are exactly `day` and `evening`; no `full_day` ledger row.
- Pricing: `total = (package.price_per_plate × guest_count) + (package.includes_hall ? 0 : banquet.hall_charge)`, NPR, decimal columns, `BigDecimal` scale 2 HALF_UP.
- Thin controllers, validation in form requests, domain logic in services/actions, transactions for booking + slot writes.
- New bookings start `pending_approval` and hold their slot(s); reject/cancel release all slot rows.
- Workspace is not a git repository — no commit steps; verification is `vendor/bin/pint --test`, `php artisan test`, `php artisan migrate:fresh --seed`, `npm run build`.
- Do not start Phase 5/6 work.

## Review Focus

- Booking a date whose slot is held by a **cancelled/rejected** booking must succeed (ledger row deleted, booking row kept).
- A full-day request when **only one** of day/evening is booked or blocked must fail with a `slot` error and persist nothing.
- Requesting the booking page for a **pending or soft-deleted** venue must 404, same as the venue detail page.
- Submitting a `package_id` that belongs to **another venue** or is inactive/soft-deleted must fail validation.
- `event_date` storage: existing rows hold `YYYY-MM-DD 00:00:00`, so the migration backfills to `Y-m-d` and the models write `Y-m-d`; availability queries and the unique index must agree on the stored text.

## Technical calls (from builder check)

- **`event_date` normalization:** migration backfills `bookings.event_date` and `booking_slots.event_date` to `Y-m-d`; both models get an `eventDate` accessor/mutator (like `BlockedDate::date`) storing `Y-m-d` and returning `Carbon` start-of-day. Cast entry `'event_date' => 'date'` is replaced.
- **SQLite concurrency:** `config/database.php` sqlite connection gets `busy_timeout => 5000` and `transaction_mode => 'IMMEDIATE'`; `CreateBooking` uses `DB::transaction($callback, 3)` and catches both `UniqueConstraintViolationException` and lock-related `QueryException` (`database is locked`) as `SlotUnavailableException`.
- **`AGENTS.md`:** §4.5 and §9 amended to describe the approved schema (no unique `booking_id`; `bookings.full_day` + nullable `time_slot`; full-day = two rows).

## File Structure

Create:
- `database/migrations/2026_12_17_000010_allow_full_day_bookings.php`
- `app/Enums/SlotOption.php`
- `app/Services/PricingCalculator.php`
- `app/Services/AvailabilityService.php`
- `app/Exceptions/SlotUnavailableException.php`
- `app/Actions/Bookings/CreateBooking.php`
- `app/Http/Requests/Public/StoreBookingRequest.php`
- `app/Http/Controllers/Site/BookingController.php`
- `app/Support/ContactMask.php`
- `resources/views/site/bookings/create.blade.php`
- `resources/views/site/bookings/show.blade.php`
- `tests/Feature/BookingFixtures.php`
- `tests/Feature/AvailabilityTest.php`
- `tests/Feature/BookingFlowTest.php`
- `tests/Unit/PricingCalculatorTest.php`
- `tests/Unit/SlotOptionTest.php`
- `tests/Unit/ContactMaskTest.php`

Modify:
- `app/Models/Booking.php`, `app/Models/BookingSlot.php`
- `app/Actions/Bookings/RejectBooking.php`, `app/Actions/Bookings/CancelBooking.php`
- `app/Http/Controllers/Admin/BookingController.php`
- `app/Http/Controllers/Site/BanquetController.php`
- `resources/views/site/banquets/show.blade.php`, `resources/views/layouts/public.blade.php`
- `resources/views/admin/bookings/show.blade.php`, `admin/bookings/index.blade.php`, `admin/dashboard.blade.php`, `admin/payments/show.blade.php`
- `routes/web.php`, `config/database.php`, `AGENTS.md`
- `database/seeders/DemoBookingSeeder.php`
- `tests/Feature/Admin/InteractsWithAdminFixtures.php`, `tests/Feature/SchemaTest.php`, `tests/Feature/SeederTest.php`

---

### Task 1: Schema + models for full-day bookings and date normalization

**Files:** migration above, `app/Models/Booking.php`, `app/Models/BookingSlot.php`, `RejectBooking.php`, `CancelBooking.php`, admin controller + views, `DemoBookingSeeder.php`, fixtures, `SchemaTest.php`, `SeederTest.php`.

**Interfaces:**
- Produces: `Booking::slots(): HasMany`, `Booking::isFullDay(): bool`, `Booking::slotLabel(): string`, `full_day` boolean cast, `event_date` accessor/mutator (Y-m-d storage, Carbon getter) on `Booking` and `BookingSlot`.

- [x] Add migration: drop unique `booking_id` on `booking_slots`; add `bookings.full_day` bool default false after `time_slot`; make `bookings.time_slot` enum nullable; backfill `event_date` on `bookings` and `booking_slots` with `date(event_date)`.
- [x] Update `Booking` fillable/casts (`full_day` => boolean; remove `event_date` from casts; add `eventDate()` Attribute) and replace `slot()` with `slots()` ordered by `time_slot`; add `isFullDay()`, `slotLabel()`.
- [x] Add `eventDate()` Attribute to `BookingSlot`.
- [x] Replace `$booking->slot()->delete()` with `$booking->slots()->delete()` in `RejectBooking` and `CancelBooking`.
- [x] `Admin\BookingController@show` loads `slots`; admin views use `slotLabel()` / iterate `slots`.
- [x] Seeder deletes booking's slots then recreates via `SlotOption::from(time_slot)->slots()`; fixtures create slots for full-day too.
- [x] Update `SchemaTest` (`$confirmed->slots->first()`) and `SeederTest` (`slots` assertions); add tests: full-day holds two rows, duplicate slot still rejected, `event_date` stored as `Y-m-d`.
- [x] Run `php artisan test` — pass.

### Task 2: SlotOption enum + PricingCalculator

**Interfaces:**
- `SlotOption` cases `Day = 'day'`, `Evening = 'evening'`, `FullDay = 'full_day'`; `label(): string`; `slots(): array<TimeSlot>`; `isFullDay(): bool`.
- `PricingCalculator::quote(Banquet $banquet, Package $package, int $guestCount): array{package_rate: string, hall_charge: string, total_amount: string}`.

- [x] Write `tests/Unit/SlotOptionTest.php` (labels, slot mapping, `isFullDay`).
- [x] Implement `App\Enums\SlotOption`.
- [x] Write `tests/Unit/PricingCalculatorTest.php` (hall waived, hall added, decimal precision `1999.50 × 3 + 1000.25 = 6998.75`, zero hall charge).
- [x] Implement `App\Services\PricingCalculator`.
- [x] Run unit tests — pass.

### Task 3: AvailabilityService

**Interfaces:**
- `forDate(Banquet $banquet, CarbonInterface $date): array{day: bool, evening: bool, full_day: bool}`
- `calendar(Banquet $banquet, CarbonInterface $start, int $days = 14): array<string, array{day: bool, evening: bool, full_day: bool}>` keyed `Y-m-d`.
- `isOptionAvailable(Banquet $banquet, CarbonInterface $date, SlotOption $option): bool`.

- [x] Write `tests/Feature/BookingFixtures.php` trait (`makeBookableBanquet`, `makeBookingPackage`, `reserveSlot`).
- [x] Write `tests/Feature/AvailabilityTest.php`: free date; booked day; whole-day block; single-slot block; full-day requires both free; past date unavailable; range calendar has one entry per day with correct flags.
- [x] Implement `App\Services\AvailabilityService` with two bounded queries per call and `whereIn`/`whereBetween` on normalized `Y-m-d` values.
- [x] Run AvailabilityTest — pass.

### Task 4: CreateBooking action + SlotUnavailableException

**Interfaces:**
- `CreateBooking::__construct(AvailabilityService, PricingCalculator)`; `handle(Banquet $banquet, Package $package, array $data): Booking` where `$data` has `event_date`, `slot` (SlotOption value), `guest_count`, `customer_name`, `customer_phone`, `customer_email?`.
- Throws `App\Exceptions\SlotUnavailableException`.

- [x] Write feature tests in `tests/Feature/BookingFlowTest.php` (action-level where useful): creates `pending_approval` booking with snapshots and slot row(s); full-day creates two rows, `full_day = true`, `time_slot = null`; unavailable slot throws and persists nothing; unique-constraint race throws `SlotUnavailableException` and rolls back the booking.
- [x] Implement exception + action with `DB::transaction(..., 3)`, code `TB-` + 8 uppercase chars with collision retry, catch `UniqueConstraintViolationException` and lock `QueryException`.
- [x] `config/database.php`: sqlite `busy_timeout => 5000`, `transaction_mode => 'IMMEDIATE'`.
- [x] Run action tests — pass.

### Task 5: Public booking routes, form request, controller, views

**Interfaces:**
- Routes: `bookings.create` (`GET /banquets/{banquet}/book`), `bookings.store` (`POST`, `throttle:10,1`), `bookings.show` (`GET /bookings/{booking:booking_code}`).
- `StoreBookingRequest` validates `package_id`, `event_date`, `slot`, `guest_count`, `customer_name`, `customer_phone`, `customer_email`.
- `ContactMask::phone(?string): string`, `ContactMask::email(?string): ?string`.

- [x] Write `tests/Unit/ContactMaskTest.php`.
- [x] Implement `App\Support\ContactMask`.
- [x] Write `tests/Feature/BookingFlowTest.php` HTTP tests: venue detail shows calendar + CTA; booking page loads and reflects availability; pending venue 404; day/evening/full-day creation redirects to confirmation; includes_hall pricing snapshot; confirmation shows summary + masked contact + noindex; validation errors (past date, >2y, unknown slot, 0 guests, >capacity, inactive package, foreign package, bad email, bad phone, missing name/phone); double-booking conflicts (existing day, full-day vs booked evening, whole-day block, single-slot block, full-day vs one blocked slot, same-date day+evening both succeed); admin approves created booking; rejecting full-day releases both rows.
- [x] Implement `StoreBookingRequest`, `Site\BookingController`, routes.
- [x] Update `Site\BanquetController@show` to pass 14-day calendar; add availability section + "Check availability & book" CTA to `site/banquets/show.blade.php`.
- [x] Create `site/bookings/create.blade.php` (date-check GET form, slot radios with availability, package radios, guest count, customer fields, Alpine estimate) and `site/bookings/show.blade.php`; add `@stack('meta')` to `layouts/public.blade.php` for the noindex tag.
- [x] Run BookingFlowTest — pass.

### Task 6: Docs, full verification

- [x] Update `AGENTS.md` §4.5 and §9 for the approved full-day schema.
- [x] Update spec doc "Technical calls" if needed.
- [x] Run `vendor/bin/pint`, `php artisan test`, `vendor/bin/pint --test`, `php artisan migrate:fresh --seed`, `npm run build`.
- [x] Live HTTP smoke check with `php artisan serve` (public pages, book page 404/200 rules, confirmation noindex).
- [x] Verification: all tests pass, build passes, fresh seed succeeds.
