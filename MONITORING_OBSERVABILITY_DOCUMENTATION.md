# Monitoring & Observability Documentation - Laravel 12 Microservices

A comprehensive monitoring and observability solution for Laravel 12 microservices architecture using Prometheus, Grafana, and distributed tracing.

## Monitoring Architecture

### 🎯 Monitoring Stack

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Microservices │───►│   Prometheus    │───►│    Grafana      │
│   (Metrics)     │    │   (Collection)  │    │  (Visualization)│
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Jaeger        │◄───│   OpenTelemetry  │◄───│   AlertManager  │
│   (Tracing)     │    │   (Instrument.)  │    │   (Alerting)    │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Elasticsearch │    │   Structured     │    │   Slack/Email   │
│   (Logs)        │    │   Logging        │    │   (Notifications)│
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

## Metrics Collection

### Enhanced Metrics Collector

The `EnhancedMetricsCollector` provides comprehensive metrics collection:

#### **HTTP Request Metrics**
```php
// Request rate, duration, and response size
$metricsCollector->recordHttpRequest($method, $route, $statusCode, $duration, $responseSize);

// Examples:
$metricsCollector->recordHttpRequest('GET', '/api/v1/users', 200, 0.150, 1024);
$metricsCollector->recordHttpRequest('POST', '/api/v1/auth/login', 401, 0.080, 256);
```

#### **Business Metrics**
```php
// User metrics
$metricsCollector->recordUserRegistration();
$metricsCollector->recordUserLogin('password');
$metricsCollector->recordUserLogout();

// Order metrics
$metricsCollector->recordOrderCreated();
$metricsCollector->recordPaymentProcessed('success');
```

#### **System Metrics**
```php
// Resource usage
$metricsCollector->recordMemoryUsage($bytes);
$metricsCollector->recordCpuUsage($percent);
$metricsCollector->recordActiveConnections($count);

// Cache performance
$metricsCollector->recordCacheHitRatio('redis', $ratio);
$metricsCollector->recordQueueSize('default', $size);
```

#### **Circuit Breaker Metrics**
```php
// Circuit breaker state
$metricsCollector->recordCircuitBreakerState('user-service', 'open');
$metricsCollector->recordCircuitBreakerFailure('user-service');
$metricsCollector->recordCircuitBreakerSuccess('user-service');
```

### Prometheus Metrics Middleware

Automatically collects HTTP request metrics:

```php
// In bootstrap/app.php
$app->middleware([
    \CompanyName\Microservices\Http\Middleware\PrometheusMetricsMiddleware::class,
]);
```

### Metrics Endpoints

Each service exposes metrics at `/metrics`:

```bash
# Get metrics from a service
curl http://auth-service:8001/metrics

# Example output:
# HELP http_requests_total Total number of HTTP requests
# TYPE http_requests_total counter
http_requests_total{method="GET",route="/api/v1/users",status_code="200",service="auth-service"} 150
http_requests_total{method="POST",route="/api/v1/auth/login",status_code="200",service="auth-service"} 75
```

## Grafana Dashboards

### 1. Microservices Dashboard

**Key Panels:**
- **HTTP Request Rate**: Requests per second by service and endpoint
- **HTTP Response Time**: 95th and 50th percentile response times
- **HTTP Status Codes**: Success, client error, and server error rates
- **Service Health**: Up/down status for all services
- **Resource Usage**: Memory, CPU, and database connections
- **Circuit Breaker Status**: State of circuit breakers between services
- **Cache Performance**: Hit ratios and operation metrics
- **Queue Metrics**: Job counts and processing times
- **Error Rates**: Error rates by service and type

**Features:**
- Real-time monitoring with 30-second refresh
- Service filtering and templating
- Alert annotations for deployments
- Links to logs and tracing

### 2. Business Metrics Dashboard

**Key Panels:**
- **User Metrics**: Registrations, active users, login rates, verification rates
- **Order Metrics**: Orders created, order value, average order value
- **Payment Metrics**: Success rates, processing times, failure rates
- **Revenue Tracking**: Hourly revenue trends and projections
- **User Engagement**: Activity heatmaps and engagement metrics
- **Performance KPIs**: Top performing services and error analysis

