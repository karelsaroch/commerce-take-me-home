# Take-home environment. Run `make help` for the list of targets.

SHELL := /bin/bash
COMPOSE := docker compose
CAPI_HEALTH_URL := http://localhost:48000/api/health
IMS_HEALTH_URL := http://localhost:48100/health
HEALTH_RETRIES := 90

.DEFAULT_GOAL := help

.PHONY: help env up down reset logs seed spec test

help: ## Show this help
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z_-]+:.*## / {printf "  \033[36m%-8s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

env: ## Create .env from .env.dist with freshly generated API keys, if it does not exist
	@if [ ! -f .env ]; then \
		sed -e "s/^CAPI_API_KEY=.*/CAPI_API_KEY=capi_$$(openssl rand -hex 16)/" \
		    -e "s/^IMS_API_KEY=.*/IMS_API_KEY=ims_$$(openssl rand -hex 16)/" \
		    -e "s/^PRICE_SERVICE_API_KEY=.*/PRICE_SERVICE_API_KEY=price_$$(openssl rand -hex 16)/" \
		    .env.dist > .env; \
		printf '\033[92mCreated .env from .env.dist with generated API keys\033[0m\n'; \
	fi

up: env ## Build and start everything, wait for capi and ims, print the URLs
	$(COMPOSE) up --build -d
	@for target in "capi $(CAPI_HEALTH_URL)" "ims $(IMS_HEALTH_URL)"; do \
		name=$${target%% *}; url=$${target#* }; \
		printf 'Waiting for %s' "$$name"; \
		for attempt in $$(seq 1 $(HEALTH_RETRIES)); do \
			if curl -fs -o /dev/null "$$url"; then printf ' ready\n'; break; fi; \
			if [ "$$attempt" = "$(HEALTH_RETRIES)" ]; then printf '\n\033[91m%s did not become healthy, see `make logs`\033[0m\n' "$$name"; exit 1; fi; \
			printf '.'; sleep 2; \
		done; \
	done
	@printf '\n  \033[36mcapi API docs\033[0m          http://localhost:48000/api/doc\n'
	@printf '  \033[36mims\033[0m                    http://localhost:48100\n'
	@printf '  \033[36mbackoffice\033[0m             http://localhost:43000\n'
	@printf '  \033[36mprice-service (yours)\033[0m  http://localhost:48080\n\n'

down: ## Stop and remove the containers
	$(COMPOSE) down

reset: ## Remove containers, volumes and built images, then start fresh
	$(COMPOSE) down -v --rmi local --remove-orphans
	$(MAKE) up

logs: ## Follow the logs of all services
	$(COMPOSE) logs -f --tail=100

seed: ## Reload the capi seed data
	$(MAKE) -C capi seed

spec: ## Regenerate docs/capi-openapi.yaml from capi
	$(MAKE) -C capi spec

test: ## Run the capi tests, then the price-service tests if price-service/Makefile has a test target
	$(MAKE) -C capi test
	@if [ -f price-service/Makefile ]; then $(MAKE) -C price-service test; fi
