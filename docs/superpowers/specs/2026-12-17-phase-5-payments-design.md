# Phase 5 — Online Payments (eSewa ePay v2 + Khalti KPG-2), Server-side Verification, Auto-confirm: Design

Date: 2026-12-17
Project: The Banquet (Laravel 12, Blade, Tailwind, Alpine.js, SQLite)
Source of truth for project rules: `AGENTS.md`

## Intent and why

Guests currently create a booking in `pending_approval`, see a confirmation page that tells
them online payment is not collected yet, and wait for a venue admin to call them. Phase 5
closes the loop promised in `AGENTS.md` §1 and §4.6: a guest books, pays the full booking
total online through **eSewa ePay v2** or **Khalti KPG-2** (sandbox), and the server verifies
the payment with the provider before auto-confirming the booking. Unpaid bookings must not
hold a venue's slot forever, so new guest bookings become `pending_payment` with a short
hold (~30 minutes) and are `expired` (slot released) if payment is not verified in time.

This is Phase 5 of the roadmap in `AGENTS.md` §3: "eSewa ePay v2 + Khalti sandbox
integration, server-side verification, auto-confirm."

## Goals

- New guest bookings (`CreateBooking`) start as `pending_payment` with `expires_at` = now +
  hold window (default 30 minutes) and still reserve their slot(s) through `booking_slots`.
- The booking confirmation page (`/bookings/{booking_code}`) shows the total and offers
  "Pay with eSewa" / "Pay with Khalti" while the booking is `pending_payment` and the hold
  is active. Each click is a new payment attempt (`payments` row).
- eSewa: server-built signed form POST to eSewa's ePay v2 form endpoint; return callback is
  verified server-side (decoded `data` + HMAC signature + field matches) and confirmed with
  the eSewa transaction status API before the booking is marked `confirmed`.
- Khalti: server-side `epayment/initiate` call (amount in paisa), redirect to Khalti's
  `payment_url`; return callback is verified server-side with `epayment/lookup` (status
  `Completed` and matching paisa amount) before confirming.
- A verified successful payment sets `payments.status = success`, stores provider
  transaction id / pidx / response payload / `paid_at`, and atomically moves the booking
  from `pending_payment` to `confirmed` with `confirmed_at`.
- Callbacks are idempotent: replays, duplicate hits, or an already-successful payment never
  double-confirm, double-update, or error.
- Lost returns (guest paid but closed the browser / the redirect never reached us) are
  reconciled with the provider: before expiring a past-due hold the expiry run verifies its
  outstanding attempts, and a scheduled reconcile re-checks attempts on recently expired
  bookings. Provider-confirmed money is recorded and flagged, never silently dropped.
- A guest whose payment is still unconfirmed can press **Check payment status** on the
  booking confirmation page to re-verify that booking's outstanding attempts.
- A provider-confirmed payment that fails our own amount/field consistency checks is never
  confirmed and never marked `failed`: it is recorded as `pending`, annotated for manual
  review on the booking, and shown to the guest as "being reviewed."
- A scheduled expiry sweep (`bookings:expire`, every minute) marks past-due
  `pending_payment` bookings `expired` and deletes their `booking_slots` rows, after first
  reconciling their outstanding payment attempts with the provider (a verified success
  confirms the booking instead of expiring it). Availability reads and new booking creation
  also treat past-due unpaid holds as free, so a stale hold never blocks a new guest even
  before the next sweep; booking creation runs the scoped expiry/reconcile before opening
  its insert transaction.
- A scheduled reconcile sweep (`payments:reconcile`, every ~10 minutes) re-checks
  outstanding payment attempts on recently expired bookings (last 24 hours) so money taken
  without a return visit is recorded and flagged for the venue.
- Unconfigured gateways show a clear "currently unavailable" state instead of throwing.
- All new behaviour is covered by PHPUnit feature/unit tests using `Http::fake()` and
  `Carbon::setTestNow()`; existing tests are updated where Phase 4 assumptions change.

## Non-goals

- Emails/SMS receipts or notifications.
- Customer accounts or login for guests.
- Refund flows/UI, partial-payment/deposits, coupon codes, or payment fees.
- Admin payment verification tools beyond the existing read-only payment views.
- PWA, QR code, contact-page polish, or visual redesign (Phase 6).
- Live production credentials or real-money transactions. Sandbox config and test
  credentials live in the local `.env` only; `.env.example` leaves secrets blank.
- Real-time provider webhooks. Both gateways use browser return URLs (eSewa redirect,
  Khalti `return_url`) plus server-side verification calls.

## Anti-goals (failure modes)

- Confirming a booking from a client-supplied success parameter, redirect, or `status=Completed`
  without a server-side verification call.
- Comparing money as floats or comparing paisa to rupees; numeric mismatch must never confirm.
- Marking a payment successful when the amount, currency, transaction UUID/pidx, or product
  code does not match the stored payment/booking.
- Creating a second booking or a second confirmation when a callback is replayed.
- Letting an expired unpaid booking permanently strand a slot, or letting the expiry sweep
  release a slot that a verified payment just confirmed (both must be transactional and
  guarded by current status).
- Storing gateway secret keys in code, tests, or version control; leaking them in payloads
  shown to guests.
- Crashing with a 500 when a gateway is unconfigured, returns an error, times out, or returns
  unexpected JSON — degrade to a clear message and keep the booking payable until expiry.
- Silently dropping money taken after a hold expired: the payment must still be recorded
  truthfully and flagged for manual follow-up.

## Constraints

- Locked stack from `AGENTS.md` §2: Laravel 12, Blade, Tailwind, Alpine.js, SQLite;
  **no Vue/React/Livewire/Inertia**.
- Thin controllers, validation at boundaries, enums for fixed sets, small focused
  action/service classes, DB transactions for payment/booking writes (`AGENTS.md` §10).
- Public routes stay guest-only, CSRF-protected where the guest submits; gateway return
  routes are GET and unauthenticated (no CSRF).
