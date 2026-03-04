# Timber & Plywood - Admin Panel User Guide

## 1. Introduction

Welcome to the Timber & Plywood Business Management System. This admin panel is your central hub for managing all aspects of your business, from customer relationships and orders to inventory and sales performance.

This guide will walk you through all the features of the admin panel with visual aids to help you operate your business efficiently.

---

## 2. Getting Started

### 2.1. Logging In

1.  Navigate to the admin panel URL provided to you.
2.  Enter your credentials. For initial setup, use:
    -   **Email:** `admin@timberinc.com`
    -   **Password:** `password123`
3.  **Data Source Toggle:** Before logging in, you can choose your data source. This is crucial for separating testing from live operations.
    -   **Mocks:** A "Demonstration Mode" that uses sample data. It's perfect for training or exploring features without affecting your live business data.
    -   **API:** The "Live Mode" that connects to your actual business database. All actions taken in this mode are real.
4.  Click the **Sign In** button.

![Screenshot of the login screen showing email, password, and the Mocks/API toggle.](https://i.imgur.com/uF0g9Qk.png)
*Fig 1: The Login Screen*

### 2.2. Navigating the Admin Panel

The admin panel is designed to be intuitive. After logging in, you will see the main dashboard.

-   **Sidebar (Desktop):** On the left, you'll find the main navigation menu. Click the menu icon (☰) in the top-left corner to open or close it.
-   **Top Bar:** Displays the title of the current section and a notifications bell (🔔) for recent activity.
-   **Bottom Navigation (Mobile):** On smaller screens, key sections are accessible via a navigation bar at the bottom.


*Fig 2: The Main Dashboard Interface*

---

## 3. Core Features

### 3.1. Dashboard

The Dashboard provides a high-level overview of your business at a glance.

-   **Statistic Cards:** Show key real-time metrics like Total Sales, New Orders, Low Stock items, and Pending Approvals.
-   **Top Selling Products & Outstanding Payments:** report widgets showing product movement and due collections.
-   **Recent Orders:** A list of the most recent orders placed.

### 3.2. Managing Customers (Partners)

This section is for managing your client accounts.

**Key Actions:**

-   **Viewing & Filtering:** See all your customers and use the quick filters to find specific groups like 'Dealers' or those with 'Overdue' payments.
-   **Approving a New Customer:** Find a customer with the "Pending Approval" status and click the **Approve** button. They will then be able to place orders.
-   **Adding or Editing a Customer:**
    1.  Click **Add New Partner** (or "Edit" on an existing customer).
    2.  Fill in the customer's details.
    3.  **GSTIN Verification:** When you enter a valid GSTIN, the system will automatically verify it and fetch the legal business name and address, saving time and ensuring accuracy.
    4.  Click **Save Changes**.


*Fig 3: Customer Form with GSTIN Verification*

### 3.3. Managing Products & Inventory

Here you can manage your entire product catalog.

**Key Actions:**

-   **Adding/Editing a Product:** Fill in details like name, category, pricing, GST rate, and reorder level.
-   **Adjusting Stock:** To make manual corrections to inventory (e.g., after a stocktake), click the **adjust stock** icon (sliders icon) on a product.


*Fig 4: Adjusting Product Stock*

### 3.4. Managing Orders

Process customer orders from creation to completion.

**The Order Lifecycle:**
`Created` -> `Approved` -> `Invoiced` -> `Dispatched` -> `Completed`

**Key Actions:**

-   **View Orders:** The orders page lists all orders. You can filter them by status or search for a specific order.
-   **Process an Order:**
    1.  Click on an order to view its details.
    2.  Inside the modal, you can perform actions based on your role, such as **Accept Order** or **Approve Order**.
    3.  You can also **Download** or **Share** a PDF of the order details directly from this screen.


*Fig 5: Viewing Order Details*

### 3.5. Managing Invoices

Generate formal invoices from approved orders.

**Key Actions:**

-   **Generate an Invoice:** From an "Approved" order's detail view, click **Generate Invoice**. The system will create a GST-compliant invoice.
-   **Download/Share Invoice:** Go to the **Invoices** section, click on an invoice to preview it, and use the **Download PDF** or **Share PDF** buttons.

### 3.6. User & Team Management

(For Super Admins and Managers)

-   **User Management:** Add or edit staff accounts and assign roles (Manager, Sales Person) with specific permissions.
-   **Sales Team:** Track the performance of your sales staff and view the orders assigned to them.


*Fig 6: User Management Table*

---

## 4. System Settings

The Settings section allows you to customize and configure the application.

### 4.1. General Settings

-   Update your company's information and logo.
-   Personalize the admin panel's look by choosing a color theme.

### 4.2. Tally ERP Integration

Connect the admin panel to your Tally software for data synchronization.

-   **Configuration:** Enter your Tally IP Address, Port, and Company Name.
-   **Test Connection:** Ensure your settings are correct.
-   **Manual Sync:** Select data (e.g., Customers, Products) and click **Sync Selected Data** for an immediate transfer.
-   **Sync History:** View a log of all past synchronization events.


*Fig 7: Tally ERP Configuration*

---

## 5. The Mobile App Ecosystem

The admin panel is the core of a larger system that includes two mobile apps.

### 5.1. Customer App

-   **Purpose:** A self-service portal for your customers to place orders, track status, and view invoices.

### 5.2. Sales Person App

-   **Purpose:** A mobile CRM for your sales team to manage customers, check stock, and track orders on the go.

---

## 6. Frequently Asked Questions (FAQ)

**Q: How do I reset my password?**
A: Navigate to **Settings -> Security**. Here you can update your password.

**Q: Why can't I see the "Approve" button for a new customer?**
A: Approving customers requires a 'Manager' or 'Super Admin' role. Please contact your system administrator if you believe you should have this permission.

**Q: What is the difference between "Mocks" and "API" on the login screen?**
A: "Mocks" is a safe demonstration mode with sample data. "API" is the live mode connected to your real business data. Always ensure you are in the correct mode for your task.
