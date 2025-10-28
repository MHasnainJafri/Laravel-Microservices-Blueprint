# Auth Service

A Laravel 12 microservice for authentication and authorization using Domain-Driven Design (DDD) architecture.

## Features

- **JWT Authentication** with Laravel Sanctum
- **Password Security** with bcrypt hashing and strong validation
- **Rate Limiting** on login attempts (5 attempts per minute)
- **RabbitMQ Event Publishing** for UserRegistered and UserLoggedIn events
- **Health Check** endpoint at `/health`
- **Prometheus Metrics** endpoint at `/metrics`
- **Repository Pattern** with interfaces
- **DTOs** for all data transfer
- **Comprehensive Validation** with custom request classes

## Architecture

### Domain Layer
- **Models**: User (Eloquent model with business logic)
- **Value Objects**: Email, Password (with validation)
- **Enums**: UserStatus, UserRole (with permissions)
- **Events**: UserRegistered, UserLoggedIn (domain events)
- **Exceptions**: InvalidCredentialsException, UserNotFoundException

### Application Layer
- **Commands**: RegisterUserCommand, LoginCommand
- **Handlers**: RegisterUserHandler, LoginHandler
- **DTOs**: UserDTO, LoginDTO, RegisterDTO
- **Services**: AuthService (main business logic)
- **Contracts**: UserRepositoryInterface

### Infrastructure Layer
- **Repositories**: UserRepository (implements UserRepositoryInterface)
- **Controllers**: AuthController (HTTP endpoints)
- **Requests**: RegisterRequest, LoginRequest (validation)
- **Resources**: UserResource (API responses)
- **Jobs**: SendVerificationEmail (queue job)

## API Endpoints

### Public Endpoints
- `POST /api/v1/register` - Register new user
- `POST /api/v1/login` - Login user, return JWT

### Protected Endpoints (require authentication)
- `POST /api/v1/logout` - Logout user
- `POST /api/v1/refresh` - Refresh JWT token
- `GET /api/v1/me` - Get current user
- `POST /api/v1/verify-email/{token}` - Verify email

### System Endpoints
- `GET /health` - Health check
- `GET /metrics` - Prometheus metrics

## Database Schema

```sql
users table:
- id (uuid, primary key)
- name (string)
- email (string, unique, indexed)
- email_verified_at (timestamp, nullable)
- password (string, hashed)
- status (enum: active, inactive, suspended, pending_verification)
- role (enum: admin, user, moderator, guest)
- last_login_at (timestamp, nullable)
- timestamps, soft deletes
```

## Environment Variables

```env
# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=auth_service

# Redis
REDIS_HOST=redis

# RabbitMQ
RABBITMQ_HOST=rabbitmq
RABBITMQ_USER=admin
RABBITMQ_PASSWORD=secret

# JWT
JWT_SECRET=your-jwt-secret-here
JWT_TTL=60
JWT_REFRESH_TTL=20160

# Rate Limiting
RATE_LIMIT_LOGIN_ATTEMPTS=5
RATE_LIMIT_LOGIN_DECAY_MINUTES=1
```

## Installation

1. Install dependencies:
```bash
composer install
```

2. Copy environment file:
```bash
cp env.auth-service .env
```

3. Generate application key:
```bash
php artisan key:generate
```

4. Run migrations:
```bash
php artisan migrate
```

5. Start the service:
```bash
php artisan serve --port=8001
```

## Testing

Run the test suite:
```bash
php artisan test
```

Run with coverage:
```bash
php artisan test --coverage --min=80
```

## Docker

The service includes Docker configuration for containerized deployment:

```bash
# Build image
docker build -t auth-service .

# Run container
docker run -p 8001:9000 auth-service
```

## Event Publishing

The service publishes events to RabbitMQ:

- `user.registered` - When a user registers
- `user.logged_in` - When a user logs in

Events include correlation IDs for distributed tracing.

## Monitoring

- **Health Check**: `/health` endpoint for service health
- **Metrics**: `/metrics` endpoint for Prometheus scraping
- **Logging**: Structured logging with correlation IDs
- **Rate Limiting**: Built-in rate limiting for security

## Security Features

- Strong password validation (8+ chars, uppercase, lowercase, numbers, symbols)
- Rate limiting on login attempts
- JWT token management
- Email verification workflow
- Account status management (active, inactive, suspended)
- Role-based access control (RBAC)

## Development

The service follows Laravel 12 best practices and DDD principles:

- Clean separation of concerns
- Repository pattern for data access
- Command/Handler pattern for business logic
- Value objects for domain concepts
- Domain events for decoupling
- Comprehensive test coverage