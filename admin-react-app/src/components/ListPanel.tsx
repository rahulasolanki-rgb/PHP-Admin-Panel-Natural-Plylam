import type { ReactNode } from 'react';

type Props = {
  title: string;
  search: string;
  onSearch: (value: string) => void;
  children: ReactNode;
};

export function ListPanel({ title, search, onSearch, children }: Props) {
  return (
    <section>
      <div className="panel-header">
        <h3>{title}</h3>
        <input
          value={search}
          onChange={(event) => onSearch(event.target.value)}
          placeholder={`Search ${title.toLowerCase()}...`}
        />
      </div>
      <div className="table-wrap">{children}</div>
    </section>
  );
}
