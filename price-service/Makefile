TEST_IMAGE ?= takehome-price-service:test
RUN = docker run --rm $(TEST_IMAGE)
# cs-fix writes into the working tree, so it mounts the sources and runs as the host user.
RUN_ON_SOURCES = docker run --rm -u "$$(id -u):$$(id -g)" \
	$(foreach dir,bin config public src tests,-v "$(CURDIR)/$(dir):/app/$(dir)") $(TEST_IMAGE)

.PHONY: image test cs cs-fix phpstan qa

image: ## Build the test image (dev dependencies, current sources); needs no running stack
	docker build --quiet --target test --build-context docs=../docs -t $(TEST_IMAGE) . >/dev/null

test: image ## Run PHPUnit
	$(RUN) vendor/bin/phpunit

cs: image ## Check the PSR-12 coding standard
	$(RUN) vendor/bin/phpcs

cs-fix: image ## Fix what PHP_CodeSniffer can fix automatically, in place
	$(RUN_ON_SOURCES) vendor/bin/phpcbf || true

phpstan: image ## Static analysis (needs the test container XML, so it warms the test cache first)
	$(RUN) sh -c 'APP_ENV=test APP_DEBUG=1 php bin/console cache:warmup -q && vendor/bin/phpstan analyse --memory-limit=1G --no-progress'

qa: cs phpstan test ## Coding standard, static analysis and tests
