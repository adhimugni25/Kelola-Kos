# Booking Payment Step Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a dedicated payment step to room booking so a logged-in resident chooses a grouped payment channel and sees its payment details before the lease and invoice are created.

**Architecture:** Extend the existing session-backed booking wizard. Add a `payment`/`storePayment` step that validates an active `PaymentChannel` belonging to the selected kost or platform, stores only its ID in the booking draft, and moves lease/invoice creation to the final confirmation after payment selection. Preserve the existing invoice proof-upload and manager verification flow.

**Tech Stack:** Laravel 13, PHP 8.3+, Blade, Tailwind CSS, Eloquent, PHPUnit, Vite.

**Spec:** `docs/superpowers/specs/2026-11-14-booking-payment-step-design.md`

## Global Constraints

- Login is required before room booking.
- Booking steps are Identitas → Kamar → Layanan → Durasi → Tinjau → Bayar.
- Payment categories are Bank, E-wallet, and QRIS; existing `PaymentChannelType` values remain the source of truth.
- Payment channel data comes from `payment_channels`; no hard-coded account details in Blade.
- Store only `payment_channel_id` in the session draft; never store card, PIN, OTP, or wallet credentials.
- Create lease and invoice only after a valid active payment channel is selected.
- Lock and re-check room availability in the final database transaction.
- Do not change package subscription payment flow, existing invoices, leases, or payment verification behavior.
- Avoid schema changes unless tests prove an existing column is insufficient.

## Files and Responsibilities

- `routes/web.php`: add booking payment GET/POST routes.
- `app/Http/Controllers/Resident/BookingController.php`: load grouped channels, validate the selected channel, carry the draft, and create the final invoice with the selected channel context.
- `resources/views/resident/booking/steps.blade.php`: add the payment step to the progress indicator.
- `resources/views/resident/booking/payment.blade.php`: render accessible category tabs/filters, channel cards, account details, instructions, and final confirmation.
- `resources/views/resident/booking/review.blade.php`: change the final action to continue to payment rather than create the lease.
- `app/Models/Invoice.php` and related payment model/controller: verify whether the selected channel is already represented by the first payment/proof flow; modify only if the current domain needs a safe persisted association.
- `tests/Feature/ResidentBookingTest.php`: prove navigation, validation, channel isolation, final creation, and race-safe rejection.
- `tests/Feature/PaymentChannelTest.php`: preserve existing manager/admin channel behavior and add any necessary channel display coverage.

## Review Focus

- A channel from another kost or an inactive channel cannot be selected; cover in `ResidentBookingTest`.
- A booking cannot reach final confirmation without selecting a channel; cover redirect and validation behavior.
- A room that becomes unavailable between selection and final confirmation creates no lease/invoice; cover with the existing transaction/race test pattern.
- A kost with no active payment channels gives a clear blocked state rather than an unusable empty form; cover the payment page.
- Existing QR/proof upload and manager review remain compatible after the new step; run relevant payment tests.

---

