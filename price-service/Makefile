TEST_IMAGE ?= takehome-price-service:test

.PHONY: test

test: ## Build the test image (dev dependencies) and run PHPUnit in it; needs no running stack
	docker build --target test -t $(TEST_IMAGE) .
	docker run --rm $(TEST_IMAGE)
