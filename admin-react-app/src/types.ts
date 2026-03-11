export type User = {
  id: number;
  name: string;
  email: string;
  role: string;
  phone?: string;
  status?: string;
  customer_id?: number | null;
};

export type DashboardMetrics = {
  monthly_sales: number;
  new_orders_week: number;
  assigned_customers: number;
  pending_orders_count: number;
  total_outstanding: number;
  due_invoices_count: number;
};

export type Product = {
  id: string;
  name: string;
  category: string;
  price: number;
  priceUnit: string;
  stock?: number;
  stock_status?: string;
};

export type Customer = {
  id: number;
  name: string;
  contactPerson: string;
  phone: string;
  email: string;
  outstandingBalance: number;
  status: string;
  pricing_type?: number;
  sales_person_name?: string | null;
};

export type Order = {
  id: string;
  customerName: string;
  amount: number;
  status: string;
  order_date: string;
};

export type Invoice = {
  id: string;
  order_id: string;
  customer_name: string;
  issue_date: string;
  due_date: string;
  grand_total: number;
  status: string;
};

export type SettingsData = {
  name: string;
  gstin: string;
  phone: string;
  address: string;
  tally_ip: string;
  tally_port: string;
  tally_company: string;
  pricing_labels: Record<string, string>;
};

export type PaginationMeta = {
  page: number;
  per_page: number;
  total: number;
  total_pages: number;
};

export type PaginatedResponse<T> = {
  data: T[];
  pagination: PaginationMeta;
};
