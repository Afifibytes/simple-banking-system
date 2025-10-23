# Bank ABC - Simple Banking System

A secure and scalable web-based banking system built with Laravel, featuring user authentication, deposits, transfers, and real-time balance tracking.

## Architecture Overview

This application follows a clean, layered architecture:

- **Presentation Layer**: Blade templates for web UI, RESTful API for programmatic access
- **Application Layer**: Controllers handle HTTP requests and responses
- **Business Logic Layer**: Service classes encapsulate banking operations
- **Data Layer**: Eloquent models and repositories for database interactions

### Key Design Decisions

1. **Service Layer Pattern**: Business logic is separated into service classes (`AccountService`, `TransactionService`) for better testability and reusability
2. **Database Transactions**: All financial operations use database transactions to ensure ACID properties
3. **Pessimistic Locking**: `lockForUpdate()` prevents race conditions during concurrent transfers
4. **Atomic Operations**: Transfers are atomic - both debit and credit succeed or both fail
5. **Audit Trail**: Every transaction is recorded with before/after balances for complete traceability

## Features

### MVP Features (Implemented)

- **User Authentication**: Secure login/register using Laravel Breeze
- **Account Management**: Each user gets a unique 10-digit account number
- **Deposits**: Users can deposit money to their accounts
- **Transfers**: Send money between accounts with validation
- **Balance Tracking**: Real-time balance updates and transaction history
- **RESTful API**: Complete API for all banking operations
- **Concurrency Control**: Race condition prevention using database locks
- **Comprehensive Testing**: Unit and feature tests for all critical operations

### Security Features

- Password hashing with bcrypt
- CSRF protection on all forms
- SQL injection prevention via Eloquent ORM
- Database constraints to prevent negative balances
- Account status validation (active/suspended/closed)
- API authentication using Laravel Sanctum

## Requirements

- Docker & Docker Compose
- Git

## Installation & Setup

### Quick Setup with Make

```bash
# Clone the repository
git clone <repository-url>
cd simple-banking-system

# Build and start Docker containers
make build
make up

# Install dependencies and setup application
make composer
docker-compose exec app cp .env.example .env
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate:fresh --seed

# Access the application
open http://localhost:8080
```

## Running Tests

```bash
# Run all tests
docker-compose exec app php artisan test

# Run specific test suite
docker-compose exec app php artisan test --testsuite=Feature

# Run with coverage (requires Xdebug)
docker-compose exec app php artisan test --coverage
```
