# CI/CD Pipeline Documentation - Laravel 12 Microservices

A comprehensive CI/CD pipeline for Laravel 12 microservices architecture using GitHub Actions, Docker, and Kubernetes.

## Pipeline Overview

### 🚀 Pipeline Stages

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Code Push     │───►│   Testing       │───►│   Building      │
│   / PR          │    │   & Quality     │    │   & Security    │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Staging       │◄───│   Integration   │◄───│   Docker        │
│   Deployment    │    │   Tests         │    │   Images        │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Production    │◄───│   E2E Tests     │◄───│   Performance   │
│   Deployment    │    │   & Smoke       │    │   Tests          │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

## Workflow Files

### 1. Main CI/CD Pipeline (`.github/workflows/ci-cd.yml`)

**Triggers:**
- Push to `main` or `develop` branches
- Pull requests to `main` or `develop` branches
- Release creation

**Jobs:**
- **Test**: Unit, Feature, Integration, E2E, and Performance tests
- **Security**: Security audit and vulnerability scanning
- **Code Quality**: Code style and static analysis
- **Build**: Docker image building and pushing
- **Deploy Staging**: Deploy to staging environment
- **Deploy Production**: Deploy to production environment

### 2. Dependency Updates (`.github/workflows/dependency-updates.yml`)

**Triggers:**
- Scheduled (every Monday at 9 AM UTC)
- Manual workflow dispatch

**Jobs:**
- **Security Audit**: Check for security vulnerabilities
- **Dependency Check**: Check for outdated dependencies
- **Create Update PRs**: Automatically create PRs for updates
- **Security Updates**: Create PRs for security updates only

## Testing Strategy

### Test Matrix

| Service | Unit Tests | Feature Tests | Integration Tests | E2E Tests | Performance Tests |
|---------|------------|---------------|-------------------|-----------|-------------------|
| Auth Service | ✅ | ✅ | ✅ | ✅ | ✅ |
| API Gateway | ✅ | ✅ | ✅ | ✅ | ✅ |
| User Service | ✅ | ✅ | ✅ | ✅ | ✅ |
| Shared Package | ✅ | ❌ | ✅ | ✅ | ✅ |

### Test Execution

```bash
# Run all tests
./vendor/bin/pest

# Run specific test suites
./vendor/bin/pest --testsuite=unit
./vendor/bin/pest --testsuite=feature
./vendor/bin/pest --testsuite=integration
./vendor/bin/pest --testsuite=e2e
./vendor/bin/pest --testsuite=performance

# Run with coverage
./vendor/bin/pest --coverage

# Run in parallel
./vendor/bin/pest --parallel
```

### Test Coverage Targets

- **Unit Tests**: 90%+ coverage
- **Feature Tests**: 80%+ coverage
- **Integration Tests**: 70%+ coverage
- **Overall**: 80%+ coverage

## Docker Strategy

### Multi-Stage Builds

Each service uses multi-stage Docker builds:

```dockerfile
# Base stage - common dependencies
FROM php:8.2-fpm-alpine AS base

# Production stage - optimized for production
FROM base AS production

# Development stage - includes debugging tools
FROM base AS development

# Testing stage - includes testing tools
FROM base AS testing
```

### Docker Images

| Service | Base Image | Size | Features |
|---------|------------|------|----------|
| Auth Service | `php:8.2-fpm-alpine` | ~200MB | PHP 8.2, PostgreSQL, Redis, RabbitMQ |
| API Gateway | `php:8.2-fpm-alpine` | ~200MB | PHP 8.2, Nginx, Redis, Circuit Breaker |
| User Service | `php:8.2-fpm-alpine` | ~250MB | PHP 8.2, PostgreSQL, Redis, Elasticsearch, ImageMagick |

### Image Registry

- **Registry**: GitHub Container Registry (ghcr.io)
- **Organization**: `your-org/laraarchproductionkit`
- **Images**: `auth-service`, `api-gateway`, `user-service`

## Kubernetes Deployment

### Environments

#### Staging Environment
- **Namespace**: `microservices-staging`
- **Replicas**: 2 per service
- **Resources**: 256Mi memory, 250m CPU
- **Domain**: `*-staging.yourdomain.com`
- **SSL**: Disabled
- **Debug**: Enabled

