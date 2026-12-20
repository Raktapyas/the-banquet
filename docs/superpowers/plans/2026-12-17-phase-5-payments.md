# Phase 5 — Online Payments (eSewa ePay v2 + Khalti KPG-2) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Guests book a slot as a 30-minute `pending_payment` hold, pay the full booking total online via eSewa ePay v2 or Khalti KPG-2 (sandbox), and are auto-confirmed only after server-side verification. Unpaid holds expire and release slots; lost/inconclusive payments and late payments are reconciled and flagged for manual follow-up; failed consistency checks are marked NeedsReview and never confirmed or downgraded.

**Architecture:** A small `App\Payments` layer: one `PaymentGateway` contract, two adapters (`EsewaGateway`, `KhaltiGateway`), a `PaymentGatewayManager`, pure helpers (`Amount`, `EsewaSignature`), and value objects (`PaymentStart`, `PaymentVerification`, `PaymentResult`, `GuestNotice`). Focused actions own persistence: `PersistPaymentOutcome` (shared transactional write used by `VerifyPayment` and `ReconcilePayment`), `StartPayment`, `ReconcileBookingPayments`, `ReconcileExpiredBookingPayments`, and `ExpireUnpaidBookings`. One thin `Site\PaymentController` handles start, both return URLs, and Check payment status. Two scheduled console commands run expiry (every minute) and reconciliation (every 10 minutes). No schema migration.

**Tech Stack:** Laravel 12.77, PHP 8.4, Blade, Tailwind 3, Alpine.js, SQLite, `Brick\Math\BigDecimal` (0.14.8), Laravel HTTP client (`Http` facade). No new composer packages.

**Spec:** `docs/superpowers/specs/2026-12-17-phase-5-payments-design.md`

## Global Constraints

- Locked stack: Laravel 12, Blade only, Tailwind, Alpine.js, SQLite, Breeze Blade auth. **No Vue, React, Livewire, Inertia.** No new composer packages.
- Guest-only public flow; no customer accounts. Public registration stays disabled.
- Pricing comes only from the stored booking snapshot (`bookings.total_amount`, NPR). Never trust query/callback amounts or statuses. Money comparisons use `Brick\Math\BigDecimal`, never floats. Khalti amounts are integer paisa (`NPR × 100`).
- Slots remain exactly `day`/`evening` in `booking_slots` (full day = two rows). **No migration** is added; use existing `bookings.expires_at` and `payments` columns as-is.
- Statuses use existing enums: `BookingStatus`, `PaymentStatus`, `PaymentProvider`. New outcome enum values: `succeeded`, `pending`, `failed`, `refunded`, `needs_review`, `invalid`.
- Only `success` payments confirm bookings. Callbacks are never trusted; verify with the provider server-side. Never downgrade or overwrite a payment already `success`.
- Gateway HTTP never runs inside a DB transaction. Persistence writes are transactional with `lockForUpdate()` and guarded by current status.
- Secrets live in local `.env` only; `.env.example` leaves them blank; `phpunit.xml` uses dummy test values. No secret is rendered into HTML or stored in payloads.
- Workspace is **not a git repository** — no commit/push steps. Verification: `vendor/bin/pint --test`, `php artisan test`, `php artisan migrate:fresh --seed`, `npm run build`.
- Stop after Phase 5; do not start Phase 6 (PWA/QR/contact polish). Emails/SMS and refund flows are out of scope.

## Review Focus

- **Past-due holds:** `AvailabilityService` and `CreateBooking` treat `pending_payment` holds with `expires_at <= now()` as free immediately; `CreateBooking` runs scoped expiry/reconcile **before** its transaction so a verified payment confirms first and the new booking gets `SlotUnavailableException` with no double-booking; the unique index stays the backstop.
- **Lost returns:** expiry reconciles outstanding attempts before expiring; `payments:reconcile` re-checks outstanding attempts on `expired` bookings updated in the last `payments.reconcile_hours`; guest can POST Check payment status; GET confirmation page never makes provider calls.
- **NeedsReview:** provider reports completed but amount/uuid/product/pidx consistency fails → payment `pending` + `outcome = needs_review` + `reason` in `response_payload` + exactly one internal booking note (`[payment:{id}:review]`); never confirmed, never marked `failed`, never auto-refunded; page suppresses pay/check buttons.
- **Invalid callbacks:** malformed base64/JSON or bad eSewa signature → no payment/booking change, no status API call, log warning, error flash. eSewa `failure_url` return (no `data`) delegates to status API reconcile; never confirm from a bare redirect.
- **Late / duplicate payments:** verified success on a non-`pending_payment` booking → payment `success`, booking status untouched, exactly one note (`[payment:{id}:verified]`), guest success + venue-follow-up message. Replays never change `paid_at`, re-confirm, or duplicate notes.
- **Money and idempotency:** eSewa decimal rupees with optional commas; Khalti integer paisa; `Int`-safe conversion; one fresh UUID per attempt; duplicate returns never double-confirm.

## Technical calls (builder decisions)

- **Namespaces:** gateways/DTOs/helpers in `App\Payments`; contract in `App\Payments\Contracts`; actions in `App\Actions\Payments`; expiry in `App\Actions\Bookings\ExpireUnpaidBookings`; outcome enum in `App\Enums\PaymentOutcome` (enums live in `App\Enums`); controller `App\Http\Controllers\Site\PaymentController`.
- **HTTP:** Laravel `Http` client, `->timeout(10)`, `->acceptJson()`, no retries (never duplicate initiate); catch `Throwable` around calls and map to `Pending`/`failed` results; never throw 500 from a gateway call. Khalti auth header `Authorization: key <secret>`; JSON body.
- **Reasons:** snake_case strings in `response_payload`/`PaymentVerification->reason`: `invalid_signature`, `malformed_payload`, `amount_mismatch`, `transaction_uuid_mismatch`, `product_code_mismatch`, `pidx_mismatch`, `order_id_mismatch`, `callback_not_complete`, `provider_pending`, `provider_refunded`, `provider_failed`, `provider_canceled`, `provider_not_found`, `provider_unreachable`, `lookup_error`, `status_check_error`, `unknown_status`, `gateway_unconfigured`, `initiate_failed`, `initiate_unreachable`, `verified`.
- **Note markers:** `[payment:{id}:review]` and `[payment:{id}:verified]`; appended via `Booking::appendNoteOnce($marker, $text)`; text follows the marker on the same paragraph and is separated from existing notes by a blank line.
- **Khalti order:** callback `purchase_order_id` mismatch only matters when lookup says `Completed` → `NeedsReview`; callback `status` is always ignored.
- **Scheduled reconcile scope:** only `expired` bookings updated within the lookback window (do not include `cancelled`/`rejected`).
- **Guest flash:** `session('status')` = success (emerald, existing); `session('error')` = warning/error (amber alert box, `role="alert"`). Exact guest copy is the builder's call per spec "Left to the builder" — keep it safe (no raw provider payloads) and cover all flash states in §7 of the spec.

## File Structure

Create:
- `config/booking.php` — hold window.
- `config/payments.php` — reconcile lookback.
- `app/Enums/PaymentOutcome.php`
- `app/Payments/Amount.php` — decimal compare + paisa conversion.
- `app/Payments/EsewaSignature.php` — request/callback HMAC.
- `app/Payments/Contracts/PaymentGateway.php`
- `app/Payments/GuestNotice.php`
- `app/Payments/PaymentStart.php`
- `app/Payments/PaymentStartResult.php`
- `app/Payments/PaymentVerification.php`
- `app/Payments/PaymentResult.php`
- `app/Payments/EsewaGateway.php`
- `app/Payments/KhaltiGateway.php`
- `app/Payments/PaymentGatewayManager.php`
- `app/Actions/Payments/PersistPaymentOutcome.php`
- `app/Actions/Payments/VerifyPayment.php`
- `app/Actions/Payments/ReconcilePayment.php`
- `app/Actions/Payments/StartPayment.php`
- `app/Actions/Payments/ReconcileBookingPayments.php`
- `app/Actions/Payments/ReconcileExpiredBookingPayments.php`
- `app/Actions/Bookings/ExpireUnpaidBookings.php`
- `app/Http/Controllers/Site/PaymentController.php`
- `resources/views/site/payments/redirect.blade.php`
- `tests/Unit/AmountTest.php`
- `tests/Unit/EsewaSignatureTest.php`
- `tests/Feature/Payments/InteractsWithPaymentFixtures.php`
- `tests/Feature/Payments/EsewaGatewayTest.php`
- `tests/Feature/Payments/KhaltiGatewayTest.php`
- `tests/Feature/Payments/EsewaReturnTest.php`
- `tests/Feature/Payments/KhaltiReturnTest.php`
- `tests/Feature/Payments/StartPaymentTest.php`
- `tests/Feature/Payments/ExpireUnpaidBookingsTest.php`
- `tests/Feature/Payments/CheckPaymentStatusTest.php`
- `tests/Feature/Payments/ReconcileExpiredPaymentsTest.php`
- `tests/Feature/Payments/PaymentDisplayTest.php`

