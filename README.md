# Laravel Horizon Payments Demo

A comprehensive Laravel application demonstrating payment webhook processing with queue management using Laravel Horizon.

[![Laravel](https://img.shields.io/badge/Laravel-11.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-blue.svg)](https://php.net)
[![Docker](https://img.shields.io/badge/Docker-Ready-blue.svg)](https://docker.com)
[![Horizon](https://img.shields.io/badge/Laravel-Horizon-orange.svg)](https://laravel.com/docs/horizon)

## 🚀 Features

-   **Payment Webhook Processing**: Handles Stripe payment webhooks with basic payload processing
-   **Laravel Horizon**: Real-time queue monitoring and management
-   **Idempotent Processing**: Prevents duplicate payment event processing
-   **Background Jobs**: Asynchronous payment processing with retry logic
-   **Docker Environment**: Complete containerized development setup
-   **Comprehensive Testing**: Unit, feature tests
-   **Database Migrations**: Structured payment event storage
-   **Error Handling**: Robust error tracking and recovery

## 📋 Requirements

-   **Docker & Docker Compose**: For containerized environment
-   **PHP 8.3+**: If running locally
-   **MySQL 8.0**: Database
-   **Redis**: Queue driver and caching
-   **Nginx**: Web server

## 🛠 Installation

### Using Docker (Recommended)

1. **Clone the repository**

    ```bash
    git clone <repository-url>
    cd horizon-payments-demo
    ```

2. **Start the Docker environment**

    ```bash
    docker compose up -d
    ```

3. **Install dependencies**

    ```bash
    docker compose exec app composer install
    ```

4. **Set up environment**

    ```bash
    docker compose exec app cp .env.example .env
    docker compose exec app php artisan key:generate
    ```

5. **Run database migrations**

    ```bash
    docker compose exec app php artisan migrate
    ```

6. **Start Laravel Horizon**
    ```bash
    docker compose exec app php artisan horizon
    ```

The application will be available at:

-   **Web Application**: http://localhost:8000
-   **Horizon Dashboard**: http://localhost:8000/horizon

### Local Installation

1. **Install PHP dependencies**

    ```bash
    composer install
    ```

2. **Configure environment**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

3. **Set up database and Redis**

    - Configure MySQL and Redis connections in `.env`
    - Run migrations: `php artisan migrate`

4. **Start services**
    ```bash
    php artisan serve
    php artisan horizon
    ```

## 🏗 Architecture

### Core Components

```
app/
├── Http/Controllers/Webhook/
│   └── StripeController.php      # Webhook endpoint handler
├── Jobs/
│   └── ProcessPaymentEvent.php   # Background job for payment processing
├── Models/
│   └── PaymentEvent.php          # Payment event data model
└── Providers/
    └── HorizonServiceProvider.php # Horizon configuration
```

### Database Schema

**payment_events** table:

-   `id`: Primary key
-   `event_id`: Unique payment event identifier
-   `type`: Event type (e.g., payment_intent.succeeded)
-   `payload`: JSON payload from webhook
-   `status`: Processing status (received/processed/failed)
-   `error`: Error message if processing failed
-   `created_at/updated_at`: Timestamps

### Queue Architecture

```
Webhook Request → Controller → Queue Job → Database Update
                     ↓
              Horizon Monitoring
```

## 🔧 Configuration

### Environment Variables

```env
# Database
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=root

# Queue
QUEUE_CONNECTION=redis
REDIS_HOST=redis
REDIS_PORT=6379

# Horizon
HORIZON_DOMAIN=localhost
HORIZON_PATH=horizon
```

### Queue Configuration

The application uses Redis for queue management with the following setup:

-   **Queue Name**: `payments`
-   **Retry Attempts**: 3
-   **Backoff Strategy**: [5s, 30s, 120s]
-   **Job Rate Limiting**: Configured at the job level to prevent overlapping processes

## 📡 API Endpoints

### Webhook Endpoint

**POST** `/api/webhooks/stripe`

Accepts Stripe webhook payloads and processes them asynchronously.

**Request Headers:**

```
Content-Type: application/json
```

**Request Body:**

```json
{
    "id": "evt_1234567890",
    "type": "payment_intent.succeeded",
    "data": {
        "object": {
            "id": "pi_1234567890",
            "amount": 2000,
            "currency": "usd"
        }
    }
}
```

**Response:**

```json
{
    "ok": true
}
```

**Idempotent Response (if already processed):**

```json
{
    "ok": true,
    "idempotent": true
}
```

## 🧪 Testing

### Running Tests

```bash
# Run all tests
docker compose exec app php artisan test

# Run specific test suites
docker compose exec app php artisan test --testsuite=Feature
docker compose exec app php artisan test --testsuite=Unit

```

### Example Test

```php
public function test_webhook_creates_payment_event(): void
{
    $response = $this->postJson('/api/webhooks/stripe', [
        'id' => 'evt_test_123',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => ['id' => 'pi_123', 'amount' => 1000]]
    ]);

    $response->assertStatus(200)
             ->assertJson(['ok' => true]);

    $this->assertDatabaseHas('payment_events', [
        'event_id' => 'evt_test_123',
        'status' => 'received'
    ]);
}
```

## 🔍 Monitoring

### Laravel Horizon Dashboard

Access the Horizon dashboard at `http://localhost:8000/horizon` to monitor:

-   **Job Throughput**: Real-time processing metrics
-   **Failed Jobs**: Error analysis and retry management
-   **Queue Length**: Backlog monitoring
-   **Workers**: Process management
-   **Tags**: Job categorization and filtering

### Key Metrics

-   **Job Processing Rate**: Jobs processed per minute
-   **Failure Rate**: Percentage of failed jobs
-   **Wait Time**: Average time jobs spend in queue
-   **Memory Usage**: Worker memory consumption

## 🚦 Queue Management

### Starting Horizon

```bash

# In Docker
docker compose exec app php artisan horizon

```

### Queue Commands

````bash
# Queue Commands

### Docker

```bash
# View queue status
docker compose exec app php artisan queue:status

# Retry failed jobs
docker compose exec app php artisan queue:retry all

# Clear failed jobs
docker compose exec app php artisan queue:flush

# Pause queue processing
docker compose exec app php artisan horizon:pause

# Resume queue processing
docker compose exec app php artisan horizon:continue
```

## 🔒 Security

### Webhook Security

1. **Idempotency**: Prevents duplicate processing of events
2. **Error Handling**: Graceful failure management
3. **Job-Level Protection**: Queue middleware prevents overlapping job execution

## 🐳 Docker Services

### Service Architecture

```yaml
services:
    app: # Laravel application (PHP-FPM)
    web: # Nginx web server
    mysql: # MySQL database
    redis: # Redis cache/queue
    horizon: # Laravel Horizon worker
```

### Container Details

-   **app**: PHP 8.3 with Laravel application code
-   **web**: Nginx serving on port 8000
-   **mysql**: MySQL 8.0 with persistent volume
-   **redis**: Redis 7 for queues and caching
-   **horizon**: Dedicated Horizon worker process

## 🚀 Deployment

### Production Deployment

1. **Environment Setup**

    ```bash
    # Set production environment variables
    APP_ENV=production
    APP_DEBUG=false
    QUEUE_CONNECTION=redis
    ```

2. **Optimize Application**


    ```bash
    # Optimize configuration, routes, and views

    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan optimize

    # Using Docker
    docker compose exec app php artisan config:cache
    docker compose exec app php artisan route:cache
    docker compose exec app php artisan view:cache
    docker compose exec app php artisan optimize
    ```


3. **Database Setup**

    ```bash
    # Run migrations in production (local)
    php artisan migrate --force

    # Run migrations in production (Docker)
    docker compose exec app php artisan migrate --force
    ```


## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.
````
