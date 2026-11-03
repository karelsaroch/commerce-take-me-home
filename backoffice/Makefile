YARN ?= corepack yarn

.PHONY: install dev lint typecheck test build generate format mock-bff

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

mock-bff:
	node scripts/mock-bff.mjs