Modify:
- `config/services.php`, `.env.example`, `phpunit.xml`
- `routes/web.php`, `routes/console.php`
- `app/Enums/BookingStatus.php` (`isPayable()`)
- `app/Models/Booking.php`, `app/Models/Payment.php` (small helpers)
- `app/Services/AvailabilityService.php` (exclude past-due holds)
- `app/Actions/Bookings/CreateBooking.php` (`pending_payment`, `expires_at`, pre-run expiry)
- `app/Http/Controllers/Site/BookingController.php` (store flash; `show` eager-loads payments + gateway states)
- `resources/views/site/bookings/show.blade.php` (payment panel / states / error flash)
- `database/seeders/DemoBookingSeeder.php` (fix `TB-DEMO-002` `purchase_order_id` to equal its `transaction_uuid`)
- `tests/Feature/BookingFlowTest.php`, `tests/Feature/AvailabilityTest.php`, `tests/Unit/BookingStatusTest.php`

Not modified: admin controllers/views, migrations, `PaymentStatus`, `PaymentProvider`.

---

### Task 1: Config, env, routes, and controller skeleton

**Files:** `config/services.php`, `config/booking.php`, `config/payments.php`, `.env.example`, `phpunit.xml`, `routes/web.php`, `app/Http/Controllers/Site/PaymentController.php` (skeleton).

**Interfaces:**
- Config: `services.esewa` (`base_url`, `product_code`, `secret_key`), `services.khalti` (`base_url`, `secret_key`), `booking.hold_minutes`, `payments.reconcile_hours`.
- Routes (public, no auth): `POST /bookings/{booking:booking_code}/pay/{provider}` → `bookings.pay` (`throttle:15,1`); `GET /payments/esewa/return` → `payments.esewa.return`; `GET /payments/khalti/return` → `payments.khalti.return`; `POST /bookings/{booking:booking_code}/check-payment` → `bookings.check-payment` (`throttle:10,1`).

- [ ] Add to `config/services.php`:
  ```php
  'esewa' => [
      'base_url' => env('ESEWA_BASE_URL', 'https://rc-epay.esewa.com.np'),
      'product_code' => env('ESEWA_PRODUCT_CODE'),
      'secret_key' => env('ESEWA_SECRET_KEY'),
  ],
  'khalti' => [
      'base_url' => env('KHALTI_BASE_URL', 'https://dev.khalti.com/api/v2'),
      'secret_key' => env('KHALTI_SECRET_KEY'),
  ],
  ```
- [ ] Create `config/booking.php`: `return ['hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 30)];`
- [ ] Create `config/payments.php`: `return ['reconcile_hours' => (int) env('PAYMENT_RECONCILE_HOURS', 24)];`
- [ ] Append to `.env.example` (blank secrets, comment that sandbox values belong in local `.env` only): `BOOKING_HOLD_MINUTES=30`, `PAYMENT_RECONCILE_HOURS=24`, `ESEWA_BASE_URL=https://rc-epay.esewa.com.np`, `ESEWA_PRODUCT_CODE=`, `ESEWA_SECRET_KEY=`, `KHALTI_BASE_URL=https://dev.khalti.com/api/v2`, `KHALTI_SECRET_KEY=`.
- [ ] Add to `phpunit.xml` `<php>`: `BOOKING_HOLD_MINUTES=30`, `PAYMENT_RECONCILE_HOURS=24`, `ESEWA_BASE_URL=https://rc-epay.esewa.com.np`, `ESEWA_PRODUCT_CODE=EPAYTEST`, `ESEWA_SECRET_KEY=test-esewa-secret`, `KHALTI_BASE_URL=https://dev.khalti.com/api/v2`, `KHALTI_SECRET_KEY=test-khalti-secret`.
- [ ] Register the four routes in `routes/web.php` next to the Phase 4 public booking routes, importing `App\Http\Controllers\Site\PaymentController` (aliased if needed). Use `[PaymentController::class, 'start'|'esewaReturn'|'khaltiReturn'|'checkPayment']`.
- [ ] Create `Site\PaymentController` with the four public methods (`start(Request $request, Booking $booking, PaymentProvider $provider)`, `esewaReturn(Request $request)`, `khaltiReturn(Request $request)`, `checkPayment(Booking $booking)`) each returning `RedirectResponse` and temporarily `abort(404)`; real bodies land in Tasks 6–9. The skeleton keeps every task green and lets gateways/tests use `route('payments.*.return')`.
- [ ] Run `php artisan test` — existing suite stays green.

### Task 2: Pure helpers — `PaymentOutcome`, `Amount`, `EsewaSignature`

**Files:** `app/Enums/PaymentOutcome.php`, `app/Payments/Amount.php`, `app/Payments/EsewaSignature.php`, `tests/Unit/AmountTest.php`, `tests/Unit/EsewaSignatureTest.php`.

**Interfaces:**
- `enum PaymentOutcome: string`: `Succeeded='succeeded'`, `Pending='pending'`, `Failed='failed'`, `Refunded='refunded'`, `NeedsReview='needs_review'`, `Invalid='invalid'`.
- `Amount::equals(string $expected, mixed $actual): bool` — numeric comparison of decimal strings after stripping commas/spaces; `false` on non-numeric; `Amount::normalize(mixed $value): string` — strips `,` and spaces, validates numeric via `BigDecimal::of`, returns decimal string, throws `InvalidArgumentException` otherwise; `Amount::toPaisa(string $rupees): int` — `BigDecimal::of($rupees)->multipliedBy(100)->toScale(0, RoundingMode::Unnecessary)->toInt()` (throws on fractional paisa).
- `EsewaSignature::sign(array $signedFields, string $secret): string` — `base64_encode(hash_hmac('sha256', implode(',', ["{k}={v}", ...]), $secret, true))` preserving insertion order; `EsewaSignature::verify(array $payload, array $signedFieldNames, string $secret): bool` — reads `$payload['signature']` (string), requires every listed field to exist as scalar, rebuilds message in listed order (including `signed_field_names` itself when listed), compares with `hash_equals`.

- [ ] Write `tests/Unit/AmountTest.php` (Arrange–Act–Assert): comma-formatted eSewa amounts equal stored decimal (`"290,000.0"` vs `"290000.00"`), integer vs decimal scale equal, mismatch false, non-numeric false; `toPaisa('290000.00') === 29000000`, `toPaisa('1999.50') === 199950`, `toPaisa('0.01') === 1`, fractional paisa throws; `normalize` strips commas/spaces and rejects `'abc'`/`''`.
- [ ] Write `tests/Unit/EsewaSignatureTest.php`: `sign` matches an independently computed `base64_encode(hash_hmac('sha256', 'total_amount=290000.00,transaction_uuid=uuid-1,product_code=EPAYTEST', 'secret', true))`; `verify` passes for payload whose `signed_field_names` includes `transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names`; fails when any signed field is tampered; fails on missing signed field, empty/missing signature, non-scalar field.
- [ ] Implement the enum and both helpers to make tests pass.
- [ ] Run `php artisan test tests/Unit/AmountTest.php tests/Unit/EsewaSignatureTest.php`.

