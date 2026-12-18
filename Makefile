.PHONY: help up rebuild migrate down ps

COMPOSE = docker compose

help:
	@printf '%s\n' \
		'up       собрать образ и запустить окружение' \
		'rebuild  пересобрать образ и пересоздать контейнеры' \
		'migrate  накатить ещё не установленные миграции' \
		'down     остановить контейнеры, том базы сохранить' \
		'ps       показать состояние сервисов'

up:
	$(COMPOSE) up -d --build

rebuild:
	$(COMPOSE) up -d --build --force-recreate

migrate:
	$(COMPOSE) exec -T php php migrate.php

down:
	$(COMPOSE) down

ps:
	$(COMPOSE) ps
