# Nuvende PIX - Docker Commands

.PHONY: help build up down restart logs shell composer migrate seed test clean

# Default target
help: ## Show this help message
	@echo "Nuvende PIX - Docker Commands"
	@echo "=============================="
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

build: ## Build Docker containers
	docker compose build --no-cache

up: ## Start all services
	docker compose up -d

down: ## Stop all services
	docker compose down

restart: ## Restart all services
	docker compose restart

logs: ## Show logs from all services
	docker compose logs -f

logs-app: ## Show logs from app service
	docker compose logs -f app

shell: ## Access app container shell
	docker compose exec app bash

composer-install: ## Install PHP dependencies
	docker compose exec app composer install

composer-update: ## Update PHP dependencies
	docker compose exec app composer update

migrate: ## Run database migrations
	docker compose exec app php artisan migrate

migrate-fresh: ## Fresh database migration with seed
	docker compose exec app php artisan migrate:fresh --seed

seed: ## Run database seeders
	docker compose exec app php artisan db:seed

test: ## Run tests
	docker compose exec app php artisan test

test-nuvende: ## Test Nuvende API integration
	docker compose exec app php artisan nuvende:test

key-generate: ## Generate application key
	docker compose exec app php artisan key:generate

cache-clear: ## Clear application cache
	docker compose exec app php artisan cache:clear
	docker compose exec app php artisan config:clear
	docker compose exec app php artisan route:clear
	docker compose exec app php artisan view:clear

setup: ## Initial setup (build, up, install, migrate, seed)
	@echo "🚀 Setting up Nuvende PIX..."
	@make build
	@make up
	@sleep 10
	@make composer-install
	@make key-generate
	@make migrate-fresh
	@echo "✅ Setup complete! Access: http://localhost:8000"
	@echo "📧 Demo credentials: demo@nuvende.com / demo123"
	@echo "🗄️  phpMyAdmin: http://localhost:8080"

clean: ## Clean up containers and volumes
	docker compose down -v
	docker system prune -f

status: ## Show container status
	docker compose ps

mysql: ## Access MySQL database
	docker compose exec mysql mysql -u nuvende -pnuvende123 nuvende

redis: ## Access Redis CLI
	docker compose exec redis redis-cli
