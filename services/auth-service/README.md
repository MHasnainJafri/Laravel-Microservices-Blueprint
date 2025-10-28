# Auth Service

A comprehensive authentication microservice built with Laravel 12, implementing Domain-Driven Design (DDD) principles with **dual authentication strategy** for microservices architecture.

## Authentication Strategy

### 🔐 Dual Authentication Approach

This Auth Service implements **two complementary authentication methods**:

#### 1. **Laravel Sanctum** - Service-to-Service Communication
- **Purpose**: Stateless API tokens for Gateway-to-Service communication
- **Use Case**: Internal microservices communication
- **Benefits**: 
  - No OAuth2 complexity for internal calls
  - Stateless tokens perfect for microservices
  - Simple token validation
  - High performance
- **Token Type**: Personal Access Tokens
- **Usage**: API Gateway validates these tokens when routing requests to services

#### 2. **Laravel Passport** - OAuth2 Server
- **Purpose**: Full OAuth2 compliance for end-user authentication
- **Use Case**: External clients, mobile apps, web applications
- **Benefits**:
  - Full OAuth2 specification compliance
  - Authorization Code flow, Client Credentials, etc.
  - Third-party integration support
  - Industry standard authentication
- **Token Type**: OAuth2 Access Tokens
- **Usage**: External clients use OAuth2 flows for authentication

### 🏗️ Architecture Benefits

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   External      │    │   API Gateway   │    │   Microservices │
│   Clients       │    │                 │    │                 │
│                 │    │                 │    │                 │
│ Uses Passport   │◄──►│ Validates       │◄──►│ Uses Sanctum    │
│ OAuth2 Flows    │    │ Sanctum Tokens  │    │ Service Tokens  │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

## Features

### Core Authentication
- **User Registration** - Create new users with email verification
- **User Login** - Authenticate users with multiple token types
- **Token Management** - Generate, validate, and refresh tokens
- **Password Management** - Secure password hashing and reset
- **Email Verification** - Verify user email addresses
- **Session Management** - Track user sessions and logins

### Security Features
- **Rate Limiting** - Prevent brute force attacks (5 attempts/minute)
- **Password Security** - Strong password requirements
- **Token Expiration** - Configurable token lifetimes
- **Multi-Factor Authentication** - TOTP, SMS, Email support
- **Audit Logging** - Comprehensive security event logging
- **Account Lockout** - Automatic account protection

### Service Integration
- **Event Publishing** - Domain events for user lifecycle
- **Health Monitoring** - Service health checks and metrics
- **Prometheus Metrics** - Authentication metrics collection
- **Structured Logging** - JSON logging with correlation IDs

## API Endpoints

### User Authentication
- `POST /api/v1/register` - Register new user (returns both token types)
- `POST /api/v1/login` - Login user (returns both token types)
- `POST /api/v1/logout` - Logout user (revokes all tokens)
- `POST /api/v1/refresh` - Refresh tokens
- `GET /api/v1/me` - Get current user information

### Email & Password Management
- `POST /api/v1/verify-email/{token}` - Verify email address
- `POST /api/v1/password/reset` - Request password reset
- `POST /api/v1/password/update` - Update password

### OAuth2 Endpoints (Passport)
- `GET /oauth/authorize` - Authorization endpoint
- `POST /oauth/token` - Token endpoint
- `POST /oauth/token/refresh` - Refresh token endpoint
- `GET /oauth/clients` - List OAuth clients
- `POST /oauth/clients` - Create OAuth client

### Service-to-Service Endpoints (Sanctum)
- `POST /api/v1/service/validate-token` - Validate Sanctum token
- `POST /api/v1/service/generate-token` - Generate service token

### System Endpoints
- `GET /health` - Service health check
- `GET /metrics` - Prometheus metrics

## Token Response Format

### Registration/Login Response
```json
{
  "message": "Login successful",
  "user": {
    "id": "uuid",
    "name": "John Doe",
    "email": "john@example.com",
    "status": "active",
    "email_verified_at": "2025-01-01T00:00:00Z",
    "last_login_at": "2025-01-01T00:00:00Z",
    "created_at": "2025-01-01T00:00:00Z",
    "updated_at": "2025-01-01T00:00:00Z"
  },
  "tokens": {
    "sanctum_token": "1|abc123...",
    "passport_token": "def456...",
    "token_type": "Bearer",
    "expires_in": 3600
  },
  "authentication_info": {
    "sanctum_token": "Use for service-to-service communication",
    "passport_token": "Use for OAuth2 flows and external clients",
    "token_type": "Bearer"
  }
}
```

## Usage Examples

### External Client (OAuth2 Flow)
```bash
# 1. Redirect user to authorization endpoint
GET /oauth/authorize?client_id=123&redirect_uri=callback&response_type=code

# 2. Exchange authorization code for token
POST /oauth/token
{
  "grant_type": "authorization_code",
  "client_id": "123",
  "client_secret": "secret",
  "code": "auth_code",
  "redirect_uri": "callback"
}

# 3. Use Passport token for API calls
Authorization: Bearer passport_token
```

