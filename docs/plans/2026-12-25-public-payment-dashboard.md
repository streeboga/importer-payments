# Public Payment Dashboard Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a public React/Tailwind/TanStack demo dashboard that shows importer balance, test deals, fake-bank accounts and transactions, payment attempts, and safely starts payments.

**Architecture:** Laravel remains the backend and serves a Vite-built React entry point. API controllers call services; all Eloquent access stays in repositories; Laravel `JsonResource` classes whitelist response data. TanStack Query owns server state and mutations, while TanStack Table renders bounded dashboard tables.

**Tech Stack:** Laravel 13, PHP 8.4, Laravel `JsonResource`, React, Vite, Tailwind CSS v4, TanStack Query, TanStack Table, PHPUnit.

---

### Task 1: Add frontend dependencies and entry point

**Files:**
- Modify: `package.json`
- Modify: `resources/js/app.js`
- Create: `resources/js/dashboard/main.jsx`
- Create: `resources/js/dashboard/api.js`
- Create: `resources/css/app.css`
- Modify: `resources/views/welcome.blade.php`

**Step 1: Write the failing build expectation**

Confirm the current Vite build does not yet contain the dashboard entry and record the baseline with `npm run build`.

**Step 2: Add only required dependencies**

Add `react`, `react-dom`, `@tanstack/react-query`, and `@tanstack/react-table` to `package.json`. Do not add a UI kit or state-management library.

**Step 3: Implement the React bootstrap**

Render `Dashboard` from `resources/js/app.js`, wrap it in `QueryClientProvider`, and expose API helpers using same-origin `fetch` with JSON parsing and error messages.

**Step 4: Switch the Blade entry view**

Keep the existing Vite directives and render a single `#app` root. Preserve the page title and font loading.

**Step 5: Run the build**

Run `npm install && npm run build`.

Expected: Vite produces a manifest and the React bundle without errors.

**Step 6: Commit**

```bash
git add package.json package-lock.json resources/js resources/css resources/views/welcome.blade.php
git commit -m "feat: add React dashboard entrypoint"
```

### Task 2: Add read-side repositories and API resources

**Files:**
- Create: `app/Repositories/DashboardRepository.php`
- Create: `app/Repositories/BankDashboardRepository.php`
- Create: `app/Repositories/ActivityRepository.php`
- Create: `app/Http/Resources/DashboardResource.php`
- Create: `app/Http/Resources/PaymentResource.php`
- Create: `app/Http/Resources/BankTransferResource.php`
- Create: `app/Http/Resources/ActivityResource.php`
- Modify: `app/Repositories/DealRepository.php`

**Step 1: Write feature tests for response shape**

Create `tests/Feature/DashboardApiTest.php` with tests that seed importer, exporters, deals, payments, and bank transfers, then assert:

- `GET /api/dashboard` returns KPI values and bounded deal rows with exporter/account/status fields.
- `GET /api/bank/accounts` returns only the public fake-bank account fields.
- `GET /api/bank/transactions` returns transfer status, amount, and idempotency key.
- `GET /api/activity` returns payment attempt fields without secrets.

**Step 2: Run tests to verify they fail**

Run `php artisan test tests/Feature/DashboardApiTest.php --compact`.

Expected: routes/controllers are missing.

**Step 3: Implement repository queries**

Use eager loading and bounded ordering in repositories. Keep all `Model::query()` calls in repositories. Use the existing models and tables; do not introduce a generic repository interface.

**Step 4: Implement resources**

Expose only identifiers, display names, integer minor-unit amounts, statuses, timestamps, and account strings needed by the public demo. Keep money in minor units in JSON; formatting belongs to React.

**Step 5: Run the tests**

Run the same feature test.

Expected: read contracts pass.

**Step 6: Commit**

```bash
git add app/Repositories app/Http/Resources tests/Feature/DashboardApiTest.php
git commit -m "feat: add dashboard read model resources"
```

### Task 3: Add dashboard services and routes