### Task 3: Value objects + model/enum helpers + payment test fixtures

**Files:** `app/Payments/GuestNotice.php`, `PaymentStart.php`, `PaymentStartResult.php`, `PaymentVerification.php`, `PaymentResult.php`, `app/Enums/BookingStatus.php`, `app/Models/Payment.php`, `app/Models/Booking.php`, `tests/Feature/Payments/InteractsWithPaymentFixtures.php`, `tests/Feature/Payments/PaymentHelpersTest.php`, `tests/Unit/BookingStatusTest.php`.

**Interfaces:**
- `GuestNotice`: readonly `string $key` (`'status'`|`'error'`), `string $message`; `GuestNotice::success(string $message)`, `GuestNotice::error(string $message)`.
- `PaymentStart`: readonly properties `?string $redirectUrl`, `?string $formAction`, `array $formFields`, `?string $pidx`, `array $requestPayload`, `array $responsePayload`, `?string $failureReason`; factories `form(string $action, array $fields)` (sets `requestPayload = $fields`), `redirect(string $url, string $pidx, array $responsePayload, array $requestPayload)`, `failed(string $reason, array $responsePayload = [], array $requestPayload = [])`; predicates `isFailed()`, `isRedirect()`, `isForm()`.
- `PaymentStartResult`: readonly `?Payment $payment`, `?PaymentStart $start`, `?string $message`; factories `ready(Payment $payment, PaymentStart $start)`, `failed(?Payment $payment, string $message)`, `refused(string $message)`; `isReady(): bool` (`$start !== null`).
- `PaymentVerification`: readonly `PaymentOutcome $outcome`, `array $responsePayload = []`, `?string $providerTransactionId = null`, `?string $reason = null`.
- `PaymentResult`: readonly `Payment $payment`, `PaymentOutcome $outcome`, `GuestNotice $notice`, `bool $confirmedBooking = false`, `bool $alreadyHandled = false`, `?string $reason = null`.
- `BookingStatus::isPayable(): bool` → `$this === self::PendingPayment`.
- `Payment::isFlaggedForReview(): bool` → `($this->response_payload['outcome'] ?? null) === PaymentOutcome::NeedsReview->value`; `Payment::isOutstanding(): bool` → status in `[Initiated, Pending]` and not flagged.
- `Booking::isPayable(): bool` (`status->isPayable()`); `holdIsActive(): bool` (`pending_payment` and (`expires_at === null` or future)); `holdHasLapsed(): bool` (`pending_payment` and `expires_at` past); `hasNeedsReviewPayment(): bool`; `hasOutstandingPayment(): bool` (uses loaded `payments`, else lazy-loads); `appendNoteOnce(string $marker, string $text): bool` — if `notes` already contains `$marker` return false; else append `$marker.' '.$text` separated by a blank line, save, return true.

- [ ] Write `tests/Feature/Payments/InteractsWithPaymentFixtures.php` trait (`Tests\Feature\Payments`): uses `BookingFixtures` + `InteractsWithAdminFixtures`; adds
  - `makePendingBooking(array $bookingOverrides = [], ?Banquet $banquet = null): Booking` — banquet + package via fixtures or provided venue, booking with `status => PendingPayment`, `expires_at => now()->addMinutes(30)`, total `290000.00`, plus slot row.
  - `makeAttempt(Booking $booking, PaymentProvider $provider, array $overrides = []): Payment` — `makePayment` with provider, `amount => $booking->total_amount`, `status => Initiated`, `provider_pidx` (Khalti: `'PIDX-'.Str::upper(Str::random(8))`), `transaction_uuid`, `paid_at => null`.
  - `esewaCallbackData(Payment $payment, array $overrides = []): string` — builds JSON payload `{transaction_code: '0AWYOZ', status: 'COMPLETE', total_amount: (string) $payment->amount, transaction_uuid: $payment->transaction_uuid, product_code: config('services.esewa.product_code'), signed_field_names: 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names'}` then adds `signature = EsewaSignature::sign($signedFields, config('services.esewa.secret_key'))` over the listed fields; returns `base64_encode(json_encode($payload))`. Takes overrides before signing so tampered payloads can be built.
  - `fakeEsewaStatus(Payment $payment, array $overrides = [], int $httpStatus = 200)` — `Http::fake` for `'*/api/epay/transaction/status*'` returning `array_merge(['product_code' => expected product code, 'transaction_uuid' => (string) $payment->transaction_uuid, 'total_amount' => (string) $payment->amount, 'status' => 'COMPLETE', 'ref_id' => 'REF-1'], $overrides)` at `$httpStatus`.
  - `fakeKhaltiLookup(Payment $payment, array $overrides = [], int $httpStatus = 200)` and `fakeKhaltiInitiate(array $payload = [], int $httpStatus = 200)` — `Http::fake` for `'*/epayment/lookup/*'` (defaults `pidx => $payment->provider_pidx`, `total_amount => Amount::toPaisa((string) $payment->amount)`, `status => 'Completed'`, `transaction_id => 'KHALTI-TXN-1'`, merged with `$overrides`) / `'*/epayment/initiate/*'` (defaults `pidx => 'PIDX-TEST-1'`, `payment_url => 'https://test.khalti.example/pay/PIDX-TEST-1'`, `expires_at => now()->addMinutes(30)->toIso8601String()`, `expires_in => 1800`, merged with `$payload`).
- [ ] Write `tests/Feature/Payments/PaymentHelpersTest.php`: `isFlaggedForReview` true only with `response_payload['outcome'] === 'needs_review'` (also null payload safe); `isOutstanding` for initiated/pending non-flagged only; `Booking::holdIsActive/holdHasLapsed` with `Carbon::setTestNow`; `appendNoteOnce` appends once and dedupes on second call; `hasNeedsReviewPayment`/`hasOutstandingPayment`; `BookingStatus::PendingPayment->isPayable()` and others false (extend `tests/Unit/BookingStatusTest.php`).
- [ ] Implement value objects and model/enum helpers; run the tests.
- [ ] Run `php artisan test tests/Feature/Payments/PaymentHelpersTest.php tests/Unit/BookingStatusTest.php`.

### Task 4: `PaymentGateway` contract + `EsewaGateway`

**Files:** `app/Payments/Contracts/PaymentGateway.php`, `app/Payments/EsewaGateway.php`, `tests/Feature/Payments/EsewaGatewayTest.php`.

**Interfaces (Produces):**
```php
interface PaymentGateway
{
    public function provider(): PaymentProvider;
    public function isConfigured(): bool;
    public function start(Payment $payment): PaymentStart;
    /** @param array<string, mixed> $callback */
    public function verify(Payment $payment, array $callback): PaymentVerification;
    public function reconcile(Payment $payment): PaymentVerification;
}
```
`EsewaGateway` reads config at call time (no cached base URL/secret): `baseUrl()` = `rtrim(config('services.esewa.base_url') ?: 'https://rc-epay.esewa.com.np', '/')`, `productCode()`, `secretKey()`. `isConfigured()` = product code and secret non-empty. `provider()` = `PaymentProvider::Esewa`.

