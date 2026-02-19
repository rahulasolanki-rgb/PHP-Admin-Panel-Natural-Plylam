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
  ```json
  {
    "success": true,
    "token": "a1b2c3d4...",
    "user": {
      "id": 4,
      "name": "Priya Singh (BuildRight)",
      "role": "Customer"
    }
  }
  ```

---

## Customer App Endpoints

_Requires Customer or Sub-user token._

### Products

#### `GET /api/products.php`
Fetches all active products for catalog browsing.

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
Fetches customer orders.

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

- **Request Body (JSON):**
  ```json
  {
    "name": "Priya Singh",
    "phone": "9988776655",
    "contactPerson": "Priya Singh",
    "email": "priya.s@buildright.com",
    "address": "Bangalore"
  }
  ```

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

### Orders

#### `GET /api/orders.php`
Lists orders from assigned customers.

#### `GET /api/orders.php?scope=mine`
Lists orders created under the sales representative.

#### `GET /api/orders.php?id=ORD-...`
Gets one visible order and order items.

### Invoices

#### `GET /api/invoices.php`
Lists invoices for assigned customers.

#### `GET /api/invoices.php?customer_id={customer_id}`
Lists invoices for a single assigned customer.

### Products

#### `GET /api/products.php`
Lists active products with stock quantity for sales users.

### Profile

#### `PATCH /api/customers.php?action=update_profile`
Updates logged-in sales profile (`name`, `phone`).
