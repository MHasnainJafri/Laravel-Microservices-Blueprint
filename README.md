# User Service

A comprehensive user management microservice built with Laravel 12, implementing Domain-Driven Design (DDD) principles.

## Features

### Core Functionality
- **User Profile Management** - Create, read, update, delete user profiles
- **Avatar Upload** - Image upload with automatic thumbnail generation
- **User Preferences** - Key-value preference storage system
- **Follow/Unfollow** - Social relationship management
- **User Verification** - Multi-type verification system (email, phone, identity)
- **Activity Tracking** - Comprehensive audit logging
- **Search & Filtering** - Advanced user search capabilities
- **GDPR Compliance** - Data export functionality

### Technical Features
- **Domain-Driven Design** - Clean architecture with separated layers
- **Event-Driven Architecture** - Domain events for decoupled communication
- **Image Processing** - Automatic avatar resizing and optimization
- **Elasticsearch Integration** - Full-text search capabilities
- **S3 Storage** - Scalable file storage for avatars
- **Rate Limiting** - API protection and abuse prevention
- **Health Monitoring** - Service health checks and metrics

## Architecture

### Domain Layer
- **Models**: User, UserPreference, UserActivity, UserFollow, UserVerification
- **Value Objects**: Avatar, Bio, UserMetadata
- **Enums**: UserStatus, VerificationType, ActivityType
- **Events**: UserCreated, UserUpdated, UserFollowed, AvatarUploaded, UserVerified
- **Exceptions**: UserNotFoundException, CannotFollowSelfException, InvalidAvatarException

### Application Layer
- **Commands**: CreateUserCommand, UpdateUserCommand, UploadAvatarCommand, FollowUserCommand, VerifyUserCommand
- **Queries**: GetUserQuery, SearchUsersQuery, GetUserFollowersQuery
- **Handlers**: Command and query handlers for business logic
- **DTOs**: UserDTO, CreateUserDTO, UpdateUserDTO, UserSearchDTO
- **Services**: UserService, AvatarService, UserSearchService
- **Contracts**: Repository interfaces

### Infrastructure Layer
- **Repositories**: Eloquent implementations of repository contracts
- **Controllers**: RESTful API controllers
- **Requests**: Form request validation
- **Resources**: API response transformation
- **Jobs**: Background job processing
- **Storage**: S3 integration for file storage

## API Endpoints

### User Management
- `GET /api/users` - List users with search and filtering
- `GET /api/users/{id}` - Get user by ID
- `POST /api/users` - Create new user
- `PUT /api/users/{id}` - Update user
- `DELETE /api/users/{id}` - Delete user (soft delete)

### Avatar Management
- `POST /api/users/{id}/avatar` - Upload user avatar

### Social Features
- `GET /api/users/{id}/followers` - Get user followers
- `GET /api/users/{id}/following` - Get user following
- `POST /api/users/{id}/follow` - Follow user
- `DELETE /api/users/{id}/follow` - Unfollow user

### System Endpoints
- `GET /health` - Service health check
- `GET /metrics` - Prometheus metrics

## Database Schema

### Users Table
```sql
- id (uuid, primary key)
- name (string)
- email (string, unique, indexed)
- email_verified_at (timestamp, nullable)
- bio (text, nullable)
- avatar_url (string, nullable)
- avatar_thumbnail_url (string, nullable)
- avatar_original_url (string, nullable)
- status (enum: active, inactive, suspended, pending_verification)
- metadata (jsonb, nullable)
- last_login_at (timestamp, nullable)
- timestamps, soft_deletes
```

### User Preferences Table
```sql
- id (uuid, primary key)
- user_id (uuid, foreign key)
- key (string, indexed)
- value (text)
- timestamps
- unique(user_id, key)
```

### User Activities Table
```sql
- id (uuid, primary key)
- user_id (uuid, foreign key)
- type (enum, indexed)
- description (text)
- metadata (jsonb, nullable)
- created_at (timestamp, indexed)
```

### User Follows Table
```sql
- id (uuid, primary key)
- follower_id (uuid, foreign key)
- following_id (uuid, foreign key)
- created_at (timestamp)
- unique(follower_id, following_id)
```

### User Verifications Table
```sql
- id (uuid, primary key)
- user_id (uuid, foreign key)
- type (enum: email, phone, identity)
- verified_at (timestamp, nullable)
- timestamps
- unique(user_id, type)
```

## Configuration

### Environment Variables
```bash
# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=user_service

# Redis
REDIS_HOST=redis

# AWS S3
AWS_ACCESS_KEY_ID=your-key
AWS_SECRET_ACCESS_KEY=your-secret
AWS_BUCKET=your-bucket

# Elasticsearch
ELASTICSEARCH_HOST=elasticsearch
ELASTICSEARCH_PORT=9200

# Service URLs
API_GATEWAY_URL=http://api-gateway:8000
AUTH_SERVICE_URL=http://auth-service:8001
```

## Installation

1. **Install Dependencies**
   ```bash
   composer install
   ```

2. **Configure Environment**
   ```bash
   cp env.user-service .env
   ```

3. **Run Migrations**
   ```bash
   php artisan migrate
   ```

4. **Start Service**
   ```bash
   php artisan serve --port=8002
   ```

## Testing

```bash
# Run all tests
php artisan test

# Run specific test suites
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

## Monitoring

### Health Check
```bash
curl http://localhost:8002/health
```

### Metrics
```bash
curl http://localhost:8002/metrics
```

## Event Publishing

The service publishes the following domain events:

- **UserCreated** - When a new user is created
- **UserUpdated** - When user profile is updated
- **UserFollowed** - When a user follows another user
- **AvatarUploaded** - When a user uploads an avatar
- **UserVerified** - When a user completes verification

## Integration

### With Auth Service
- Receives user creation events from Auth Service
- Provides user profile data for authentication

### With API Gateway
- Registers with API Gateway for routing
- Provides health check endpoints

### With Elasticsearch
- Indexes user data for search
- Provides full-text search capabilities

## Security

- **Input Validation** - Comprehensive request validation
- **File Upload Security** - Image type and size validation
- **Rate Limiting** - API abuse prevention
- **Authentication** - JWT token validation
- **Authorization** - Role-based access control

## Performance

- **Database Indexing** - Optimized queries with proper indexes
- **Caching** - Redis caching for frequently accessed data
- **Image Optimization** - Automatic image compression and resizing
- **Pagination** - Efficient data pagination
- **Background Processing** - Async job processing

## GDPR Compliance

- **Data Export** - User data export functionality
- **Data Deletion** - Soft delete with data retention policies
- **Audit Logging** - Comprehensive activity tracking
- **Privacy Controls** - User preference management

## Development

### Code Style
- PSR-12 coding standards
- Laravel best practices
- DDD principles
- Comprehensive documentation

### Testing Strategy
- Unit tests for domain logic
- Feature tests for API endpoints
- Integration tests for external services
- End-to-end tests for workflows

## Deployment

### Docker
```bash
docker build -t user-service .
docker run -p 8002:8002 user-service
```

### Kubernetes
```yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: user-service
spec:
  replicas: 3
  selector:
    matchLabels:
      app: user-service
  template:
    metadata:
      labels:
        app: user-service
    spec:
      containers:
      - name: user-service
        image: user-service:latest
        ports:
        - containerPort: 8002
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Implement changes with tests
4. Submit a pull request

## License

This project is licensed under the MIT License.