# Public Payment Dashboard Design

**Date:** 2026-12-25

## Goal

Build a public, interview-ready demo dashboard for importer payments: test deals, importer balance, fake-bank accounts and transactions, payment attempts, and a working pay action.

## Architecture

The Laravel application remains the backend and serves the React entry page. API endpoints follow the existing `Controller → Service → Repository → Model` boundary. Laravel's built-in `JsonResource` classes provide explicit response whitelists; `laravel-api` is a development skill, not a Composer package, so no package is added for responses.

The frontend is a small React application bundled by the existing Vite setup. TanStack Query handles dashboard reads, payment mutations, and status refresh; TanStack Table handles the three tabular views. Tailwind CSS v4 provides styling through the existing Vite plugin. No authentication, Filament, Redux, or separate frontend repository is added.

## Screen

One public dashboard page with:

- KPI cards for importer balance, deals, confirmed payments, and unresolved payments.
- Deals table with exporter, amount, status, and an idempotent Pay action.
- Fake-bank panel with accounts and current balances.
- Bank-transactions table with transfer status and idempotency key.
- Activity table for debit/payment attempts, including success, failure, and unknown outcomes.
- Inline mutation feedback and status refresh after payment.

The page is responsive, uses a dark finance-console visual language, and remains understandable without login or setup instructions.

## Backend contract

- `GET /api/dashboard` returns the dashboard read model in one response to avoid unnecessary client orchestration.
- `POST /api/deals/{deal}/pay` starts the existing payment flow and returns the payment identifier/status.
- `GET /api/payments/{payment}` returns the current payment state for polling.
- `GET /api/bank/accounts` returns fake-bank accounts and balances.
- `GET /api/bank/transactions` returns fake-bank transfers.
- `GET /api/activity` returns payment/debit attempts.

Read endpoints use repositories and services; controllers do not query models. Mutations continue to use the existing `PaymentService` and job-based bank flow. Public demo data is bounded and seed/factory-backed; no user-controlled arbitrary IDs or unbounded list inputs are exposed.

## Error handling

The pay mutation keeps the existing idempotency behavior. The UI disables the selected action while pending, shows domain errors, and refetches the dashboard after a successful start. Payment status polling stops on `confirmed`, `failed`, or `unknown`; `unknown` is displayed as an operational state rather than treated as success.

## Testing

Add feature tests for each public read contract, pay response/error behavior, and ownership/status-safe data shaping. Add focused frontend tests only if a test runner already exists; otherwise verify the production Vite build and exercise the page through the browser. Run PHPUnit, Pint, Deptrac, and the Vite build before completion.
