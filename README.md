# Importer Payments — demo

Публичный demo-проект: безопасная оплата поставщику с атомарным списанием баланса импортёра, идемпотентным bank transfer и reconciliation-статусами.

## Стек

- Laravel 13 + PHP 8.4
- SQLite (demo)
- React 19 + Vite + Tailwind CSS v4
- TanStack Query + TanStack Table
- PHPUnit 12, Pint, PHPStan/Larastan, PHP Insights, Deptrac, Rector

## Архитектура

```
Controller → Service → Repository → Model → DB
```

- `PaymentService` — атомарное списание `UPDATE ... WHERE balance >= amount`, создание payment, dispatch job после commit
- `SendExporterPayment` — job с retry/backoff/timeout, idempotency key, статусы `pending → confirmed | unknown`
- `FakeBankClient` — HTTP-клиент к fake bank с `Idempotency-Key`, timeout, reconciliation через GET; при выключенном банке бросает `ConnectionException`
- `payment_attempts` — журнал попыток списания (каждый запуск job пишет `confirmed | unknown`)
- `FakeBankService`/`FakeBankTransferController` — локальный fake bank (только `local`/`testing`)

## Запуск

```bash
# 1. Зависимости
composer install
npm install

# 2. Окружение
cp .env.example .env
php artisan key:generate

# 3. База (SQLite)
touch database/database.sqlite
php artisan migrate:fresh --seed

# 4. Сборка frontend
npm run build

# 5. Два процесса
php artisan serve          # → http://localhost:8000
php artisan queue:work database   # worker для payment jobs
```

`APP_URL` в `.env` должен совпадать с адресом сервера: worker вызывает fake bank по HTTP на этот адрес (переопределяется через `FAKE_BANK_URL`). Без worker'а платежи зависнут в `processing` — job не выполнится.

## Demo-сценарий

1. Открыть `http://localhost:8000/`
2. Виден баланс импортёра, список сделок (суммы в ₽), банковские счета с балансами поставщиков, транзакции, activity log
3. Клик по сделке/счёту/транзакции/activity → правый sidebar с деталями
4. Курс CNY → RUB показан и редактируется в шапке (₽ за 1 ¥)
5. «+ Сделка» → выбрать импортёра и поставщика, ввести сумму в ¥; сумма в ₽ считается по текущему курсу
6. Клик по банковскому счёту → форма пополнения баланса
7. Клик по сделке → кнопка «Оплатить» → `pending → processing → paid`: импортёр списывается в ₽, поставщик получает ¥ на счёт
8. Повторная оплата с тем же `Idempotency-Key` → идемпотентный ответ без повторного списания
9. Кнопка «Банк: вкл/выкл»: выключить → оплатить сделку → платёж `unknown`, попытка в журнале; включить → unknown-платежи переотправляются, job находит/повторяет перевод с тем же ключом → `confirmed`, сделка `paid`

## API endpoints

| Метод | Путь | Описание |
|-------|------|----------|
| GET | `/api/dashboard` | Баланс, сделки, статистика |
| POST | `/api/deals` | Создать сделку |
| POST | `/deals/{deal}/pay` | Оплатить (Idempotency-Key header) |
| GET | `/api/payments/{payment}` | Статус платежа |
| GET | `/api/bank/accounts` | Банковские счета |
| POST | `/api/bank/accounts/{exporter}/top-up` | Пополнить счёт |
| GET | `/api/bank/transactions` | Транзакции банка |
| GET | `/api/activity` | Activity log платежей |
| GET | `/api/settings` | Курс CNY → RUB и флаг банка |
| PATCH | `/api/settings/exchange-rate` | Изменить курс (`cny_rub_rate_kopecks`) |
| PATCH | `/api/settings/fake-bank` | Вкл/выкл банк (`enabled`); при включении переотправляет unknown-платежи |
| POST | `/fake-bank/transfers` | Fake bank transfer (local/testing) |
| GET | `/fake-bank/transfers/{key}` | Fake bank lookup по ключу |

## Проверки

```bash
php artisan test --compact
vendor/bin/pint --dirty
vendor/bin/deptrac analyse --no-progress
npm run build

# Статанализ (herd-lite PHP 8.4.1 не подходит для PHPStan/Psalm/Phan — используйте homebrew PHP 8.4.17)
PHP=/opt/homebrew/opt/php@8.4/bin/php
$PHP vendor/bin/phpstan analyse --memory-limit=1G    # Larastan level 8
$PHP vendor/bin/psalm --no-progress                   # Psalm 7, errorLevel 1, app + routes + bootstrap + tests
$PHP -d memory_limit=1G vendor/bin/phan --no-progress-bar --allow-polyfill-parser
```

## Что проверяет demo

- Деньги в minor units (fen/копейки), не float
- Атомарное списание: `UPDATE importers SET balance = balance - ? WHERE id = ? AND balance >= ?`
- Идемпотентность: уникальный `idempotency_key` на payment + `Idempotency-Key` header
- Job после commit, не внутри транзакции
- Timeout → `unknown` status, reconciliation через GET к банку
- Нет HTTP-вызовов внутри DB-транзакции
- Нет `Model::query()` в сервисах — только через репозитории
