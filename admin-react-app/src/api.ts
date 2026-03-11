import type { Customer, DashboardMetrics, Invoice, Order, PaginatedResponse, PaginationMeta, Product, SettingsData, User } from './types';

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8000/api';

type ApiList<T> = { success: boolean; data: T[] };
type ApiPaginatedList<T> = { success: boolean; data: T[]; pagination?: PaginationMeta };

const DEFAULT_PAGINATION: PaginationMeta = {
  page: 1,
  per_page: 20,
  total: 0,
  total_pages: 1,
};

async function request<T>(path: string, options: RequestInit = {}, token?: string): Promise<T> {
  const headers = new Headers(options.headers ?? {});
  if (!headers.has('Content-Type') && options.method && options.method !== 'GET') {
    headers.set('Content-Type', 'application/json');
  }
  if (token) {
    headers.set('Authorization', `Bearer ${token}`);
  }

  const response = await fetch(`${API_BASE}${path}`, { ...options, headers });
  const json = await response.json();
  if (!response.ok) {
    throw new Error(json.message ?? `Request failed (${response.status})`);
  }

  return json as T;
}

export const login = (email: string, password: string) =>
  request<{ success: boolean; token: string; user: User }>('/login.php', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });

export const fetchMe = (token: string) => request<{ success: boolean; user: User }>('/me.php', {}, token);
export const fetchDashboard = (token: string) => request<DashboardMetrics>('/admin.php?resource=dashboard', {}, token);

export const fetchProducts = async (token: string, search = '', page = 1, perPage = 20): Promise<PaginatedResponse<Product>> => {
  const query = new URLSearchParams({ search, page: String(page), per_page: String(perPage) });
  const result = await request<ApiPaginatedList<Product>>(`/products.php?${query.toString()}`, {}, token);

  return {
    data: result.data,
    pagination: result.pagination ?? {
      ...DEFAULT_PAGINATION,
      page,
      per_page: perPage,
      total: result.data.length,
    },
  };
};

export const fetchCustomers = async (token: string, search = '', status = '') =>
  (await request<ApiList<Customer>>(`/admin.php?resource=customers&search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`, {}, token)).data;

export const approveCustomer = (token: string, customer_id: number) =>
  request<{ success: boolean; message: string }>(
    '/admin.php?action=approve_customer',
    { method: 'POST', body: JSON.stringify({ customer_id }) },
    token,
  );

export const fetchOrders = async (token: string, search = '', page = 1, perPage = 20): Promise<PaginatedResponse<Order>> => {
  const query = new URLSearchParams({ search, page: String(page), per_page: String(perPage) });
  const result = await request<ApiPaginatedList<Order>>(`/orders.php?${query.toString()}`, {}, token);

  return {
    data: result.data,
    pagination: result.pagination ?? {
      ...DEFAULT_PAGINATION,
      page,
      per_page: perPage,
      total: result.data.length,
    },
  };
};

export const updateOrderStatus = (token: string, order_id: string, status: string) =>
  request<{ success: boolean; message: string }>(
    '/admin.php?action=update_order_status',
    { method: 'POST', body: JSON.stringify({ order_id, status }) },
    token,
  );

export const fetchInvoices = async (token: string, search = '', page = 1, perPage = 20): Promise<PaginatedResponse<Invoice>> => {
  const query = new URLSearchParams({ search, page: String(page), per_page: String(perPage) });
  const result = await request<ApiPaginatedList<Invoice>>(`/invoices.php?${query.toString()}`, {}, token);

  return {
    data: result.data,
    pagination: result.pagination ?? {
      ...DEFAULT_PAGINATION,
      page,
      per_page: perPage,
      total: result.data.length,
    },
  };
};

export const markInvoicePaid = (token: string, invoice_id: string) =>
  request<{ success: boolean; message: string }>(
    '/admin.php?action=mark_invoice_paid',
    { method: 'POST', body: JSON.stringify({ invoice_id }) },
    token,
  );

export const fetchUsers = async (token: string, search = '') =>
  (await request<ApiList<User>>(`/admin.php?resource=users&search=${encodeURIComponent(search)}`, {}, token)).data;

export const saveUser = (token: string, payload: Partial<User> & { password?: string }) =>
  request<{ success: boolean; message: string }>('/admin.php?action=save_user', { method: 'POST', body: JSON.stringify(payload) }, token);

export const fetchSettings = async (token: string) =>
  (await request<{ success: boolean; data: SettingsData }>('/admin.php?resource=settings', {}, token)).data;

export const saveSettings = (token: string, payload: Record<string, unknown>) =>
  request<{ success: boolean; message: string }>('/admin.php?action=save_settings', { method: 'POST', body: JSON.stringify(payload) }, token);

export const logout = (token: string) => request<{ success: boolean; message: string }>('/logout.php', { method: 'POST' }, token);
