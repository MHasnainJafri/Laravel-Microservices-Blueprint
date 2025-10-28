# 🚀 MICROSERVICES RUNBOOK

## 📋 **Daily Operations**

### **System Health Check**
```bash
# Check all services status
curl http://localhost:8000/health  # API Gateway
curl http://localhost:8001/health  # Auth Service
curl http://localhost:8002/health  # User Service

# Check Docker services
docker compose ps

# Check Kubernetes pods (if deployed)
kubectl get pods -n microservices-production
kubectl get pods -n microservices-staging
```

### **Performance Monitoring**
```bash
# Check Prometheus metrics
curl http://localhost:9090/api/v1/targets

# Check Grafana dashboards
open http://localhost:3000

# Check Jaeger tracing
open http://localhost:16686
```

### **Log Monitoring**
```bash
# View service logs
docker compose logs -f auth-service
docker compose logs -f user-service
docker compose logs -f api-gateway

# View Kubernetes logs
kubectl logs -f deployment/auth-service -n microservices-production
kubectl logs -f deployment/user-service -n microservices-production
kubectl logs -f deployment/api-gateway -n microservices-production
```

### **Database Health**
```bash
# Check database connections
php artisan tinker
DB::connection()->getPdo();

# Check database size
docker exec postgres psql -U postgres -c "SELECT pg_size_pretty(pg_database_size('auth_service'));"
docker exec postgres psql -U postgres -c "SELECT pg_size_pretty(pg_database_size('user_service'));"
```

---

## 🔧 **Common Tasks**

### **Deploy a Service**
```bash
# 1. Build new Docker image
docker build -t auth-service:latest services/auth-service/

# 2. Deploy to staging
kubectl apply -f k8s/staging/auth-service/
kubectl rollout status deployment/auth-service -n microservices-staging

# 3. Run smoke tests
curl http://staging-api.yourdomain.com/health

# 4. Deploy to production (blue-green)
kubectl apply -f k8s/production/auth-service/
kubectl rollout status deployment/auth-service -n microservices-production

# 5. Verify deployment
curl http://api.yourdomain.com/health
```

### **Restart a Service**
```bash
# Docker Compose
docker compose restart auth-service

# Kubernetes
kubectl rollout restart deployment/auth-service -n microservices-production
kubectl rollout status deployment/auth-service -n microservices-production
```

### **Scale a Service**
```bash
# Scale up
kubectl scale deployment auth-service --replicas=5 -n microservices-production

# Scale down
kubectl scale deployment auth-service --replicas=2 -n microservices-production

# Check scaling
kubectl get pods -l app=auth-service -n microservices-production
```

### **Update Configuration**
```bash
# Update ConfigMap
kubectl apply -f k8s/production/configmap.yaml

# Update Secret
kubectl apply -f k8s/production/secrets.yaml

# Restart pods to pick up new config
kubectl rollout restart deployment/auth-service -n microservices-production
```

### **Run Database Migrations**
```bash
# Run migrations
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan migrate

# Check migration status
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan migrate:status

# Rollback if needed
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan migrate:rollback
```

### **Clear Caches**
```bash
# Clear application cache
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan cache:clear

# Clear config cache
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan config:clear

# Clear route cache
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan route:clear

# Clear view cache
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan view:clear
```

---

## 🚨 **Emergency Procedures**

### **Service Down**
```bash
# 1. Check service status
kubectl get pods -l app=auth-service -n microservices-production

# 2. Check logs
kubectl logs -f deployment/auth-service -n microservices-production

# 3. Restart service
kubectl rollout restart deployment/auth-service -n microservices-production

# 4. Check health
curl http://api.yourdomain.com/health

# 5. If still down, check dependencies
kubectl get pods -l app=postgres -n microservices-production
kubectl get pods -l app=redis -n microservices-production
```

### **Database Failure**
```bash
# 1. Check database status
kubectl get pods -l app=postgres -n microservices-production

# 2. Check database logs
kubectl logs -f deployment/postgres -n microservices-production

# 3. Check database connectivity
kubectl exec -it deployment/postgres -n microservices-production -- pg_isready

# 4. Restart database
kubectl rollout restart deployment/postgres -n microservices-production

# 5. If persistent, check storage
kubectl get pv
kubectl get pvc -n microservices-production
```

