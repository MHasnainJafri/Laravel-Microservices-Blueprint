# Deployment Guide

This guide provides comprehensive instructions for deploying the Laravel 12 Microservices platform.

## Table of Contents

1. [Overview](#overview)
2. [Prerequisites](#prerequisites)
3. [Environment Setup](#environment-setup)
4. [Local Development](#local-development)
5. [Staging Deployment](#staging-deployment)
6. [Production Deployment](#production-deployment)
7. [Kubernetes Deployment](#kubernetes-deployment)
8. [Monitoring Setup](#monitoring-setup)
9. [Troubleshooting](#troubleshooting)
10. [Maintenance](#maintenance)

## Overview

The Laravel 12 Microservices platform can be deployed in multiple environments:

- **Local Development**: Docker Compose for local development
- **Staging**: Kubernetes cluster for testing
- **Production**: High-availability Kubernetes cluster

### Deployment Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                        Load Balancer                           │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  ┌─────────┐ │
│  │   Nginx     │  │   Nginx     │  │   Nginx     │  │ Nginx   │ │
│  │   (Zone A)  │  │   (Zone B)  │  │   (Zone C)  │  │(Zone D) │ │
│  └─────────────┘  └─────────────┘  └─────────────┘  └─────────┘ │
└─────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────┐
│                    Kubernetes Cluster                          │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  ┌─────────┐ │
│  │ API Gateway │  │ Auth Service│  │ User Service│  │ Order   │ │
│  │   (3 pods)  │  │   (3 pods)  │  │   (3 pods)  │  │ Service │ │
│  └─────────────┘  └─────────────┘  └─────────────┘  │(3 pods) │ │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  └─────────┘ │
│  │ Payment     │  │ PostgreSQL │  │    Redis    │  │ RabbitMQ │ │
│  │ Service     │  │   (HA)     │  │   (HA)      │  │   (HA)   │ │
│  │   (3 pods)  │  └─────────────┘  └─────────────┘  └─────────┘ │
└─────────────────────────────────────────────────────────────────┘
```

## Prerequisites

### System Requirements

#### Development Environment

- **OS**: Windows 10/11, macOS 10.15+, or Linux (Ubuntu 20.04+)
- **RAM**: 8GB minimum, 16GB recommended
- **Storage**: 20GB free space
- **CPU**: 4 cores minimum

#### Production Environment

- **OS**: Linux (Ubuntu 20.04+ or CentOS 8+)
- **RAM**: 32GB minimum, 64GB recommended
- **Storage**: 100GB SSD minimum
- **CPU**: 8 cores minimum
- **Network**: High-speed internet connection

### Software Requirements

#### Required Software

- **Docker**: 20.10+ with Docker Compose 2.0+
- **Kubernetes**: 1.24+ (for production)
- **Helm**: 3.8+ (for Kubernetes deployments)
- **kubectl**: 1.24+ (for Kubernetes management)
- **Git**: 2.30+ (for version control)

#### Optional Software

- **Minikube**: For local Kubernetes testing
- **k3s**: Lightweight Kubernetes for development
- **Docker Desktop**: For Windows/macOS development

## Environment Setup

### 1. Clone Repository

```bash
git clone https://github.com/your-org/laravel-microservices.git
cd laravel-microservices
```

### 2. Environment Configuration

#### Root Environment

```bash
cp env.example .env
```

Edit `.env` file:

```env
# Application
APP_NAME="Laravel Microservices"
APP_ENV=local
APP_KEY=base64:your-app-key-here
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=microservices
DB_USERNAME=postgres
DB_PASSWORD=password

# Redis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

# RabbitMQ
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASSWORD=guest
RABBITMQ_VHOST=/

# Monitoring
PROMETHEUS_HOST=prometheus
PROMETHEUS_PORT=9090
GRAFANA_HOST=grafana
GRAFANA_PORT=3000
JAEGER_HOST=jaeger
JAEGER_PORT=16686
```

#### Service-Specific Environments

Each service has its own environment file:

```bash
# Auth Service
cp services/auth-service/env.auth-service services/auth-service/.env

# User Service
cp services/user-service/env.user-service services/user-service/.env

# API Gateway
cp services/api-gateway/env.api-gateway services/api-gateway/.env
```

### 3. Generate Application Keys

```bash
# Generate root app key
php artisan key:generate

# Generate service keys
cd services/auth-service && php artisan key:generate
cd ../user-service && php artisan key:generate
cd ../api-gateway && php artisan key:generate
```

## Local Development

### 1. Start Infrastructure Services

```bash
# Start all services
make up

# Or start specific services
make up-postgres
make up-redis
make up-rabbitmq
```

### 2. Install Dependencies

```bash
# Install root dependencies
composer install

# Install service dependencies
make install
```

### 3. Run Database Migrations

```bash
# Run all migrations
make migrate

# Or run specific service migrations
make migrate-auth
make migrate-user
```

### 4. Seed Database

```bash
# Seed all databases
make seed

# Or seed specific service
make seed-auth
make seed-user
```

### 5. Start Development Servers

```bash
# Start all services in development mode
make dev

# Or start specific services
make dev-auth
make dev-user
make dev-gateway
```

### 6. Verify Deployment

#### Health Checks

```bash
# Check all services
curl http://localhost:8000/health
curl http://localhost:8001/health
curl http://localhost:8002/health
```

#### Service URLs

- **API Gateway**: http://localhost:8000
- **Auth Service**: http://localhost:8001
- **User Service**: http://localhost:8002
- **Prometheus**: http://localhost:9090
- **Grafana**: http://localhost:3000
- **Jaeger**: http://localhost:16686

### 7. Run Tests

```bash
# Run all tests
make test

# Run specific test suites
make test-unit
make test-feature
make test-integration
make test-e2e
```

## Staging Deployment

### 1. Prepare Staging Environment

#### Create Staging Cluster

```bash
# Using Minikube (local)
minikube start --cpus=4 --memory=8192

# Using k3s (lightweight)
curl -sfL https://get.k3s.io | sh -

# Using cloud provider (AWS EKS, GCP GKE, Azure AKS)
# Follow cloud provider documentation
```

#### Install Helm

```bash
# Install Helm
curl https://raw.githubusercontent.com/helm/helm/main/scripts/get-helm-3 | bash

# Add required repositories
helm repo add bitnami https://charts.bitnami.com/bitnami
helm repo add prometheus-community https://prometheus-community.github.io/helm-charts
helm repo update
```

### 2. Deploy Infrastructure

#### PostgreSQL

```bash
helm install postgres bitnami/postgresql \
  --set auth.postgresPassword=password \
  --set auth.database=microservices \
  --set primary.persistence.size=10Gi \
  --set readReplicas.replicaCount=1
```

#### Redis

```bash
helm install redis bitnami/redis \
  --set auth.enabled=false \
  --set master.persistence.size=5Gi \
  --set replica.replicaCount=1
```

#### RabbitMQ

```bash
helm install rabbitmq bitnami/rabbitmq \
  --set auth.username=admin \
  --set auth.password=password \
  --set persistence.size=5Gi
```

#### Prometheus & Grafana

```bash
helm install prometheus prometheus-community/kube-prometheus-stack \
  --set grafana.adminPassword=admin \
  --set prometheus.prometheusSpec.storageSpec.volumeClaimTemplate.spec.resources.requests.storage=10Gi
```

### 3. Deploy Applications

#### Build Docker Images

```bash
# Build all images
make build

# Or build specific images
make build-auth
make build-user
make build-gateway
```

#### Deploy to Kubernetes

```bash
# Deploy all services
kubectl apply -f k8s/staging/

# Or deploy specific services
kubectl apply -f k8s/staging/auth-service/
kubectl apply -f k8s/staging/user-service/
kubectl apply -f k8s/staging/api-gateway/
```

#### Verify Deployment

```bash
# Check pod status
kubectl get pods

# Check services
kubectl get services

# Check ingress
kubectl get ingress

# View logs
kubectl logs -f deployment/auth-service
```

### 4. Configure Monitoring

#### Access Monitoring Tools

```bash
# Port forward to access services
kubectl port-forward svc/prometheus-server 9090:80
kubectl port-forward svc/grafana 3000:80
kubectl port-forward svc/jaeger 16686:80
```

#### Import Grafana Dashboards

1. Access Grafana at http://localhost:3000
2. Login with admin/admin
3. Import dashboards from `infrastructure/docker/grafana/dashboards/`

## Production Deployment

### 1. Production Environment Setup

#### High-Availability Cluster

```bash
# Create production cluster (example with AWS EKS)
eksctl create cluster \
  --name microservices-prod \
  --version 1.24 \
  --region us-west-2 \
  --nodegroup-name workers \
  --node-type m5.large \
  --nodes 3 \
  --nodes-min 3 \
  --nodes-max 10 \
  --managed
```

#### Configure Ingress

```bash
# Install NGINX Ingress Controller
helm install ingress-nginx ingress-nginx/ingress-nginx \
  --set controller.service.type=LoadBalancer \
  --set controller.service.annotations."service\.beta\.kubernetes\.io/aws-load-balancer-type"=nlb
```

### 2. Production Configuration

#### Environment Variables

```bash
# Set production environment variables
kubectl create secret generic app-secrets \
  --from-literal=APP_KEY=base64:your-production-key \
  --from-literal=DB_PASSWORD=your-production-db-password \
  --from-literal=REDIS_PASSWORD=your-production-redis-password
```

#### Resource Limits

```yaml
# Example resource limits for production
resources:
  requests:
    memory: "512Mi"
    cpu: "250m"
  limits:
    memory: "1Gi"
    cpu: "500m"
```

### 3. Deploy Production Services

#### Blue-Green Deployment

```bash
# Deploy blue version
kubectl apply -f k8s/production/blue/

# Test blue version
kubectl get pods -l version=blue

# Switch to blue version
kubectl patch service api-gateway -p '{"spec":{"selector":{"version":"blue"}}}'

# Deploy green version
kubectl apply -f k8s/production/green/

# Test green version
kubectl get pods -l version=green

# Switch to green version
kubectl patch service api-gateway -p '{"spec":{"selector":{"version":"green"}}}'
```

#### Rolling Updates

```bash
# Update deployment
kubectl set image deployment/auth-service auth-service=your-registry/auth-service:v2.0.0

# Check rollout status
kubectl rollout status deployment/auth-service

# Rollback if needed
kubectl rollout undo deployment/auth-service
```

### 4. Production Monitoring

#### Set Up Alerting

```bash
# Deploy AlertManager
helm install alertmanager prometheus-community/alertmanager \
  --set config.global.smtp_smarthost=smtp.gmail.com:587 \
  --set config.global.smtp_from=alerts@yourdomain.com
```

#### Configure Slack Notifications

```yaml
# alertmanager-config.yaml
global:
  slack_api_url: 'https://hooks.slack.com/services/YOUR/SLACK/WEBHOOK'

route:
  group_by: ['alertname']
  group_wait: 10s
  group_interval: 10s
  repeat_interval: 1h
  receiver: 'slack-notifications'

receivers:
- name: 'slack-notifications'
  slack_configs:
  - channel: '#alerts'
    title: 'Microservices Alert'
    text: '{{ range .Alerts }}{{ .Annotations.summary }}{{ end }}'
```

## Kubernetes Deployment

### 1. Namespace Setup

```bash
# Create namespaces
kubectl create namespace microservices-staging
kubectl create namespace microservices-production
```

### 2. ConfigMaps and Secrets

#### ConfigMaps

```yaml
# configmap.yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: app-config
  namespace: microservices-production
data:
  APP_ENV: "production"
  APP_DEBUG: "false"
  DB_HOST: "postgres"
  REDIS_HOST: "redis"
  RABBITMQ_HOST: "rabbitmq"
```

#### Secrets

```yaml
# secrets.yaml
apiVersion: v1
kind: Secret
metadata:
  name: app-secrets
  namespace: microservices-production
type: Opaque
data:
  APP_KEY: <base64-encoded-key>
  DB_PASSWORD: <base64-encoded-password>
  REDIS_PASSWORD: <base64-encoded-password>
```

### 3. Deployments

#### Auth Service Deployment

```yaml
# auth-service-deployment.yaml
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
    metadata:
      labels:
        app: auth-service
    spec:
      containers:
      - name: auth-service
        image: your-registry/auth-service:latest
        ports:
        - containerPort: 8000
        env:
        - name: APP_ENV
          valueFrom:
            configMapKeyRef:
              name: app-config
              key: APP_ENV
        - name: APP_KEY
          valueFrom:
            secretKeyRef:
              name: app-secrets
              key: APP_KEY
        resources:
          requests:
            memory: "512Mi"
            cpu: "250m"
          limits:
            memory: "1Gi"
            cpu: "500m"
        livenessProbe:
          httpGet:
            path: /health
            port: 8000
          initialDelaySeconds: 30
          periodSeconds: 10
        readinessProbe:
          httpGet:
            path: /health
            port: 8000
          initialDelaySeconds: 5
          periodSeconds: 5
```

#### Service

```yaml
# auth-service-service.yaml
apiVersion: v1
kind: Service
metadata:
  name: auth-service
  namespace: microservices-production
spec:
  selector:
    app: auth-service
  ports:
  - port: 8000
    targetPort: 8000
  type: ClusterIP
```

#### Ingress

```yaml
# ingress.yaml
apiVersion: networking.k8s.io/v1
kind: Ingress
metadata:
  name: microservices-ingress
  namespace: microservices-production
  annotations:
    nginx.ingress.kubernetes.io/rewrite-target: /
    nginx.ingress.kubernetes.io/ssl-redirect: "true"
    cert-manager.io/cluster-issuer: "letsencrypt-prod"
spec:
  tls:
  - hosts:
    - api.yourdomain.com
    secretName: microservices-tls
  rules:
  - host: api.yourdomain.com
    http:
      paths:
      - path: /api/v1/auth
        pathType: Prefix
        backend:
          service:
            name: auth-service
            port:
              number: 8000
      - path: /api/v1/users
        pathType: Prefix
        backend:
          service:
            name: user-service
            port:
              number: 8000
```

### 4. Horizontal Pod Autoscaling

```yaml
# hpa.yaml
apiVersion: autoscaling/v2
kind: HorizontalPodAutoscaler
metadata:
  name: auth-service-hpa
  namespace: microservices-production
spec:
  scaleTargetRef:
    apiVersion: apps/v1
    kind: Deployment
    name: auth-service
  minReplicas: 3
  maxReplicas: 10
  metrics:
  - type: Resource
    resource:
      name: cpu
      target:
        type: Utilization
        averageUtilization: 70
  - type: Resource
    resource:
      name: memory
      target:
        type: Utilization
        averageUtilization: 80
```

### 5. Pod Disruption Budget

```yaml
# pdb.yaml
apiVersion: policy/v1
kind: PodDisruptionBudget
metadata:
  name: auth-service-pdb
  namespace: microservices-production
spec:
  minAvailable: 2
  selector:
    matchLabels:
      app: auth-service
```

## Monitoring Setup

### 1. Prometheus Configuration

#### Service Discovery

```yaml
# prometheus-config.yaml
global:
  scrape_interval: 15s
  evaluation_interval: 15s

rule_files:
  - "alerts.yml"

scrape_configs:
  - job_name: 'kubernetes-pods'
    kubernetes_sd_configs:
    - role: pod
    relabel_configs:
    - source_labels: [__meta_kubernetes_pod_annotation_prometheus_io_scrape]
      action: keep
      regex: true
    - source_labels: [__meta_kubernetes_pod_annotation_prometheus_io_path]
      action: replace
      target_label: __metrics_path__
      regex: (.+)
```

#### Alert Rules

```yaml
# alerts.yml
groups:
- name: microservices
  rules:
  - alert: ServiceDown
    expr: up{job="microservices"} == 0
    for: 1m
    labels:
      severity: critical
    annotations:
      summary: "Service {{ $labels.instance }} is down"
      description: "Service {{ $labels.instance }} has been down for more than 1 minute."

  - alert: HighErrorRate
    expr: rate(http_requests_total{status=~"5.."}[5m]) > 0.1
    for: 5m
    labels:
      severity: warning
    annotations:
      summary: "High error rate for {{ $labels.service }}"
      description: "Error rate is {{ $value }} errors per second."
```

### 2. Grafana Dashboards

#### Import Dashboards

```bash
# Import microservices dashboard
curl -X POST \
  http://admin:admin@localhost:3000/api/dashboards/db \
  -H 'Content-Type: application/json' \
  -d @infrastructure/docker/grafana/dashboards/microservices-dashboard.json
```

#### Custom Dashboards

Create custom dashboards for:

- **Service Health**: Service availability and response times
- **Business Metrics**: User registrations, orders, payments
- **Infrastructure**: CPU, memory, disk usage
- **Error Tracking**: Error rates and exception tracking

### 3. Logging Setup

#### Centralized Logging

```yaml
# fluentd-config.yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: fluentd-config
data:
  fluent.conf: |
    <source>
      @type tail
      path /var/log/containers/*.log
      pos_file /var/log/fluentd-containers.log.pos
      tag kubernetes.*
      format json
    </source>
    
    <match kubernetes.**>
      @type elasticsearch
      host elasticsearch
      port 9200
      index_name microservices
    </match>
```

#### Log Aggregation

- **ELK Stack**: Elasticsearch, Logstash, Kibana
- **Fluentd**: Log collection and forwarding
- **Loki**: Lightweight log aggregation

## Troubleshooting

### 1. Common Issues

#### Service Not Starting

```bash
# Check pod status
kubectl get pods

# Check pod logs
kubectl logs -f deployment/auth-service

# Check pod events
kubectl describe pod auth-service-xxx
```

#### Database Connection Issues

```bash
# Check database connectivity
kubectl exec -it deployment/auth-service -- php artisan tinker

# Test database connection
DB::connection()->getPdo();
```

#### Memory Issues

```bash
# Check resource usage
kubectl top pods

# Check resource limits
kubectl describe pod auth-service-xxx
```

### 2. Debugging Commands

#### Service Debugging

```bash
# Check service endpoints
kubectl get endpoints

# Check service logs
kubectl logs -f service/auth-service

# Port forward for local access
kubectl port-forward svc/auth-service 8000:8000
```

#### Database Debugging

```bash
# Connect to database
kubectl exec -it deployment/postgres -- psql -U postgres

# Check database status
kubectl exec -it deployment/postgres -- pg_isready
```

#### Monitoring Debugging

```bash
# Check Prometheus targets
curl http://localhost:9090/api/v1/targets

# Check Grafana datasources
curl http://admin:admin@localhost:3000/api/datasources
```

### 3. Performance Issues

#### High CPU Usage

```bash
# Check CPU usage
kubectl top pods --sort-by=cpu

# Check resource limits
kubectl describe pod auth-service-xxx
```

#### High Memory Usage

```bash
# Check memory usage
kubectl top pods --sort-by=memory

# Check memory limits
kubectl describe pod auth-service-xxx
```

#### Slow Response Times

```bash
# Check response times in Grafana
# Check database query performance
kubectl exec -it deployment/postgres -- psql -U postgres -c "SELECT * FROM pg_stat_activity;"
```

## Maintenance

### 1. Regular Maintenance Tasks

#### Database Maintenance

```bash
# Backup database
kubectl exec -it deployment/postgres -- pg_dump -U postgres microservices > backup.sql

# Restore database
kubectl exec -i deployment/postgres -- psql -U postgres microservices < backup.sql

# Vacuum database
kubectl exec -it deployment/postgres -- psql -U postgres -c "VACUUM ANALYZE;"
```

#### Log Rotation

```bash
# Check log sizes
kubectl exec -it deployment/auth-service -- du -sh /var/log/*

# Rotate logs
kubectl exec -it deployment/auth-service -- logrotate /etc/logrotate.conf
```

#### Certificate Renewal

```bash
# Check certificate expiration
kubectl get certificates

# Renew certificates
kubectl annotate certificate microservices-tls cert-manager.io/renew=true
```

### 2. Updates and Upgrades

#### Application Updates

```bash
# Update deployment image
kubectl set image deployment/auth-service auth-service=your-registry/auth-service:v2.0.0

# Check rollout status
kubectl rollout status deployment/auth-service

# Rollback if needed
kubectl rollout undo deployment/auth-service
```

#### Infrastructure Updates

```bash
# Update Helm charts
helm upgrade postgres bitnami/postgresql

# Update Kubernetes cluster
# Follow cloud provider documentation
```

### 3. Backup and Recovery

#### Backup Strategy

```bash
# Database backup
kubectl exec -it deployment/postgres -- pg_dump -U postgres microservices > backup-$(date +%Y%m%d).sql

# Configuration backup
kubectl get configmaps -o yaml > configmaps-backup.yaml
kubectl get secrets -o yaml > secrets-backup.yaml

# Application backup
kubectl get deployments -o yaml > deployments-backup.yaml
```

#### Recovery Procedures

```bash
# Restore database
kubectl exec -i deployment/postgres -- psql -U postgres microservices < backup-20240115.sql

# Restore configuration
kubectl apply -f configmaps-backup.yaml
kubectl apply -f secrets-backup.yaml

# Restore applications
kubectl apply -f deployments-backup.yaml
```

## Conclusion

This deployment guide provides comprehensive instructions for deploying the Laravel 12 Microservices platform in various environments. Follow the guidelines for your specific environment and requirements.

For additional support and troubleshooting, refer to the project documentation and community resources.
