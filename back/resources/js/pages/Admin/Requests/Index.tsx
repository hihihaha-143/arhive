import { Head, Link, router } from '@inertiajs/react';
import { Paperclip } from 'lucide-react';
import { useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface Item {
    id: number;
    number: string;
    applicant: string;
    department: string | null;
    case_description: string;
    case_number: string | null;
    needed_until: string | null;
    status: string;
    status_label: string;
    has_scan: boolean;
    created_at: string | null;
}

interface Paginator {
    data: Item[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    items: Paginator;
    statuses: Record<string, string>;
    filters: { q: string; status: string; date_from: string; date_to: string };
}

const inputCls =
    'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900';
const btnGhost =
    'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-white dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

export default function RequestsIndex({ items, statuses, filters }: Props) {
    const [q, setQ] = useState(filters.q);

    const apply = (patch: Partial<typeof filters>) => {
        const next: Record<string, string> = { ...filters, ...patch };
        Object.keys(next).forEach((key) => {
            if (!next[key]) delete next[key];
        });
        router.get('/admin/requests', next, { preserveState: true, replace: true });
    };

    const hasFilters = Object.values(filters).some((value) => value !== '');

    return (
        <AdminLayout>
            <Head title="Заявки" />

            <div className="mb-4">
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Заявки</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">Всего: {items.total}</p>
            </div>

            <div className="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                <input
                    className={`${inputCls} w-56`}
                    placeholder="Номер заявки, ФИО, дело"
                    value={q}
                    onChange={(event) => setQ(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') apply({ q });
                    }}
                />

                <select className={inputCls} value={filters.status} onChange={(e) => apply({ status: e.target.value })}>
                    <option value="">Все статусы</option>
                    {Object.entries(statuses).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>

                <label className="flex items-center gap-1 text-sm text-slate-600 dark:text-slate-300">
                    с
                    <input
                        type="date"
                        className={inputCls}
                        value={filters.date_from}
                        onChange={(event) => apply({ date_from: event.target.value })}
                    />
                </label>

                <label className="flex items-center gap-1 text-sm text-slate-600 dark:text-slate-300">
                    по
                    <input
                        type="date"
                        className={inputCls}
                        value={filters.date_to}
                        onChange={(event) => apply({ date_to: event.target.value })}
                    />
                </label>

                <button type="button" className={btnGhost} onClick={() => apply({ q })}>
                    Найти
                </button>

                {hasFilters && (
                    <button
                        type="button"
                        onClick={() => {
                            setQ('');
                            router.get('/admin/requests', {}, { preserveState: true, replace: true });
                        }}
                        className="text-sm text-slate-500 underline-offset-2 hover:underline dark:text-slate-400"
                    >
                        сбросить
                    </button>
                )}
            </div>

            <div className="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                <table className="w-full text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th className="px-4 py-2.5 font-semibold">Номер</th>
                            <th className="px-4 py-2.5 font-semibold">Заявитель</th>
                            <th className="px-4 py-2.5 font-semibold">Дело</th>
                            <th className="px-4 py-2.5 font-semibold">Нужно до</th>
                            <th className="px-4 py-2.5 font-semibold">Статус</th>
                            <th className="px-4 py-2.5 font-semibold">Подана</th>
                            <th className="px-4 py-2.5 font-semibold" />
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {items.data.length === 0 && (
                            <tr>
                                <td colSpan={7} className="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Заявок нет.
                                </td>
                            </tr>
                        )}

                        {items.data.map((item) => (
                            <tr key={item.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td className="whitespace-nowrap px-4 py-2.5">
                                    <Link
                                        href={`/admin/requests/${item.id}`}
                                        className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                    >
                                        {item.number}
                                    </Link>
                                </td>
                                <td className="px-4 py-2.5">
                                    <div className="text-slate-900 dark:text-slate-100">{item.applicant}</div>
                                    {item.department && (
                                        <div className="text-xs text-slate-400 dark:text-slate-500">
                                            {item.department}
                                        </div>
                                    )}
                                </td>
                                <td className="px-4 py-2.5 text-slate-700 dark:text-slate-300">
                                    {item.case_description}
                                    {item.case_number && (
                                        <div className="text-xs text-slate-400 dark:text-slate-500">
                                            привязано: {item.case_number}
                                        </div>
                                    )}
                                </td>
                                <td className="whitespace-nowrap px-4 py-2.5 text-slate-700 dark:text-slate-300">
                                    {item.needed_until ?? '—'}
                                </td>
                                <td className="whitespace-nowrap px-4 py-2.5">
                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {item.status_label}
                                    </span>
                                </td>
                                <td className="whitespace-nowrap px-4 py-2.5 text-slate-500 dark:text-slate-400">
                                    {item.created_at ?? '—'}
                                </td>
                                <td className="px-4 py-2.5 text-slate-400 dark:text-slate-500">
                                    {item.has_scan && <Paperclip size={14} aria-label="Есть скан" />}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-sm text-slate-600 dark:text-slate-400">
                <button
                    type="button"
                    disabled={!items.prev_page_url}
                    onClick={() => items.prev_page_url && router.get(items.prev_page_url, {}, { preserveState: true })}
                    className={`${btnGhost} disabled:opacity-40`}
                >
                    Назад
                </button>
                <span>
                    Стр. {items.current_page} из {items.last_page}
                </span>
                <button
                    type="button"
                    disabled={!items.next_page_url}
                    onClick={() => items.next_page_url && router.get(items.next_page_url, {}, { preserveState: true })}
                    className={`${btnGhost} disabled:opacity-40`}
                >
                    Вперёд
                </button>
            </div>
        </AdminLayout>
    );
}
