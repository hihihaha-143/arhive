import { Head, router } from '@inertiajs/react';
import { AdminLayout } from '../../Layouts/AdminLayout';

interface Item {
    id: number;
    number: string;
    applicant: string;
    department: string | null;
    case_description: string;
    needed_until: string | null;
    status: string;
    status_label: string;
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
    filters: { status: string };
}

export default function Requests({ items, statuses, filters }: Props) {
    const applyStatus = (status: string) => {
        router.get('/admin/requests', status ? { status } : {}, { preserveState: true, replace: true });
    };

    return (
        <AdminLayout>
            <Head title="Заявки" />

            <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Заявки</h1>
                    <p className="text-sm text-slate-500 dark:text-slate-400">Всего: {items.total}</p>
                </div>

                <label className="text-sm text-slate-600 dark:text-slate-300">
                    <span className="mr-2">Статус</span>
                    <select
                        value={filters.status}
                        onChange={(event) => applyStatus(event.target.value)}
                        className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:focus:ring-blue-900"
                    >
                        <option value="">Все</option>
                        {Object.entries(statuses).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                </label>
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
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {items.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    Заявок пока нет.
                                </td>
                            </tr>
                        )}

                        {items.data.map((item) => (
                            <tr key={item.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td className="whitespace-nowrap px-4 py-2.5 font-medium text-slate-900 dark:text-slate-100">
                                    {item.number}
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
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-sm text-slate-600 dark:text-slate-400">
                <button
                    type="button"
                    disabled={!items.prev_page_url}
                    onClick={() => items.prev_page_url && router.get(items.prev_page_url)}
                    className="rounded-lg border border-slate-300 px-3 py-1.5 font-medium transition hover:bg-white disabled:opacity-40 dark:border-slate-700 dark:hover:bg-slate-800"
                >
                    Назад
                </button>
                <span>
                    Стр. {items.current_page} из {items.last_page}
                </span>
                <button
                    type="button"
                    disabled={!items.next_page_url}
                    onClick={() => items.next_page_url && router.get(items.next_page_url)}
                    className="rounded-lg border border-slate-300 px-3 py-1.5 font-medium transition hover:bg-white disabled:opacity-40 dark:border-slate-700 dark:hover:bg-slate-800"
                >
                    Вперёд
                </button>
            </div>
        </AdminLayout>
    );
}