- Pricing comes from the stored booking snapshot (`bookings.total_amount`, `currency = NPR`);
  never from the query string. `AGENTS.md` §4.3 formula is unchanged.
- Slots remain exactly `day`/`evening` in `booking_slots`; full-day writes both rows
  (`AGENTS.md` §4.4–4.5). No schema change to `bookings`/`booking_slots` is expected; the
  existing `bookings.expires_at` and `payments` columns are used as-is.
- Statuses come from existing enums: `BookingStatus` (`pending_payment`, `pending_approval`,
  `confirmed`, `rejected`, `cancelled`, `expired`), `PaymentStatus` (`initiated`, `pending`,
  `success`, `failed`, `refunded`), `PaymentProvider` (`esewa`, `khalti`).
- `payments.transaction_uuid` is unique; each attempt gets a fresh UUID (UUIDs are
  alphanumeric + hyphens, which eSewa accepts; eSewa limits `transaction_uuid` to
  alphanumeric and `-`).
- No git repository in this workspace: verification is by tests, Pint, build, migration,
  and live HTTP smoke checks.

## Approaches

Three ways to build the gateway layer were laid out; **the user picked Approach 1**.

1. **Chosen — Gateway adapters + payment actions + thin callback controller.**
   A small `PaymentGateway` contract with one adapter per provider (`EsewaGateway`,
   `KhaltiGateway`) handling build-form / initiate / verify / reconcile. Actions own the
   transactional state changes: `StartPayment` (create attempt + start), `VerifyPayment`
   and `ReconcilePayment` (verify/re-check + record + confirm), `ReconcileBookingPayments`
   (guest "Check payment status"), `ExpireUnpaidBookings` (reconcile then expire + release
   slots), and `ReconcileExpiredBookingPayments` (scheduled reconciliation). One thin
   public controller handles start, both returns, and check-payment; two scheduled commands
   run expiry and reconciliation.
   *Trade-off:* a handful of new classes/interfaces, but both gateways share one lifecycle,
   verification stays out of controllers, and every external call is fakeable with
   `Http::fake()` / pure methods in tests.
2. **Per-provider controllers and services with no shared contract.** Fewer files up front,
   but duplicates the payment-record → verify → confirm / fail / expire state logic for each
   gateway and invites drift between eSewa and Khalti behaviour. Dropped.
3. **Pull in a third-party Laravel payment/Omnipay package.** Fast to wire, but adds a
   dependency whose eSewa/Khalti coverage has to match the exact ePay v2 and KPG-2 sandbox
   contracts (including Khalti lookup and paisa units); `AGENTS.md` §10 prefers small
   in-project classes, and the provider contracts are compact. Dropped.

## External gateway facts (verified 2026-12-17)

Fetched from the eSewa developer docs (`developer.esewa.com.np/api/pages/Epay`,
`/api/pages/Test-credentials`), the Khalti docs (`docs.khalti.com/khalti-epayment/`), and
the `sudiptpa/esewa-sdk-php` source as a cross-check.

### eSewa ePay v2

- **Form endpoint:** sandbox `https://rc-epay.esewa.com.np/api/epay/main/v2/form`,
  production `https://epay.esewa.com.np/api/epay/main/v2/form`. Browser `POST`
  (`application/x-www-form-urlencoded`).
- **Form fields:** `amount`, `tax_amount`, `product_service_charge`,
  `product_delivery_charge`, `total_amount`, `transaction_uuid`, `product_code`,
  `success_url`, `failure_url`, `signed_field_names`, `signature` (optional
  `properties[...]`). All required; unused charges send `"0"`.
- **Signature:** base64 of raw HMAC-SHA256 over
  `{field}={value}` pairs joined by `,` in the order given by `signed_field_names`
  (request uses `total_amount,transaction_uuid,product_code`). Secret is the merchant secret
  key; sandbox merchant code is `EPAYTEST`, sandbox secret is documented in the eSewa test
  credentials page (set in local `.env` only, never committed).
- **Success return:** GET to `success_url` with `data=<base64 JSON>`. Decoded JSON includes
  `transaction_code`, `status` (`COMPLETE`), `total_amount` (may be formatted like
  `"1,000.0"`), `transaction_uuid`, `product_code`, `signed_field_names`, and `signature`.
  Signature must be validated over the listed `signed_field_names` values from the decoded
  payload; amounts compared numerically after stripping commas.
- **Failure return:** GET to `failure_url`; treat as unconfirmed until verified; never
  confirm from it.
- **Status check (server-side verification):** GET
  `{base}/api/epay/transaction/status/?product_code=...&total_amount=...&transaction_uuid=...`
  returns `{product_code, transaction_uuid, total_amount, status, ref_id}` with statuses
  `PENDING`, `COMPLETE`, `FULL_REFUND`, `PARTIAL_REFUND`, `AMBIGUOUS`, `NOT_FOUND`,
  `CANCELED`, or an error object `{code: 0, error_message: ...}`.
