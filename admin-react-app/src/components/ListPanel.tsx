import type { ReactNode } from 'react';

type Props = {
  title: string;
  search: string;
  onSearch: (value: string) => void;
  children: ReactNode;
  pagination?: {
    page: number;
    totalPages: number;
    totalItems: number;
    onPrev: () => void;
    onNext: () => void;
  };
};

export function ListPanel({ title, search, onSearch, children, pagination }: Props) {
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
      {pagination ? (
        <div className="pagination-wrap">
          <span>
            Page {pagination.page} of {pagination.totalPages} ({pagination.totalItems} items)
          </span>
          <div className="pagination-actions">
            <button type="button" onClick={pagination.onPrev} disabled={pagination.page <= 1}>Previous</button>
            <button type="button" onClick={pagination.onNext} disabled={pagination.page >= pagination.totalPages}>Next</button>
          </div>
        </div>
      ) : null}
    </section>
  );
}
