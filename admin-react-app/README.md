# Admin React App

This folder contains a standalone ReactJS admin frontend that uses the existing PHP APIs as backend.

## Run

```bash
cd admin-react-app
npm install
npm run dev
```

Set API base URL if needed:

```bash
VITE_API_BASE_URL=http://localhost:8000/api
```

## Current coverage

- Login via `POST /api/login.php`
- User profile via `GET /api/me.php`
- Dashboard via `GET /api/admin.php?resource=dashboard`
- Products via `GET /api/products.php`
- Customers listing + approve via `GET /api/admin.php?resource=customers` and `POST /api/admin.php?action=approve_customer`
- Orders listing + status update via `GET /api/orders.php` and `POST /api/admin.php?action=update_order_status`
- Invoices listing + mark paid via `GET /api/invoices.php` and `POST /api/admin.php?action=mark_invoice_paid`
- User management list/save via `GET /api/admin.php?resource=users` and `POST /api/admin.php?action=save_user`
- Settings read/save via `GET /api/admin.php?resource=settings` and `POST /api/admin.php?action=save_settings`
- Logout via `POST /api/logout.php`
