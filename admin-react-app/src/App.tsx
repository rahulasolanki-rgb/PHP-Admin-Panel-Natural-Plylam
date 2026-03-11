import { useEffect, useMemo, useState } from 'react';
import {
  approveCustomer,
  fetchCustomers,
  fetchDashboard,
  fetchInvoices,
  fetchMe,
  fetchOrders,
  fetchProducts,
  fetchSettings,
  fetchUsers,
  login,
  logout,
  markInvoicePaid,
  saveSettings,
  saveUser,
  updateOrderStatus,
} from './api';
import { Layout, type Tab } from './components/Layout';
import { ListPanel } from './components/ListPanel';
import { DashboardPage } from './pages/DashboardPage';
import type { Customer, DashboardMetrics, Invoice, Order, PaginationMeta, Product, SettingsData, User } from './types';

const initialCredentials = { email: '', password: '' };

export default function App() {
  const [token, setToken] = useState<string>(() => localStorage.getItem('admin_token') ?? '');
  const [user, setUser] = useState<User | null>(null);
  const [activeTab, setActiveTab] = useState<Tab>('dashboard');
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [dashboard, setDashboard] = useState<DashboardMetrics | null>(null);
  const [products, setProducts] = useState<Product[]>([]);
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [orders, setOrders] = useState<Order[]>([]);
  const [invoices, setInvoices] = useState<Invoice[]>([]);
  const [users, setUsers] = useState<User[]>([]);
  const [settings, setSettings] = useState<SettingsData | null>(null);

  const [search, setSearch] = useState({ products: '', customers: '', orders: '', invoices: '', users: '' });
  const [pagination, setPagination] = useState<{ products: PaginationMeta; orders: PaginationMeta; invoices: PaginationMeta }>({
    products: { page: 1, per_page: 20, total: 0, total_pages: 1 },
    orders: { page: 1, per_page: 20, total: 0, total_pages: 1 },
    invoices: { page: 1, per_page: 20, total: 0, total_pages: 1 },
  });
  const [credentials, setCredentials] = useState(initialCredentials);
  const [userForm, setUserForm] = useState({ id: '', name: '', phone: '', email: '', role: 'Sales Person', status: 'Active', password: '' });

  const loadTabData = async (tab: Tab, currentToken: string) => {
    if (tab === 'products') {
      const result = await fetchProducts(currentToken, search.products, pagination.products.page, pagination.products.per_page);
      setProducts(result.data);
      setPagination((prev) => ({ ...prev, products: result.pagination }));
    }
    if (tab === 'customers') setCustomers(await fetchCustomers(currentToken, search.customers));
    if (tab === 'orders') {
      const result = await fetchOrders(currentToken, search.orders, pagination.orders.page, pagination.orders.per_page);
      setOrders(result.data);
      setPagination((prev) => ({ ...prev, orders: result.pagination }));
    }
    if (tab === 'invoices') {
      const result = await fetchInvoices(currentToken, search.invoices, pagination.invoices.page, pagination.invoices.per_page);
      setInvoices(result.data);
      setPagination((prev) => ({ ...prev, invoices: result.pagination }));
    }
    if (tab === 'user-management') setUsers(await fetchUsers(currentToken, search.users));
    if (tab === 'settings') setSettings(await fetchSettings(currentToken));
  };

  useEffect(() => {
    if (!token) return;
    fetchMe(token).then((result) => setUser(result.user)).catch(() => {
      setToken('');
      localStorage.removeItem('admin_token');
    });
  }, [token]);

  useEffect(() => {
    if (!token || !user) return;
    fetchDashboard(token).then(setDashboard).catch(() => undefined);
  }, [token, user]);

  useEffect(() => {
    if (!token || !user) return;
    loadTabData(activeTab, token).catch((reason: unknown) => setError(reason instanceof Error ? reason.message : 'Failed to load data'));
  }, [activeTab, token, user, search, pagination.products.page, pagination.orders.page, pagination.invoices.page]);

  const title = useMemo(() => activeTab.replace('-', ' ').replace(/\b\w/g, (char) => char.toUpperCase()), [activeTab]);

  const changePage = (key: 'products' | 'orders' | 'invoices', direction: 'prev' | 'next') => {
    setPagination((prev) => {
      const current = prev[key];
      const nextPage = direction === 'next' ? current.page + 1 : current.page - 1;
      if (nextPage < 1 || nextPage > current.total_pages) {
        return prev;
      }
      return {
        ...prev,
        [key]: {
          ...current,
          page: nextPage,
        },
      };
    });
  };

  const updateSearch = (key: 'products' | 'customers' | 'orders' | 'invoices' | 'users', value: string) => {
    setSearch((prev) => ({ ...prev, [key]: value }));
    if (key === 'products' || key === 'orders' || key === 'invoices') {
      setPagination((prev) => ({
        ...prev,
        [key]: {
          ...prev[key],
          page: 1,
        },
      }));
    }
  };

  const handleLogin = async () => {
    try {
      setError('');
      const result = await login(credentials.email, credentials.password);
      setToken(result.token);
      setUser(result.user);
      localStorage.setItem('admin_token', result.token);
      setCredentials(initialCredentials);
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Failed to login');
    }
  };

  const handleLogout = async () => {
    if (token) await logout(token).catch(() => undefined);
    setToken('');
    setUser(null);
    localStorage.removeItem('admin_token');
  };

  const runAction = async (callback: () => Promise<unknown>, message: string) => {
    try {
      setError('');
      setSuccess('');
      await callback();
      setSuccess(message);
      await loadTabData(activeTab, token);
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'Action failed');
    }
  };

  if (!token || !user) {
    return (
      <div className="login-wrap"><div className="login-card">
        <h1>Admin Panel (React)</h1><p>PHP APIs backend</p>
        <input type="email" placeholder="Email" value={credentials.email} onChange={(event) => setCredentials((prev) => ({ ...prev, email: event.target.value }))} />
        <input type="password" placeholder="Password" value={credentials.password} onChange={(event) => setCredentials((prev) => ({ ...prev, password: event.target.value }))} />
        <button type="button" onClick={handleLogin}>Login</button>
        {error ? <p className="error">{error}</p> : null}
      </div></div>
    );
  }

  return (
    <Layout activeTab={activeTab} onChangeTab={setActiveTab} onLogout={handleLogout} userName={user.name}>
      <h1>{title}</h1>
      {error ? <p className="error">{error}</p> : null}
      {success ? <p className="ok">{success}</p> : null}
      {activeTab === 'dashboard' ? <DashboardPage metrics={dashboard} /> : null}

      {activeTab === 'products' ? <ListPanel title="Products" search={search.products} onSearch={(value) => updateSearch('products', value)} pagination={{ page: pagination.products.page, totalPages: pagination.products.total_pages, totalItems: pagination.products.total, onPrev: () => changePage('products', 'prev'), onNext: () => changePage('products', 'next') }}>
        <table><thead><tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th></tr></thead><tbody>{products.map((item) => <tr key={item.id}><td>{item.id}</td><td>{item.name}</td><td>{item.category}</td><td>₹{item.price}</td><td>{item.stock ?? item.stock_status}</td></tr>)}</tbody></table>
      </ListPanel> : null}

      {activeTab === 'customers' ? <ListPanel title="Customers" search={search.customers} onSearch={(value) => updateSearch('customers', value)}>
        <table><thead><tr><th>ID</th><th>Name</th><th>Status</th><th>Outstanding</th><th>Action</th></tr></thead><tbody>{customers.map((item) => <tr key={item.id}><td>{item.id}</td><td>{item.name}</td><td>{item.status}</td><td>₹{item.outstandingBalance}</td><td>{item.status !== 'Approved' ? <button onClick={() => runAction(() => approveCustomer(token, item.id), 'Customer approved')}>Approve</button> : '-'}</td></tr>)}</tbody></table>
      </ListPanel> : null}

      {activeTab === 'orders' ? <ListPanel title="Orders" search={search.orders} onSearch={(value) => updateSearch('orders', value)} pagination={{ page: pagination.orders.page, totalPages: pagination.orders.total_pages, totalItems: pagination.orders.total, onPrev: () => changePage('orders', 'prev'), onNext: () => changePage('orders', 'next') }}>
        <table><thead><tr><th>ID</th><th>Customer</th><th>Status</th><th>Amount</th><th>Action</th></tr></thead><tbody>{orders.map((item) => <tr key={item.id}><td>{item.id}</td><td>{item.customerName}</td><td>{item.status}</td><td>₹{item.amount}</td><td><button onClick={() => runAction(() => updateOrderStatus(token, item.id, 'Approved'), 'Order approved')}>Approve</button> <button onClick={() => runAction(() => updateOrderStatus(token, item.id, 'Invoiced'), 'Order invoiced')}>Mark Invoiced</button></td></tr>)}</tbody></table>
      </ListPanel> : null}

      {activeTab === 'invoices' ? <ListPanel title="Invoices" search={search.invoices} onSearch={(value) => updateSearch('invoices', value)} pagination={{ page: pagination.invoices.page, totalPages: pagination.invoices.total_pages, totalItems: pagination.invoices.total, onPrev: () => changePage('invoices', 'prev'), onNext: () => changePage('invoices', 'next') }}>
        <table><thead><tr><th>ID</th><th>Order</th><th>Status</th><th>Total</th><th>Action</th></tr></thead><tbody>{invoices.map((item) => <tr key={item.id}><td>{item.id}</td><td>{item.order_id}</td><td>{item.status}</td><td>₹{item.grand_total}</td><td>{item.status !== 'Paid' ? <button onClick={() => runAction(() => markInvoicePaid(token, item.id), 'Invoice marked paid')}>Mark Paid</button> : '-'}</td></tr>)}</tbody></table>
      </ListPanel> : null}

      {activeTab === 'user-management' ? <section>
        <ListPanel title="Users" search={search.users} onSearch={(value) => updateSearch('users', value)}>
          <table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Edit</th></tr></thead><tbody>{users.map((item) => <tr key={item.id}><td>{item.id}</td><td>{item.name}</td><td>{item.email}</td><td>{item.role}</td><td>{item.status}</td><td><button onClick={() => setUserForm({ id: String(item.id), name: item.name, email: item.email, phone: item.phone ?? '', role: item.role, status: item.status ?? 'Active', password: '' })}>Edit</button></td></tr>)}</tbody></table>
        </ListPanel>
        <div className="form-card">
          <h3>Save User</h3>
          <input placeholder="Name" value={userForm.name} onChange={(event) => setUserForm((prev) => ({ ...prev, name: event.target.value }))} />
          <input placeholder="Email" value={userForm.email} onChange={(event) => setUserForm((prev) => ({ ...prev, email: event.target.value }))} />
          <input placeholder="Phone" value={userForm.phone} onChange={(event) => setUserForm((prev) => ({ ...prev, phone: event.target.value }))} />
          <input placeholder="Password (optional for update)" value={userForm.password} onChange={(event) => setUserForm((prev) => ({ ...prev, password: event.target.value }))} />
          <input placeholder="Role" value={userForm.role} onChange={(event) => setUserForm((prev) => ({ ...prev, role: event.target.value }))} />
          <input placeholder="Status" value={userForm.status} onChange={(event) => setUserForm((prev) => ({ ...prev, status: event.target.value }))} />
          <button onClick={() => runAction(() => saveUser(token, { ...userForm, id: userForm.id ? Number(userForm.id) : undefined }), 'User saved')}>Save User</button>
        </div>
      </section> : null}

      {activeTab === 'settings' ? <section className="form-card">
        <h3>General Settings</h3>
        <input placeholder="Company Name" value={settings?.name ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, name: event.target.value } : prev)} />
        <input placeholder="GSTIN" value={settings?.gstin ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, gstin: event.target.value } : prev)} />
        <input placeholder="Phone" value={settings?.phone ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, phone: event.target.value } : prev)} />
        <input placeholder="Address" value={settings?.address ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, address: event.target.value } : prev)} />
        <button onClick={() => runAction(() => saveSettings(token, { type: 'general', company_name: settings?.name, gstin: settings?.gstin, phone: settings?.phone, address: settings?.address }), 'General settings saved')}>Save General</button>

        <h3>Tally Settings</h3>
        <input placeholder="Tally IP" value={settings?.tally_ip ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, tally_ip: event.target.value } : prev)} />
        <input placeholder="Tally Port" value={settings?.tally_port ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, tally_port: event.target.value } : prev)} />
        <input placeholder="Tally Company" value={settings?.tally_company ?? ''} onChange={(event) => setSettings((prev) => prev ? { ...prev, tally_company: event.target.value } : prev)} />
        <button onClick={() => runAction(() => saveSettings(token, { type: 'tally', tally_ip: settings?.tally_ip, tally_port: settings?.tally_port, tally_company: settings?.tally_company }), 'Tally settings saved')}>Save Tally</button>
      </section> : null}
    </Layout>
  );
}