**Behaviour:**
- `start`: `total = (string) $payment->amount` (scale 2 NPR string), `productCode = $this->productCode()`, `signedFieldNames = 'total_amount,transaction_uuid,product_code'`; fields `amount=total`, `tax_amount='0'`, `product_service_charge='0'`, `product_delivery_charge='0'`, `total_amount=total`, `transaction_uuid=(string)$payment->transaction_uuid`, `product_code=productCode`, `success_url` and `failure_url` = `route('payments.esewa.return', ['transaction_uuid' => $payment->transaction_uuid])`, `signed_field_names=signedFieldNames`, `signature=EsewaSignature::sign(['total_amount'=>$total,'transaction_uuid'=>$uuid,'product_code'=>$productCode], $secret)`. Returns `PaymentStart::form($this->baseUrl().'/api/epay/main/v2/form', $fields)`. If unconfigured or amount non-numeric, return `PaymentStart::failed('gateway_unconfigured' | 'invalid_amount')`.
- `verify($payment, $callback)`:
  - If `data` key is **absent** from `$callback` (eSewa `failure_url` path) → `return $this->reconcile($payment);`.
  - Decode: require string `data`; normalize spaces to `+` and base64url `-_` to `+/`; `base64_decode(..., true)` + `json_decode(..., true)`; must be array → else log warning (`payment_id`, `provider`, raw query keys/context, reason) and return `Invalid` `malformed_payload` (no HTTP).
  - Signature: require string `signed_field_names`, non-empty; `names = array_filter(array_map('trim', explode(',', ...)))`; `signature = $payload['signature'] ?? ($callback['signature'] ?? null)` must be string; verify via `EsewaSignature::verify(['signature' => $signature] + $payload, $names, $secret)` → on failure log warning and return `Invalid` `invalid_signature` (no HTTP).
  - If `($payload['status'] ?? null) !== 'COMPLETE'` → `Failed` `callback_not_complete`, `responsePayload = $payload`.
  - Callback consistency (all must match stored payment/config): `transaction_uuid === (string)$payment->transaction_uuid`, `product_code === $this->expectedProductCode($payment)` (`$payment->request_payload['product_code'] ?? $this->productCode()`), `Amount::equals((string)$payment->amount, $payload['total_amount'] ?? null)`; any failure → `NeedsReview` with reason `transaction_uuid_mismatch` / `product_code_mismatch` / `amount_mismatch`, `responsePayload = $payload` (no status API call).
  - Then call `statusCheck($payment)` (below) and map it, merging callback payload with `['status_check' => $dataOrError]` into `responsePayload`.
- `reconcile($payment)`: if not configured → `Pending` `gateway_unconfigured` (no HTTP); else `statusCheck($payment)` mapped as below (no callback checks).
- `statusCheck(Payment $payment)` GET `{base}/api/epay/transaction/status/` with query `product_code` (expected product code), `total_amount` = `(string) $payment->amount`, `transaction_uuid` = `(string) $payment->transaction_uuid`; `acceptJson()->timeout(10)`; never throws:
  - connection error / non-2xx / non-JSON / error object with `error_message` / missing or unknown `status` → `Pending` (`status_check_error` / `provider_unreachable` / `unknown_status`), payload includes a safe `status_check` error/body marker.
  - `COMPLETE`: require returned `product_code === expected`, `transaction_uuid === (string)$payment->transaction_uuid`, `Amount::equals((string)$payment->amount, $data['total_amount'] ?? null)`; all match → `Succeeded` with `providerTransactionId = (string) ($data['ref_id'] ?? $payment->provider_transaction_id ?? '') ?: null` and payload `status_check => $data`; any mismatch → `NeedsReview` with the matching reason (`amount_mismatch`, `transaction_uuid_mismatch`, `product_code_mismatch`).
  - `PENDING`, `AMBIGUOUS` → `Pending` `provider_pending`; `FULL_REFUND`, `PARTIAL_REFUND` → `Refunded` `provider_refunded`; `NOT_FOUND`, `CANCELED` → `Failed` `provider_not_found` / `provider_canceled`.
  - `responsePayload` always carries the raw decoded callback (when verifying) and `status_check` data; on `NeedsReview` persistence adds the outcome marker.

- [ ] Write `tests/Feature/Payments/EsewaGatewayTest.php` (use `InteractsWithPaymentFixtures`, `Http::preventStrayRequests()` in `setUp`):
  - start: form action URL, all required fields, `amount === total_amount === '290000.00'` for a `290000.00` payment, zero charges, uuid, product code, success/failure URLs both route to `payments.esewa.return` with the UUID, signature matches `EsewaSignature::sign` over the 3 signed fields; `requestPayload`/`formFields` contain no secret key.
  - verify valid signed COMPLETE + status API COMPLETE matching → `Succeeded`, provider id from `ref_id`, payload includes callback + `status_check`; status API called at the configured base URL with stored params.
  - verify tampered signature / malformed base64 / malformed JSON / missing `signed_field_names` → `Invalid`, `Http::assertNothingSent()`, payment untouched (caller test).
  - verify signed COMPLETE with amount mismatch (e.g. `"1,000.0"`), uuid mismatch, product mismatch → `NeedsReview`, `Http::assertNothingSent()`.
  - verify status API COMPLETE with mismatching `total_amount`/`transaction_uuid`/`product_code` → `NeedsReview` with reason.
  - verify non-COMPLETE signed payload → `Failed`, no HTTP.
  - status mappings: `PENDING`/`AMBIGUOUS` → `Pending`; `NOT_FOUND`/`CANCELED` → `Failed`; `FULL_REFUND`/`PARTIAL_REFUND` → `Refunded`; HTTP 500, error JSON `{code:0,error_message:...}`, `ConnectionException` (`Http::failedConnection()`), unknown status → `Pending`.
  - failure_url path: `verify` with no `data` key calls status API (COMPLETE matching → `Succeeded`; `NOT_FOUND` → `Failed`).
  - reconcile: COMPLETE matching → `Succeeded`, COMPLETE mismatch → `NeedsReview`, `PENDING` → `Pending`, `NOT_FOUND` → `Failed`, `FULL_REFUND` → `Refunded`, unreachable → `Pending`; unconfigured (`Config::set('services.esewa.secret_key', '')`) → `Pending` `gateway_unconfigured` and no HTTP; `isConfigured()` false when product/secret blank.
- [ ] Implement contract + `EsewaGateway`; run `php artisan test tests/Feature/Payments/EsewaGatewayTest.php`.

### Task 5: `KhaltiGateway` + `PaymentGatewayManager`

**Files:** `app/Payments/KhaltiGateway.php`, `app/Payments/PaymentGatewayManager.php`, `tests/Feature/Payments/KhaltiGatewayTest.php`.

**Interfaces:**
- `KhaltiGateway` implements `PaymentGateway`; `provider()` = `PaymentProvider::Khalti`; `isConfigured()` = `secretKey() !== ''`; `baseUrl()` = `rtrim(config('services.khalti.base_url') ?: 'https://dev.khalti.com/api/v2', '/')`.
- `PaymentGatewayManager::for(PaymentProvider $provider): PaymentGateway` — `match` returning `app(EsewaGateway::class)` / `app(KhaltiGateway::class)` (fresh each call; config read at call time).

**Behaviour:**
- `start(Payment $payment)`: payload = `return_url => route('payments.khalti.return')`, `website_url => (string) config('app.url')`, `amount => Amount::toPaisa((string) $payment->amount)` (integer paisa), `purchase_order_id => (string) $payment->transaction_uuid`, `purchase_order_name => 'Booking '.($payment->booking?->booking_code ?? $payment->transaction_uuid)`, plus `customer_info` = non-empty subset `{name, email, phone}` from the booking when present. POST `{base}/epayment/initiate/` with headers `Authorization: key {secret}`, `Accept: application/json`, `->asJson()->timeout(10)`. Never throws:
  - Connection error → `PaymentStart::failed('initiate_unreachable', ['error' => 'unreachable'], $payload)`.
  - Non-2xx / non-JSON / missing `pidx` or `payment_url` → `PaymentStart::failed('initiate_failed', $responseBodyOrMarker, $payload)`.
  - Success → `PaymentStart::redirect((string) $data['payment_url'], (string) $data['pidx'], $data, $payload)`.
  - Unconfigured → `PaymentStart::failed('gateway_unconfigured', [], $payload)`.