### Task 1: Add the payment step contract and navigation

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/Resident/BookingController.php`
- Modify: `resources/views/resident/booking/steps.blade.php`
- Create: `resources/views/resident/booking/payment.blade.php`
- Modify: `tests/Feature/ResidentBookingTest.php`

**Interfaces:**
- `BookingController::payment(Kost $kost): View|RedirectResponse` loads active channels for the current kost/platform and the selected draft channel.
- `BookingController::storePayment(Request $request, Kost $kost): RedirectResponse` validates `payment_channel_id`, stores it in the draft, and redirects to final booking confirmation.
- Routes are named `resident.book.payment` and `resident.book.payment.store`.

- [ ] **Step 1: Write failing feature tests**

  Add tests that a completed duration draft can open the payment page, the page groups channels by `PaymentChannelType`, and a valid selected channel is stored before final confirmation. Add tests for no channels and an invalid/inactive/other-kost channel.

- [ ] **Step 2: Run focused tests and verify RED**

  Run: `php artisan test --compact tests/Feature/ResidentBookingTest.php --filter='payment|channel'`

  Expected: FAIL because payment routes, controller methods, and view do not exist.

- [ ] **Step 3: Implement payment navigation and validation**

  Add the GET/POST routes under the authenticated resident booking group. In `payment()`, require identity, room, services, duration, and pay mode in order; query only active channels allowed for the kost/platform, ordered by type and sort order; pass grouped channels and the selected ID to the view. In `storePayment()`, validate the selected ID against active allowed channels, save only the integer ID to the draft, and redirect to the final confirmation endpoint.

- [ ] **Step 4: Build the accessible payment view**

  Render category controls for Bank, E-wallet, and QRIS, channel cards using radio inputs, provider/label, account number, account name, instructions, and QR preview when `qrDataUri()` is available. Include clear empty-state copy, a back link to review, keyboard-visible focus styling, and a submit button disabled by HTML until a channel is selected.

- [ ] **Step 5: Run focused tests and verify GREEN**

  Run: `php artisan test --compact tests/Feature/ResidentBookingTest.php --filter='payment|channel'`

  Expected: all new payment-step tests pass.

### Task 2: Move lease/invoice creation behind payment selection

**Files:**
- Modify: `app/Http/Controllers/Resident/BookingController.php`
- Modify: `resources/views/resident/booking/review.blade.php`
- Modify: `resources/views/resident/booking/steps.blade.php`
- Modify: `tests/Feature/ResidentBookingTest.php`

**Interfaces:**
- Review submits to the payment step, not directly to `confirm()`.
- Final confirmation requires a valid `payment_channel_id` in the draft and creates exactly one pending lease and one invoice.

- [ ] **Step 1: Write failing regression tests**

  Assert review does not create a lease or invoice. Assert final confirmation without a payment selection redirects to payment. Assert final confirmation with a valid channel preserves room, duration, pay mode, selected services, and creates the same invoice items/total as before.

- [ ] **Step 2: Run tests and verify RED**

  Run: `php artisan test --compact tests/Feature/ResidentBookingTest.php --filter='review|confirm|invoice'`

  Expected: FAIL because review currently confirms directly and final confirmation does not require a selected channel.

- [ ] **Step 3: Change review and final confirmation flow**

  Change the review form action to the payment route. Add a guard in `confirm()` requiring the draft channel, validate the active allowed channel again inside the final transaction, and retain the existing row lock and room availability checks. Keep invoice generation and service subscription creation unchanged except for passing the selected channel into the persisted payment/invoice context if the existing schema supports it.

- [ ] **Step 4: Verify no partial transaction on unavailable room**

  Ensure any `ValidationException` during the locked final transaction rolls back resident, lease, service subscription, invoice, and room status changes. Add or update the test to assert zero new lease/invoice records after the rejection.

- [ ] **Step 5: Run focused booking tests and verify GREEN**

  Run: `php artisan test --compact tests/Feature/ResidentBookingTest.php`

  Expected: all booking tests pass, including existing booking behavior and new payment gating.

### Task 3: Persist and display selected payment context safely

**Files:**
- Inspect/modify: `app/Models/Invoice.php`, payment models, invoice/payment migrations, resident invoice views/controllers as required by existing structure.
- Modify: `resources/views/resident/invoices/show.blade.php` only if the selected channel is available in the persisted payment context.
- Test: `tests/Feature/ResidentBookingTest.php`, `tests/Feature/InvoicePaymentTest.php`, `tests/Feature/PaymentChannelTest.php`.

**Interfaces:**
- The selected channel must remain visible to the resident and manager wherever existing payment instructions/proof review expects it.
- No sensitive payment credential is persisted beyond the configured channel details.

- [ ] **Step 1: Inspect current invoice/payment persistence before editing schema**

  Confirm whether `payments.payment_channel_id` or an equivalent existing association already records the selected channel. If it does, use it. If it does not, document the minimum migration required before adding one; do not modify an existing production migration.

- [ ] **Step 2: Write failing persistence/display test if needed**

  Assert the selected bank/channel remains identifiable after redirecting to the invoice and is available to manager payment review. Assert QR instructions still render from the selected channel.

- [ ] **Step 3: Implement the smallest persistence change**

  Prefer creating the first payment/proof record with the selected channel association only when that matches the current payment domain. Otherwise add a nullable foreign key through a new migration and update fillable/relations. Keep old invoices and payments backward compatible.

- [ ] **Step 4: Run payment and invoice tests**

  Run: `php artisan test --compact tests/Feature/InvoicePaymentTest.php tests/Feature/PaymentChannelTest.php tests/Feature/ResidentBookingTest.php`

  Expected: all tests pass and selected channel details remain available.

### Task 4: UI refinement and full verification

**Files:**
- Modify: payment/review/steps Blade views as needed for responsive polish.
- Modify: `resources/css/app.css` only if existing tokens/classes cannot support the cards.
- Test: relevant feature tests and frontend build.

- [ ] **Step 1: Add UI assertions**

  Assert labels for Bank, E-wallet, QRIS, account number, account owner, and the final payment action appear in the payment page; assert no payment credentials are rendered in hidden fields or page copy.

- [ ] **Step 2: Run formatting and focused verification**

  Run: `vendor/bin/pint --test app/Http/Controllers/Resident/BookingController.php app/Models/Invoice.php tests/Feature/ResidentBookingTest.php`

  Run: `npm run build`

  Run: `php artisan test --compact tests/Feature/ResidentBookingTest.php tests/Feature/InvoicePaymentTest.php tests/Feature/PaymentChannelTest.php`

- [ ] **Step 3: Run full regression and diff checks**

  Run: `php artisan test --compact`

  Run: `git diff --check`

  Expected: all tests pass and no whitespace errors.
