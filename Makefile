.PHONY: help up down restart logs clean install test build services-status

# Default target
help: ## Show this help message
	@echo "Laravel 12 Microservices Platform - Development Commands"
	@echo "========================================================"
	@echo ""
	@egrep -h '\s##\s' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'
	@echo ""
	@echo "Service URLs:"
	@echo "  API Gateway:     http://localhost:8000"
	@echo "  Auth Service:    http://localhost:8001"
	@echo "  User Service:    http://localhost:8002"
	@echo "  Order Service:   http://localhost:8003"
	@echo "  Payment Service: http://localhost:8004"
	@echo ""
	@echo "Infrastructure URLs:"
	@echo "  PostgreSQL:      localhost:5432"
	@echo "  Redis:           localhost:6379"
	@echo "  RabbitMQ:        http://localhost:15672 (admin/secret)"
	@echo "  Elasticsearch:   http://localhost:9200"
	@echo "  Kibana:          http://localhost:5601"
	@echo "  Prometheus:      http://localhost:9090"
	@echo "  Grafana:         http://localhost:3000 (admin/admin)"
	@echo "  Jaeger:          http://localhost:16686"
	@echo "  Consul:          http://localhost:8500"

# Infrastructure Management
up: ## Start all infrastructure services
	@echo "Starting microservices infrastructure..."
	docker-compose up -d
	@echo "Waiting for services to be ready..."
	@sleep 10
	@make services-status

down: ## Stop all services
	@echo "Stopping all services..."
	docker-compose down

restart: ## Restart all services
	@echo "Restarting all services..."
	docker-compose restart
	@make services-status

logs: ## Show logs for all services
	docker-compose logs -f

logs-infra: ## Show infrastructure logs only
	docker-compose logs -f postgres redis rabbitmq elasticsearch kibana prometheus grafana jaeger consul

logs-services: ## Show microservices logs only
	docker-compose logs -f api-gateway auth-service user-service order-service payment-service notification-service

# Development Commands
install: ## Install dependencies for all services
	@echo "Installing dependencies for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Installing $$service..."; \
			cd $$service && composer install --no-interaction && cd ../..; \
		fi \
	done
	@echo "Installing shared packages..."
	@for package in shared/packages/*; do \
		if [ -d "$$package" ]; then \
			echo "Installing $$package..."; \
			cd $$package && composer install --no-interaction && cd ../../..; \
		fi \
	done

clean: ## Clean everything (containers, volumes, dependencies)
	@echo "Cleaning everything..."
	docker-compose down -v --remove-orphans
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Cleaning $$service..."; \
			rm -rf $$service/vendor $$service/node_modules; \
		fi \
	done
	@for package in shared/packages/*; do \
		if [ -d "$$package" ]; then \
			echo "Cleaning $$package..."; \
			rm -rf $$package/vendor; \
		fi \
	done

# Testing
test: ## Run tests for all services
	@echo "Running tests for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Testing $$service..."; \
			cd $$service && php artisan test && cd ../..; \
		fi \
	done

test-coverage: ## Run tests with coverage for all services
	@echo "Running tests with coverage..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Testing $$service with coverage..."; \
			cd $$service && php artisan test --coverage --min=80 && cd ../..; \
		fi \
	done

# Database Management
migrate: ## Run migrations for all services
	@echo "Running migrations for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Migrating $$service..."; \
			cd $$service && php artisan migrate --force && cd ../..; \
		fi \
	done

fresh: ## Fresh migrate and seed all services
	@echo "Fresh migrating all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Fresh migrating $$service..."; \
			cd $$service && php artisan migrate:fresh --seed --force && cd ../..; \
		fi \
	done

# Service Management
services-status: ## Check status of all services
	@echo "Checking service status..."
	@echo "Infrastructure Services:"
	@docker-compose ps
	@echo ""
	@echo "Service Health Checks:"
	@curl -s http://localhost:9200/_cluster/health > /dev/null && echo "✓ Elasticsearch" || echo "✗ Elasticsearch"
	@curl -s http://localhost:5601/api/status > /dev/null && echo "✓ Kibana" || echo "✗ Kibana"
	@curl -s http://localhost:9090/-/healthy > /dev/null && echo "✓ Prometheus" || echo "✗ Prometheus"
	@curl -s http://localhost:3000/api/health > /dev/null && echo "✓ Grafana" || echo "✗ Grafana"
	@curl -s http://localhost:16686/ > /dev/null && echo "✓ Jaeger" || echo "✗ Jaeger"
	@curl -s http://localhost:8500/v1/status/leader > /dev/null && echo "✓ Consul" || echo "✗ Consul"

# Development Helpers
shell-postgres: ## Open PostgreSQL shell
	docker-compose exec postgres psql -U microservices -d microservices

shell-redis: ## Open Redis CLI
	docker-compose exec redis redis-cli

shell-rabbitmq: ## Open RabbitMQ management
	@echo "Opening RabbitMQ management at http://localhost:15672"
	@echo "Username: admin, Password: secret"

# Code Quality
lint: ## Run linting for all services
	@echo "Running linting for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Linting $$service..."; \
			cd $$service && vendor/bin/pint --test && cd ../..; \
		fi \
	done

fix: ## Fix code style for all services
	@echo "Fixing code style for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Fixing $$service..."; \
			cd $$service && vendor/bin/pint && cd ../..; \
		fi \
	done

stan: ## Run PHPStan for all services
	@echo "Running PHPStan for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Analyzing $$service..."; \
			cd $$service && vendor/bin/phpstan analyse && cd ../..; \
		fi \
	done

# Build and Deploy
build: ## Build all service Docker images
	@echo "Building Docker images for all services..."
	@for service in services/*; do \
		if [ -d "$$service" ]; then \
			echo "Building $$service..."; \
			docker build -t microservices/$$(basename $$service):latest $$service; \
		fi \
	done

# Monitoring
metrics: ## Show Prometheus metrics
	@echo "Opening Prometheus at http://localhost:9090"

grafana: ## Show Grafana dashboards
	@echo "Opening Grafana at http://localhost:3000"
	@echo "Username: admin, Password: admin"

jaeger-ui: ## Show Jaeger UI
	@echo "Opening Jaeger UI at http://localhost:16686"

# Quick Start
dev: ## Start development environment (infrastructure + services)
	@make up
	@make install
	@make migrate
	@echo "Development environment ready!"
	@echo "Run 'make services-status' to check service health"

prod-sim: ## Simulate production environment
	@echo "Starting production simulation..."
	docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d
	@make services-status
