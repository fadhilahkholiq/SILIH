import { ReactNode } from 'react';

export interface TableColumn<T> {
    key: string;
    header: string;
    align?: 'left' | 'right' | 'center';
    render: (row: T) => ReactNode;
}

interface TableProps<T> {
    columns: TableColumn<T>[];
    rows: T[];
    keyExtractor: (row: T) => string | number;
    emptyState?: ReactNode;
}

export function Table<T>({ columns, rows, keyExtractor, emptyState }: TableProps<T>) {
    if (rows.length === 0 && emptyState) {
        return <>{emptyState}</>;
    }

    return (
        <div className="w-full overflow-x-auto rounded-xl border border-canvas-soft bg-canvas">
            <table className="w-full border-collapse text-left">
                <thead className="bg-canvas-soft">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                className={`px-4 py-3 text-caption font-semibold uppercase tracking-wider text-body ${
                                    column.align === 'right'
                                        ? 'text-right'
                                        : column.align === 'center'
                                          ? 'text-center'
                                          : 'text-left'
                                }`}
                            >
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={keyExtractor(row)} className="border-t border-canvas-soft">
                            {columns.map((column) => (
                                <td
                                    key={column.key}
                                    className={`px-4 py-3 text-body-sm text-ink ${
                                        column.align === 'right'
                                            ? 'text-right'
                                            : column.align === 'center'
                                              ? 'text-center'
                                              : 'text-left'
                                    }`}
                                >
                                    {column.render(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
