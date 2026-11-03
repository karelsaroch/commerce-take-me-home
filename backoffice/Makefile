YARN ?= corepack yarn

.PHONY: install dev lint typecheck test build generate format mock-price-service

install:
	$(YARN) install --immutable

dev:
	$(YARN) dev

lint:
	$(YARN) lint
	$(YARN) format

typecheck:
	$(YARN) typecheck

test:
	$(YARN) test

build:
	$(YARN) build

generate:
	$(YARN) generate

format:
	$(YARN) format:fix

mock-price-service:
	node scripts/mock-price-service.mjs