- `verify($payment, $callback)`: require `pidx` string matching stored `(string) $payment->provider_pidx` (`hash_equals`; non-empty) → else log warning + `Invalid` `pidx_mismatch` (no HTTP). Then `performLookup($payment)`; when lookup is `Completed`, if callback `purchase_order_id` is present and `!== (string) $payment->transaction_uuid` → `NeedsReview` `order_id_mismatch` (with lookup payload). Callback `status` is ignored. `responsePayload` = `['lookup' => $data]` plus a sanitized callback subset (`pidx,status,transaction_id,tidx,amount,total_amount,purchase_order_id,purchase_order_name,mobile`) on verify.
- `reconcile($payment)`: if no stored `provider_pidx` → `Pending` `missing_pidx` (no HTTP); else same lookup mapping with no callback checks. Unconfigured → `Pending` `gateway_unconfigured` (no HTTP).
- Lookup mapping (`POST {base}/epayment/lookup/` JSON `{pidx}` with `Authorization: key ...`, timeout 10, never throws):
  - Connection error / non-2xx / non-JSON / missing `status` → `Pending` (`provider_unreachable` / `lookup_error`), payload `lookup` error marker.
  - `Completed`: `total_amount` (paisa integer) must equal `Amount::toPaisa((string)$payment->amount)` exactly (`(int) $data['total_amount']`); returned `pidx` if present must equal stored pidx; mismatch → `NeedsReview` `amount_mismatch`/`pidx_mismatch`; match → `Succeeded` with `providerTransactionId = (string) ($data['transaction_id'] ?? '') ?: null`.
  - `Pending`, `Initiated` → `Pending` `provider_pending`; `Refunded`, `Partially Refunded` → `Refunded` `provider_refunded`; `Expired`, `User canceled` → `Failed` `provider_failed` / `provider_canceled`; unknown → `Pending` `unknown_status`.

- [ ] Write `tests/Feature/Payments/KhaltiGatewayTest.php` (`InteractsWithPaymentFixtures`, `Http::preventStrayRequests()`):
  - start sends `amount` in paisa (e.g. `290000.00` → `29000000`), `purchase_order_id` = payment UUID, `return_url` = `route('payments.khalti.return')`, `website_url`, `purchase_order_name` with booking code, `customer_info` from booking, `Authorization: key test-khalti-secret`; returns redirect start with pidx and response payload; request payload contains no secret.
  - start non-2xx / invalid JSON / `ConnectionException` → failed start with response payload and request payload; unconfigured → failed.
  - verify lookup `Completed` + matching paisa + `transaction_id` → `Succeeded` (callback `status=Pending` still succeeds — lookup authoritative); lookup `Pending`/`Initiated` → `Pending`; `Refunded`/`Partially Refunded` → `Refunded`; `Expired`/`User canceled` → `Failed`; lookup HTTP 500 / invalid JSON / connection error / unknown status → `Pending`.
  - verify callback `pidx` mismatch against stored pidx → `Invalid`, `Http::assertNothingSent()`.
  - verify lookup `Completed` + amount mismatch → `NeedsReview` `amount_mismatch`; lookup `Completed` + callback `purchase_order_id` mismatch → `NeedsReview` `order_id_mismatch`.
  - reconcile: no `provider_pidx` → `Pending` no HTTP; `Completed` matching → `Succeeded`; mismatch → `NeedsReview`; statuses map; unconfigured → `Pending` no HTTP.
  - manager: `for(Esewa)` / `for(Khalti)` resolve the adapters.
- [ ] Implement `KhaltiGateway` + `PaymentGatewayManager`; run `php artisan test tests/Feature/Payments/KhaltiGatewayTest.php`.

### Task 6: Outcome persistence, `VerifyPayment`, `ReconcilePayment`, return callbacks

**Files:** `app/Actions/Payments/PersistPaymentOutcome.php`, `VerifyPayment.php`, `ReconcilePayment.php`; `app/Http/Controllers/Site/PaymentController.php` (`esewaReturn`, `khaltiReturn`); `tests/Feature/Payments/EsewaReturnTest.php`, `KhaltiReturnTest.php`.

**Interfaces:**
- `PersistPaymentOutcome::handle(Payment $payment, PaymentVerification $verification): PaymentResult`
- `PersistPaymentOutcome::idempotent(Payment $payment): PaymentResult` — no DB writes; builds the no-op result for a payment already `success` / flagged NeedsReview / `failed` / `refunded` (from fresh payment + booking).
- `VerifyPayment::handle(Payment $payment, array $callback): PaymentResult`
- `ReconcilePayment::handle(Payment $payment): PaymentResult`

**`PersistPaymentOutcome` behaviour (single `DB::transaction`):**
1. Re-fetch/`lockForUpdate()` the payment and its booking. If the fresh payment is already `success`, never write: return the idempotent success result (same as `idempotent()`).
2. Apply `$verification`:
   - `Invalid` → no DB change; log warning (`payment_id`, `provider`, `reason`); return `PaymentResult` with `Invalid` + error notice.
   - `Succeeded` → `status = Success`, `paid_at = now()`, `provider_transaction_id = $verification->providerTransactionId ?: existing`, `response_payload = $verification->responsePayload`; save.
   - `Pending` → `status = Pending`, `response_payload = $verification->responsePayload`; save.
   - `NeedsReview` → `status = Pending`, `response_payload = array_merge($verification->responsePayload, ['outcome' => 'needs_review', 'reason' => $verification->reason])`; save; `$booking->appendNoteOnce("[payment:{$payment->id}:review]", <review text: provider reported completed but consistency check "{$reason}" failed; booking not confirmed; manual review/refund decision required>)`.
   - `Failed` → `status = Failed`, `response_payload`; save.
   - `Refunded` → `status = Refunded`, `response_payload`; save.
3. If outcome is `Succeeded`:
   - Booking `pending_payment` → `status = Confirmed`, `confirmed_at = now()`, `cancelled_at = null`, `expires_at` kept; save; `confirmedBooking = true`, success notice.
   - Any other status → booking status untouched; `appendNoteOnce("[payment:{$payment->id}:verified]", "Verified {provider} payment #{id} (NPR {amount}) after the booking became {status}; manual follow-up required (possible refund or rebooking).")`; `confirmedBooking = false`, success notice stating the venue will contact the guest (late/duplicate payment).