**Features:**
- Business-focused metrics and KPIs
- Revenue and user engagement tracking
- Performance trend analysis
- Custom time ranges and filtering

## Alerting Rules

### Service Health Alerts

```yaml
# Service Down Alert
- alert: ServiceDown
  expr: up{job=~"auth-service|api-gateway|user-service"} == 0
  for: 1m
  labels:
    severity: critical
  annotations:
    summary: "Service {{ $labels.job }} is down"
    description: "Service {{ $labels.job }} has been down for more than 1 minute"

# High Error Rate Alert
- alert: ServiceHighErrorRate
  expr: rate(http_requests_total{status_code=~"5.."}[5m]) > 0.1
  for: 2m
  labels:
    severity: critical
  annotations:
    summary: "High error rate for {{ $labels.service }}"
    description: "Error rate is {{ $value }} errors/sec for service {{ $labels.service }}"
```

### Resource Alerts

```yaml
# High Memory Usage Alert
- alert: HighMemoryUsage
  expr: memory_usage_percent > 80
  for: 5m
  labels:
    severity: warning
  annotations:
    summary: "High memory usage for {{ $labels.service }}"
    description: "Memory usage is {{ $value }}% for service {{ $labels.service }}"

# Critical Memory Usage Alert
- alert: CriticalMemoryUsage
  expr: memory_usage_percent > 95
  for: 2m
  labels:
    severity: critical
  annotations:
    summary: "Critical memory usage for {{ $labels.service }}"
    description: "Memory usage is {{ $value }}% for service {{ $labels.service }}"
```

### Business Alerts

```yaml
# Revenue Drop Alert
- alert: RevenueDrop
  expr: rate(orders_created_total[1h]) * avg_order_value < 1000
  for: 1h
  labels:
    severity: warning
  annotations:
    summary: "Revenue drop detected"
    description: "Hourly revenue is {{ $value }}"

# High Payment Failure Rate Alert
- alert: HighPaymentFailureRate
  expr: rate(payments_processed_total{status="failed"}[5m]) / rate(payments_processed_total[5m]) > 0.1
  for: 5m
  labels:
    severity: critical
  annotations:
    summary: "High payment failure rate"
    description: "Payment failure rate is {{ $value }}%"
```

## Health Checks

### Service Health Endpoint

Each service provides a comprehensive health check at `/health`:

```json
{
  "status": "healthy",
  "timestamp": "2024-01-15T10:30:00Z",
  "service": {
    "name": "auth-service",
    "version": "1.0.0",
    "environment": "production"
  },
  "checks": {
    "database": {
      "status": "healthy",
      "response_time": "2.5ms"
    },
    "redis": {
      "status": "healthy",
      "response_time": "1.2ms"
    },
    "rabbitmq": {
      "status": "healthy",
      "response_time": "3.1ms"
    }
  }
}
```

### Health Check Implementation

```php
// In MetricsController
public function health(Request $request): Response
{
    $health = [
        'status' => 'healthy',
        'timestamp' => now()->toISOString(),
        'service' => $this->metricsCollector->getServiceInfo(),
        'checks' => [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'rabbitmq' => $this->checkRabbitMQ(),
        ],
    ];
    
    return response()->json($health, 200);
}
```

## System Metrics Collection

### Background Metrics Collection

The `SystemMetricsCollector` runs in the background to collect system-level metrics:

```php
// Start system metrics collection
$systemCollector = new SystemMetricsCollector($metricsCollector);
$systemCollector->start();

// Collects:
// - Memory usage and limits
// - CPU usage and load averages
// - Database connections and query performance
// - Cache hit ratios and performance
// - Queue sizes and processing times
// - External service response times
```

### Artisan Command for Metrics

```bash
# Collect metrics manually
php artisan metrics:collect

# Collect with export
php artisan metrics:collect --export

# Collect for specific duration
php artisan metrics:collect --duration=300 --interval=30
```

## Distributed Tracing

### OpenTelemetry Integration