#### Production Environment
- **Namespace**: `microservices-production`
- **Replicas**: 3 per service
- **Resources**: 512Mi memory, 500m CPU
- **Domain**: `*.yourdomain.com`
- **SSL**: Enabled (Let's Encrypt)
- **Debug**: Disabled
- **HPA**: Enabled (3-15 replicas)
- **PDB**: Enabled (min 2 available)

### Kubernetes Manifests

#### Staging (`k8s/staging/deployment.yaml`)
```yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: auth-service
  namespace: microservices-staging
spec:
  replicas: 2
  selector:
    matchLabels:
      app: auth-service
  template:
    spec:
      containers:
      - name: auth-service
        image: ghcr.io/your-org/laraarchproductionkit/auth-service:develop
        ports:
        - containerPort: 8001
        resources:
          requests:
            memory: "256Mi"
            cpu: "250m"
          limits:
            memory: "512Mi"
            cpu: "500m"
```

#### Production (`k8s/production/deployment.yaml`)
```yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: auth-service
  namespace: microservices-production
spec:
  replicas: 3
  selector:
    matchLabels:
      app: auth-service
  template:
    spec:
      containers:
      - name: auth-service
        image: ghcr.io/your-org/laraarchproductionkit/auth-service:latest
        ports:
        - containerPort: 8001
        resources:
          requests:
            memory: "512Mi"
            cpu: "500m"
          limits:
            memory: "1Gi"
            cpu: "1000m"
        securityContext:
          runAsNonRoot: true
          runAsUser: 1000
          allowPrivilegeEscalation: false
          readOnlyRootFilesystem: true
```

## Security Features

### Container Security

- **Non-root user**: All containers run as user 1000
- **Read-only filesystem**: Prevents malicious writes
- **No privilege escalation**: Dropped all capabilities
- **Minimal base image**: Alpine Linux for smaller attack surface

### Secret Management

- **Kubernetes Secrets**: Database passwords, API keys
- **Base64 encoding**: Secrets encoded in manifests
- **Environment-specific**: Different secrets for staging/production

### Security Scanning

- **Composer Audit**: Check for known vulnerabilities
- **Snyk**: Additional security scanning
- **Dependency Updates**: Automated security updates

## Monitoring & Observability

### Health Checks

```yaml
livenessProbe:
  httpGet:
    path: /health
    port: 8001
  initialDelaySeconds: 60
  periodSeconds: 30
  timeoutSeconds: 10
  failureThreshold: 3

readinessProbe:
  httpGet:
    path: /health
    port: 8001
  initialDelaySeconds: 30
  periodSeconds: 10
  timeoutSeconds: 5
  failureThreshold: 3
```

### Logging

- **Structured Logging**: JSON format for all services
- **Log Levels**: Configurable per environment
- **Centralized Logging**: Aggregated in Kubernetes

### Metrics

- **Prometheus Metrics**: Custom business metrics
- **System Metrics**: CPU, memory, disk usage
- **Application Metrics**: Request rates, response times

## Deployment Strategy

### Blue-Green Deployment

1. **Deploy to staging** first
2. **Run smoke tests** on staging
3. **Deploy to production** with zero downtime
4. **Health checks** ensure services are ready
5. **Rollback** capability if issues detected

### Rollback Strategy

```bash
# Rollback to previous version
kubectl rollout undo deployment/auth-service -n microservices-production

# Check rollout status
kubectl rollout status deployment/auth-service -n microservices-production

# View rollout history
kubectl rollout history deployment/auth-service -n microservices-production
```

## Environment Configuration

### Staging Environment

```bash
# Environment Variables
APP_ENV=staging
APP_DEBUG=true
DB_CONNECTION=pgsql
DB_HOST=postgres-staging
REDIS_HOST=redis-staging
RABBITMQ_HOST=rabbitmq-staging

# Security Settings
AUTH_PASSWORD_MIN_LENGTH=8
AUTH_LOGIN_ATTEMPTS=5
CIRCUIT_BREAKER_FAILURE_THRESHOLD=5
RATE_LIMIT_PER_USER=1000
```

### Production Environment

```bash
# Environment Variables
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=pgsql
DB_HOST=postgres-production
REDIS_HOST=redis-production
RABBITMQ_HOST=rabbitmq-production

# Security Settings
AUTH_PASSWORD_MIN_LENGTH=12
AUTH_LOGIN_ATTEMPTS=3
CIRCUIT_BREAKER_FAILURE_THRESHOLD=3
RATE_LIMIT_PER_USER=500
```

## CI/CD Best Practices

### 1. Fast Feedback

- **Parallel Testing**: Run tests in parallel
- **Caching**: Cache dependencies and build artifacts
- **Incremental Builds**: Only build changed services

### 2. Quality Gates

- **Test Coverage**: Minimum 80% coverage required
- **Security Audit**: No high-severity vulnerabilities
- **Code Quality**: Pass all linting and static analysis

### 3. Deployment Safety

- **Staging First**: Always deploy to staging first
- **Health Checks**: Verify services are healthy
- **Rollback Ready**: Quick rollback capability
- **Monitoring**: Continuous monitoring during deployment

### 4. Security

- **Least Privilege**: Minimal permissions for CI/CD
- **Secret Management**: Secure handling of secrets
- **Container Security**: Hardened container images
- **Dependency Updates**: Regular security updates

## Troubleshooting

### Common Issues

#### 1. Test Failures
```bash
# Check test logs
kubectl logs -n microservices-staging deployment/auth-service

# Run tests locally
./vendor/bin/pest --testsuite=unit
```

#### 2. Build Failures
```bash
# Check build logs
docker build -t auth-service:test services/auth-service/

# Check Dockerfile syntax
docker run --rm -v $(pwd):/app hadolint/hadolint services/auth-service/Dockerfile
```

#### 3. Deployment Issues
```bash
# Check pod status
kubectl get pods -n microservices-production

# Check service status
kubectl get services -n microservices-production

# Check ingress status
kubectl get ingress -n microservices-production
```

#### 4. Performance Issues
```bash
# Check resource usage
kubectl top pods -n microservices-production

# Check HPA status
kubectl get hpa -n microservices-production

# Check pod logs
kubectl logs -n microservices-production deployment/auth-service
```

### Debug Commands

```bash
# Access pod shell
kubectl exec -it -n microservices-production deployment/auth-service -- /bin/sh

# Port forward for local testing
kubectl port-forward -n microservices-production service/auth-service 8001:8001

# Check configuration
kubectl describe configmap auth-service-config -n microservices-production

# Check secrets
kubectl describe secret auth-service-secrets -n microservices-production
```

## Performance Optimization

### Build Optimization

- **Multi-stage builds**: Reduce final image size
- **Layer caching**: Cache dependencies
- **Parallel builds**: Build multiple services simultaneously

### Runtime Optimization

- **Resource limits**: Prevent resource exhaustion
- **HPA**: Automatic scaling based on metrics
- **PDB**: Ensure availability during updates

### Network Optimization

- **Service mesh**: Istio for advanced networking
- **Load balancing**: Distribute traffic evenly
- **Caching**: Redis for response caching

## Monitoring & Alerting

### Metrics Collection

- **Prometheus**: Metrics collection and storage
- **Grafana**: Visualization and dashboards
- **AlertManager**: Alerting and notifications

### Key Metrics

- **Application Metrics**: Request rate, response time, error rate
- **Infrastructure Metrics**: CPU, memory, disk, network
- **Business Metrics**: User registrations, orders, payments

### Alerting Rules

```yaml
# High error rate
- alert: HighErrorRate
  expr: rate(http_requests_total{status=~"5.."}[5m]) > 0.1
  for: 5m
  labels:
    severity: critical
  annotations:
    summary: High error rate detected

# High CPU usage
- alert: HighCPUUsage
  expr: cpu_usage_percent > 80
  for: 10m
  labels:
    severity: warning
  annotations:
    summary: High CPU usage detected
```

## Conclusion

This CI/CD pipeline provides:

- **Comprehensive Testing**: Unit, Feature, Integration, E2E, and Performance tests
- **Security**: Automated security scanning and updates
- **Quality**: Code quality checks and coverage requirements
- **Deployment**: Automated deployment to staging and production
- **Monitoring**: Health checks and observability
- **Scalability**: Horizontal Pod Autoscaling and resource management
- **Reliability**: Rollback capabilities and failure recovery

The pipeline ensures high-quality, secure, and reliable deployments while maintaining fast feedback loops and operational excellence.
