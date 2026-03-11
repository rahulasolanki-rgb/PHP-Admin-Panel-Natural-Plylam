import type { ReactNode } from 'react';

const navItems = ['dashboard', 'products', 'customers', 'orders', 'invoices', 'user-management', 'settings'] as const;
export type Tab = (typeof navItems)[number];

type Props = {
  activeTab: Tab;
  onChangeTab: (tab: Tab) => void;
  onLogout: () => void;
  userName: string;
  children: ReactNode;
};

export function Layout({ activeTab, onChangeTab, onLogout, userName, children }: Props) {
  return (
    <div className="app-shell">
      <aside className="sidebar">
        <h2>Admin React</h2>
        <p className="user">{userName}</p>
        {navItems.map((item) => (
          <button key={item} type="button" className={activeTab === item ? 'active' : ''} onClick={() => onChangeTab(item)}>
            {item.toUpperCase()}
          </button>
        ))}
        <button type="button" className="logout" onClick={onLogout}>Logout</button>
      </aside>
      <main className="content">{children}</main>
    </div>
  );
}
