import type { DashboardMetrics } from '../types';

type Props = {
  metrics: DashboardMetrics | null;
};

const cards: Array<{ key: keyof DashboardMetrics; label: string; currency?: boolean }> = [
  { key: 'monthly_sales', label: 'Monthly Sales', currency: true },
  { key: 'new_orders_week', label: 'New Orders (Week)' },
  { key: 'assigned_customers', label: 'Assigned Customers' },
  { key: 'pending_orders_count', label: 'Pending Orders' },
  { key: 'total_outstanding', label: 'Outstanding', currency: true },
  { key: 'due_invoices_count', label: 'Due Invoices' },
];

export function DashboardPage({ metrics }: Props) {
  if (!metrics) {
    return <p>Loading dashboard...</p>;
  }

  return (
    <section>
      <h2>Dashboard</h2>
      <div className="metric-grid">
        {cards.map((card) => (
          <article key={card.key} className="metric-card">
            <p>{card.label}</p>
            <strong>
              {card.currency
                ? `₹${Number(metrics[card.key]).toLocaleString('en-IN')}`
                : Number(metrics[card.key]).toLocaleString('en-IN')}
            </strong>
          </article>
        ))}
      </div>
    </section>
  );
}
