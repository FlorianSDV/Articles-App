.DEFAULT_GOAL := dev
.PHONY: dev setup check install env key db frontend test fresh playwright

dev: setup
	cd api && composer run dev

setup: db frontend

check:
	bash scripts/check-runtimes.sh

install: check
	cd api && composer install

env: install
	cd api && test -f .env || cp .env.example .env

key: env
	cd api && grep -Eq '^APP_KEY=.+' .env || php artisan key:generate --ansi

db: key
	cd api && test -f database/database.sqlite || touch database/database.sqlite
	cd api && php artisan migrate --force
	cd api && php artisan storage:link

frontend: check
	cd web && npm install

test: setup
	cd api && composer run test

playwright: setup
	cd web && npx playwright install chromium
	cd web && npm run e2e

fresh: env
	cd api && test -f database/database.sqlite || touch database/database.sqlite
	cd api && php artisan migrate:fresh --seed --force
