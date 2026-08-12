# Product Inventory Management System

REST API for managing products, categories, suppliers, pricing, and inventory stock.

## Tech Stack

- Laravel 11
- PHP 8.2+
- Laravel Sanctum
- Eloquent ORM
- MySQL / MariaDB
- Laravel API Resources
- Laravel Form Requests
- PHPUnit

## Requirements

- PHP 8.2 or newer
- Composer
- MySQL or MariaDB
- A configured `.env` file

## Installation

```bash
git clone <repository-url>
cd pims
composer install
cp .env.example .env
php artisan key:generate
```

## Environment Setup

Update these values in `.env`:

```env
APP_NAME="Product Inventory Management System"
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pims
DB_USERNAME=root
DB_PASSWORD=
```

If you are using a different local database name, update `DB_DATABASE` accordingly.

## Database Setup

Create the database first, then run:

```bash
php artisan migrate
php artisan db:seed
```

To rebuild the database with seed data:

```bash
php artisan migrate:fresh --seed
```

## Seed Data

The seeder creates:

- A demo user
- Categories
- Suppliers
- Products
- Product-supplier pivot records

## Running the Application

```bash
php artisan serve
```

The API will be available at:

```text
http://localhost:8000
```

## Authentication

The API uses Laravel Sanctum token authentication.

### Register

```http
POST /api/register
```

Example request:

```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### Login

```http
POST /api/login
```

Example request:

```json
{
  "email": "jane@example.com",
  "password": "password123"
}
```

Successful login response:

```json
{
  "success": true,
  "message": "Authenticated",
  "data": {
    "user": {
      "id": 1,
      "name": "Jane Doe",
      "email": "jane@example.com"
    },
    "token": "plain-text-sanctum-token"
  }
}
```

### Logout

```http
POST /api/logout
```

Send the token in the request header:

```http
Authorization: Bearer <token>
```

## API Endpoints

All product endpoints require authentication.

```text
POST   /api/register
POST   /api/login
POST   /api/logout
GET    /api/products
POST   /api/products
GET    /api/products/{product}
PUT    /api/products/{product}
PATCH  /api/products/{product}
DELETE /api/products/{product}
```

## Swagger Documentation

Swagger UI is available at:

```text
http://localhost:8000/api/documentation
```

Use the `Authorization` header with a bearer token in the format:

```text
Bearer <token>
```

## Product Listing Filters

`GET /api/products` supports:

- `category_id`
- `min_price`
- `max_price`
- `stock_level`
- `size`
- `page`

Supported `stock_level` values:

- `in_stock`
- `out_of_stock`
- `low_stock`

`page` is zero-based, so `page=0` returns the first slice of results.

`size` defaults to `15` and is capped at `100`.

The list query uses:

```text
offset = page * size
```

Examples:

```text
/api/products?category_id=1
/api/products?min_price=10&max_price=50
/api/products?stock_level=in_stock
/api/products?category_id=1&min_price=10&max_price=50&stock_level=low_stock&size=15&page=0
```

## Example Product Payload

```json
{
  "category_id": 1,
  "name": "Mechanical Keyboard",
  "sku": "kb-001",
  "description": "Wireless mechanical keyboard",
  "price": 299.90,
  "stock_quantity": 50,
  "status": "active",
  "supplier_ids": [1, 2]
}
```

SKU values are normalized to uppercase before saving.

## API Response Format

Successful responses use:

```json
{
  "success": true,
  "message": "string",
  "data": {}
}
```

Error responses use:

```json
{
  "success": false,
  "message": "string",
  "data": []
}
```

Example product response:

```json
{
  "success": true,
  "message": "Product retrieved",
  "data": {
    "id": 1,
    "name": "Mechanical Keyboard",
    "sku": "KB-001"
  }
}
```

## Rate Limits

- `POST /api/register` is limited to `10` requests per minute.
- `POST /api/login` is limited to `5` requests per minute.
- Authenticated API routes are limited to `60` requests per minute.

## Testing

```bash
php artisan test
```

Recommended targeted checks:

```bash
php artisan test --filter=AuthTest
php artisan test --filter=ProductTest
```

## Code Style

```bash
./vendor/bin/pint
```

## Notes

- Products use soft deletes.
- Category and Supplier CRUD endpoints are not part of the current scope.
- Product responses include Category and Suppliers when loaded.
