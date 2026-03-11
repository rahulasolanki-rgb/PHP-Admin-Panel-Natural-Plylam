# Timber & Plywood Business Management System (PHP Version)

This repository contains a monolithic PHP application for the Timber & Plywood business management system. It provides a comprehensive admin panel for managing customers, products, orders, and more, all running on a classic PHP/MySQL stack.

## Project Structure

-   `/actions`: Contains PHP scripts that process form submissions (e.g., login, save user).
-   `/api`: Contains PHP scripts for handling AJAX requests (e.g., GSTIN verification).
-   `/config`: Contains the database connection configuration.
-   `/includes`: Contains reusable PHP components like the header, footer, and sidebar.
-   `/pages`: Contains the main content for each page of the admin panel (e.g., Dashboard, Orders).
-   `index.php`: The main entry point and router for the application.
-   `login.php`: The user login page.
-   `init.sql` / `init-demo.sql`: SQL scripts for setting up the database schema.

## Getting Started

### Prerequisites

-   A local web server environment (e.g., WAMP, MAMP, LAMP, or XAMPP).
-   PHP 7.4 or newer (with PDO MySQL extension enabled).
-   MySQL 5.7 or newer.

### Setup Instructions

1.  **Set up the project files:**
    -   Place all the files from this repository into a directory on your web server (e.g., `htdocs/timber-app` in XAMPP).

2.  **Database Initialization:**
    -   Ensure your MySQL server is running.
    -   Create a new database in your MySQL server (e.g., via phpMyAdmin). Let's call it `timber_db`.
        ```sql
        CREATE DATABASE timber_db;
        ```
    -   **For Production:** Use `init.sql` to create the schema and a single admin user.
        ```bash
        mysql -u your_mysql_user -p timber_db < init.sql
        ```
    -   **For Development/Demo:** Use `init-demo.sql` to populate the database with sample data.
         ```bash
        mysql -u your_mysql_user -p timber_db < init-demo.sql
        ```

3.  **Configure Database Connection:**
    -   Open the `config/database.php` file.
    -   Update the `$db_host`, `$db_name`, `$db_user`, and `$db_pass` variables with your MySQL database credentials.

4.  **Run the Application:**
    -   Start your web server (e.g., Apache in XAMPP).
    -   Navigate to the project's URL in your web browser (e.g., `http://localhost/timber-app`).
    -   You should be redirected to the `login.php` page.

5.  **Login:**
    -   Use the default credentials:
        -   **Email:** `admin@timberinc.com`
        -   **Password:** `password123`

## Media Uploads

- Order and customer image uploads are stored on disk under:
  - `uploads/order-images/`
  - `uploads/customer-images/`
  - `uploads/product-images/`
- Ensure these directories are writable by your web server user in production.
- APIs support image uploads using `multipart/form-data` (see `API_DOCUMENTATION.md`).

## React Admin Frontend (New)

A separate ReactJS admin frontend is available in `admin-react-app/`.

- Uses existing PHP APIs (`/api/*.php`) as backend.
- Includes login, dashboard, products, customers, orders, and invoices views.
- Run with:
  ```bash
  cd admin-react-app
  npm install
  npm run dev
  ```
