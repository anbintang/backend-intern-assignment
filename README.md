# Backend Intern Assignment — Laravel 12 E‑Commerce REST API

A simple e-commerce backend REST API built with **Laravel 12** + **MySQL (Laragon)**.

✅ Sanctum Auth (login/logout)  
✅ Role-based access (**admin/user**)  
✅ Product CRUD (**admin-only**) + public product listing/detail  
✅ Order creation (**public**) with **DB Transaction**, **active-only products**, **snapshot price**, **auto total**  
✅ Consistent JSON responses  
✅ Seeders + Feature tests  
✅ Postman Collection + Environment

---

## Tech Stack
- **Laravel 12**
- **PHP 8.3+**
- **MySQL** (Laragon)
- **Laravel Sanctum** (API token auth)
- **PHPUnit** (Feature tests)

---

## Architecture / Notes
- **MVC** (Controllers + Models)
- **Form Request Validation**: `App\Http\Requests\Api\...`
- **API Resources**: `App\Http\Resources\...`
- **RBAC Middleware**: `app/Http/Middleware/EnsureAdmin.php`
- **Atomic Order Creation**: order + items + total inside **DB transaction**
- **Price Snapshot**: order item price is stored at order time (even if product price changes later)

---

## Requirements Checklist (Mapped)
- Auth: ✅ Sanctum login/logout
- Roles: ✅ `admin` / `user`
- Products:
  - ✅ Public read: list + detail
  - ✅ Admin-only CRUD
  - ✅ Status: `active` / `inactive`
- Orders:
  - ✅ Public create order
  - ✅ Only `active` products allowed
  - ✅ Snapshot product price into `order_items.price`
  - ✅ Total auto-calculated
  - ✅ Transactional write
- Quality:
  - ✅ Seeders
  - ✅ Feature tests
- Submission extras:
  - ✅ API docs (this README)
  - ✅ Postman collection + environment exports

---

# Setup (Local)

## 1) Requirements
Install:
- PHP **8.3+**
- Composer
- MySQL (**Laragon recommended**)
- Postman (recommended)
- Git (optional)

## 2) Install Dependencies
Run inside your project folder:
```bash
composer install
```

## 3) ENV Setup
Copy `.env`:
```bash
copy .env.example .env
```
(or on Mac/Linux)
```bash
cp .env.example .env
```

Generate app key:
```bash
php artisan key:generate
```

Update `.env` database config (Laragon default):
```env
APP_NAME="Backend Intern Assignment"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=backend_intern
DB_USERNAME=root
DB_PASSWORD=
```

### Session Driver Note (Recommended for API-first)
If you ever see: `Table '...sessions' doesn't exist`, it means your session driver is set to DB but you didn’t migrate the sessions table.

For this API project, it’s fine to use file sessions:
```env
SESSION_DRIVER=file
```
> This does **not** affect the API token auth (Sanctum uses personal access tokens).

## 4) Migrate & Seed
```bash
php artisan migrate:fresh --seed
```

## 5) Run Server
```bash
php artisan serve
```
Base URL:
- `http://127.0.0.1:8000`

API Base:
- `http://127.0.0.1:8000/api`

## 6) Run Tests
```bash
php artisan test
```

---

## Seeded Accounts & Sample Products

### Accounts
**Admin**
- Email: `admin@example.com`
- Password: `password`
- Role: `admin`

**User**
- Email: `user@example.com`
- Password: `password`
- Role: `user`

### Products (seeded)
- Mechanical Keyboard (active)
- Wireless Mouse (active)
- USB-C Hub (active)
- Old Stock Headset (inactive)

Seeder source: `database/seeders/DatabaseSeeder.php`

---

# API Documentation

## Common Response Shape
Most endpoints return:
```json
{
  "success": true,
  "message": "Some message",
  "data": {}
}
```

Validation errors typically return **422**:
```json
{
  "message": "Validation failed",
  "errors": {
    "field": ["error message"]
  }
}
```

Auth / permission:
- **401** Unauthenticated
- **403** Forbidden (admin only)
- **404** Not found

---

## Auth

