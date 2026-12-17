# Makefile — Primus Store monorepo (4 workspace + shared)
# Jalankan dari root. Setiap target memanggil tooling workspace terkait.

Laravel_DIR := laravel-api
Rust_DIR := rust-service
User_DIR := user-app
Admin_DIR := admin-app

.PHONY: setup migrate seed test test-api test-rust test-user test-admin lint run-api run-rust run-user run-admin

setup: ## Install semua deps + generate .env
	cd $(Laravel_DIR) && composer install
	cd $(User_DIR) && npm install
	cd $(Admin_DIR) && npm install
	cd $(Rust_DIR) && cargo fetch

migrate: ## Jalankan migrasi Laravel (migrate:fresh --seed)
	cd $(Laravel_DIR) && php artisan migrate:fresh --seed

seed: ## Seeder saja
	cd $(Laravel_DIR) && php artisan db:seed

test: ## Test semua workspace (PHP, Rust, frontend)
	cd $(Laravel_DIR) && php artisan test
	cd $(Rust_DIR) && cargo test
	cd $(User_DIR) && npm run test
	cd $(Admin_DIR) && npm run test

test-api: ## Test laravel-api saja
	cd $(Laravel_DIR) && php artisan test

test-rust: ## Test rust-service saja
	cd $(Rust_DIR) && cargo test

test-user: ## Test user-app saja
	cd $(User_DIR) && npm run test

test-admin: ## Test admin-app saja
	cd $(Admin_DIR) && npm run test

lint: ## Lint semua workspace (Pint, clippy, oxlint)
	cd $(Laravel_DIR) && ./vendor/bin/pint --test
	cd $(Rust_DIR) && cargo clippy -- -D warnings
	cd $(User_DIR) && npm run lint
	cd $(Admin_DIR) && npm run lint

run-api: ## Jalankan Laravel API server
	cd $(Laravel_DIR) && php artisan serve --port=8000

run-rust: ## Build & jalankan Rust service
	cd $(Rust_DIR) && cargo run

run-user: ## Jalankan user-app dev server
	cd $(User_DIR) && npm run dev

run-admin: ## Jalankan admin-app dev server
	cd $(Admin_DIR) && npm run dev
