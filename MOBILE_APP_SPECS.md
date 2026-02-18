
# Mobile Application Specifications

This document outlines the features and requirements for the two hybrid mobile applications that are part of the Timber & Plywood business ecosystem.

## 1. Customer Mobile App

### Objective
To provide customers with a self-service portal to manage their orders, browse products, and view their account history, improving customer satisfaction and reducing the administrative load on staff.

### Target Users
-   Users with the `Customer` role.
-   Users with the `Sub-user` role.

### Key Features

1.  **Authentication & Onboarding:**
    -   **Multi-Factor Login:** The app will support multiple login methods:
        -   **GSTIN Login:** Registered business customers can log in using their GSTIN and a password or OTP.
        -   **OTP Login:** Non-GST or individual customers can log in using their registered mobile number and a one-time password (OTP).
        -   **Email/Password:** Standard login for users created via the admin panel.
    -   **Registration & Approval:** New customers can register through the app. After registration, they will see an "Approval Pending" screen, and their account will be activated by an admin.
    -   **JWT Token Handling:** Upon successful login, a JWT is securely stored on the device to manage the session.

2.  **Dashboard:**
    -   A summary screen showing:
        -   Total outstanding balance.
        -   The status of the 3 most recent orders.
        -   Quick link to the product catalog.

3.  **Product Catalog:**
    -   View a list of all `Active` products.
    -   Search and filter products by category (Plywood, Timber, etc.).
    -   View product details, including name, SKU, price, and available variants (e.g., sizes).
    -   Stock levels will be indicated simply as 'In Stock' or 'Out of Stock'.

4.  **Order Placement (Multi-Product Cart):**
    -   A simple shopping cart experience.
    -   Users can add multiple products and their variants to a cart.
    -   Users can specify quantities for each item in the cart.
    -   Submit the entire cart as a single order, which gets a `Created` status.

5.  **Order History & Tracking:**
    -   View a list of all past and present orders for their company.
    -   Tap an order to see its detailed status, items, and total amount.
    -   A visual timeline shows the order's progress (Created -> Accepted -> Approved -> Dispatched -> Completed).

6.  **Payment & Invoice Status:**
    -   View a list of all invoices with their status ('Paid', 'Due', 'Overdue').
    -   Download a PDF version of each invoice directly to their device.

7.  **Account & Sub-user Management:**
    -   View primary company details.
    -   **Create Sub-users:** A primary `Customer` user can create new `Sub-user` accounts for their colleagues, who can then log in and place orders on behalf of the company.

### API Requirements
-   `POST /api/auth/login`: For user authentication.
-   `POST /api/auth/register`: For new customer registration.
-   `GET /api/orders`: Scoped to the logged-in customer's `customerId`.
-   `GET /api/invoices`: Scoped to the logged-in customer's `customerId`.
-   `GET /api/products`: To display the product catalog.
-   `POST /api/orders`: To allow customers to create new orders from their cart.
-   `GET /api/customers/me`: To fetch profile information for the logged-in user.
-   `POST /api/customers/me/sub-users`: To allow a customer to create a sub-user.

---

## 2. Sales Person Mobile App

### Objective
To equip the sales team with a mobile tool to manage their customer relationships, track orders, and monitor their performance from anywhere, increasing efficiency and sales effectiveness.

### Target Users
-   Users with the `Sales Person` role.

### Key Features

1.  **Secure Login:**
    -   Salespersons log in with their assigned staff credentials.

2.  **Dashboard:**
    -   A personalized dashboard showing key performance indicators (KPIs):
        -   Total sales for the current month.
        -   Number of new orders from their customers this week.
        -   Number of assigned customers.
        -   Quick access to recent customer activity.

3.  **Customer Management:**
    -   View a list of all customers assigned to them.
    -   Access a customer's profile, including contact details and order history.
    -   **Add and view notes** for a customer (e.g., "Followed up on quote on July 25th"). This serves as a mini-CRM.

4.  **Order Tracking:**
    -   View all orders placed by their assigned customers.
    -   Check the status of any order.
    -   Receive push notifications for important order updates (e.g., when a new order is placed by their customer).

5.  **Product & Stock Lookup:**
    -   Access the full product catalog.
    -   View real-time stock levels for all products and variants to inform customers accurately.

6.  **Performance View:**
    -   A simple view showing their sales trends over the last few months.

### API Requirements
-   `POST /api/auth/login`: For user authentication.
-   `GET /api/dashboard/sales-person`: New endpoint for salesperson-specific KPIs.
-   `GET /api/customers`: Filtered to show only customers assigned to the logged-in salesperson.
-   `GET /api/orders`: Filtered to show orders from assigned customers.
-   `GET /api/products`: To access the full catalog with stock details.
-   `GET /api/customers/:id/notes`: To retrieve all notes for a customer.
-   `POST /api/customers/:id/notes`: To add a new note to a customer's profile.
