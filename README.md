# Inventory Stock Management API (Core PHP + MySQL)

Simple inventory stock management REST API built with **core PHP (no framework)** and **MySQL**.

It keeps track of products, their current stock, and every stock movement (IN/OUT).

## Project structure

```text
inventory_api/
  config/
    config.php         # DB config (host, db name, user, pass)
    database.php       # Creates PDO instance
  controllers/
    ProductController.php
    StockController.php
    ReportController.php
  lib/
    Db.php             # Reuses a single PDO connection
    Request.php        # Parses method, path, JSON body, query
    Response.php       # JSON responses + HTTP codes
    Router.php         # Very small router (method + path)
    Validation.php     # Basic input validation helpers
  models/
    ProductModel.php
    StockMovementModel.php
  public/
    index.php          # Front controller (API entry)
    app.html           # Simple frontend UI
    app.js             # Frontend logic (fetch to API)
    app.css            # Small extra styles
  routes/
    api.php            # Route definitions
  schema.sql           # MySQL schema (tables, indexes, FKs)
```

## Database design

**Tables**

- `products`
  - `id` (INT, PK, auto increment)
  - `name` (VARCHAR)
  - `sku` (VARCHAR, **unique**)
  - `current_stock` (INT, non‑negative)
  - `created_at` (DATETIME)

- `stock_movements`
  - `id` (INT, PK, auto increment)
  - `product_id` (FK → `products.id`)
  - `type` (ENUM: `IN`, `OUT`)
  - `quantity` (INT, > 0)
  - `created_at` (DATETIME)

**Rules**

- `sku` is unique (unique index).
- Foreign key from `stock_movements.product_id` to `products.id`.
- Stock changes are always recorded in `stock_movements`.
- Stock should not go negative:
  - Handled in code inside `/stock/deduct` using a **transaction** and `SELECT ... FOR UPDATE`.

## API endpoints

All endpoints return JSON in this basic shape:

```json
// success
{ "success": true, "data": { } }

// error
{ "success": false, "error": { "message": "...", "details": { } } }
```

### 1. Create product

- **URL**: `POST /product/create`
- **Body**:

```json
{
  "name": "Keyboard",
  "sku": "KB-001",
  "initial_stock": 5
}
```

- Sets `current_stock = initial_stock`.
- On success: **201 Created**.

### 2. Add stock

- **URL**: `POST /stock/add`
- **Body**:

```json
{
  "sku": "KB-001",
  "quantity": 10
}
```

- Increases `current_stock` and inserts an `IN` row into `stock_movements`.

### 3. Deduct stock (with transaction)

- **URL**: `POST /stock/deduct`
- **Body**:

```json
{
  "sku": "KB-001",
  "quantity": 3
}
```

- Uses **PDO transaction**.
- Does `SELECT ... FOR UPDATE` on the product row.
- If `current_stock < quantity`, the code **rolls back** and returns **409 Conflict** (no negative stock).
- On success, decreases `current_stock` and inserts an `OUT` row into `stock_movements`.

### 4. Low stock report

- **URL**: `GET /report/low-stock?threshold=10`
- Returns products where `current_stock < threshold`, ordered by stock.


## Frontend (app.html)

- Open `http://127.0.0.1:8000/app.html` in your browser.
- The page lets you:
  - Create a product (name + sku + initial stock).
  - Add or deduct stock by SKU.
  - See a **low stock table** for a chosen threshold.
  - View raw JSON responses from the API in a log panel.

The frontend talks to the PHP API using `fetch` and shows the responses so it’s easy to test the assignment.

