# Warehouse Manager

A full-stack warehouse (inventory) management system built with **Laravel 13** and **Livewire 4**, styled with Tailwind CSS.

## Features

- **Dashboard** - product counts, total stock value, units in/out over the last 30 days, low-stock alerts and recent movements at a glance.
- **Products** - full CRUD with SKU, category, supplier, unit, cost, sale price, live search and a "low stock only" filter.
- **Categories & Suppliers** - inline create/edit/delete, with product counts per category/supplier.
- **Stock movements** - record stock in/out with reference and notes; every movement stores the resulting stock level (`stock_after`) for a full audit trail.
- **Low-stock alerts** - products at or below their reorder level are highlighted everywhere (dashboard card, dashboard list, red badge + row highlight in the products table).
- **Authentication & roles** - Laravel Breeze auth with two roles: `admin` and `staff`. Only admins can open the Users page and change roles; admins cannot demote themselves.
- **Safety rules** - outgoing movements that exceed available stock are rejected inside a database transaction with a row lock, so the stock column can never go negative. Categories that still have products cannot be deleted.
- **Seed data** - demo admin/staff users, 5 categories, 3 suppliers, 10 products and realistic movement history.
- **Tests** - 33 feature/unit tests covering the stock service, low-stock scope, page access per role, product search and role management.

## Screenshots

| Dashboard | Products |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Products](docs/screenshots/products.png) |

| Movements | Users (admin) |
|---|---|
| ![Movements](docs/screenshots/movements.png) | ![Users](docs/screenshots/users.png) |

## Tech stack

- Laravel 13 (PHP 8.4)
- Livewire 4 + Laravel Breeze (Blade)
- Tailwind CSS 4, Vite
- SQLite by default (works with MySQL/PostgreSQL via `.env`)

## Getting started

```bash
git clone https://github.com/MBA20222375/warehouse-management.git
cd warehouse-management
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and log in with a seeded account:

| Role  | Email             | Password |
|-------|-------------------|----------|
| Admin | admin@example.com | password |
| Staff | staff@example.com | password |

## Running the tests

```bash
php artisan test
```

## How stock is kept consistent

Stock is only ever changed through `App\Services\StockService::move()`. It runs in a transaction, locks the product row, rejects insufficient-stock outs with a validation error, updates the product's `stock`, and writes a `stock_movements` row with the user, quantity and resulting level. UI screens never update `stock` directly, so the movements table is a reliable audit trail.

## Project structure (app code)

```
app/
├── Http/Middleware/EnsureUserHasRole.php   # role:admin middleware
├── Livewire/                                # Dashboard + CRUD screens
├── Models/                                  # Category, Supplier, Product, StockMovement
└── Services/StockService.php                # transactional stock logic
```
