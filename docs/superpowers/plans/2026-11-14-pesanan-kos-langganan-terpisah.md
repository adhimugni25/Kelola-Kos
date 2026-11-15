# Separate Order Contact from Manager Account Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** On approval, create the ordered kost and its subscription immediately while keeping the order email as contact and leaving manager account creation to the superadmin's Managers screen.

**Architecture:** Keep the existing order, kost, and subscription records. Refactor the transactional approval service to create the kost and call `KostSubscriptionService::startForOrder()` without creating users or activation tokens. Adjust approval mail and admin order detail copy so they describe the approved subscription and separate manager creation.

**Tech Stack:** Laravel 13, Eloquent, Laravel Mail, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-14-pesanan-kos-langganan-terpisah-design.md`

## Global Constraints

- Order email remains contact information only; it must not become the manager account email automatically.
- Manager accounts continue to be created separately by superadmin through the Managers area.
- Approval creates the kost and starts its subscription in one database transaction.
- Approval remains idempotent; repeated approval must not duplicate kosts or subscriptions.
- Do not mutate already approved orders or add a backfill.
- Keep existing schema and unrelated work untouched.

## Review Focus

- Duplicate approval does not create duplicate kosts or subscriptions; covered by approval idempotency test.
- Existing user uses the order contact email; approval must still succeed and must not alter that user; covered in PlanOrderTest.
- Kost already has a current subscription; the existing service must extend from its end date; covered by existing subscription service tests plus approval-level coverage if practical.
- Mail delivery failure does not roll back approved order/kost/subscription; verify current controller behavior and related test.
- Legacy approved orders without subscriptions are not backfilled; no mutation command or migration is introduced.

---

### Task 1: Move subscription creation into order approval

**Files:**
- Modify: `app/Services/PlanOrderApproval.php`
- Modify: `tests/Feature/PlanOrderTest.php`

**Interfaces:**
- Consumes: `KostSubscriptionService::startForOrder(PlanOrder $order): KostSubscription`.
- Produces: `approve()` persists approved order, newly created kost, and active subscription atomically; it does not create manager users or activation records.

- [ ] **Step 1: Rewrite approval feature assertions first**

  Change `test_approval_creates_manager_kost_activation_and_sends_email` to assert that approval creates a kost and active subscription linked to the order, preserves `siti@example.test` only in `plan_orders.email`, and does not create a manager user or account activation. Update the duplicate approval test to assert exactly one kost and one subscription and no user/activation.

- [ ] **Step 2: Run focused tests and verify RED**

  Run: `php artisan test --compact tests/Feature/PlanOrderTest.php --filter='approval_creates|double_approval'`

  Expected: FAIL because current approval still creates a manager/activation and does not create the subscription.

- [ ] **Step 3: Refactor `PlanOrderApproval::approve()`**

  Remove `UserRole`, user-creation, email-conflict rejection, and activation issuance from approval. Continue creating the kost and setting `kost_id`/review fields. After setting the order to approved within the existing transaction, call `KostSubscriptionService::startForOrder($locked)` and return the refreshed order; keep token fields out of the result shape.

- [ ] **Step 4: Run focused approval tests and verify GREEN**

  Run: `php artisan test --compact tests/Feature/PlanOrderTest.php --filter='approval_creates|double_approval|approval_refuses_existing_email'`

  Expected: updated approval tests pass; replace the old existing-email-refusal test with a test proving the contact email may already belong to another user and approval still leaves that user's role/password unchanged.

### Task 2: Align confirmation messaging and admin workflow

**Files:**
- Modify: `app/Http/Controllers/Admin/PlanOrderController.php`
- Modify: `app/Mail/PlanOrderApprovedMail.php`
- Modify: `resources/views/emails/plan-order-approved.blade.php` (or the actual view path identified in the class)
- Modify: `resources/views/admin/orders/show.blade.php`
- Modify: `tests/Feature/PlanOrderTest.php`

**Interfaces:**
- Consumes: approved order with `kost` and `subscription` relations; order contact remains `email`.
- Produces: approval response and message direct superadmin to create/link an account separately; order confirmation mail confirms payment/approval but contains no account-activation URL or token.

- [ ] **Step 1: Add failing assertions for order mail and admin detail**

  Assert the approved email uses the order contact address and contains no activation link/token instruction. Assert admin order detail shows the created kost and its active subscription and tells the admin to create a manager through the Managers menu.

- [ ] **Step 2: Run focused tests and verify RED**

  Run: `php artisan test --compact tests/Feature/PlanOrderTest.php --filter='approval|order_detail'`

  Expected: FAIL on legacy activation messaging or missing subscription/manager guidance.

- [ ] **Step 3: Update approval notification and admin detail copy**

  Remove activation token/expiry from the approval email contract; show plan, amount, and confirmation that the kos subscription is active. In admin order detail, display the created kos/subscription and provide the existing Managers route as the next action. Keep the email recipient as the order contact.

- [ ] **Step 4: Run PlanOrderTest and relevant admin tests**

  Run: `php artisan test --compact tests/Feature/PlanOrderTest.php tests/Feature/SubscriptionDisplayTest.php`

  Expected: all tests pass and no order approval flow expects a created user or activation.

### Task 3: Full regression verification

**Files:**
- Verify only: complete test suite and formatting.

- [ ] **Step 1: Search for stale approval activation assumptions**

  Run: `rg "PlanOrderApprovedMail|activation.*order|startForOrder|order->user" app resources tests`

  Expected: order approval uses the contact mail only; activation remains used by independent account activation flows and no longer gates subscription start.

- [ ] **Step 2: Run the full suite**

  Run: `php artisan test --compact`

  Expected: all tests pass.

- [ ] **Step 3: Run formatting and diff checks**

  Run: `vendor/bin/pint --test app/Services/PlanOrderApproval.php app/Http/Controllers/Admin/PlanOrderController.php app/Mail/PlanOrderApprovedMail.php tests/Feature/PlanOrderTest.php`

  Expected: Pint reports no changes required.

  Run: `git diff --check`

  Expected: no whitespace errors.
