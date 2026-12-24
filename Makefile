.PHONY: setup up down logs ps test seed admin reset

setup: ## Create .env with fresh secrets (keeps an existing one)
	@mkdir -p .certs && touch .certs/extra-ca.pem
	@test -f .env && echo ".env already exists" || ( \
	  sed -e "s|^APP_KEY=.*|APP_KEY=base64:$$(openssl rand -base64 32)|" \
	      -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$$(openssl rand -hex 16)|" \
	      -e "s|^VNPAY_HASH_SECRET=.*|VNPAY_HASH_SECRET=$$(openssl rand -hex 16)|" \
	      .env.example > .env && chmod 600 .env && echo "Created .env" )

up: ## Build and start everything
	docker compose up -d --build
	@docker compose up -d --wait api client
	@echo "Client http://localhost:8080 | Admin http://localhost:8000/admin | Mail http://localhost:8025"

down: ## Stop everything, keep the data
	docker compose down

logs:
	docker compose logs -f --tail=50

ps:
	docker compose ps

seed: ## Demo events
	docker compose exec api php artisan db:seed --force

admin: ## Create an admin account (asks for email and password)
	docker compose exec api php artisan admin:create

test:
	cd api && php artisan test

reset: ## DELETES the local database and starts over
	docker compose down -v
	$(MAKE) up seed