```php
// Trace HTTP requests
use OpenTelemetry\API\Trace\TracerInterface;

public function handle(Request $request, Closure $next)
{
    $tracer = app(TracerInterface::class);
    $span = $tracer->spanBuilder('http_request')
        ->setAttribute('http.method', $request->method())
        ->setAttribute('http.url', $request->url())
        ->startSpan();
    
    try {
        $response = $next($request);
        $span->setAttribute('http.status_code', $response->getStatusCode());
        return $response;
    } finally {
        $span->end();
    }
}
```

### Jaeger Integration

```yaml
# docker-compose.yml
services:
  jaeger:
    image: jaegertracing/all-in-one:latest
    ports:
      - "16686:16686"  # Web UI
      - "14268:14268"  # HTTP collector
    environment:
      - COLLECTOR_OTLP_ENABLED=true
```

## Logging Strategy

### Structured Logging

```php
use CompanyName\Microservices\Observability\Logging\StructuredLogger;

$logger = new StructuredLogger();
$logger->info('User login successful', [
    'user_id' => $user->id,
    'ip_address' => $request->ip(),
    'user_agent' => $request->userAgent(),
    'correlation_id' => $request->header('X-Correlation-ID'),
]);
```

### Log Aggregation

```yaml
# Elasticsearch configuration
services:
  elasticsearch:
    image: docker.elastic.co/elasticsearch/elasticsearch:8.11.0
    environment:
      - discovery.type=single-node
      - xpack.security.enabled=false
    ports:
      - "9200:9200"
```

## Performance Monitoring

### Key Performance Indicators (KPIs)

#### **Response Time Targets**
- **API Gateway**: < 100ms (95th percentile)
- **Auth Service**: < 50ms (95th percentile)
- **User Service**: < 200ms (95th percentile)
- **Order Service**: < 500ms (95th percentile)
- **Payment Service**: < 1000ms (95th percentile)

#### **Throughput Targets**
- **API Gateway**: 1000+ requests/second
- **Auth Service**: 500+ requests/second
- **User Service**: 200+ requests/second
- **Order Service**: 100+ requests/second
- **Payment Service**: 50+ requests/second

#### **Availability Targets**
- **All Services**: 99.9% uptime
- **Critical Services**: 99.95% uptime
- **Database**: 99.99% uptime

### Performance Metrics

```php
// Record performance metrics
$metricsCollector->observeHistogram('response_time_seconds', [
    'endpoint' => $route,
    'method' => $method,
], $duration);

// Record throughput
$metricsCollector->incrementCounter('requests_total', [
    'endpoint' => $route,
    'method' => $method,
]);
```

## Alerting Configuration

### AlertManager Setup

```yaml
# alertmanager.yml
global:
  smtp_smarthost: 'localhost:587'
  smtp_from: 'alerts@yourdomain.com'

route:
  group_by: ['alertname']
  group_wait: 10s
  group_interval: 10s
  repeat_interval: 1h
  receiver: 'web.hook'

receivers:
  - name: 'web.hook'
    webhook_configs:
      - url: 'http://localhost:5001/'
  - name: 'slack'
    slack_configs:
      - api_url: 'YOUR_SLACK_WEBHOOK_URL'
        channel: '#alerts'
        title: 'Microservices Alert'
        text: '{{ range .Alerts }}{{ .Annotations.summary }}{{ end }}'
```

### Notification Channels

#### **Slack Integration**
```yaml
- name: 'slack-critical'
  slack_configs:
    - api_url: 'YOUR_SLACK_WEBHOOK_URL'
      channel: '#critical-alerts'
      title: 'Critical Alert: {{ .GroupLabels.alertname }}'
      text: |
        {{ range .Alerts }}
        *Alert:* {{ .Annotations.summary }}
        *Description:* {{ .Annotations.description }}
        *Severity:* {{ .Labels.severity }}
        {{ end }}
```

#### **Email Integration**
```yaml
- name: 'email'
  email_configs:
    - to: 'ops-team@yourdomain.com'
      subject: 'Microservices Alert: {{ .GroupLabels.alertname }}'
      body: |
        {{ range .Alerts }}
        Alert: {{ .Annotations.summary }}
        Description: {{ .Annotations.description }}
        Severity: {{ .Labels.severity }}
        {{ end }}
```

