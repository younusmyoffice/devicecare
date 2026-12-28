.PHONY: up demo down docs
up:
	docker compose up -d --build
	docker compose exec -T web php -r 'for ($$i = 0; $$i < 60; $$i++) { if (@file_get_contents("http://127.0.0.1:8080/up") !== false) exit(0); sleep(1); } fwrite(STDERR, "Demo failed its /up probe. Check docker compose logs web.\n"); exit(1);'
demo:
	docker compose run --rm --no-deps web db:seed --no-interaction
down:
	docker compose down
docs:
	bash scripts/check-ai-docs.sh
	python3 scripts/check-docs.py

.PHONY: setup start stop build lint test check-source
setup: up
	$(MAKE) demo
start: up
stop: down
build:
	npm run build
lint:
	./bin/php vendor/bin/pint --test
	./bin/php vendor/bin/phpstan analyse --no-progress --memory-limit=1G
test:
	@test "$$E2E_DISPOSABLE" = 1 && test -n "$$DB_PORT" || (echo "See docs/development/testing.md for database isolation"; exit 1)
	DB_DATABASE=devicecare_test ./bin/php vendor/bin/pest
check-source:
	python3 tests/source_archive.py
