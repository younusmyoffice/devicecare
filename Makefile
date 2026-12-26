.PHONY: up demo down docs
up:
	docker compose up -d --build
demo:
	docker compose run --rm --no-deps web db:seed --no-interaction
down:
	docker compose down
docs:
	bash scripts/check-ai-docs.sh
	python3 scripts/check-docs.py