## Monitoring Best Practices

### 1. Metric Naming Conventions

- **Use descriptive names**: `http_requests_total` not `req_total`
- **Include units**: `response_time_seconds` not `response_time`
- **Use consistent labels**: `service`, `method`, `status_code`
- **Avoid high cardinality**: Don't use user IDs as labels

### 2. Alerting Best Practices

- **Set appropriate thresholds**: Not too sensitive, not too lenient
- **Use proper severity levels**: `critical`, `warning`, `info`
- **Include context**: Service name, environment, impact
- **Test alerts**: Verify they work in staging

### 3. Dashboard Design

- **Group related metrics**: HTTP metrics together, business metrics together
- **Use appropriate visualizations**: Line graphs for trends, gauges for current values
- **Include time ranges**: Allow users to adjust time windows
- **Add context**: Include service information and links

### 4. Performance Considerations

- **Limit metric cardinality**: Avoid too many unique label combinations
- **Use histograms for distributions**: Response times, request sizes
- **Batch metric updates**: Don't update metrics on every request
- **Monitor metric collection overhead**: Ensure metrics don't impact performance

## Troubleshooting

### Common Issues

#### 1. Metrics Not Appearing
```bash
# Check if metrics endpoint is accessible
curl http://auth-service:8001/metrics

# Check Prometheus configuration
curl http://prometheus:9090/api/v1/targets

# Check service discovery
curl http://prometheus:9090/api/v1/targets?state=active
```

#### 2. High Memory Usage
```bash
# Check metric cardinality
curl http://prometheus:9090/api/v1/query?query=prometheus_tsdb_symbol_table_size_bytes

# Check for high cardinality metrics
curl http://prometheus:9090/api/v1/query?query=topk(10, count by (__name__)({__name__=~".+"}))
```

#### 3. Alert Not Firing
```bash
# Check alert rules
curl http://prometheus:9090/api/v1/rules

# Check alert state
curl http://prometheus:9090/api/v1/alerts

# Test alert expression
curl http://prometheus:9090/api/v1/query?query=up{job="auth-service"} == 0
```

### Debug Commands

```bash
# Check Prometheus targets
curl http://prometheus:9090/api/v1/targets

# Check alert rules
curl http://prometheus:9090/api/v1/rules

# Check metric values
curl http://prometheus:9090/api/v1/query?query=up

# Check service health
curl http://auth-service:8001/health
curl http://api-gateway:8000/health
curl http://user-service:8002/health
```

## Security Considerations

### 1. Metric Security

- **Authenticate metrics endpoints**: Use API keys or certificates
- **Limit metric access**: Only expose necessary metrics
- **Sanitize metric labels**: Don't include sensitive data
- **Use HTTPS**: Encrypt metric transmission

### 2. Alert Security

- **Secure alert channels**: Use encrypted webhooks
- **Limit alert access**: Restrict who can receive alerts
- **Audit alert changes**: Track alert rule modifications
- **Validate alert data**: Ensure alert content is safe

### 3. Dashboard Security

- **Authenticate dashboard access**: Use Grafana authentication
- **Limit dashboard permissions**: Role-based access control
- **Audit dashboard usage**: Track who accesses what
- **Secure dashboard data**: Don't expose sensitive information

## Conclusion

This monitoring and observability solution provides:

- **Comprehensive Metrics**: HTTP, business, system, and performance metrics
- **Real-time Monitoring**: Live dashboards with 30-second refresh
- **Proactive Alerting**: 50+ alert rules covering all critical scenarios
- **Health Monitoring**: Service health checks and dependency monitoring
- **Performance Tracking**: Response times, throughput, and resource usage
- **Business Intelligence**: Revenue, user engagement, and KPI tracking
- **Distributed Tracing**: End-to-end request tracing with Jaeger
- **Structured Logging**: Centralized logging with Elasticsearch
- **Security**: Secure metrics collection and alerting

The solution ensures high availability, performance, and reliability of the microservices platform while providing deep insights into system behavior and business metrics.
