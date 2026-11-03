COMPOSE ?= docker compose --project-directory ..
EXEC ?= $(COMPOSE) exec -T capi
CONSOLE = $(EXEC) su-exec www-data php bin/console

.PHONY: install migrate seed spec test shell phpstan

install: ## Install PHP dependencies inside the running container
	$(EXEC) composer install --no-interaction

migrate: ## Run pending Doctrine migrations
	$(CONSOLE) doctrine:migrations:migrate --no-interaction --allow-no-migration

seed: ## Wipe and reload the deterministic demo data
	$(CONSOLE) app:seed --purge

spec: ## Regenerate ../docs/capi-openapi.yaml from the code
	$(CONSOLE) nelmio:apidoc:dump --format=yaml > ../docs/capi-openapi.yaml

test: ## Run PHPUnit against a separate capi_test database
	$(EXEC) sh -c 'export APP_ENV=test; \
		php bin/console doctrine:database:create --if-not-exists --no-interaction -q \
		&& php bin/console doctrine:migrations:migrate --no-interaction -q \
		&& php bin/console app:seed --purge -q \
		&& vendor/bin/phpunit'

phpstan: ## Static analysis
	$(EXEC) sh -c 'APP_ENV=dev APP_DEBUG=1 php bin/console cache:warmup -q && vendor/bin/phpstan analyse --memory-limit=1G'

shell: ## Open a shell in the capi container
	$(COMPOSE) exec capi sh
