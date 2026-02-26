# Payment Gateway Aggregator

A Laravel 12-based Payment Gateway Aggregator that manages multiple payment providers with smart routing, failover, circuit breaker, idempotency, refund handling, and reporting.

This project simulates multiple payment gateways and demonstrates how to build a robust, extensible, and production-ready payment orchestration layer.

---

## 🏗 Architecture

The system follows a layered architecture:

Controller → Service → Repository → Model

### Core Components

- **PaymentRouter** → Smart routing + failover logic
- **BaseGateway** → Gateway abstraction (Strategy pattern)
- **CircuitBreakerService** → Failure tracking (Cache-based)
- **RefundService** → Atomic refund handling
- **TransactionRepository** → Data access layer
- **ReportRepository** → Aggregated reporting queries
- **PaymentCallbackRepository** → Verified callback processing

---

## 🔌 Adding a New Gateway

The system is designed to allow easy extension.

To add a new gateway:

1. Create a new class in `App\Gateways` implementing `PaymentGatewayInterface`
2. Optionally extend `BaseGateway`
3. Add its configuration in `config/gateways.php`
4. Register the class in the `drivers` array

No changes to `PaymentRouter` or core services are required.

## 💳 Smart Routing

- Gateway is selected automatically based on transaction amount
- Gateways sorted by smallest supported limit first
- If primary fails → fallback to next available gateway
- Disabled gateways are skipped

### Configured Gateways

| Gateway | Limit (IRT) |
|----------|-------------|
| A | 500,000 |
| B | 5,000,000 |
| C | 100,000,000 |

Transactions below **50,000 IRT** are rejected.

---

## 🔐 Idempotency

Transaction creation requires an `idempotency_key`.

### Implementation Details

- Unique database constraint on `idempotency_key`
- Exception-safe creation logic
- Duplicate requests return the existing transaction
- Prevents duplicate payments
- Atomic handling via database constraints

---

## 🔄 Circuit Breaker

Implemented using Laravel Cache (**Redis recommended**).

### Behavior

- 3 consecutive failures → disable gateway for 5 minutes
- Disabled for more than 15 minutes → alert logged
- Automatically reset on successful payment

### Technical Details

- Failure counters stored in cache
- Disabled state stored with TTL
- No database overhead

> ⚠️ For production-like behavior, set:
> `CACHE_DRIVER=redis`

---

## 🔁 Transaction States

```
initiated → pending → success | failed → refunded
```

- `pending` → after successful gateway request
- Final state determined by verified gateway callback
- Full refund → status becomes `refunded`
- Partial refund → status remains `success`

---

## 🔐 Callback Verification

Gateway callback validation includes:

- UUID-based transaction lookup
- Gateway name verification
- Amount verification
- Idempotent callback handling
- Row-level database locking (`lockForUpdate`)
- Atomic status updates using `DB::transaction`

---

## 💸 Refund Handling

- Only `SUCCESS` transactions can be refunded
- Refund allowed within 72 hours
- Full and partial refunds supported
- Total refund cannot exceed original amount
- Race conditions handled using:
    - `DB::transaction`
    - `SELECT ... FOR UPDATE`

---

## 📊 Reporting

- Transaction summary by gateway and status
- Success rate per gateway
- Aggregated SQL queries (no N+1 issues)

Endpoints:

- `GET /report/transactions`
- `GET /report/gateways`

---

## 🌐 API Endpoints

### Create Transaction
```
POST /transactions
```

### Pay Transaction
```
POST /transactions/{uuid}/pay
```

### Refund Transaction
```
POST /transactions/{uuid}/refund
```

### Gateway Callback
```
POST /payments/callback
```

### Reports
```
GET /report/transactions
GET /report/gateways
```

---

## 🔄 Payment Flow

```
Client
   |
   v
TransactionController
   |
   v
PaymentRouter
   |----> Gateway A
   |----> Gateway B
   |----> Gateway C
   |
   v
Callback Controller
   |
   v
Transaction Status Update
```

---

## 🧪 Tests

Covered scenarios:

- Smart routing & failover
- Circuit breaker behavior
- Idempotent transaction creation
- Idempotent callback handling
- Refund logic:
    - Full refund
    - Partial refund
    - Expired window
    - Over-limit protection
    - Multiple refunds safety

Run tests:

```bash
php artisan test
```

---

## 🛠 Tech Stack

- PHP 8.2+
- Laravel 12
- PostgreSQL
- Redis (for Circuit Breaker cache)
- Spatie Laravel Data
- PHPUnit
- Mockery

---

## 🚀 Setup

### 1️⃣ Clone Repository

```bash
git clone <repo-url>
cd project
```

### 2️⃣ Install Dependencies

```bash
composer install
```

### 3️⃣ Environment Configuration

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env`:

```env
APP_ENV=local
APP_DEBUG=true

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=payment_aggregator
DB_USERNAME=postgres
DB_PASSWORD=postgres

CACHE_DRIVER=redis
QUEUE_CONNECTION=sync
```

### 4️⃣ Run Migrations

```bash
php artisan migrate
```

### 5️⃣ Start Server

```bash
php artisan serve
```

Application runs at:

```
http://127.0.0.1:8000
```

---

## 🐳 Running with Docker

This project includes Docker support for running Laravel, PostgreSQL, and Redis in containers.

### Start

```bash
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

## 📝 Design Decisions

- UUID used as public transaction identifier
- Repository pattern for separation of concerns
- Strategy pattern for gateway extensibility
- Cache-based circuit breaker for performance
- DB row-level locking to prevent race conditions
- Enum-based transaction states for type safety

