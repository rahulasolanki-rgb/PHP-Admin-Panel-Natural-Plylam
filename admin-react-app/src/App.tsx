import { useEffect, useState } from 'react';
import { fetchInvoiceDetails, fetchInvoices, fetchOrderDetails, fetchOrders } from './api';
import type { Invoice, InvoiceDetails, Order, OrderDetails, Pagination } from './types';

type ActiveTab = 'orders' | 'invoices';

const defaultPagination: Pagination = {
  page: 1,
  per_page: 20,
  total: 0,
  total_pages: 0,
};

export default function App() {
  const [token, setToken] = useState(localStorage.getItem('api_token') ?? '');
  const [activeTab, setActiveTab] = useState<ActiveTab>('orders');

  const [searchOrders, setSearchOrders] = useState('');
  const [searchInvoices, setSearchInvoices] = useState('');

  const [orders, setOrders] = useState<Order[]>([]);
  const [ordersPagination, setOrdersPagination] = useState<Pagination>(defaultPagination);
  const [ordersPage, setOrdersPage] = useState(1);

  const [invoices, setInvoices] = useState<Invoice[]>([]);
  const [invoicesPagination, setInvoicesPagination] = useState<Pagination>(defaultPagination);
  const [invoicesPage, setInvoicesPage] = useState(1);

  const [selectedOrderId, setSelectedOrderId] = useState<string | null>(null);
  const [selectedInvoiceId, setSelectedInvoiceId] = useState<string | null>(null);

  const [orderDetails, setOrderDetails] = useState<OrderDetails | null>(null);
  const [invoiceDetails, setInvoiceDetails] = useState<InvoiceDetails | null>(null);

  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    localStorage.setItem('api_token', token);
  }, [token]);

  useEffect(() => {
    if (!token) return;

    setLoading(true);
    setError('');
    fetchOrders(token, searchOrders, ordersPage)
      .then((result) => {
        setOrders(result.data);
        setOrdersPagination(result.pagination);
      })
      .catch((err: Error) => setError(err.message))
      .finally(() => setLoading(false));
  }, [token, searchOrders, ordersPage]);

  useEffect(() => {
    if (!token) return;

    setLoading(true);
    setError('');
    fetchInvoices(token, searchInvoices, invoicesPage)
      .then((result) => {
        setInvoices(result.data);
        setInvoicesPagination(result.pagination);
      })
      .catch((err: Error) => setError(err.message))
      .finally(() => setLoading(false));
  }, [token, searchInvoices, invoicesPage]);

  useEffect(() => {
    if (!token || !selectedOrderId) {
      setOrderDetails(null);
      return;
    }

    fetchOrderDetails(token, selectedOrderId)
      .then(setOrderDetails)
      .catch((err: Error) => setError(err.message));
  }, [token, selectedOrderId]);

  useEffect(() => {
    if (!token || !selectedInvoiceId) {
      setInvoiceDetails(null);
      return;
    }

    fetchInvoiceDetails(token, selectedInvoiceId)
      .then(setInvoiceDetails)
      .catch((err: Error) => setError(err.message));
  }, [token, selectedInvoiceId]);

  return (
    <main className="admin-page">
      <h1>React Admin Listings</h1>
      <p>Pagination is wired for order and invoice listing APIs. Click any row for detail APIs.</p>

      <label className="token-input">
        API Token
        <input value={token} onChange={(event) => setToken(event.target.value)} placeholder="Paste bearer token" />
      </label>

      <div className="tabs">
        <button className={activeTab === 'orders' ? 'active' : ''} onClick={() => setActiveTab('orders')}>Orders</button>
        <button className={activeTab === 'invoices' ? 'active' : ''} onClick={() => setActiveTab('invoices')}>Invoices</button>
      </div>

      {error ? <p className="error">{error}</p> : null}
      {loading ? <p>Loading...</p> : null}

      {activeTab === 'orders' ? (
        <section>
          <input
            value={searchOrders}
            onChange={(event) => {
              setOrdersPage(1);
              setSearchOrders(event.target.value);
            }}
            placeholder="Search orders"
          />
          <table>
            <thead>
              <tr><th>ID</th><th>Customer</th><th>Status</th><th>Amount</th></tr>
            </thead>
            <tbody>
              {orders.map((order) => (
                <tr key={order.id} onClick={() => setSelectedOrderId(order.id)}>
                  <td>{order.id}</td>
                  <td>{order.customerName}</td>
                  <td>{order.status}</td>
                  <td>₹{Number(order.amount).toLocaleString('en-IN')}</td>
                </tr>
              ))}
            </tbody>
          </table>
          <PaginationBar pagination={ordersPagination} onPage={setOrdersPage} />

          {orderDetails ? (
            <article className="details">
              <h3>Order Details: {orderDetails.id}</h3>
              <p>Payment status: {orderDetails.paymentStatus ?? 'N/A'}</p>
              <ul>
                {orderDetails.items.map((item, index) => (
                  <li key={`${item.product_id}-${index}`}>
                    {item.productName} × {item.quantity} @ ₹{item.unitPrice}
                  </li>
                ))}
              </ul>
            </article>
          ) : null}
        </section>
      ) : (
        <section>
          <input
            value={searchInvoices}
            onChange={(event) => {
              setInvoicesPage(1);
              setSearchInvoices(event.target.value);
            }}
            placeholder="Search invoices"
          />
          <table>
            <thead>
              <tr><th>ID</th><th>Order</th><th>Customer</th><th>Status</th><th>Total</th></tr>
            </thead>
            <tbody>
              {invoices.map((invoice) => (
                <tr key={invoice.id} onClick={() => setSelectedInvoiceId(invoice.id)}>
                  <td>{invoice.id}</td>
                  <td>{invoice.order_id}</td>
                  <td>{invoice.customer_name}</td>
                  <td>{invoice.status}</td>
                  <td>₹{Number(invoice.grand_total).toLocaleString('en-IN')}</td>
                </tr>
              ))}
            </tbody>
          </table>
          <PaginationBar pagination={invoicesPagination} onPage={setInvoicesPage} />

          {invoiceDetails ? (
            <article className="details">
              <h3>Invoice Details: {invoiceDetails.id}</h3>
              <p>Order: {invoiceDetails.order_id}</p>
              <p>Subtotal: ₹{Number(invoiceDetails.sub_total ?? 0).toLocaleString('en-IN')}</p>
              <p>CGST/SGST: ₹{invoiceDetails.cgst ?? 0} / ₹{invoiceDetails.sgst ?? 0}</p>
              <ul>
                {invoiceDetails.items.map((item, index) => (
                  <li key={`${item.product_id}-${index}`}>
                    {item.productName} × {item.quantity} @ ₹{item.unitPrice}
                  </li>
                ))}
              </ul>
            </article>
          ) : null}
        </section>
      )}
    </main>
  );
}

function PaginationBar({ pagination, onPage }: { pagination: Pagination; onPage: (page: number) => void }) {
  return (
    <div className="pager">
      <button disabled={pagination.page <= 1} onClick={() => onPage(pagination.page - 1)}>Prev</button>
      <span>
        Page {pagination.page} / {Math.max(1, pagination.total_pages)} • Total {pagination.total}
      </span>
      <button
        disabled={pagination.page >= pagination.total_pages || pagination.total_pages === 0}
        onClick={() => onPage(pagination.page + 1)}
      >
        Next
      </button>
    </div>
  );
}
