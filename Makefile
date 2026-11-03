# Take-home environment. Run `make help` for the list of targets.

SHELL := /bin/bash
COMPOSE := docker compose
CAPI_HEALTH_URL := http://localhost:8000/api/health
HEALTH_RETRIES := 90

.DEFAULT_GOAL := help

.PHONY: help env up down reset logs seed spec test

help: ## Show this help
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z_-]+:.*## / {printf "  \033[36m%-8s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

env: ## Create .env from .env.dist if it does not exist
	@if [ ! -f .env ]; then cp .env.dist .env; printf '\033[92mCreated .env from .env.dist\033[0m\n'; fi

up: env ## Build and start everything, wait for capi, print the URLs
	$(COMPOSE) up --build -d
	@printf 'Waiting for capi'; \
	for attempt in $$(seq 1 $(HEALTH_RETRIES)); do \
		if curl -fs -o /dev/null $(CAPI_HEALTH_URL); then printf ' ready\n'; break; fi; \
		if [ "$$attempt" = "$(HEALTH_RETRIES)" ]; then printf '\n\033[91mcapi did not become healthy, see `make logs`\033[0m\n'; exit 1; fi; \
		printf '.'; sleep 2; \
	done
	@printf '\n  \033[36mcapi API docs\033[0m   http://localhost:8000/api/doc\n'
	@printf '  \033[36mbackoffice\033[0m      http://localhost:3000\n'
	@printf '  \033[36mbff (yours)\033[0m     http://localhost:8080\n\n'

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

test: ## Run the capi tests, and the bff tests when bff/Makefile has a test target
	$(MAKE) -C capi test
	@if [ -f bff/Makefile ]; then $(MAKE) -C bff test; fi