### **High Error Rate**
```bash
# 1. Check error metrics
curl http://localhost:9090/api/v1/query?query=rate(http_requests_total{status=~"5.."}[5m])

# 2. Check service logs
kubectl logs -f deployment/auth-service -n microservices-production | grep ERROR

# 3. Check circuit breaker status
curl http://localhost:9090/api/v1/query?query=circuit_breaker_state

# 4. Scale up if needed
kubectl scale deployment auth-service --replicas=10 -n microservices-production

# 5. Check dependencies
kubectl get pods -n microservices-production
```

### **Performance Degradation**
```bash
# 1. Check response times
curl http://localhost:9090/api/v1/query?query=histogram_quantile(0.95,rate(http_request_duration_seconds_bucket[5m]))

# 2. Check resource usage
kubectl top pods -n microservices-production

# 3. Check database performance
kubectl exec -it deployment/postgres -n microservices-production -- psql -U postgres -c "SELECT * FROM pg_stat_activity;"

# 4. Scale services
kubectl scale deployment auth-service --replicas=8 -n microservices-production
kubectl scale deployment user-service --replicas=8 -n microservices-production

# 5. Check for bottlenecks
kubectl exec -it deployment/postgres -n microservices-production -- psql -U postgres -c "SELECT * FROM pg_stat_database;"
```

### **Security Incident**
```bash
# 1. Check for suspicious activity
kubectl logs -f deployment/auth-service -n microservices-production | grep -i "unauthorized\|failed\|attack"

# 2. Check rate limiting
curl http://localhost:9090/api/v1/query?query=rate_limit_exceeded_total

# 3. Block suspicious IPs
kubectl apply -f k8s/production/network-policies.yaml

# 4. Rotate secrets
kubectl create secret generic app-secrets-new --from-literal=APP_KEY=new-key
kubectl patch deployment auth-service -p '{"spec":{"template":{"spec":{"containers":[{"name":"auth-service","env":[{"name":"APP_KEY","valueFrom":{"secretKeyRef":{"name":"app-secrets-new","key":"APP_KEY"}}}]}]}}}}'

# 5. Notify security team
# Send alert to security@yourdomain.com
```

---

## 🔄 **Maintenance Tasks**

### **Weekly Tasks**
```bash
# 1. Check disk usage
kubectl exec -it deployment/postgres -n microservices-production -- df -h

# 2. Check database size
kubectl exec -it deployment/postgres -n microservices-production -- psql -U postgres -c "SELECT pg_size_pretty(pg_database_size('auth_service'));"

# 3. Clean up old logs
kubectl exec -it deployment/auth-service -n microservices-production -- find /var/log -name "*.log" -mtime +7 -delete

# 4. Update dependencies
composer update
npm update

# 5. Run security scans
composer audit
npm audit
```

### **Monthly Tasks**
```bash
# 1. Database maintenance
kubectl exec -it deployment/postgres -n microservices-production -- psql -U postgres -c "VACUUM ANALYZE;"

# 2. Update base images
docker pull php:8.2-fpm
docker pull nginx:alpine
docker pull postgres:15

# 3. Review and rotate secrets
kubectl create secret generic app-secrets-$(date +%Y%m) --from-literal=APP_KEY=new-key

# 4. Performance review
curl http://localhost:9090/api/v1/query?query=avg_over_time(http_request_duration_seconds[30d])

# 5. Capacity planning
kubectl top nodes
kubectl top pods -n microservices-production
```

### **Quarterly Tasks**
```bash
# 1. Disaster recovery test
kubectl delete deployment auth-service -n microservices-production
kubectl apply -f k8s/production/auth-service/
kubectl rollout status deployment/auth-service -n microservices-production

# 2. Security audit
kubectl get networkpolicies -n microservices-production
kubectl get secrets -n microservices-production

# 3. Backup verification
kubectl exec -it deployment/postgres -n microservices-production -- pg_dump -U postgres auth_service > backup-$(date +%Y%m%d).sql

# 4. Documentation review
# Review and update all documentation

# 5. Training and knowledge transfer
# Conduct team training sessions
```

---

## 📞 **Contacts and Escalation**

### **On-Call Rotation**
- **Primary**: DevOps Engineer (24/7)
- **Secondary**: Senior Developer (Business Hours)
- **Escalation**: Engineering Manager (Critical Issues)