### POST `/api/login`
Login to get token.

**Body**
```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

**Response**
```json
{
  "success": true,
  "message": "Logged in.",
  "data": {
    "token": "YOUR_TOKEN",
    "user": {
      "id": 1,
      "name": "Admin",
      "email": "admin@example.com",
      "role": "admin"
    }
  }
}
```

### POST `/api/logout` (auth:sanctum)
Header:
```
Authorization: Bearer <token>
```

---

## Products

### GET `/api/products` (public)
Optional query:
- `status=active|inactive`
- `per_page=10`

### GET `/api/products/{id}` (public)

### POST `/api/products` (admin-only)
Header:
```
Authorization: Bearer <admin_token>
Content-Type: application/json
Accept: application/json
```

Body:
```json
{
  "name": "Keyboard",
  "description": "Mechanical",
  "price": 500000,
  "status": "active"
}
```

### PUT `/api/products/{id}` (admin-only)
Body (partial allowed):
```json
{
  "price": 450000,
  "status": "inactive"
}
```

### DELETE `/api/products/{id}` (admin-only)

---

## Orders

### POST `/api/orders` (public)
Rules enforced:
- Only **active** products allowed
- Snapshot product price into `order_items.price`
- Total auto-calculated
- Uses DB transaction

**Body (IMPORTANT): uses `name` + `email` (not `customer_name` / `customer_email`)**
```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "items": [
    { "product_id": 3, "qty": 2 },
    { "product_id": 2, "qty": 1 }
  ]
}
```

Response (201):
```json
{
  "success": true,
  "message": "Order created.",
  "data": {
    "id": 1,
    "status": "pending",
    "customer": {
      "name": "Budi Santoso",
      "email": "budi@example.com"
    },
    "summary": {
      "items_count": 3,
      "total_price": "350000.00"
    },
    "items": [
      {
        "id": 1,
        "qty": 2,
        "price": "100000.00",
        "subtotal": "200000.00",
        "product": {
          "id": 3,
          "name": "USB-C Hub",
          "price": "100000.00"
        }
      }
    ],
    "created_at": "2026-02-15T20:52:09.000000Z"
  }
}
```

Example validation (inactive product):
```json
{
  "message": "Validation failed",
  "errors": {
    "items": [
      "Only active products can be ordered."
    ]
  }
}
```

Example validation (product_id not found):
```json
{
  "message": "Validation failed",
  "errors": {
    "items.0.product_id": [
      "The selected items.0.product_id is invalid."
    ]
  }
}
```

### GET `/api/orders` (admin-only)
Header:
```
Authorization: Bearer <admin_token>
```

### GET `/api/orders/{id}` (admin-only)
Header:
```
Authorization: Bearer <admin_token>
```

---

# Postman Usage (Step-by-step)

## A) Import the included Postman export files (recommended)
This repository includes:
- `postman/Backend Intern API.postman_collection.json`
- `postman/Local.postman_environment.json`

**Import steps**
1. Open Postman → click **Import**
2. Import **Collection**: `postman/Backend Intern API.postman_collection.json`
3. Import **Environment**: `postman/Local.postman_environment.json`
4. Select environment **Local**
5. Run request **Auth - Login**
6. Copy token from response → paste into environment variable `token`
   - Environment → `Local` → set `token` = `YOUR_TOKEN`


## B) Manual setup (if you don’t import)
1. Create an environment named `Local`
2. Add variables:
   - `base_url` = `http://127.0.0.1:8000`
   - `token` = (empty)

Use URL like:
- `{{base_url}}/api/login`
- `{{base_url}}/api/products`
- `{{base_url}}/api/orders`

For protected endpoints:
- Authorization type: **Bearer Token**
- Token: `{{token}}`

---

# Key Project Files
- `routes/api.php`
- `bootstrap/app.php` (routing + middleware alias + exception rendering)
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/ProductController.php`
- `app/Http/Controllers/Api/OrderController.php`
- `app/Http/Requests/Api/*`
- `app/Http/Resources/*`
- `app/Http/Middleware/EnsureAdmin.php`
- `database/migrations/*`
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/*`