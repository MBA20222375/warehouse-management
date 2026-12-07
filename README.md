# Warehouse Manager | نظام إدارة المخازن

Inventory and warehouse management system with an Arabic (RTL) and English interface. It tracks stock per warehouse, bin and batch, handles purchase and sales orders, transfers, stocktakes and reports, and exposes a REST API.

**Live demo:** https://warehouse-management-production-d947663b.up.railway.app

Demo login: `admin@example.com` / `WarehouseDemo2026` (the demo data is fake and resets on redeploy).

![Dashboard, live demo](docs/screenshots/live-demo-dashboard.png)

## Tech stack

- PHP 8.3+, **Laravel 13**, **Livewire 3**, Tailwind CSS
- Database: SQLite by default, MySQL supported by changing `DB_CONNECTION` in `.env`
- Laravel Sanctum for API tokens, mPDF for Arabic-capable PDF export
- Docker image for deployment

## Features

- **Multiple warehouses and bins** - stock is tracked per warehouse, bin, batch.
- **Products** - SKU, barcode, category, supplier, unit of measure, cost/price, reorder level and quantity, batch and expiry tracking flags.
- **Units of measure**, categories, suppliers, customers (master data CRUD).
- **Stock movements** - in/out with FEFO batch picking, stock-after audit trail, no negative stock (row locks inside transactions).
- **Transfers** between warehouses/bins.
- **Purchase orders** with partial receiving (batch, expiry and bin captured on receipt).
- **Sales orders** with customers and dispatch.
- **Adjustments** and **stocktake / cycle count** with variance posting.
- **Barcode / SKU scan** page (works with any USB/Bluetooth scanner) and **label printing** (Code128).
- **Reorder suggestions** based on reorder level/quantity and open purchase orders.
- **Reports** - stock valuation, movement history, low stock, expiry; export **CSV** and **PDF** (Arabic-capable).
- **Audit / activity log**, **in-app notifications** (low stock, expiring batches; daily `warehouse:check-expiry` scheduled command).
- **Roles**: admin, manager, storekeeper, viewer (matrix below).
- **REST API** `/api/v1` with Sanctum token auth (tokens can be created on the *API tokens* page).
- **Arabic and English** UI with RTL layout, switchable from the top bar.

## Screenshots

| Dashboard | Dashboard (Arabic, RTL) |
|---|---|
| ![](docs/screenshots/dashboard.png) | ![](docs/screenshots/arabic-dashboard.png) |

| Products | Product detail |
|---|---|
| ![](docs/screenshots/products.png) | ![](docs/screenshots/product-detail.png) |

| Purchase order | Sales order |
|---|---|
| ![](docs/screenshots/purchase-order.png) | ![](docs/screenshots/sales-order.png) |

| Transfers | Stocktake |
|---|---|
| ![](docs/screenshots/transfers.png) | ![](docs/screenshots/stocktake.png) |

| Movements | Reorder suggestions |
|---|---|
| ![](docs/screenshots/movements.png) | ![](docs/screenshots/reorder.png) |

| Valuation report | Expiry report |
|---|---|
| ![](docs/screenshots/report-valuation.png) | ![](docs/screenshots/report-expiry.png) |

| Labels | Scan |
|---|---|
| ![](docs/screenshots/labels.png) | ![](docs/screenshots/scan.png) |

| Activity log | Users | Arabic PO |
|---|---|---|
| ![](docs/screenshots/activity.png) | ![](docs/screenshots/users.png) | ![](docs/screenshots/arabic-purchase-order.png) |

## Roles

Defined in `app/Support/Permissions.php` (enforced with a `Gate::before` hook).

| Role | Can do |
|---|---|
| admin | everything, including users and master data deletion |
| manager | catalog, orders, transfers, adjustments, stocktakes, reports, master data |
| storekeeper | scan, movements, receiving, dispatch, transfers, stocktake counting |
| viewer | read-only access and reports |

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

Demo logins (password `WarehouseDemo2026`): `admin@example.com`, `manager@example.com`, `storekeeper@example.com`, `viewer@example.com`.

The seeder creates 3 warehouses with bins, units, 18 products with batches (including an expired lot), purchase and sales orders, a transfer, an adjustment, stocktakes and back-dated movements.

Scheduler: run `php artisan schedule:work` (or a cron for `schedule:run`) so `warehouse:check-expiry` sends daily notifications.

## REST API

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/v1/login \
  -H 'Accept: application/json' \
  -d email=admin@example.com -d password=WarehouseDemo2026 -d device_name=cli | jq -r .token)
curl -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' localhost:8000/api/v1/products/lookup/EL-001
```

| Method | Path |
|---|---|
| POST | `/api/v1/login`, `/api/v1/logout`; GET `/api/v1/me` |
| GET/POST | `/api/v1/products`; GET/PUT/DELETE `/api/v1/products/{id}`; GET `/api/v1/products/lookup/{code}` |
| GET | `/api/v1/stock`, `/api/v1/warehouses` |
| GET/POST | `/api/v1/movements` |
| POST | `/api/v1/transfers` |
| GET | `/api/v1/purchase-orders`, `/api/v1/sales-orders` |
| POST | `/api/v1/purchase-orders/{id}/receive`, `/api/v1/sales-orders/{id}/dispatch` |
| GET | `/api/v1/reorder-suggestions`, `/api/v1/reports/{type}` |

## Tests

```bash
php artisan test
```

58 tests cover the stock services, orders, transfers, stocktakes, permissions, exports, and the API.