### **Escalation Paths**
1. **Level 1**: DevOps Engineer (0-15 minutes)
2. **Level 2**: Senior Developer (15-30 minutes)
3. **Level 3**: Engineering Manager (30-60 minutes)
4. **Level 4**: CTO (Critical Business Impact)

### **Vendor Contacts**
- **AWS Support**: Enterprise Support Plan
- **Docker Support**: Docker Enterprise
- **Laravel Support**: Laravel Forge/Envoyer
- **Database Support**: PostgreSQL Professional Services

### **Emergency Contacts**
- **Security Team**: security@yourdomain.com
- **Infrastructure Team**: infra@yourdomain.com
- **Engineering Manager**: eng-manager@yourdomain.com
- **CTO**: cto@yourdomain.com

---

## 📊 **Monitoring and Alerting**

### **Key Metrics to Monitor**
- **Response Time**: < 200ms (95th percentile)
- **Error Rate**: < 1%
- **Availability**: > 99.9%
- **CPU Usage**: < 70%
- **Memory Usage**: < 80%
- **Disk Usage**: < 85%

### **Alert Thresholds**
- **Critical**: Response time > 1s, Error rate > 5%, Availability < 99%
- **Warning**: Response time > 500ms, Error rate > 2%, CPU > 80%
- **Info**: Any service restart, deployment completion

### **Alert Channels**
- **Slack**: #alerts-microservices
- **Email**: alerts@yourdomain.com
- **PagerDuty**: Critical alerts only
- **SMS**: On-call engineer

---

## 🔧 **Troubleshooting Guide**

### **Common Issues**

#### **Service Won't Start**
```bash
# Check logs
kubectl logs deployment/auth-service -n microservices-production

# Check resource limits
kubectl describe pod auth-service-xxx -n microservices-production

# Check dependencies
kubectl get pods -n microservices-production
```

#### **Database Connection Issues**
```bash
# Test connection
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan tinker
DB::connection()->getPdo();

# Check database status
kubectl get pods -l app=postgres -n microservices-production

# Check network policies
kubectl get networkpolicies -n microservices-production
```

#### **High Memory Usage**
```bash
# Check memory usage
kubectl top pods -n microservices-production

# Check for memory leaks
kubectl exec -it deployment/auth-service -n microservices-production -- php artisan tinker
memory_get_usage(true);

# Restart service
kubectl rollout restart deployment/auth-service -n microservices-production
```

#### **Slow Response Times**
```bash
# Check response times
curl http://localhost:9090/api/v1/query?query=histogram_quantile(0.95,rate(http_request_duration_seconds_bucket[5m]))

# Check database performance
kubectl exec -it deployment/postgres -n microservices-production -- psql -U postgres -c "SELECT * FROM pg_stat_activity;"

# Check for N+1 queries
kubectl logs -f deployment/auth-service -n microservices-production | grep "N+1"
```

---

## 📚 **Useful Commands Reference**

### **Docker Commands**
```bash
# Build images
docker build -t auth-service services/auth-service/
docker build -t user-service services/user-service/
docker build -t api-gateway services/api-gateway/

# Run containers
docker run -d -p 8001:8000 auth-service
docker run -d -p 8002:8000 user-service
docker run -d -p 8000:8000 api-gateway

# View logs
docker logs -f auth-service
docker logs -f user-service
docker logs -f api-gateway
```

### **Kubernetes Commands**
```bash
# Deploy services
kubectl apply -f k8s/production/

# Check status
kubectl get pods -n microservices-production
kubectl get services -n microservices-production
kubectl get ingress -n microservices-production

# Scale services
kubectl scale deployment auth-service --replicas=5 -n microservices-production

# Update services
kubectl set image deployment/auth-service auth-service=your-registry/auth-service:v2.0.0 -n microservices-production
```

### **Database Commands**
```bash
# Connect to database
kubectl exec -it deployment/postgres -n microservices-production -- psql -U postgres

# Backup database
kubectl exec -it deployment/postgres -n microservices-production -- pg_dump -U postgres auth_service > backup.sql

# Restore database
kubectl exec -i deployment/postgres -n microservices-production -- psql -U postgres auth_service < backup.sql
```

---

**Last Updated**: January 2024  
**Version**: 1.0  
**Next Review**: March 2024
