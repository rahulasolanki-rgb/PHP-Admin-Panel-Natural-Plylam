# Timber & Plywood - Mobile App API Documentation

This document provides details on the RESTful API endpoints available to support the Customer and Sales Person mobile applications.

## Authentication

The API uses a token-based authentication system.

1.  **Obtain a Token:** Make a `POST` request to `/api/login.php` with the user's `email` and `password`. On success, the API will return a JSON object containing an authentication `token`.

    ```json
    {
      "success": true,
      "token": "a1b2c3d4e5f6...",
      "user": {
        "id": 4,
        "name": "Priya Singh (BuildRight)",
        "role": "Customer"
      }
    }
    ```

2.  **Using the Token:** For all subsequent requests to protected endpoints, you must include the token in the `Authorization` header with the `Bearer` scheme.

    `Authorization: Bearer a1b2c3d4e5f6...`

---

## Endpoints

### Authentication

#### `POST /api/login.php`
Authenticates a user and returns a token.

-   **Request Body (form-data):**
    -   `email`: User's email address.
    -   `password`: User's password.
-   **Response:** See authentication example above.

#### `POST /api/register.php`
Registers a new customer. The account will be created with `Pending Approval` status.

-   **Request Body (form-data):**
    -   `name`: Business Name
    -   `contactPerson`: Contact Person's Name
    -   `phone`: Phone Number
    -   `email`: Email Address
    -   `password`: Desired password

---

### Customer App Endpoints

_Requires Customer or Sub-user authentication token._

#### `GET /api/products.php`
Fetches a list of all active products for the catalog.

-   **Response:**
    ```json
    [
      {
        "id": "PLY-001",
        "name": "18mm Gurjan Plywood (8x4)",
        "category": "Plywood",
        "price": "2200.00",
        "stock_status": "In Stock"
      },
      ...
    ]
    ```

#### `GET /api/orders.php`
Fetches a list of orders for the logged-in customer.

-   **Response:** A JSON array of order objects.

#### `POST /api/orders.php`
Creates a new order from the customer's shopping cart.

-   **Request Body (JSON):**
    ```json
    {
      "items": [
        { "product_id": "PLY-001", "quantity": 10 },
        { "product_id": "TIM-001", "quantity": 5 }
      ]
    }
    ```
-   **Response:** A success or failure message.

#### `GET /api/invoices.php`
Fetches a list of invoices for the logged-in customer.

-   **Response:** A JSON array of invoice objects.

#### `GET /api/customers.php?action=me`
Fetches the profile information for the logged-in customer and their sub-users.

-   **Response:** A JSON object with customer details.

#### `POST /api/customers.php?action=create_sub_user`
Allows a primary customer to create a sub-user account.

-   **Request Body (form-data):** `name`, `email`, `phone`, `password`.
-   **Response:** A success or failure message.

---

### Sales Person App Endpoints

_Requires Sales Person authentication token._

#### `GET /api/dashboard.php`
Fetches KPIs for the logged-in salesperson's dashboard.

-   **Response:**
    ```json
    {
      "monthly_sales": 50000.00,
      "new_orders_week": 5,
      "assigned_customers": 12
    }
    ```

#### `GET /api/customers.php`
Fetches a list of customers assigned to the logged-in salesperson.

-   **Response:** A JSON array of customer objects.

#### `GET /api/customers.php?id={customer_id}`
Fetches details for a specific customer, including their notes.

-   **Response:** A JSON object with customer details and an array of notes.

#### `POST /api/customers.php?action=add_note`
Adds a new note to a customer's profile.

-   **Request Body (form-data):**
    -   `customer_id`: The ID of the customer.
    -   `note`: The text content of the note.
-   **Response:** A success or failure message.

#### `GET /api/orders.php`
Fetches a list of all orders placed by customers assigned to the salesperson.

-   **Response:** A JSON array of order objects.

#### `GET /api/products.php`
(Same as customer endpoint) Fetches all products, but includes detailed stock levels.

-   **Response:**
    ```json
    [
      {
        "id": "PLY-001",
        "name": "18mm Gurjan Plywood (8x4)",
        ...
        "stock": 150
      },
      ...
    ]
    ```
