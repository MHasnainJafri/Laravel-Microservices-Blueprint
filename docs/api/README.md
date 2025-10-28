# API Documentation

This document provides comprehensive API documentation for the Laravel 12 Microservices platform.

## Table of Contents

1. [Overview](#overview)
2. [Authentication](#authentication)
3. [API Gateway](#api-gateway)
4. [Auth Service](#auth-service)
5. [User Service](#user-service)
6. [Error Handling](#error-handling)
7. [Rate Limiting](#rate-limiting)
8. [Circuit Breaker](#circuit-breaker)
9. [Request/Response Format](#requestresponse-format)
10. [SDK Examples](#sdk-examples)

## Overview

The Laravel 12 Microservices platform provides a comprehensive set of APIs for building scalable, distributed applications. The platform consists of multiple microservices that communicate through an API Gateway.

### Architecture

```
Client → API Gateway → Microservices
                    ├── Auth Service
                    ├── User Service
                    ├── Order Service
                    └── Payment Service
```

### Base URLs

- **Production**: `https://api.yourdomain.com`
- **Staging**: `https://api-staging.yourdomain.com`
- **Development**: `http://localhost:8000`

### API Versioning

All APIs use version 1 (`/api/v1/`) and follow semantic versioning principles.

## Authentication

The platform supports multiple authentication methods:

### 1. JWT Bearer Token (Recommended)

```http
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

### 2. API Key (Service-to-Service)

```http
X-API-Key: your-api-key-here
```

### 3. OAuth2 (Laravel Passport)

```http
Authorization: Bearer oauth2-access-token
```

### Getting a Token

#### Register a new user:

```http
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "securepassword123",
  "password_confirmation": "securepassword123"
}
```

#### Login:

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "securepassword123"
}
```

#### Response:

```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "uuid": "550e8400-e29b-41d4-a716-446655440000",
      "name": "John Doe",
      "email": "john@example.com",
      "status": "active"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

## API Gateway

The API Gateway serves as the single entry point for all client requests and provides:

- **Request Routing**: Routes requests to appropriate microservices
- **Authentication**: Validates JWT tokens
- **Rate Limiting**: Prevents abuse
- **Circuit Breaker**: Prevents cascading failures
- **Request/Response Transformation**: Modifies requests and responses
- **CORS**: Handles cross-origin requests
- **API Versioning**: Manages API versions

### Routing Map

| Path Pattern | Target Service | Port |
|--------------|----------------|------|
| `/api/v1/auth/*` | Auth Service | 8001 |
| `/api/v1/users/*` | User Service | 8002 |
| `/api/v1/orders/*` | Order Service | 8003 |
| `/api/v1/payments/*` | Payment Service | 8004 |

### Health Check

```http
GET /health
```

Response:

```json
{
  "status": "healthy",
  "timestamp": "2024-01-15T10:30:00Z",
  "gateway": {
    "status": "healthy",
    "version": "1.0.0"
  },
  "services": {
    "auth-service": {
      "status": "healthy",
      "response_time": "15ms",
      "last_check": "2024-01-15T10:30:00Z"
    },
    "user-service": {
      "status": "healthy",
      "response_time": "25ms",
      "last_check": "2024-01-15T10:30:00Z"
    }
  }
}
```

### Metrics

```http
GET /metrics
```

Returns Prometheus metrics in text format.

## Auth Service

The Auth Service handles user authentication, authorization, and session management.

### Endpoints

#### Register User

```http
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "securepassword123",
  "password_confirmation": "securepassword123"
}
```

#### Login

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "securepassword123"
}
```

#### Get Current User

```http
GET /api/v1/auth/me
Authorization: Bearer your-jwt-token
```

#### Refresh Token

```http
POST /api/v1/auth/refresh
Authorization: Bearer your-jwt-token
```

#### Logout

```http
POST /api/v1/auth/logout
Authorization: Bearer your-jwt-token
```

#### Verify Email

```http
POST /api/v1/auth/verify-email/{token}
```

### Rate Limiting

- **Login**: 5 attempts per minute per IP
- **Register**: 3 attempts per minute per IP
- **General**: 1000 requests per hour per user

## User Service

The User Service manages user profiles, avatars, preferences, and social features.

### Endpoints

#### List Users

```http
GET /api/v1/users?search=john&status=active&page=1&per_page=15
Authorization: Bearer your-jwt-token
```

#### Get User

```http
GET /api/v1/users/{uuid}
Authorization: Bearer your-jwt-token
```

#### Create User

```http
POST /api/v1/users
Authorization: Bearer your-jwt-token
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "bio": "Software developer"
}
```

#### Update User

```http
PUT /api/v1/users/{uuid}
Authorization: Bearer your-jwt-token
Content-Type: application/json

{
  "name": "John Smith",
  "bio": "Senior software developer"
}
```

#### Delete User

```http
DELETE /api/v1/users/{uuid}
Authorization: Bearer your-jwt-token
```

#### Upload Avatar

```http
POST /api/v1/users/{uuid}/avatar
Authorization: Bearer your-jwt-token
Content-Type: multipart/form-data

avatar: [binary file]
crop_x: 0
crop_y: 0
crop_width: 200
crop_height: 200
```

#### Follow User

```http
POST /api/v1/users/{uuid}/follow
Authorization: Bearer your-jwt-token
```

#### Unfollow User

```http
DELETE /api/v1/users/{uuid}/follow
Authorization: Bearer your-jwt-token
```

#### Get Followers

```http
GET /api/v1/users/{uuid}/followers?page=1&per_page=15
Authorization: Bearer your-jwt-token
```

#### Get Following

```http
GET /api/v1/users/{uuid}/following?page=1&per_page=15
Authorization: Bearer your-jwt-token
```

#### Get User Activities

```http
GET /api/v1/users/{uuid}/activities?type=profile_update&page=1&per_page=15
Authorization: Bearer your-jwt-token
```

#### Verify User

```http
POST /api/v1/users/{uuid}/verify/{type}
Authorization: Bearer your-jwt-token
Content-Type: application/json

{
  "verification_code": "123456"
}
```

#### Export User Data

```http
GET /api/v1/users/{uuid}/export?format=json
Authorization: Bearer your-jwt-token
```

## Error Handling

The API uses consistent error response format:

```json
{
  "success": false,
  "message": "Error description",
  "error_code": "ERROR_CODE",
  "errors": {
    "field": ["Error message"]
  },
  "correlation_id": "req_123456789"
}
```

### Common Error Codes

| Code | HTTP Status | Description |
|------|-------------|-------------|
| `VALIDATION_ERROR` | 400 | Validation failed |
| `UNAUTHORIZED` | 401 | Authentication required |
| `FORBIDDEN` | 403 | Insufficient permissions |
| `NOT_FOUND` | 404 | Resource not found |
| `CONFLICT` | 409 | Resource already exists |
| `RATE_LIMIT_EXCEEDED` | 429 | Rate limit exceeded |
| `CIRCUIT_BREAKER_OPEN` | 503 | Service temporarily unavailable |
| `SERVICE_TIMEOUT` | 504 | Service request timeout |
| `INTERNAL_SERVER_ERROR` | 500 | Internal server error |

### Circuit Breaker Errors

When a service is unavailable due to circuit breaker:

```json
{
  "success": false,
  "message": "Service temporarily unavailable",
  "error_code": "CIRCUIT_BREAKER_OPEN",
  "service": "auth-service",
  "circuit_state": "open",
  "retry_after": 30,
  "correlation_id": "req_123456789"
}
```

## Rate Limiting

The API Gateway implements rate limiting to prevent abuse:

### Limits

- **Per User**: 1000 requests/hour
- **Per IP**: 100 requests/hour
- **Per Endpoint**: Configurable per endpoint

### Headers

Rate limit information is included in response headers:

```http
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1642248000
```

### Rate Limit Exceeded

```json
{
  "success": false,
  "message": "Rate limit exceeded",
  "error_code": "RATE_LIMIT_EXCEEDED",
  "limit_type": "user",
  "limit_value": 1000,
  "window_seconds": 3600,
  "retry_after": 60,
  "correlation_id": "req_123456789"
}
```

## Circuit Breaker

The API Gateway implements circuit breaker pattern to prevent cascading failures:

### Configuration

- **Failure Threshold**: 5 failures in 60 seconds
- **Half-Open Timeout**: 30 seconds
- **Success Threshold**: 2 successful requests to close

### States

1. **Closed**: Normal operation
2. **Open**: Circuit is open, requests are rejected
3. **Half-Open**: Testing if service is back online

## Request/Response Format

### Request Headers

```http
Content-Type: application/json
Authorization: Bearer your-jwt-token
X-Correlation-ID: req_123456789
X-Request-ID: req_123456789
```

### Response Format

All responses follow this format:

```json
{
  "success": true,
  "message": "Operation successful",
  "data": {
    // Response data
  },
  "meta": {
    // Additional metadata
  },
  "correlation_id": "req_123456789"
}
```

### Pagination

Paginated responses include pagination metadata:

```json
{
  "success": true,
  "message": "Users retrieved successfully",
  "data": [
    // Array of items
  ],
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 100,
      "last_page": 7,
      "from": 1,
      "to": 15
    }
  },
  "correlation_id": "req_123456789"
}
```

## SDK Examples

### JavaScript/Node.js

```javascript
const axios = require('axios');

class MicroservicesClient {
  constructor(baseURL, token) {
    this.client = axios.create({
      baseURL,
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json'
      }
    });
  }

  async register(userData) {
    const response = await this.client.post('/api/v1/auth/register', userData);
    return response.data;
  }

  async login(email, password) {
    const response = await this.client.post('/api/v1/auth/login', {
      email,
      password
    });
    return response.data;
  }

  async getUsers(params = {}) {
    const response = await this.client.get('/api/v1/users', { params });
    return response.data;
  }

  async getUser(uuid) {
    const response = await this.client.get(`/api/v1/users/${uuid}`);
    return response.data;
  }

  async updateUser(uuid, userData) {
    const response = await this.client.put(`/api/v1/users/${uuid}`, userData);
    return response.data;
  }

  async uploadAvatar(uuid, file) {
    const formData = new FormData();
    formData.append('avatar', file);
    
    const response = await this.client.post(`/api/v1/users/${uuid}/avatar`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    });
    return response.data;
  }

  async followUser(uuid) {
    const response = await this.client.post(`/api/v1/users/${uuid}/follow`);
    return response.data;
  }

  async unfollowUser(uuid) {
    const response = await this.client.delete(`/api/v1/users/${uuid}/follow`);
    return response.data;
  }
}

// Usage
const client = new MicroservicesClient('https://api.yourdomain.com', 'your-jwt-token');

// Register and login
const registerResponse = await client.register({
  name: 'John Doe',
  email: 'john@example.com',
  password: 'securepassword123',
  password_confirmation: 'securepassword123'
});

const loginResponse = await client.login('john@example.com', 'securepassword123');
const token = loginResponse.data.token;

// Create authenticated client
const authenticatedClient = new MicroservicesClient('https://api.yourdomain.com', token);

// Use authenticated endpoints
const users = await authenticatedClient.getUsers({ search: 'john' });
const user = await authenticatedClient.getUser('550e8400-e29b-41d4-a716-446655440000');
```

### PHP

```php
<?php

class MicroservicesClient
{
    private $baseURL;
    private $token;
    private $httpClient;

    public function __construct($baseURL, $token = null)
    {
        $this->baseURL = $baseURL;
        $this->token = $token;
        $this->httpClient = new GuzzleHttp\Client([
            'base_uri' => $baseURL,
            'headers' => [
                'Authorization' => $token ? "Bearer {$token}" : null,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ]
        ]);
    }

    public function register($userData)
    {
        $response = $this->httpClient->post('/api/v1/auth/register', [
            'json' => $userData
        ]);
        return json_decode($response->getBody(), true);
    }

    public function login($email, $password)
    {
        $response = $this->httpClient->post('/api/v1/auth/login', [
            'json' => [
                'email' => $email,
                'password' => $password
            ]
        ]);
        return json_decode($response->getBody(), true);
    }

    public function getUsers($params = [])
    {
        $response = $this->httpClient->get('/api/v1/users', [
            'query' => $params
        ]);
        return json_decode($response->getBody(), true);
    }

    public function getUser($uuid)
    {
        $response = $this->httpClient->get("/api/v1/users/{$uuid}");
        return json_decode($response->getBody(), true);
    }

    public function updateUser($uuid, $userData)
    {
        $response = $this->httpClient->put("/api/v1/users/{$uuid}", [
            'json' => $userData
        ]);
        return json_decode($response->getBody(), true);
    }

    public function uploadAvatar($uuid, $filePath)
    {
        $response = $this->httpClient->post("/api/v1/users/{$uuid}/avatar", [
            'multipart' => [
                [
                    'name' => 'avatar',
                    'contents' => fopen($filePath, 'r')
                ]
            ]
        ]);
        return json_decode($response->getBody(), true);
    }

    public function followUser($uuid)
    {
        $response = $this->httpClient->post("/api/v1/users/{$uuid}/follow");
        return json_decode($response->getBody(), true);
    }

    public function unfollowUser($uuid)
    {
        $response = $this->httpClient->delete("/api/v1/users/{$uuid}/follow");
        return json_decode($response->getBody(), true);
    }
}

// Usage
$client = new MicroservicesClient('https://api.yourdomain.com');

// Register and login
$registerResponse = $client->register([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => 'securepassword123',
    'password_confirmation' => 'securepassword123'
]);

$loginResponse = $client->login('john@example.com', 'securepassword123');
$token = $loginResponse['data']['token'];

// Create authenticated client
$authenticatedClient = new MicroservicesClient('https://api.yourdomain.com', $token);

// Use authenticated endpoints
$users = $authenticatedClient->getUsers(['search' => 'john']);
$user = $authenticatedClient->getUser('550e8400-e29b-41d4-a716-446655440000');
```

### Python

```python
import requests
import json

class MicroservicesClient:
    def __init__(self, base_url, token=None):
        self.base_url = base_url
        self.token = token
        self.session = requests.Session()
        
        if token:
            self.session.headers.update({
                'Authorization': f'Bearer {token}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            })

    def register(self, user_data):
        response = self.session.post(f'{self.base_url}/api/v1/auth/register', json=user_data)
        return response.json()

    def login(self, email, password):
        response = self.session.post(f'{self.base_url}/api/v1/auth/login', json={
            'email': email,
            'password': password
        })
        return response.json()

    def get_users(self, params=None):
        response = self.session.get(f'{self.base_url}/api/v1/users', params=params)
        return response.json()

    def get_user(self, uuid):
        response = self.session.get(f'{self.base_url}/api/v1/users/{uuid}')
        return response.json()

    def update_user(self, uuid, user_data):
        response = self.session.put(f'{self.base_url}/api/v1/users/{uuid}', json=user_data)
        return response.json()

    def upload_avatar(self, uuid, file_path):
        with open(file_path, 'rb') as f:
            files = {'avatar': f}
            response = self.session.post(f'{self.base_url}/api/v1/users/{uuid}/avatar', files=files)
        return response.json()

    def follow_user(self, uuid):
        response = self.session.post(f'{self.base_url}/api/v1/users/{uuid}/follow')
        return response.json()

    def unfollow_user(self, uuid):
        response = self.session.delete(f'{self.base_url}/api/v1/users/{uuid}/follow')
        return response.json()

# Usage
client = MicroservicesClient('https://api.yourdomain.com')

# Register and login
register_response = client.register({
    'name': 'John Doe',
    'email': 'john@example.com',
    'password': 'securepassword123',
    'password_confirmation': 'securepassword123'
})

login_response = client.login('john@example.com', 'securepassword123')
token = login_response['data']['token']

# Create authenticated client
authenticated_client = MicroservicesClient('https://api.yourdomain.com', token)

# Use authenticated endpoints
users = authenticated_client.get_users({'search': 'john'})
user = authenticated_client.get_user('550e8400-e29b-41d4-a716-446655440000')
```

## Testing

### Postman Collection

Import the provided Postman collection for easy API testing:

1. Download the collection file
2. Import into Postman
3. Set environment variables:
   - `base_url`: Your API base URL
   - `token`: JWT token for authentication

### cURL Examples

#### Register User

```bash
curl -X POST https://api.yourdomain.com/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "securepassword123",
    "password_confirmation": "securepassword123"
  }'
```

#### Login

```bash
curl -X POST https://api.yourdomain.com/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "securepassword123"
  }'
```

#### Get Users

```bash
curl -X GET "https://api.yourdomain.com/api/v1/users?search=john&page=1" \
  -H "Authorization: Bearer your-jwt-token"
```

#### Upload Avatar

```bash
curl -X POST https://api.yourdomain.com/api/v1/users/{uuid}/avatar \
  -H "Authorization: Bearer your-jwt-token" \
  -F "avatar=@/path/to/image.jpg"
```

## Support

For API support and questions:

- **Email**: api-support@yourdomain.com
- **Documentation**: https://yourdomain.com/docs
- **Status Page**: https://status.yourdomain.com

## Changelog

### Version 1.0.0 (2024-01-15)

- Initial release
- Auth Service with JWT authentication
- User Service with profile management
- API Gateway with routing and circuit breaker
- Rate limiting and monitoring
- Comprehensive documentation
