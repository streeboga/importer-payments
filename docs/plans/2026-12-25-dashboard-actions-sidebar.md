# Dashboard Actions and Sidebar Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a public light pastel dashboard with a reusable right sidebar, fake-bank top-up, test-deal creation, complete payment scenarios, and clear local startup instructions.

**Architecture:** Keep Laravel boundaries as `Controller → Service → Repository → Model → DB`. New write actions use validated request input, domain services, repositories, and JsonResources. React keeps one dashboard query model and one reusable sidebar; TanStack Query invalidates affected resources after mutations.

**Tech Stack:** Laravel 13, PHP 8.4, PHPUnit 12, Laravel JsonResource, React 19, Vite, Tailwind CSS v4, TanStack Query, TanStack Table.

---

### Task 1: Add write-side feature tests

**Files:**
- Create: `tests/Feature/DashboardActionsTest.php`
- Modify: `tests/Feature/DashboardApiTest.php` if shared setup is needed

**Step 1: Write failing tests**

Cover:
- valid `POST /api/deals` creates a pending deal for selected importer/exporter;
- zero, negative, missing, and oversized amounts return 422;
- client cannot set `status` or `importer_id` outside the allowed input contract;
- valid `POST /api/bank/accounts/{exporter}/top-up` increases a bank account balance;
- zero, negative, and oversized top-ups return 422;
- payment with sufficient balance creates a payment and queues a job;
- repeated payment with the same `Idempotency-Key` does not debit twice;
- insufficient funds leave balance and deal unchanged;
- a bank timeout marks payment `unknown` and reconciliation confirms it;
- all public read endpoints return the expected resources.

**Step 2: Run the focused tests**

Run `php artisan test tests/Feature/DashboardActionsTest.php --compact`.

Expected: new routes and actions are missing.

### Task 2: Implement deal creation

**Files:**
- Create: `app/Http/Requests/StoreDealRequest.php`
- Create: `app/Repositories/DealRepository.php` method `createPending`
- Create: `app/Services/DealCreationService.php`
- Create: `app/Http/Controllers/DealCreationController.php`
- Create: `app/Http/Resources/DealResource.php`
- Modify: `routes/api.php`

**Step 1: Implement request validation**

Validate `importer_id` and `exporter_id` as existing IDs, `amount_cny_fen` and `amount_rub_kopeks` as positive integers with explicit upper bounds. Do not accept status, balance, payment, or idempotency fields.

**Step 2: Implement service and repository**

Create the deal with `DealStatus::Pending`; all Eloquent queries remain in the repository. Return a `DealResource` with exporter data and payment status.

**Step 3: Run focused tests**

Run `php artisan test tests/Feature/DashboardActionsTest.php --filter=deal --compact`.

Expected: deal creation and validation tests pass.

### Task 3: Implement fake-bank account balances and top-up

**Files:**
- Create: `database/migrations/2026_12_25_000001_add_balance_to_exporters_table.php`
- Modify: `app/Models/Exporter.php`
- Modify: `database/factories/ExporterFactory.php`
- Create: `app/Http/Requests/TopUpBankAccountRequest.php`
- Modify: `app/Repositories/BankDashboardRepository.php`
- Create: `app/Services/BankAccountTopUpService.php`
- Modify: `app/Http/Controllers/BankDashboardController.php`
- Modify: `app/Http/Resources/BankAccountResource.php`
- Modify: `routes/api.php`

**Step 1: Add account balance schema and test**

Add integer `balance_cny_fen` defaulting to zero. Assert a valid top-up changes only the selected account and rejects invalid amounts.

**Step 2: Implement atomic top-up**

Use a repository `incrementBalance` method with an integer amount. Keep the account identifier separate from the transfer idempotency key; do not permit arbitrary mass assignment.

**Step 3: Run focused tests**

Run `php artisan test tests/Feature/DashboardActionsTest.php --filter=top.up --compact`.

Expected: top-up behavior passes.

### Task 4: Connect dashboard data and mutations

**Files:**
- Modify: `app/Repositories/DashboardRepository.php`
- Modify: `app/Http/Resources/DashboardResource.php`
- Modify: `resources/js/dashboard/api.js`
- Modify: `resources/js/dashboard/Dashboard.jsx`
- Create: `resources/js/dashboard/components/Sidebar.jsx`
- Create: `resources/js/dashboard/components/DealForm.jsx`
- Create: `resources/js/dashboard/components/TopUpForm.jsx`

**Step 1: Extend the dashboard response**

Include selectable importers/exporters and the balance fields needed by the forms. Keep response fields whitelisted through resources.

**Step 2: Add reusable sidebar state**

Clicking a deal, bank account, transaction, or activity row opens the same right sidebar. Desktop uses a fixed right panel; narrow screens use a bottom sheet. Clicking backdrop or close returns to the dashboard.

**Step 3: Add create-deal and top-up forms**

Use controlled inputs with integer minor-unit fields, client-side disabled state while submitting, and server validation messages. Invalidate dashboard, accounts, transactions, and activity queries after success.

**Step 4: Convert visual design**

Use the light pastel palette, white cards, soft shadows, rounded surfaces, and spacing for grouping. Remove border utilities from dashboard UI. Do not add dark theme classes.

**Step 5: Build frontend**

Run `npm run build`.

Expected: Vite build succeeds.

### Task 5: Run all business scenarios

**Files:**
- Modify: `tests/Feature/DashboardActionsTest.php` only for uncovered regressions.

**Step 1: Run backend suite**

Run `php artisan migrate:fresh --seed --force && php artisan test --compact`.

**Step 2: Exercise scenario matrix**

Verify valid create deal, invalid amounts, top-up, valid payment, duplicate idempotency key, insufficient funds, timeout → unknown, reconciliation, and already-paid behavior. Check queue rows before and after `php artisan queue:work database --once`.

**Step 3: Run architecture and formatting checks**

Run `vendor/bin/pint --dirty --format agent && vendor/bin/deptrac analyse --no-progress`.

### Task 6: Document startup and smoke-test UI

**Files:**
- Modify: `README.md`
- Modify: `.env.example` if a new value is required
- Modify: `.claude/launch.json` only if the preview command needs it

**Step 1: Replace skeleton README**

Document prerequisites, install, `.env`, key generation, migrations/seeding, Vite build, web server, queue worker, API endpoints, and the demo scenario.

**Step 2: Verify a clean start**

Run the README commands in order on the local checkout, then open `/` in the browser. Click a deal, account, transaction, and activity row; open create-deal and top-up forms; submit one valid scenario.

**Step 3: Final checks**

Run `npm run build && php artisan test --compact && vendor/bin/deptrac analyse --no-progress`.

**Step 4: Commit**

```bash
git add app database routes resources tests README.md .env.example package.json package-lock.json
 git commit -m "feat: add interactive public payment dashboard"
```