4. Notices: `Succeeded` → `GuestNotice::success(...)`; `Pending`/`NeedsReview`/`Failed`/`Refunded`/`Invalid` → `GuestNotice::error(...)` (messages per spec §7; exact copy builder's call; never include raw provider payloads).
5. Return `PaymentResult` (fresh payment, outcome, notice, `confirmedBooking`, `alreadyHandled`, `reason`).

**Idempotent results (`idempotent()`):** `success` payment → outcome `Succeeded`, `alreadyHandled: true`, success notice ("already received/confirmed", or venue-follow-up if booking is not confirmed); flagged NeedsReview → `NeedsReview`, `alreadyHandled: true`, review error notice; `failed`/`refunded` → matching outcome, `alreadyHandled: true`, error notice.

**Actions:**
- `VerifyPayment`: refresh payment; if `status === Success` → `return $this->persist->idempotent($payment)` (no gateway call); else `$verification = $this->manager->for($payment->provider)->verify($payment, $callback)` outside any transaction, then `return $this->persist->handle($payment, $verification)`.
- `ReconcilePayment`: refresh payment; if `! in_array($status, [Initiated, Pending], true)` or `$payment->isFlaggedForReview()` → `return $this->persist->idempotent($payment)` (no HTTP, no write); else `$verification = $this->manager->for($payment->provider)->reconcile($payment)`, then `return $this->persist->handle($payment, $verification)`.

**Controller returns:**
- `esewaReturn(Request $request, VerifyPayment $verifyPayment, ReconcilePayment $reconcilePayment)`: `$uuid = $request->query('transaction_uuid')`; `abort_unless(is_string($uuid) && $uuid !== '', 404)`; locate `Payment::where('provider', Esewa)->where('transaction_uuid', $uuid)->firstOrFail()`; if `$request->query->has('data')` call `VerifyPayment` with `$request->query()`, else call `ReconcilePayment`; redirect to `bookings.show` for `$payment->booking->booking_code` with `->with($result->notice->key, $result->notice->message)`.
- `khaltiReturn(Request $request, VerifyPayment $verifyPayment)`: `$pidx = $request->query('pidx')`; `abort_unless(is_string($pidx) && $pidx !== '', 404)`; locate `Payment::where('provider', Khalti)->where('provider_pidx', $pidx)->firstOrFail()`; call `VerifyPayment` with `$request->query()`; redirect to `bookings.show` with the result notice.

- [ ] Write `tests/Feature/Payments/EsewaReturnTest.php` (use fixtures trait; `Http::preventStrayRequests()` in `setUp`):
  - valid signed COMPLETE return + status API COMPLETE matching → payment `success`, `paid_at` set, `provider_transaction_id` `ref_id`, payload stored, booking `confirmed` with `confirmed_at`, slots kept, redirect to `bookings.show` + `session('status')`; replay: `paid_at` unchanged, payment count unchanged, no duplicate notes, no second status HTTP call (`Http::assertSentCount(1)`).
  - tampered signature, malformed base64, malformed JSON → payment stays `initiated`, booking stays `pending_payment`, `session('error')`, status API not called, `Http::assertNothingSent()`.
  - signed COMPLETE with callback amount mismatch (`"1,000.0"`), uuid mismatch or product mismatch → payment `pending` with `response_payload.outcome === 'needs_review'` and `reason`, one booking note containing `[payment:{id}:review]`, booking stays `pending_payment`, `session('error')`; replay does not duplicate the note (note marker count stays 1).
  - status API `PENDING`/unreachable → payment `pending`, booking pending, error flash; `NOT_FOUND` → payment `failed`; `FULL_REFUND` → `refunded`.
  - `failure_url` return (only `transaction_uuid`, no `data`) → status API called; COMPLETE matching confirms; NOT_FOUND fails.
  - late payment: expired booking with initiated eSewa payment + valid COMPLETE return → payment `success`, booking stays `expired`, exactly one `[payment:{id}:verified]` note, `session('status')`; replay idempotent (no second note, no HTTP).
  - unknown `transaction_uuid` → 404.
- [ ] Write `tests/Feature/Payments/KhaltiReturnTest.php`:
  - lookup `Completed` matching paisa → payment `success`, `provider_transaction_id` = lookup `transaction_id`, booking confirmed, success flash; callback `status=Pending` irrelevant; replay idempotent (no second lookup HTTP, one note none).
  - lookup `Pending`/`Initiated` → payment `pending`, booking pending, error flash; `User canceled`/`Expired` → `failed`; `Refunded`/`Partially Refunded` → `refunded`; lookup error/timeout → `pending`.
  - callback `purchase_order_id` mismatch or lookup amount mismatch → `pending` + needs_review marker + one booking note + error flash; replay no duplicate note.
  - late payment on expired booking → payment `success`, booking stays `expired`, one `[payment:{id}:verified]` note.
  - unknown `pidx` → 404; missing `pidx` → 404.
- [ ] Implement the persistence action + both actions + controller methods; run `php artisan test tests/Feature/Payments/EsewaReturnTest.php tests/Feature/Payments/KhaltiReturnTest.php`.

### Task 7: Expiry sweep, past-due availability, `CreateBooking` hold

**Files:** `app/Actions/Bookings/ExpireUnpaidBookings.php`, `app/Services/AvailabilityService.php`, `app/Actions/Bookings/CreateBooking.php`, `app/Http/Controllers/Site/BookingController.php`, `routes/console.php`, `tests/Feature/Payments/ExpireUnpaidBookingsTest.php`, `tests/Feature/BookingFlowTest.php`, `tests/Feature/AvailabilityTest.php`.

**Interfaces:**
- `ExpireUnpaidBookings::__construct(ReconcilePayment $reconcilePayment)`; `handle(?Banquet $banquet = null, ?string $eventDate = null, ?Booking $booking = null): int` — returns number of bookings expired.
- `CreateBooking::__construct(AvailabilityService $availability, PricingCalculator $pricing, ExpireUnpaidBookings $expireUnpaid)`.
- Console command `bookings:expire`; schedule `Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();`.

**`ExpireUnpaidBookings` behaviour:**
- Candidates: `Booking::where('status', PendingPayment)->whereNotNull('expires_at')->where('expires_at', '<=', now())`, optionally scoped by `banquet_id`, `event_date` (compare `Y-m-d` string), `whereKey($booking)`, ordered by id.
- For each candidate id (try/catch `Throwable`, log error, continue; one failure never aborts the sweep):
  1. Load fresh booking; skip if not `pending_payment`. Reconcile each outstanding attempt (`status` in `initiated`/`pending`, excluding `isFlaggedForReview()`) via `ReconcilePayment` **outside** any transaction. If reconciliation confirms, the fresh status is now `confirmed` and the expiry txn skips it.
  2. Expiry `DB::transaction`: re-fetch booking with `lockForUpdate()`; if still `pending_payment` and `expires_at !== null` and `expires_at <= now()` → set `status = Expired` (keep `expires_at`, leave `cancelled_at`/`confirmed_at` null, do not touch notes), save, `$booking->slots()->delete()`, return true; else false. Increment count on true.
- Provider `Pending`, unreachable, or NeedsReview-flagged attempt → still expires. Idempotent (already-expired rows are not candidates).
- `bookings:expire` closure: resolve `ExpireUnpaidBookings` via `app()`, call `handle()`, `$this->info("Expired {$count} unpaid booking(s).")`.

**Availability:** in `AvailabilityService::calendar`, add to the `BookingSlot` query:
```php
->whereDoesntHave('booking', function ($query): void {
    $query->where('status', BookingStatus::PendingPayment)
        ->whereNotNull('expires_at')
        ->where('expires_at', '<=', now());
})
```
(active holds and `pending_payment` with null `expires_at` still block; `forDate`/`isOptionAvailable` inherit automatically).

**`CreateBooking`:** call `$this->expireUnpaid->handle($banquet, $date->toDateString());` **before** the `try { DB::transaction(...) }` block; inside the create set `'status' => BookingStatus::PendingPayment` and `'expires_at' => now()->addMinutes((int) config('booking.hold_minutes', 30))`. Keep code generation, pricing snapshot, slot rows, retry count 3, and unique/lock exception mapping unchanged.
**`BookingController@store`:** flash becomes payment-oriented, e.g. `"Your slot is held for ".config('booking.hold_minutes', 30)." minutes. Complete payment to confirm your booking."`.

- [ ] Update `tests/Feature/BookingFlowTest.php`:
  - first action test freeze `Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00'))`; assert `BookingStatus::PendingPayment`, `expires_at->equalTo(now()->addMinutes(30))`, pricing/slot assertions unchanged.
  - HTTP store test asserts `PendingPayment` and `expires_at` ≈ now + 30 (freeze time) and redirects to show with `status` flash.
  - update line constructing `CreateBooking` manually to pass `app(ExpireUnpaidBookings::class)`.
  - add: past-due `pending_payment` hold (no payment) on the same venue/date → `postBooking` succeeds, old booking `Expired` with no slots, new booking holds slot; past-due hold with Khalti attempt where lookup `Completed` and matching → `SlotUnavailableException` (`slot` error), old booking `Confirmed` + slots kept, no new booking (unique-index backstop intact).
- [ ] Update `tests/Feature/AvailabilityTest.php`: past-due `pending_payment` hold does not make slot unavailable (before any sweep); active `pending_payment` hold does; `pending_payment` with null `expires_at` blocks.
- [ ] Write `tests/Feature/Payments/ExpireUnpaidBookingsTest.php`:
  - no-payment past-due hold → `Expired`, slot rows deleted, `expires_at` kept, `cancelled_at` null; returns 1; second run returns 0.
  - past-due hold with outstanding Khalti attempt where lookup `Pending` → expired; lookup unreachable/connection error → expired.
  - past-due hold with outstanding attempt where provider returns completed+matching → `Confirmed` (confirmed_at set), not expired, slots kept, payment `success`, returns 0.
  - unexpired hold, `pending_approval`, `confirmed` untouched; scoping by banquet, event date, single booking; `$this->artisan('bookings:expire')->assertSuccessful()`; after expiry availability is free and a new booking for that date succeeds.
- [ ] Implement action, availability filter, `CreateBooking` change, controller flash, command + schedule; run `php artisan test tests/Feature/Payments/ExpireUnpaidBookingsTest.php tests/Feature/BookingFlowTest.php tests/Feature/AvailabilityTest.php`.

### Task 8: `StartPayment`, start controller, eSewa redirect view

**Files:** `app/Actions/Payments/StartPayment.php`, `app/Http/Controllers/Site/PaymentController.php` (`start`), `resources/views/site/payments/redirect.blade.php`, `tests/Feature/Payments/StartPaymentTest.php`.

**Interfaces:**
- `StartPayment::__construct(PaymentGatewayManager $manager, ExpireUnpaidBookings $expireUnpaid)`; `handle(Booking $booking, PaymentProvider $provider): PaymentStartResult`.
- Route: `POST /bookings/{booking:booking_code}/pay/{provider}` (`bookings.pay`, `throttle:15,1`), implicit enum binding `PaymentProvider $provider` (unknown value → 404).

**`StartPayment` behaviour:**
1. Refresh booking. If `status === PendingPayment && holdHasLapsed()`: run `ExpireUnpaidBookings::handle(null, null, $booking)` (wrapped in try/catch `Throwable` → log + return `PaymentStartResult::refused(<safe try-again message>)`); refresh booking. If still `pending_payment` and still lapsed → refused (hold expired).
2. If `! $booking->isPayable()` → refused with a status-appropriate message (confirmed; expired; awaiting approval; no longer active). No payment row.
3. `$gateway = $manager->for($provider)`; if `! $gateway->isConfigured()` → refused (`online payment with {label} is currently unavailable`). No payment row.
4. Create the attempt in a short `DB::transaction`: lock the booking row, re-check still `pending_payment` and (`expires_at === null` or not past) → else return null (refused); create `Payment` with `banquet_id`, `booking_id`, `provider`, `amount => (string) $booking->total_amount`, `currency => 'NPR'`, `status => PaymentStatus::Initiated`, `transaction_uuid => (string) Str::uuid()`, payloads/paid_at null.
5. `$start = $gateway->start($payment)` **outside** the transaction.
   - `$start->isFailed()`: in a transaction re-fetch payment; if still `Initiated` update `status = Failed`, `request_payload = $start->requestPayload ?: existing`, `response_payload = $start->responsePayload ?: existing`; save; log warning; return `PaymentStartResult::failed($payment, <safe message>)`.
   - Success: in a transaction re-fetch payment; if still `Initiated` update `request_payload = $start->requestPayload`, `response_payload = $start->responsePayload ?: null`, `provider_pidx = $start->pidx ?: existing`; save; return `PaymentStartResult::ready($payment, $start)`.
6. Append-only: each accepted click creates a new attempt with a fresh UUID; earlier attempts untouched.

**Controller `start`:** call `StartPayment`; if not ready → redirect `bookings.show` with `error` flash (`$result->message`); if `$start->isRedirect()` → `redirect()->away($start->redirectUrl)`; else return `view('site.payments.redirect', ['booking' => $booking, 'provider' => $provider, 'action' => $start->formAction, 'fields' => $start->formFields])`. No gateway/DB logic in controller.

**View `site/payments/redirect.blade.php`:** extends `layouts.public`; `@push('meta')` `<meta name="robots" content="noindex,nofollow">`; minimal centered card ("Redirecting to {provider label}…", fallback text); `<form method="POST" action="{{ $action }}" x-data x-init="$el.submit()">` with hidden inputs `@foreach ($fields as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach` and a visible fallback submit button "Continue to {label}". No `@csrf` (external target); no secret rendered; auto-submit + visible button for no-JS.

- [ ] Write `tests/Feature/Payments/StartPaymentTest.php` (`InteractsWithPaymentFixtures`, `Http::preventStrayRequests()`):
  - eSewa start: POST `bookings.pay` (`provider=esewa`) → 200, view `site.payments.redirect`; payment created `initiated`, amount `'290000.00'`, currency `'NPR'`, UUID set, `request_payload` holds form fields incl. signature, `paid_at` null; response contains form action, hidden field names, success/failure URLs with the UUID, and does **not** contain `config('services.esewa.secret_key')`; booking remains `pending_payment`.
  - Khalti start: fake initiate success → redirect away to `payment_url`; payment has `provider_pidx`, `request_payload.amount` in paisa, `response_payload.pidx`/`payment_url`; status `initiated`.
  - Khalti initiate failure (non-2xx, invalid JSON, connection error): redirect to `bookings.show` with `error` flash, no exception; payment row `failed` with `response_payload` and `request_payload`; second click creates a new attempt.
  - second POST for eSewa creates a second payment row with a different UUID; first untouched.
  - not payable bookings (`confirmed`, `expired`, `pending_approval`, `cancelled`, `rejected`): redirect to show with `error`, no payment row.
  - past-due `pending_payment` with no attempt → POST pay expires the hold first, redirects with error, no payment row; past-due with an outstanding Khalti attempt whose lookup is `Completed` + matching → the attempt confirms the booking during reconcile, POST returns error (already confirmed), no new payment row.
  - unknown provider segment (`/pay/paypal`) → 404; unconfigured gateway (`Config::set('services.esewa.secret_key', '')` or Khalti blank) → redirect with error, no payment row.
- [ ] Implement `StartPayment`, controller `start`, and the redirect view; run `php artisan test tests/Feature/Payments/StartPaymentTest.php`.

### Task 9: `ReconcileBookingPayments` (Check payment status)

**Files:** `app/Actions/Payments/ReconcileBookingPayments.php`, `app/Http/Controllers/Site/PaymentController.php` (`checkPayment`), `tests/Feature/Payments/CheckPaymentStatusTest.php`.

**Interfaces:**
- `ReconcileBookingPayments::__construct(ReconcilePayment $reconcilePayment)`; `handle(Booking $booking): GuestNotice`.
- Route: `POST /bookings/{booking:booking_code}/check-payment` (`bookings.check-payment`, `throttle:10,1`), CSRF-protected.

**Behaviour:** reload booking with `payments`. Outstanding = payments with `isOutstanding()` (i.e. `initiated`/`pending`, not NeedsReview-flagged).
- If outstanding is empty: return a safe error notice — success "already received/confirmed" when the booking is `confirmed` with a `success` payment; review error notice when a NeedsReview-flagged payment exists; otherwise "no payment attempt is awaiting confirmation". No HTTP.
- Otherwise call `ReconcilePayment::handle($payment)` for each outstanding attempt (catch `Throwable` per payment, log, continue), then re-read booking + payments and summarize with one notice, precedence:
  1. Booking now `confirmed` with a success payment → success notice (confirmed now / already received).
  2. Any `success` payment on a non-confirmed booking (late payment) → success notice that the venue will contact the guest; booking status untouched.
  3. Any NeedsReview-flagged payment → review error notice.
  4. Any pending/inconclusive/failed/unreachable result or attempt still outstanding → waiting/unreachable error notice ("waiting for confirmation; if you paid, do not pay again" style).
  5. Otherwise → "no completed payment found" error notice.
- Action is safe on any booking status; it never changes a non-`pending_payment` booking's status.

**Controller `checkPayment`:** call the action, redirect to `bookings.show` with `->with($notice->key, $notice->message)`.

- [ ] Write `tests/Feature/Payments/CheckPaymentStatusTest.php` (`InteractsWithPaymentFixtures`, `Http::preventStrayRequests()`):
  - pending + outstanding eSewa attempt, status API COMPLETE matching → booking confirmed, payment success, success flash; Khalti variant with lookup Completed matching → same.
  - provider Pending → booking stays `pending_payment`, payment `pending`, error flash.
  - provider Completed with mismatch → payment `pending` + needs_review marker + one note, review error flash; second POST → review flash, note count still 1, no additional HTTP sent.
  - no outstanding attempts (e.g. no payments, or already-failed attempt) → error flash, no HTTP, booking unchanged.
  - NeedsReview-flagged booking with no outstanding → review error flash, no HTTP.
  - provider unreachable (`Http::failedConnection()`) → error flash, booking stays `pending_payment`.
  - expired booking with outstanding attempt where provider is completed+matching → payment success, booking stays `expired`, one `[payment:{id}:verified]` note, success flash (venue follow-up).
- [ ] Implement action + controller method; run `php artisan test tests/Feature/Payments/CheckPaymentStatusTest.php`.

### Task 10: Scheduled `payments:reconcile`

**Files:** `app/Actions/Payments/ReconcileExpiredBookingPayments.php`, `routes/console.php`, `tests/Feature/Payments/ReconcileExpiredPaymentsTest.php`.

**Interfaces:**
- `ReconcileExpiredBookingPayments::__construct(ReconcilePayment $reconcilePayment)`; `handle(): array{checked: int, updated: int}`.
- Command `payments:reconcile`; schedule `Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();`.

**Behaviour:** `$cutoff = now()->subHours((int) config('payments.reconcile_hours', 24));` Select payments with `status` in `[Initiated, Pending]` whereHas booking `status = Expired` and `updated_at >= $cutoff`; exclude `isFlaggedForReview()` in PHP; order by id. For each: `$result = ReconcilePayment::handle($payment)` inside try/catch (log + continue); `checked++`; `updated++` when `! $result->alreadyHandled`. Command closure resolves the action via `app()`, prints `Checked {checked}; updated {updated}.`; schedule added in `routes/console.php`.

- [ ] Write `tests/Feature/Payments/ReconcileExpiredPaymentsTest.php`:
  - expired booking updated within lookback with outstanding attempt; provider Completed/COMPLETE matching → payment `success`, booking stays `expired`, exactly one `[payment:{id}:verified]` note; returns `checked=1, updated=1`; rerun returns `checked=0` (payment already success), `Http::assertSentCount(1)`, note still once.
  - attempt on expired booking older than lookback (`Booking::query()->whereKey($id)->update(['updated_at' => now()->subHours(25)])`) → skipped, no HTTP, checked 0; with `Config::set('payments.reconcile_hours', 1)` the 25h-old booking is skipped while a 30-min-old booking is included.
  - outstanding attempt on a `pending_payment` or `confirmed` booking → not selected, no HTTP.
  - NeedsReview-flagged attempt on expired booking → skipped.
  - provider `Pending` → payment `pending`, checked 1, updated 1; `NOT_FOUND` → `failed`.
  - `$this->artisan('payments:reconcile')->assertSuccessful()` prints counts.
- [ ] Implement action + command + schedule; run `php artisan test tests/Feature/Payments/ReconcileExpiredPaymentsTest.php`.

### Task 11: Confirmation page payment panel and states

**Files:** `app/Http/Controllers/Site/BookingController.php` (`show`), `resources/views/site/bookings/show.blade.php`, `tests/Feature/Payments/PaymentDisplayTest.php`.

**Controller `show`:** `$booking->load(['banquet', 'package', 'slots', 'payments']);` compute `$gateways = []` keyed by provider value using `app(PaymentGatewayManager::class)->for($provider)->isConfigured()` for each `PaymentProvider::case()`; pass `booking`, `banquet`, `gateways`. No provider HTTP on GET.

**View `show.blade.php`:** keep summary/pricing/contact details, `noindex,nofollow`, masked phone/email, district badge, venue link. Add `session('error')` block (amber alert box, `role="alert"`) beside existing `session('status')`. Replace the static "What happens next" copy with state-aware sections:
- **`pending_payment` + `holdIsActive()`:**
  - `hasNeedsReviewPayment()` → amber "Payment under review" notice (venue will contact; do not pay again); no pay forms, no check form.
  - else → payment panel: amount due (booking total), hold expiry time (`expires_at` formatted), per provider:
    - configured → `<form method="POST" action="{{ route('bookings.pay', ['booking' => $booking->booking_code, 'provider' => $provider->value]) }}">@csrf` + button "Pay NPR … with {label}".
    - unconfigured → "{label} payment is currently unavailable." note. If none configured → message to contact the venue.
    - if `$booking->hasOutstandingPayment()` → separate `@csrf` POST form to `bookings.check-payment` with "Check payment status" button + note not to pay again if already paid.
  - keep Call venue / Contact The Banquet / Browse venues as secondary actions.
- **`pending_payment` + `holdHasLapsed()`:** expired-hold copy ("This hold expired and the slot was released. If you believe you paid, contact the venue."), rebook link (`route('bookings.create', $banquet)` when banquet exists, else `route('banquets.index')`), contact actions; no pay/check forms.
- **`confirmed`:** "Payment received — booking confirmed" block (emerald, check icon); no pay/check forms.
- **`expired`:** expired copy + rebook link + "contact the venue if you believe you paid"; no pay/check forms.
- **`pending_approval`:** venue review copy; no pay/check forms. **`rejected` / `cancelled`:** status-appropriate copy; no pay/check forms.
- Keep accessible tap targets and existing Tailwind tokens; exact copy/styling is the builder's call.

- [ ] Write `tests/Feature/Payments/PaymentDisplayTest.php` (`InteractsWithPaymentFixtures`, `Http::preventStrayRequests()`):
  - pending active, both configured → 200; sees pay form action for `bookings.pay` with `provider=esewa` and `provider=khalti`, amount due, hold expiry; sees no `bookings.check-payment` action when no attempt; sees `noindex,nofollow`, masked phone/email; `Http::assertNothingSent()`.
  - with an outstanding attempt (`initiated`/`pending`, non-flagged) → check-payment form action present; with only a NeedsReview-flagged payment → under-review notice, no pay form actions, no check-payment action; GET makes no HTTP.
  - one gateway unconfigured (`Config::set('services.khalti.secret_key', '')`) → eSewa pay action visible, Khalti pay action absent, unavailable note visible; both unconfigured → no pay form actions and contact message.
  - past-due `pending_payment` (no sweep run) → expired-hold state, no pay/check form actions, no HTTP.
  - `confirmed`, `expired`, `pending_approval`, `rejected`, `cancelled` → no pay/check form actions; `expired` shows rebook link; `confirmed` shows confirmed state.
  - `session('error')` is rendered (`->withSession('error', 'Warning copy here')` → sees text and alert container).
- [ ] Implement controller `show` + view changes; run `php artisan test tests/Feature/Payments/PaymentDisplayTest.php` and then the full suite.

### Task 12: Seeder consistency + full verification

**Files:** `database/seeders/DemoBookingSeeder.php`, `tests/Feature/SeederTest.php` (optional assertions).

- [ ] Update `TB-DEMO-002` payment `request_payload['purchase_order_id']` to `'DEMO-KHALTI-001'` (matches its `transaction_uuid`); leave statuses/expiry logic as seeded.
- [ ] Optionally extend `SeederTest`: seeded `pending_payment` booking has non-null `expires_at` within ~30 minutes; its Khalti `provider_pidx` is set and `request_payload.purchase_order_id === transaction_uuid`.
- [ ] Run full verification:
  ```bash
  cd /Users/raktapyas/Desktop/personal/banquet
  vendor/bin/pint
  vendor/bin/pint --test
  php artisan test
  php artisan migrate:fresh --seed
  php artisan route:list --path=payments
  php artisan route:list --path=bookings
  php artisan schedule:list
  npm run build
  ```
- [ ] Confirm schedule shows `bookings:expire` every minute and `payments:reconcile` every 10 minutes, both `withoutOverlapping`; confirm route names/middleware/throttles; confirm no admin regressions (existing Admin tests green; `pending_payment` amber and `expired` stone badges already render).
- [ ] Live sandbox smoke (best effort — gateway hosts were unreachable from this machine during recon): with sandbox keys placed only in local `.env`, approve a venue, create a guest booking, start eSewa/Khalti, complete sandbox payment with the documented test credentials, verify auto-confirm, `paid_at`, `provider_transaction_id`/`pidx`, and the guest confirmation page; test Check payment status; confirm the working eSewa status host (`rc-epay.esewa.com.np` default vs `rc.esewa.com.np`) and record the result. Do not commit any keys.

## Final verification checklist

- `vendor/bin/pint --test` clean.
- `php artisan test` — all suites green, including existing Phase 1–4 tests and admin tests.
- `php artisan migrate:fresh --seed` succeeds; no new migration files were added.
- `php artisan route:list` shows the four public routes with expected throttles and no auth middleware.
- `php artisan schedule:list` shows the two scheduled commands.
- `npm run build` succeeds.
- `AGENTS.md` §4.6/§4.7 unchanged (already matches the implemented behaviour). Stop after Phase 5 and wait for **"next"** before Phase 6.