**Files:**
- Create: `app/Services/DashboardService.php`
- Create: `app/Services/BankDashboardService.php`
- Create: `app/Services/ActivityService.php`
- Create: `app/Http/Controllers/DashboardController.php`
- Create: `app/Http/Controllers/BankDashboardController.php`
- Create: `app/Http/Controllers/ActivityController.php`
- Modify: `routes/web.php`
- Modify: `routes/api.php` or create it if absent
- Modify: `deptrac.yaml`

**Step 1: Add route assertions to the feature tests**

Assert the public GET routes return `200` and use the expected JSON keys.

**Step 2: Implement thin controllers**

Controllers only call services and return resources/JSON. No queries, formatting logic, or business decisions belong in controllers.

**Step 3: Register routes**

Register `GET /api/dashboard`, `GET /api/bank/accounts`, `GET /api/bank/transactions`, and `GET /api/activity`. Keep the existing payment route and fake-bank routes intact.

**Step 4: Update Deptrac**

Allow Controller → Resource only if needed for response transformation, and Service → Repository/Model/Resource only where the project’s existing rules require it. Keep the repository boundary enforced.

**Step 5: Run focused checks**

Run `php artisan test tests/Feature/DashboardApiTest.php --compact && vendor/bin/deptrac analyse --no-progress`.

Expected: tests pass and Deptrac reports 0 violations.

**Step 6: Commit**

```bash
git add app/Services app/Http/Controllers routes deptrac.yaml tests/Feature/DashboardApiTest.php
git commit -m "feat: expose public dashboard API"
```

### Task 4: Add payment status API and frontend dashboard

**Files:**
- Create: `app/Http/Resources/PaymentResource.php` if not created in Task 2
- Create: `app/Http/Controllers/PaymentStatusController.php`
- Modify: `routes/api.php`
- Create: `resources/js/dashboard/Dashboard.jsx`
- Create: `resources/js/dashboard/components/KpiCard.jsx`
- Create: `resources/js/dashboard/components/DealsTable.jsx`
- Create: `resources/js/dashboard/components/BankPanel.jsx`
- Create: `resources/js/dashboard/components/ActivityTable.jsx`
- Create: `resources/js/dashboard/components/StatusBadge.jsx`

**Step 1: Add payment status feature tests**

Assert `GET /api/payments/{payment}` returns a whitelisted payment payload and `404` for a missing payment.

**Step 2: Implement status controller and route**

Use `PaymentRepository::findWithLock` only where appropriate; status reads should use a read repository method without a lock. Return `PaymentResource`.

**Step 3: Build the dashboard query**

Load the single dashboard endpoint with TanStack Query. Render KPI cards and the deals table with TanStack Table. Use compact components and no client-side global store.

**Step 4: Add pay mutation**

Generate a stable idempotency key per click attempt, send it in `Idempotency-Key`, disable the row action while pending, invalidate `dashboard` after acceptance, and show errors in the row. Poll payment status only while the status is `pending` or `processing`.

**Step 5: Add bank and activity tables**

Render fake-bank accounts, transactions, and activity rows from their API queries. Handle empty data and loading/error states.

**Step 6: Run build and focused tests**

Run `npm run build && php artisan test tests/Feature/DashboardApiTest.php tests/Feature/SendExporterPaymentTest.php --compact`.

Expected: build succeeds and all selected tests pass.

**Step 7: Commit**

```bash
git add app/Http/Controllers app/Http/Resources routes resources/js
 git commit -m "feat: build public payment dashboard"
```

### Task 5: Verify the complete feature

**Files:**
- Modify only files required by failing checks.

**Step 1: Format PHP**

Run `vendor/bin/pint --dirty --format agent`.

**Step 2: Run full backend checks**

Run `php artisan test --compact && vendor/bin/deptrac analyse --no-progress`.

Expected: all tests pass and Deptrac has 0 violations.

**Step 3: Build the frontend**

Run `npm run build`.

Expected: Vite build succeeds.

**Step 4: Inspect the app in the browser**

Start the configured preview server, open `/`, verify the dashboard renders, click Pay on a seeded deal, and verify the UI moves through the payment state without a console error.

**Step 5: Commit verification fixes**

```bash
git add -u
git commit -m "test: verify public payment dashboard"
```
