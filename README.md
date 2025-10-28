# Laravel 12 Microservices Architecture Platform

This is the root directory for our microservices platform. The current Laravel application will serve as our API Gateway.

## Project Structure

```
microservices-platform/
├── services/                    # Individual microservices
│   ├── auth-service/           # Authentication & Authorization
│   ├── user-service/          # User Management
│   ├── order-service/         # Order Processing
│   ├── payment-service/       # Payment Processing
│   └── notification-service/  # Notifications
├── infrastructure/            # Infrastructure as Code
│   ├── docker/               # Docker configurations
│   ├── kubernetes/           # K8s manifests
│   └── terraform/            # Infrastructure provisioning
├── shared/                   # Shared packages and contracts
│   ├── packages/            # Reusable packages
│   └── contracts/           # Service contracts
├── docker-compose.yml       # Root docker-compose
├── Makefile                 # Development commands
└── README.md               # This file
```

## Services Overview

- **API Gateway** (this Laravel app): Request routing, authentication, rate limiting
- **Auth Service**: User authentication, JWT tokens, RBAC
- **User Service**: User profiles, preferences, relationships
- **Order Service**: Order management, workflow
- **Payment Service**: Payment processing, transactions
- **Notification Service**: Email, SMS, push notifications

## Getting Started

1. Run `make up` to start all infrastructure services
2. Run `make install` to install dependencies for all services
3. Run `make test` to run tests for all services

## Development

Each service is a separate Laravel application with its own:
- Database migrations
- API endpoints
- Event publishing/listening
- Docker configuration
- Tests

## Architecture Principles

- Domain-Driven Design (DDD)
- Event-Driven Architecture
- Microservices with clear boundaries
- API-First design
- Infrastructure as Code
- Comprehensive testing
- Observability and monitoring