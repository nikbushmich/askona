.PHONY: help setup up rebuild migrate frontend down ps

COMPOSE = docker compose

help:
	@printf '%s\n' \
		'setup    собрать окружение, накатить миграции и собрать форму' \
		'up       собрать образ и запустить окружение' \
		'rebuild  пересобрать образ и пересоздать контейнеры' \
		'migrate  накатить ещё не установленные миграции' \
		'frontend собрать форму в frontend/dist' \
		'down     остановить контейнеры, том базы сохранить' \
		'ps       показать состояние сервисов'

setup: up migrate frontend

up:
	$(COMPOSE) up -d --build

rebuild:
	$(COMPOSE) up -d --build --force-recreate

migrate:
	$(COMPOSE) exec -T php php migrate.php

frontend:
	docker run --rm -u "$(shell id -u):$(shell id -g)" -e HOME=/tmp -e npm_config_cache=/tmp/npm-cache -v "$(CURDIR)/frontend:/app" -w /app node:22-alpine sh -c "npm ci && npm run build"

down:
	$(COMPOSE) down

ps:
	$(COMPOSE) ps
