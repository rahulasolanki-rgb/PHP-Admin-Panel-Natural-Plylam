# Timber & Plywood - Mobile App API Documentation

This document provides details on RESTful API endpoints available for Android customer and sales representative apps.

## Authentication

The API uses bearer-token authentication.

1. **Obtain a token:** Send a `POST` request to `/api/login.php`.
2. **Use the token:** Include in all protected requests as:
   `Authorization: Bearer <token>`

### `POST /api/login.php`
Authenticate customer/sub-user/sales users.

- **Request Body:** form-data or JSON
  - `email` (required)
  - `password` (required)
  - `app_role` (optional, e.g. `Customer`, `Sub-user`, `Sales Person`)
- **Response:**
  - `token`: access token
  - `expires_in`: token validity in seconds
  - `user`: authenticated user profile

### `POST /api/logout.php`
Revoke current access token.

- **Auth:** Bearer token required.

### `POST /api/token/refresh.php`
Rotate current access token and return a new one.

- **Auth:** Bearer token required.
- **Response:**
  - `token`
  - `expires_in`

### `GET /api/me.php`
Return currently authenticated user profile.

- **Auth:** Bearer token required.

### `POST /api/forgot-password.php`
Generate password reset token.

- **Request Body:** JSON or form-data
  - `email` (required)
- **Response:**
  - Generic success message (always)
  - `reset_token` + `expires_in` for demo/non-email flow when email exists.

### `POST /api/reset-password.php`
Reset password using reset token.

- **Request Body:** JSON or form-data
  - `token` (required)
  - `new_password` (required, min 8 chars)

---

## Customer App Endpoints

_Requires Customer or Sub-user token._

### Products

#### `GET /api/products.php`
Fetch active products with pagination, search and filters.

- **Query Params (optional):**
  - `page` (default `1`)
  - `per_page` (default `20`, max `100`)
  - `search` (matches product id/name/category)
  - `category` (exact category name)
  - `stock_status` (`in_stock` / `out_of_stock`)
  - `sort` (`created_at_desc`, `price_asc`, `price_desc`, `name_asc`)
- **Response:**
  - `data`: product list
  - `pagination`: page metadata

### Cart

#### `GET /api/cart.php`
Gets the logged-in user cart.

#### `POST /api/cart.php`
Adds/updates a cart item.

- **Request Body (JSON):**
  ```json
  { "product_id": "PLY-001", "quantity": 10 }
  ```

#### `DELETE /api/cart.php?product_id=PLY-001`
Removes one product from cart.

#### `DELETE /api/cart.php`
Clears the whole cart.

### Checkout & Orders

#### `POST /api/checkout.php`
Creates an order from cart items and clears the cart.

#### `POST /api/orders.php`
Creates a direct order (without cart).

- **Request Body (JSON):**
  ```json
  {
    "items": [
      { "product_id": "PLY-001", "quantity": 10 },
      { "product_id": "TIM-001", "quantity": 5 }
    ]
  }
  ```

#### `GET /api/orders.php`
Fetches customer orders with pagination and filters.

- **Query Params (optional):**
  - `page` (default `1`)
  - `per_page` (default `20`, max `100`)
  - `status` (exact order status)
  - `search` (matches order id/customer name)
  - `from_date` (`YYYY-MM-DD`)
  - `to_date` (`YYYY-MM-DD`)

#### `GET /api/orders.php?id=ORD-...`
Fetches one order with order items.

### Invoices

#### `GET /api/invoices.php`
Fetches invoices for the logged-in customer.

### Profile

#### `GET /api/customers.php?action=me`
Fetches customer profile and linked customer users.

#### `PATCH /api/customers.php?action=update_profile`
Updates customer profile details.

#### `POST /api/customers.php?action=change_password`
Change password for current customer/sub-user.

- **Request Body:** JSON or form-data
  - `current_password`
  - `new_password` (min 8 chars)

#### `POST /api/customers.php?action=create_sub_user`
Creates sub-user under primary customer account.

---

## Sales Representative App Endpoints

_Requires Sales Person token._

### Customers & Notes

#### `GET /api/customers.php`
Lists customers assigned to logged-in sales representative.

#### `GET /api/customers.php?id={customer_id}`
Gets one assigned customer profile and notes.

#### `POST /api/customers.php?action=add_note`
Adds a note for a customer.

#### `POST /api/customers.php?action=change_password`
Change password for current sales representative account.

### Orders

#### `GET /api/orders.php`
Lists orders from assigned customers.

#### `GET /api/orders.php?scope=mine`
Lists orders created under the sales representative.

#### `GET /api/orders.php?id=ORD-...`
Gets one visible order and order items.

#### `GET /api/orders.php` filtering/pagination
Supports `page`, `per_page`, `status`, `search`, `from_date`, `to_date` and (for sales) `scope`.

### Invoices

#### `GET /api/invoices.php`
Lists invoices for assigned customers.

#### `GET /api/invoices.php?customer_id={customer_id}`
Lists invoices for a single assigned customer.

### Products

#### `GET /api/products.php`
Lists active products with stock quantity for sales users, including pagination/search/filter support.

### Profile

#### `PATCH /api/customers.php?action=update_profile`
Updates logged-in sales profile (`name`, `phone`).

---

## Service Health

### `GET /api/health.php`
Service compatibility and readiness endpoint.

- **Response fields:**
  - `status`: `ok` or `degraded`
  - `api_version`
  - `php_version`
  - `database`: `up` or `down`
  - `timestamp` (UTC ISO-8601)