- **Host note:** the eSewa docs page lists the sandbox status example host as
  `rc.esewa.com.np` while the form host (and the SDK's endpoint resolver) is
  `rc-epay.esewa.com.np`. Make the base URL configurable (`ESEWA_BASE_URL`), default to
  `https://rc-epay.esewa.com.np` (same host as the form), and confirm live during smoke
  testing; switching hosts must not require code changes.

### Khalti KPG-2

- **Base URL:** sandbox `https://dev.khalti.com/api/v2/`, production
  `https://khalti.com/api/v2/`. Header `Authorization: key <secret_key>`, JSON bodies.
- **Initiate:** `POST /epayment/initiate/` with `return_url`, `website_url`,
  `amount` (integer **paisa** = NPR × 100), `purchase_order_id` (unique),
  `purchase_order_name`, and optional `customer_info` `{name, email, phone}`. Response:
  `{pidx, payment_url, expires_at, expires_in}` (sandbox `expires_in` 1800s). Redirect the
  browser to `payment_url`.
- **Return (callback):** GET to `return_url` with query params including `pidx`, `status`
  (`Completed`, `Pending`, `User canceled`), `transaction_id`/`tidx`, `amount` (paisa),
  `total_amount` (paisa), `mobile`, `purchase_order_id`, `purchase_order_name`. Docs say
  the callback alone is not final: always call lookup.
- **Lookup (server-side verification):** `POST /epayment/lookup/` with `{pidx}` and the
  same auth header. Response: `{pidx, total_amount (paisa), status, transaction_id, fee,
  refunded}` with statuses `Completed`, `Pending`, `Initiated`, `Refunded`, `Partially
  Refunded`, `Expired`, `User canceled`. **Only `Completed` is success**; any other status
  must never confirm.
- **Test credentials:** Khalti ID `9800000000`–`9800000005`, MPIN `1111`, OTP `987654`
  (sandbox); merchant secret key goes in local `.env` only.

## The design

### 1. Booking lifecycle and hold window

- `App\Actions\Bookings\CreateBooking` changes the created booking to:
  - `status = BookingStatus::PendingPayment`
  - `expires_at = now()->addMinutes(config('booking.hold_minutes', 30))`
  - everything else (pricing snapshot, slot rows, unique-constraint handling) unchanged.
- New file `config/booking.php` with `'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 30)`.
- Booking store redirect flash becomes payment-oriented ("booking is held; complete payment
  within X minutes to confirm") instead of "request has been received".
- `BookingStatus::holdsSlot()` already includes `PendingPayment` and excludes `Expired`;
  `ApproveBooking`/`RejectBooking`/`CancelBooking` already accept `PendingPayment` and
  release both slot rows — admin manual approve/reject/cancel remains the offline/manual
  path and keeps working. No enum expansion is expected; add a small `isPayable(): bool` on
  `BookingStatus` (or a check in the action) meaning `PendingPayment` only, if it helps views.
- Existing `pending_approval` bookings (legacy/admin-created) are unchanged and never get
  online pay buttons.

### 2. Payment attempts

- Clicking "Pay with eSewa" / "Pay with Khalti" on the confirmation page `POST`s to the
  start route for that booking and provider. Each accepted click creates **one new**
  `payments` row (multiple attempts per booking are allowed; earlier attempts are never
  overwritten):
  - `banquet_id` = booking's banquet, `booking_id` = booking, `provider` = chosen provider,
    `amount` = booking `total_amount`, `currency` = `'NPR'`,
    `status = PaymentStatus::Initiated`, `transaction_uuid` = a fresh `Str::uuid()` string.
  - `request_payload` = the gateway's outbound request (eSewa form fields or Khalti payload),
    `response_payload` = gateway initiate response once known (null for eSewa), `provider_pidx`
    (Khalti), `provider_transaction_id` (set on verification), `paid_at` (set on success).
- Attempts can only start when the booking is `pending_payment` and its hold has not been
  expired. If `expires_at` is in the past, run the scoped expiry/reconcile first: a
  verified payment confirms the booking; otherwise the hold expires and the expired state
  is shown. Confirmed/expired/cancelled/rejected/`pending_approval` bookings cannot start
  payments.
- Starting an attempt for an unconfigured gateway or unknown provider is refused with a
  friendly redirect/404; see §7 and §9.

### 3. Payment status transitions (recorded states)

Per-attempt `PaymentStatus`:

| Situation | Payment status |
|---|---|
| Attempt created, guest sent to gateway (eSewa form shown / Khalti `payment_url` redirect) | `initiated` |
| Gateway says pending / initiated / ambiguous / transient verify error | `pending` |
| Verified success and amount matches | `success` (+ `paid_at`, provider id) |
| Provider reports completed, but our amount/field/lookup consistency checks fail (`NeedsReview`) | `pending` (+ one internal booking note for manual review) |
| Gateway says failed / expired / canceled / not found, initiate rejected | `failed` |
| Gateway says refunded / partially refunded | `refunded` |
| Return callback has an invalid/tampered eSewa signature or malformed payload (`Invalid`) | **no change** (leave the attempt's current status untouched) |

Only `success` can confirm a booking. `initiated` attempts that the guest abandons simply
remain for the admin audit trail; reconciliation may later update an attempt (e.g. to
`success`, `pending`, or `failed`) when the provider reports its true state. An eSewa
callback with an invalid or tampered signature is not provider-confirmed: leave the payment
row untouched, log a warning, and show the guest an error (the Check payment status action
can still query the provider with stored values and recover the real state).

`NeedsReview` is recorded as `pending` plus an explicit marker in the payment's
`response_payload` (e.g. `outcome = needs_review`, `reason = amount_mismatch`). Once an
active booking has a NeedsReview attempt the confirmation page stops offering payment
buttons for it and shows an "under review" notice, so the guest is not prompted to pay
twice. `Pending` (not NeedsReview) attempts still allow a retry and show the Check payment
status button.

### 4. Gateway contract and adapters (`App\Payments` namespace; exact names builder's call)

- `Contracts\PaymentGateway`:
  - `provider(): PaymentProvider`
  - `isConfigured(): bool` — true only when the required config values are non-empty.
  - `start(Payment $payment): PaymentStart` — builds the eSewa signed form data, or calls
    Khalti initiate and returns its `payment_url`. Throws a small gateway exception (or
    returns a failure result) on transport/API errors; never lets an HTTP error become a 500.
  - `verify(Payment $payment, array $callback): PaymentVerification` — performs all
    server-side verification for a return request; returns an outcome
    (`Succeeded` / `Pending` / `Failed` / `Refunded` / `NeedsReview` / `Invalid`) plus
    provider transaction id, raw response payload to store, a machine reason (for
    notes/logs), and a guest-safe message/code. Must not mutate the DB.
  - `reconcile(Payment $payment): PaymentVerification` — server-initiated state check with
    no callback input: eSewa calls the status API using stored payment values; Khalti calls
    lookup using the stored `provider_pidx`. Returns the same `PaymentVerification` outcome
    set (never `Invalid`, since there is no incoming callback) and is used by "Check payment
    status", expiry reconciliation, and scheduled reconciliation.
- `PaymentStart` value object: either `redirect(url)` (Khalti) or `form(action, fields)`
  (eSewa auto-submit view).
- `PaymentVerification` value object: outcome + provider transaction id + `response_payload`
  array + reason code + guest-safe message/notice code. `NeedsReview` means the provider
  reports the transaction as completed but one of our consistency checks failed (see §4);
  `Pending` means the provider says pending/unknown or was unreachable; `Invalid` means the
  incoming callback itself is malformed or fails signature verification and must not
  change the payment row.
- A tiny resolver (`PaymentGatewayManager` or method on an action) maps `PaymentProvider`
  to the adapter via Laravel's container: `EsewaGateway`, `KhaltiGateway`. Gateways use
  Laravel's `Http` client (`Http::asJson()->withHeaders([...])->timeout(...)`) and config
  from `config('services.esewa')` / `config('services.khalti')`; no new composer packages.

**eSewa adapter**

- `start`: compute `total_amount` from the stored payment amount (decimal NPR string from
  `payments.amount`, e.g. `"290000.00"`), `transaction_uuid = payment.transaction_uuid`,
  `product_code = config product code`; `amount = total_amount`, `tax_amount = "0"`,
  `product_service_charge = "0"`, `product_delivery_charge = "0"`; `success_url` and
  `failure_url` both point to our eSewa return route with
  `?transaction_uuid={payment.transaction_uuid}` (so the return can locate the payment even
  if payload decoding fails); `signed_field_names = "total_amount,transaction_uuid,product_code"`;
  `signature = base64(HMAC-SHA256("total_amount=...,transaction_uuid=...,product_code=...", secret))`.
  Store those fields (no secret) in `request_payload`. Return `form(action, fields)` where
  `action = rtrim(base_url, '/').'/api/epay/main/v2/form'`.
- `verify`: if callback `data` is absent (the guest came back through `failure_url`),
  delegate to `reconcile($payment)` so the status API decides the truth; never confirm from
  the bare failure redirect. If `data` is present: strict base64 decode to JSON array; read
  `signature` from the decoded payload (fall back to a `signature` query param if present);
  reconstruct the message from `signed_field_names` in order using decoded fields (this
  includes `signed_field_names` itself when listed, matching the documented response) and
  compare with `hash_equals`.
  - Malformed base64/JSON, missing signed fields, or signature mismatch → `Invalid` (do not
    call the status API, do not modify the payment, log a warning with the raw query for
    audit).
  - Valid signed payload with `status !== 'COMPLETE'` → `Failed`.
  - Valid signed `COMPLETE` whose decoded `transaction_uuid`, `product_code`, or
    `total_amount` (commas stripped, compared as decimal) does not match the stored payment
    / configured product code → `NeedsReview`.
  - Valid signed `COMPLETE` with matching fields → call status API
    `GET {base}/api/epay/transaction/status/?product_code=...&total_amount=...&transaction_uuid=...`
    using stored payment values; accept `Succeeded` only when returned status is `COMPLETE`
    and returned product code / transaction uuid / total amount all match the payment and
    `ref_id` is stored as `provider_transaction_id` (or `transaction_code` if `ref_id`
    empty).
  - Status API mapping: `COMPLETE` with matching fields → `Succeeded`; `COMPLETE` with a
    field/amount mismatch → `NeedsReview`; `PENDING`/`AMBIGUOUS` → `Pending`;
    `FULL_REFUND`/`PARTIAL_REFUND` → `Refunded`; `NOT_FOUND`/`CANCELED` → `Failed`;
    transport error / error object `{code: 0, error_message}` / unknown status → `Pending`
    (store what came back).
  - `response_payload` stores the decoded callback data + status API response (no secret);
    on `NeedsReview` it also records `outcome = needs_review` and a `reason` code.
- `reconcile`: call the same status API with the stored payment values and apply the same
  status API mapping above (no callback fields to check); transport/unexpected errors map
  to `Pending` so the next sweep can retry.

**Khalti adapter**

- `start`: require configured secret/base URL; build payload `return_url` =
  route('payments.khalti.return'), `website_url` = `config('app.url')`, `amount` = stored
  amount × 100 as an integer paisa value, `purchase_order_id` = payment.transaction_uuid,
  `purchase_order_name` = concise booking label (e.g. `"Booking {booking_code}"`, trimmed),
  `customer_info` = `{name, phone}` plus `email` when the booking has one. POST to
  `{base}/epayment/initiate/` with `Authorization: key <secret>` and `Accept: application/json`.
  - Success (2xx with `pidx` + `payment_url`): persist `provider_pidx` and
    `response_payload` on the payment (the action does this), return `redirect(payment_url)`.
  - Non-2xx, connection error, timeout, invalid JSON: mark the attempt `failed`, store the
    error body (or error message) in `response_payload`, return a failure result so the
    controller redirects to the confirmation page with a guest-safe error.
- `verify`: require callback `pidx`; guard that it matches the payment's stored
  `provider_pidx` (otherwise `Invalid` — the controller also resolves the payment by
  `provider_pidx`, so an unknown pidx is a 404). Call `POST {base}/epayment/lookup/` with
  `{pidx}` using the **stored** pidx, never trusting callback amounts:
  - Lookup `status === 'Completed'`, lookup `total_amount` (paisa) equals stored
    `payments.amount × 100` (exact integer comparison), and callback
    `purchase_order_id` is absent or equals `payment.transaction_uuid` → `Succeeded`
    (store lookup `transaction_id` as `provider_transaction_id`).
  - Lookup `Completed` but amount mismatch, or callback `purchase_order_id` present and
    mismatching `payment.transaction_uuid` → `NeedsReview` (`outcome = needs_review`,
    `reason` recorded).
  - Lookup mapping: `Completed` → handled above; `Pending`/`Initiated` → `Pending`;
    `Refunded`/`Partially Refunded` → `Refunded`; `Expired`/`User canceled` → `Failed`;
    transport error / error JSON / unknown status → `Pending` (store what came back).
  - Callback `status` is ignored for the decision (lookup is authoritative).
- `reconcile`: call lookup with the stored `provider_pidx` and apply the same lookup
  mapping; `Completed` with matching paisa amount → `Succeeded`, `Completed` with mismatch
  → `NeedsReview`. Payments without a stored `provider_pidx` (initiate never succeeded)
  return `Pending` without an HTTP call (initiate failure already marks them `failed`).

### 5. Actions: start, verify, reconcile, confirm

- **`StartPayment`** (`handle(Booking $booking, PaymentProvider $provider)`):
  1. If booking not payable: return a "not payable" result. If it is `pending_payment` but
     past-due, run the scoped expiry/reconcile first (which may find a verified payment and
     confirm the booking instead of expiring it); re-check the booking state.
  2. If gateway not configured: return "unavailable" result.
  3. Create the `Payment` row (§2) inside a short transaction.
  4. Call `gateway->start($payment)` outside the transaction; on failure mark payment
     `failed` with error payload; on success update `provider_pidx` / `response_payload`
     as returned. Return payment + `PaymentStart` (or failure) to the controller.
- **Outcome persistence (shared by `VerifyPayment` and `ReconcilePayment`)**: after a
  gateway result is obtained outside a transaction, run `DB::transaction`:
  1. Re-fetch the payment and its booking with `lockForUpdate()`. If the payment is already
     `success`, never downgrade or overwrite it: return the idempotent "already
     confirmed/successful" result without touching `paid_at`, payloads, notes, or booking,
     whatever the fresh outcome was.
  2. Apply outcome to the payment per §3:
     - `Invalid`: make no DB change (log only); return error result.
     - `Succeeded`: `success`, `paid_at = now()`, `provider_transaction_id`, replace
       `response_payload` (payloads contain no secrets).
     - `Pending`: `pending`, replace `response_payload`.
     - `NeedsReview`: `pending`, replace `response_payload` (including `outcome` and
       `reason`), and append a review line to `bookings.notes` **once** (dedupe via a
       payment-specific marker in `notes`, e.g. `[payment:{id}:review]`, so replayed
       callbacks/sweeps never duplicate it); return review result.
     - `Failed`: `failed`, replace `response_payload`.
     - `Refunded`: `refunded`, replace `response_payload`.
  3. If outcome is `Succeeded`:
     - Booking `pending_payment`: set `confirmed`, `confirmed_at = now()`,
       `cancelled_at = null` (keep `expires_at` as the historical hold deadline). Slots stay.
     - Any other booking status (`confirmed`, `expired`, `cancelled`, `rejected`,
       `pending_approval`): leave the status untouched and append a clearly marked note to
       `bookings.notes` once (payment-specific marker, e.g. `[payment:{id}:verified]`),
       e.g. "Verified {provider} payment #{id} after booking status became {status}; manual
       follow-up required (possible refund or rebooking)." This is how late or duplicate
       money is surfaced in the existing admin booking/payment screens.
  4. Return outcome, payment, whether this call confirmed the booking, and a guest-safe
     message/notice code; the controller redirects to the confirmation page with a flash.
- **`VerifyPayment`** (`handle(Payment $payment, array $callback)`):
  1. If payment already `success`: return idempotent "already confirmed" without calling
     the gateway or changing anything.
  2. Call `gateway->verify($payment, $callback)` outside any DB transaction (network calls
     must not hold locks), then persist via the shared outcome step above.
- **`ReconcilePayment`** (`handle(Payment $payment)`): server-initiated version for expiry,
  scheduled sweep, and Check payment status. If payment is already `success` (or flagged
  NeedsReview) return idempotent result without an HTTP call; otherwise call
  `gateway->reconcile($payment)` outside a transaction and persist via the shared step.
- **`ReconcileBookingPayments`** (`handle(Booking $booking)`): for the Check payment status
  button. Reloads the booking; collects its outstanding attempts (`status` in `initiated`,
  `pending`, excluding NeedsReview-flagged ones); returns "no outstanding attempts" if
  none. Calls `ReconcilePayment` for each, then re-reads booking/payments and summarizes:
  confirmed now / still waiting / needs review / error, for one guest-safe flash.
- **Concurrency**: verify/reconcile only confirms bookings still `pending_payment`; expiry
  only expires bookings still `pending_payment` past `expires_at`. Whichever transaction
  commits first wins; the other sees the new status and takes its non-confirming /
  non-expiring branch. Booking confirmation and payment success are written in the same
  transaction, so a crash can never leave a confirmed booking without its successful
  payment or vice versa.

### 6. Expiry of unpaid holds and reconciliation

- **`ExpireUnpaidBookings`** (`handle(?Banquet $banquet = null, ?string $eventDate = null, ?Booking $booking = null): int`):
  - Find `pending_payment` bookings with non-null `expires_at <= now()` (optionally scoped
    to banquet, `event_date`, and/or a single booking).
  - For each candidate booking:
    1. Reconcile its outstanding attempts (`initiated`/`pending`, excluding NeedsReview-
       flagged payments) via `ReconcilePayment`, outside any DB transaction. If one
       verifies `Succeeded`, `ReconcilePayment` has already confirmed the booking in its
       own transaction, so expiry skips it.
    2. In its own `DB::transaction`, re-fetch the booking with `lockForUpdate()`. If it is
       still `pending_payment` and still past-due, set `status = expired` and delete its
       `booking_slots` rows. Keep `cancelled_at` null and leave `notes` untouched (unless
       reconciliation itself appended a note, which only happens for a verified success on
       a non-pending booking).
    3. If reconciliation returned `Pending` or the provider was unreachable, still expire
       the hold; the scheduled reconcile below can later discover a verified payment and
       annotate the expired booking. Exceptions for one booking are logged and the sweep
       continues.
  - Returns number expired; idempotent (second run returns 0 for already-expired rows).
- **`ReconcileExpiredBookingPayments`** (scheduled reconciliation): find outstanding
  payments (`initiated`/`pending`, not NeedsReview-flagged) whose booking is `expired` and
  was updated within the last `config('payments.reconcile_hours', 24)` hours; call
  `ReconcilePayment` for each. A verified success records the payment `success` and appends
  the late-payment note to the expired booking once; a failed/refunded lookup records the
  payment status. Returns counts (checked / updated); idempotent and safe to run alongside
  expiry/verify because of the transactional guards.
- **Console commands** (registered in `routes/console.php`, either command classes or
  closures): `bookings:expire` calls `ExpireUnpaidBookings` and prints the expired count;
  `payments:reconcile` calls `ReconcileExpiredBookingPayments` and prints the summary.
- **Schedule:** in `routes/console.php`,
  `Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();` and
  `Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();`.
- **Availability read:** `AvailabilityService::calendar` excludes `booking_slots` rows
  whose booking is a past-due `pending_payment` hold (`status = pending_payment` and
  `expires_at <= now()`), so a hold that just lapsed shows free immediately, even before
  the scheduler runs. `forDate`/`isOptionAvailable` inherit this.
- **Booking creation:** `CreateBooking` calls `ExpireUnpaidBookings::handle($banquet,
  $eventDate)` **before** opening its retry transaction (network calls must not run inside
  a DB transaction). That call reconciles outstanding attempts on past-due holds for that
  venue/date and expires stale unpaid holds; if reconciliation confirms a hold's payment,
  availability then correctly sees the slot taken and the new booking receives the normal
  `SlotUnavailableException`. The retry transaction then runs the availability check and
  inserts with the existing unique-constraint handling. A past-due hold in the brief window
  before this runs is treated as free by availability reads (browser view only); no
  double-booking is possible because expiry/reconcile runs first and the unique index
  remains the backstop.
- Seeded `TB-DEMO-002` is `pending_payment` with a 30-minute expiry from seeding; it
  naturally exercises expiry without special-casing.

### 7. Routes and controllers

Public routes in `routes/web.php` (no auth middleware), alongside the Phase 4 routes:

- `POST /bookings/{booking:booking_code}/pay/{provider}` → `Site\PaymentController@start`,
  name `bookings.pay`, `throttle:15,1`. `provider` must be a `PaymentProvider` value; any
  other value 404s. CSRF-protected. Response is either an external redirect (Khalti) or the
  eSewa auto-submit view, or a redirect back to `bookings.show` with an error flash.
- `GET /payments/esewa/return` → `Site\PaymentController@esewaReturn`, name
  `payments.esewa.return`. Reads `transaction_uuid` query param to locate the payment
  (`provider = esewa`); missing/unknown → 404. If the query has `data`, calls
  `VerifyPayment` with the request's `data` (and optional `signature`); if `data` is absent
  (the `failure_url` path), calls `ReconcilePayment` so the status API decides, never
  confirming from the bare redirect. Redirects to `bookings.show` with flash.
- `GET /payments/khalti/return` → `Site\PaymentController@khaltiReturn`, name
  `payments.khalti.return`. Reads `pidx` and locates the payment by
  `provider_pidx` + `provider = khalti`; missing/unknown → 404. Calls `VerifyPayment` with
  the query parameters and redirects to `bookings.show` with flash.
- `POST /bookings/{booking:booking_code}/check-payment` → `Site\PaymentController@checkPayment`,
  name `bookings.check-payment`, `throttle:10,1`, CSRF-protected. Calls
  `ReconcileBookingPayments` for that booking and redirects to `bookings.show` with flash.

Controller stays thin: resolve provider/payment/booking, call one action, choose view or
redirect. No gateway HTTP or DB logic in the controller. Return routes carry no secret
data; payment lookup uses stored provider ids, and guest-facing flashes never expose raw
provider payloads.

**Guest flash states** on the confirmation page (`session('status')` already rendered; add
`session('error')` rendering and reuse the existing styles):

- Payment verified & booking confirmed → success flash ("Payment received. Your booking is
  confirmed.").
- Payment still pending / verification inconclusive → warning flash ("We're waiting for
  payment confirmation. Press Check payment status in a moment; if you paid, do not pay
  again.").
- Payment requires review (provider reports completed but consistency check failed) →
  warning flash telling the guest the payment is being reviewed and the venue will contact
  them, and not to pay again.
- Invalid/tampered eSewa callback → error flash ("We couldn't verify the payment response.
  If you paid, press Check payment status..."); payment row untouched; booking remains
  `pending_payment` until expiry.
- Failed/cancelled/expired/unconfigured → error flash with a safe message; booking remains
  `pending_payment` until expiry (retry is possible while held unless NeedsReview-flagged).
- Paid after hold expired / duplicate payment → success plus a notice that the venue will
  contact them; booking stays non-confirmed unless it was already confirmed.
- Check payment status results → one flash for: now confirmed / still waiting / needs
  review / no outstanding payment attempt / check failed (provider unreachable).

### 8. Views (Blade + Tailwind, mobile-first)

- **Confirmation page (`resources/views/site/bookings/show.blade.php`)**:
  - Keep the booking summary and pricing breakdown.
  - `pending_payment` (hold active):
    - No NeedsReview attempt: replace the "online payment is not collected yet" copy
      with a payment panel: amount due, "Hold expires at {time}" (formatted from
      `expires_at`), one button per configured gateway (`Pay NPR … with eSewa` / `… with
      Khalti`), each a POST form with `@csrf` to `bookings.pay`, plus a clear note for any
      unconfigured gateway ("eSewa payment is currently unavailable.") or, if neither is
      configured, a message to contact the venue. If the booking has any outstanding
      payment attempt (`initiated`/`pending`, not NeedsReview), also show a **Check payment
      status** POST form (`@csrf`, `bookings.check-payment`) so the guest can re-verify
      instead of paying again. Keep call/contact actions as secondary.
    - Has a NeedsReview-flagged attempt: show a prominent "Payment under review" notice
      (the venue will contact you; do not pay again) and suppress the pay buttons and the
      Check payment status button for that booking.
  - Past-due `pending_payment` shown before the scheduler ran: show the expired-hold state
    (same as `expired`) rather than pay buttons.
  - `confirmed`: show "Payment received — booking confirmed" confirmation block; no pay
    buttons.
  - `expired`: "This hold expired and the slot was released" with a link to rebook the
    venue (`bookings.create` or venue page); mention contacting the venue if the guest
    believes they paid.
  - `pending_approval`/`rejected`/`cancelled`: status-appropriate copy, no pay buttons.
  - Keep `noindex,nofollow`, masked phone/email, and district badge.
- **`site/payments/redirect.blade.php`**: minimal eSewa hand-off page with a hidden-input
  form (`action` = configured eSewa form URL) auto-submitted on load (Alpine `x-init` or
  inline script) with a visible fallback "Continue to eSewa" submit button for no-JS/if
  auto-submit fails; `noindex,nofollow`; no secret values in the HTML (only the signed
  form fields, which eSewa requires).
- Admin screens need no structural change: `pending_payment` and `expired` already have
  badge colours in `resources/views/components/admin/status-badge.blade.php`, payment
  detail already shows pidx/provider id/payloads, and booking detail already shows
  `expires_at` and payment records. New notes written by late payments appear in the
  existing internal notes block.

### 9. Config and environment

- `config/services.php` adds:
  - `esewa`: `base_url` (`ESEWA_BASE_URL`, default `https://rc-epay.esewa.com.np`),
    `product_code` (`ESEWA_PRODUCT_CODE`), `secret_key` (`ESEWA_SECRET_KEY`).
  - `khalti`: `base_url` (`KHALTI_BASE_URL`, default `https://dev.khalti.com/api/v2`),
    `secret_key` (`KHALTI_SECRET_KEY`).
- `config/booking.php`: `hold_minutes` from `BOOKING_HOLD_MINUTES` (default 30).
- `config/payments.php`: `reconcile_hours` from `PAYMENT_RECONCILE_HOURS` (default 24) for
  the expired-booking reconcile lookback window.
- `.env.example`: add the keys above with blank secrets and a comment that sandbox values
  belong in the local `.env` only (do not paste sandbox/production keys into the repo).
- `phpunit.xml`: add dummy test values (`ESEWA_PRODUCT_CODE=EPAYTEST`,
  `ESEWA_SECRET_KEY=test-esewa-secret`, `ESEWA_BASE_URL=https://rc-epay.esewa.com.np`,
  `KHALTI_BASE_URL=https://dev.khalti.com/api/v2`, `KHALTI_SECRET_KEY=test-khalti-secret`)
  so tests are deterministic and never touch real credentials; tests that exercise
  unconfigured behaviour override config with `Config::set(...)`.
- Gateway adapter constructs URLs from config at call time (not cached in singletons) so
  tests can change config per case and production can change env without code changes.

### 10. Tests (Arrange–Act–Assert, one behaviour per test)

- **Unit**
  - eSewa signature builder/verifier: request signature matches an independently computed
    HMAC; callback signature over `signed_field_names` passes, tampered field/signature
    fails (`Invalid`); amount strings with commas compare numerically; paisa conversion for
    Khalti (whole-rupee and `.50` totals) is exact.
  - Amount/field mismatch guards, status mappings (`Succeeded`/`Pending`/`Failed`/
    `Refunded`/`NeedsReview`/`Invalid`), and `reconcile` mappings for both adapters.
- **Feature — booking creation/availability/expiry**
  - `BookingFlowTest` updates: new booking is `pending_payment`, `expires_at` ≈
    now + 30 min (frozen time), slot(s) held; flash/confirmation page reflects payment
    needed. Existing double-booking/validation tests stay green.
  - Expiry command/action (`Http::fake()`): past-due `pending_payment` with no payment →
    `expired` and slots deleted; past-due with outstanding attempt where provider is
    pending/not-found/unreachable → still expires; past-due with outstanding attempt where
    provider verifies COMPLETE/Completed with matching amount → booking `confirmed`, not
    expired, slots kept; unexpired hold, `pending_approval`, `confirmed` bookings
    untouched; idempotent; slot becomes available and rebookable afterwards.
  - Availability ignores a past-due unpaid hold even before the command runs; creating a
    new booking for that date succeeds and replaces the stale hold when provider has not
    verified its payment. If provider verifies the past-due hold's payment during the
    scoped reconcile, that booking is confirmed and the new booking is refused with
    `SlotUnavailableException` without double-booking the slot.
- **Feature — eSewa**
  - Start: creates `initiated` payment with UUID, renders auto-submit form with expected
    fields and valid signature, success/failure URLs carry the transaction UUID; expired or
    non-payable booking refused; unconfigured gateway gives friendly message.
  - Return: valid signed COMPLETE + status API COMPLETE and matching amount → payment
    `success`, `paid_at` set, provider id stored, booking `confirmed` with `confirmed_at`,
    slots kept; redirect to confirmation page shows confirmed.
  - Replaying the same return does not change `paid_at`/status again, does not re-confirm,
    and does not duplicate booking notes.
  - Tampered/invalid signature or malformed `data` → `Invalid`: not confirmed, payment
    status untouched (e.g. stays `initiated`), error flash, status API not called.
  - Valid signed COMPLETE with amount/uuid/product mismatch (or status API COMPLETE with
    mismatched fields) → `NeedsReview`: payment recorded `pending` with needs-review
    marker, one internal booking note, booking not confirmed, guest told it is being
    reviewed; replay does not duplicate the note.
  - Status API PENDING or timeout/error → payment `pending`, booking stays
    `pending_payment`; NOT_FOUND/CANCELED/FAILED callback → `failed`; FULL_REFUND →
    `refunded`.
  - `failure_url` return (no `data`) → calls reconcile/status API rather than failing or
    confirming blindly: COMPLETE+matching confirms, NOT_FOUND/PENDING maps accordingly.
  - Payment verified after hold expired → payment `success`, booking stays `expired`,
    single internal note, guest told venue will follow up.
- **Feature — Khalti**
  - Start: calls initiate with paisa amount, UUID as `purchase_order_id`, return URL, customer
    info; stores pidx + response; redirects to returned `payment_url`; non-2xx/timeout marks
    attempt `failed` and redirects back with error; unconfigured gateway message.
  - Return: lookup Completed + matching paisa total → success + confirm; lookup Pending →
    pending, not confirmed; User canceled/Expired → failed; Refunded → refunded; lookup
    error → pending; unknown pidx → 404; replay idempotent.
  - Lookup Completed with amount mismatch, or callback `purchase_order_id` mismatch →
    `NeedsReview`: payment `pending`, single booking note, not confirmed, guest review
    flash; replay does not duplicate the note.
  - Payment verified after hold expired → payment `success`, booking stays `expired`,
    single internal note.
- **Feature — check payment status and scheduled reconciliation**
  - Check payment status route/button: pending `pending_payment` booking with outstanding
    attempt and provider Completed → confirmed with success flash; provider still pending →
    warning flash and booking stays pending; provider reports NeedsReview → review flash and
    note once; booking with no outstanding attempts → safe "no pending payment" flash;
    NeedsReview-flagged booking exposes no button.
  - Scheduled `payments:reconcile`: expired booking with outstanding attempt where provider
    verifies Completed/COMPLETE with matching amount → payment `success`, booking stays
    `expired`, note appended once; rerun is idempotent (no duplicate note/call for already
    successful payments); attempts on expired bookings older than the lookback window are
    skipped; pending-payment and confirmed bookings are not touched by this sweep.
- **Feature — display/status**
  - Confirmation page: pay buttons only for configured gateways while `pending_payment`;
    Check payment status button shown only when an outstanding attempt exists; NeedsReview
    notice suppresses pay/check buttons; past-due pending_payment shows expired state; no
    pay buttons when confirmed/expired/pending_approval/cancelled; expired copy and
    rebook link; `session('error')` rendered.
  - Existing admin payment/booking tests remain green; new statuses render with the
    status-badge component (pending_payment amber, expired stone); appended notes show in
    admin booking detail.

## Calls made in this document (check these)

- Hold window 30 minutes, configurable via `BOOKING_HOLD_MINUTES`; booking stays
  `pending_payment` (not `expired`) until the expiry action marks it, even if `expires_at`
  has just passed and the sweep has not run yet. If payment verifies while the booking is
  still `pending_payment`, it confirms; if already `expired`, the payment is recorded
  truthfully and flagged in booking notes for manual follow-up.
- Lost returns are reconciled, not dropped: expiry reconciles outstanding attempts before
  expiring, the guest can press Check payment status while `pending_payment`, and a
  scheduled `payments:reconcile` re-checks expired bookings' outstanding attempts from the
  last 24 hours (`PAYMENT_RECONCILE_HOURS`) every 10 minutes. If the provider is unreachable
  or still pending at expiry time, the hold still expires; later discovery records success
  + a booking note. Page loads (GET) never make provider calls.
- Check payment status is a throttled POST route/button shown only when the booking is
  `pending_payment` with an outstanding attempt; the action itself is safe on any booking
  (it records findings, never changes a non-`pending_payment` booking's status).
- Provider-completed but failed our amount/field/consistency checks = `NeedsReview`:
  recorded as payment `pending` with an outcome marker + one internal booking note, never
  confirmed and never marked `failed`, never auto-refunded; the confirmation page shows an
  under-review notice and suppresses pay/check buttons so the guest is not prompted to pay
  twice. Replayed callbacks/sweeps never duplicate notes (payment-specific markers in
  `bookings.notes`).
- An invalid/tampered eSewa return signature (or malformed `data`) = `Invalid`: no payment
  or booking change, no status API call, error flash + log. An eSewa `failure_url` hit (no
  `data`) = reconcile through the status API rather than trusting or discarding it.
- Full booking total is charged in one payment (no deposits).
- Payment attempts are append-only; retries create new attempts (`transaction_uuid` per
  attempt); only `provider_pidx` is looked up on Khalti returns.
- eSewa returns use one URL for success and failure with our `transaction_uuid` in the
  query string; verification requires a valid signed payload + status API `COMPLETE`
  (failure return without `data` goes straight to the status API).
- Only configured gateways show pay buttons; unconfigured ones show an unavailable note.
- Late or duplicate verified payments are recorded and annotated in internal booking notes,
  never auto-refunded or auto-rebooked.
- eSewa base URL defaults to `rc-epay.esewa.com.np` (same host as the form) and is
  env-configurable in case sandbox status lives on `rc.esewa.com.np`.

## Left to the builder

- Exact class/file names where this doc says "builder's call" (`App\Payments` layout, DTO
  names, outcome enum names, controller method names, command class vs closure, whether
  NotesReview state lives as a helper on `Payment`).
- Exact copy, button styling, icon choices, and layout of the payment panel, Check payment
  status button, under-review notice, and eSewa hand-off page, using the existing design
  tokens/components.
- Guest-safe message wording for each failure/pending/review/expired/check-status case.
- HTTP client timeout/retry values for gateway initiate, verify, lookup, and status calls
  (keep short; no retries that could duplicate an initiate call).
- Exact `booking.notes` wording and the one-time marker format for late/duplicate verified
  payments and NeedsReview notes.
- Whether to include `cancelled`/`rejected` bookings in the scheduled reconcile lookback
  (spec requires at least `expired`; adding them is optional if cheap and safe).
- Whether to expose a small "latest payment attempt" hint on the confirmation page; not
  required.
- Test file split/naming and additional edge tests beyond the listed behaviours.
- Live sandbox smoke steps and which host value works for eSewa status in the sandbox.