### Service-to-Service Communication
```bash
# 1. Generate service token
POST /api/v1/service/generate-token
{
  "user_id": "uuid"
}

# 2. Use Sanctum token for internal calls
Authorization: Bearer sanctum_token

# 3. API Gateway validates token
POST /api/v1/service/validate-token
Authorization: Bearer sanctum_token
```

### API Gateway Integration
```php
// In API Gateway middleware
public function handle($request, Closure $next)
{
    $token = $request->bearerToken();
    
    // Validate Sanctum token with Auth Service
    $response = $this->authClient->post('/api/v1/service/validate-token', [
        'headers' => ['Authorization' => "Bearer {$token}"]
    ]);
    
    if ($response->json('valid')) {
        $request->merge(['user' => $response->json('user')]);
        return $next($request);
    }
    
    return response()->json(['message' => 'Unauthorized'], 401);
}
```

## Configuration

### Environment Variables
```bash
# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=auth_service

# Redis
REDIS_HOST=redis

# Authentication
AUTH_TOKEN_EXPIRE_IN=3600
AUTH_REFRESH_TOKEN_EXPIRE_IN=2592000
AUTH_PASSWORD_MIN_LENGTH=8
AUTH_LOGIN_ATTEMPTS=5
AUTH_LOGIN_DECAY_MINUTES=1

# Sanctum (Service-to-Service)
SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
SANCTUM_TOKEN_EXPIRATION=null

# Passport (OAuth2)
PASSPORT_CLIENT_UUIDS=false
PASSPORT_PERSONAL_ACCESS_CLIENT_ID=
PASSPORT_PERSONAL_ACCESS_CLIENT_SECRET=

# Service URLs
API_GATEWAY_URL=http://api-gateway:8000
USER_SERVICE_URL=http://user-service:8002
```

## Security Considerations

### Token Security
- **Sanctum Tokens**: Short-lived, service-specific scopes
- **Passport Tokens**: OAuth2 compliant with proper scopes
- **Token Rotation**: Automatic token refresh mechanisms
- **Token Revocation**: Immediate token invalidation on logout

### Rate Limiting
- **Login Attempts**: 5 attempts per minute per IP
- **Password Reset**: 3 attempts per 15 minutes per email
- **Token Generation**: 10 tokens per minute per user

### Password Security
- **Minimum Length**: 8 characters (configurable)
- **Complexity Requirements**: Special chars, numbers, uppercase
- **Hashing**: bcrypt with configurable rounds
- **Reset Security**: Time-limited reset tokens

## Database Schema

### Users Table
```sql
- id (uuid, primary key)
- name (string)
- email (string, unique, indexed)
- email_verified_at (timestamp, nullable)
- password (string, hashed)
- status (enum: active, inactive, suspended, pending_verification)
- last_login_at (timestamp, nullable)
- timestamps, soft_deletes
```

### OAuth Tables (Passport)
- `oauth_clients` - OAuth2 client applications
- `oauth_access_tokens` - OAuth2 access tokens
- `oauth_refresh_tokens` - OAuth2 refresh tokens
- `oauth_auth_codes` - OAuth2 authorization codes

### Sanctum Tables
- `personal_access_tokens` - Sanctum personal access tokens

## Event Publishing

The service publishes domain events for user lifecycle:

- **UserRegistered** - When a new user registers
- **UserLoggedIn** - When a user logs in
- **UserLoggedOut** - When a user logs out
- **EmailVerified** - When email is verified
- **PasswordReset** - When password reset is requested
- **PasswordUpdated** - When password is updated

## Integration

### With API Gateway
- Provides token validation endpoints
- Supports service-to-service authentication
- Enables request routing with user context

### With User Service
- Publishes user creation events
- Provides authentication context
- Supports user profile management

### With Other Services
- Validates service tokens
- Provides user authentication
- Enables secure inter-service communication

## Monitoring

### Health Check
```bash
curl http://localhost:8001/health
```

### Metrics
```bash
curl http://localhost:8001/metrics
```

### Prometheus Metrics
- `auth_requests_total` - Total authentication requests
- `auth_request_duration_seconds` - Authentication request duration
- `auth_tokens_active` - Number of active tokens
- `auth_login_attempts` - Login attempt metrics
- `auth_password_resets` - Password reset metrics

## Development

### Installation
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan passport:install
```

### Testing
```bash
php artisan test
```

### Running
```bash
php artisan serve --port=8001
```

## Deployment

### Docker
```dockerfile
FROM php:8.2-fpm
# ... Laravel setup
COPY . /var/www/html
RUN composer install --no-dev --optimize-autoloader
RUN php artisan passport:keys --force
```

### Environment Setup
```bash
# Production environment variables
AUTH_TOKEN_EXPIRE_IN=3600
AUTH_PASSWORD_MIN_LENGTH=12
AUTH_LOGIN_ATTEMPTS=3
SANCTUM_TOKEN_EXPIRATION=3600
PASSPORT_CLIENT_UUIDS=true
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Implement changes with tests
4. Submit a pull request

## License

This project is licensed under the MIT License.