import { Head, Link, router, useForm } from '@inertiajs/react';
import { FileSpreadsheet } from 'lucide-react';
import { useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface LoanRow {
    id: number;
    case_id: number;
    case_number: string | null;
    volume_no: number | null;
    employee_fio: string | null;
    issued_to: string;
    issued_department: string | null;
    issued_at: string | null;
    due_at: string | null;
    returned_at: string | null;
    is_open: boolean;
    days_overdue: number;
    request_number: string | null;
}

interface Props {
    loans: {
        data: LoanRow[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { state: string; q: string; date_from: string; date_to: string };
    stats: { open: number; overdue: number };
}

const inputCls =
    'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100';
const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnGhost =
    'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

function ReturnForm({ loan }: { loan: LoanRow }) {
    const [date, setDate] = useState(new Date().toISOString().slice(0, 10));
    const [busy, setBusy] = useState(false);

    return (
        <div className="flex items-center gap-1">
            <input type="date" className={`${inputCls} w-36`} value={date} onChange={(event) => setDate(event.target.value)} />
            <button
                type="button"
                disabled={busy}
                onClick={() => {
                    setBusy(true);
                    router.post(`/admin/loans/${loan.id}/return`, { returned_at: date }, {
                        preserveScroll: true,
                        onFinish: () => setBusy(false),
                    });
                }}
                className={btnGhost}
            >
                Вернуть
            </button>
        </div>
    );
}

export default function LoansIndex({ loans, filters, stats }: Props) {
    const [q, setQ] = useState(filters.q);

    const apply = (patch: Partial<typeof filters>) => {
        const next: Record<string, string> = { ...filters, ...patch };
        Object.keys(next).forEach((key) => {
            if (!next[key]) delete next[key];
        });
        router.get('/admin/loans', next, { preserveState: true, replace: true });
    };

    return (
        <AdminLayout>
            <Head title="Выдачи" />

            <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Выдачи и возвраты</h1>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                        Открытых: {stats.open} · просрочено: {stats.overdue} · всего в журнале: {loans.total}
                    </p>
                </div>

                <a
                    className={btnGhost}
                    href={`/admin/loans/export?state=${filters.state}&date_from=${filters.date_from}&date_to=${filters.date_to}`}
                >
                    <FileSpreadsheet size={15} />
                    Журнал в Excel
                </a>
            </div>

            <div className={`${cardCls} mb-3 flex flex-wrap items-center gap-2`}>
                <input
                    className={`${inputCls} w-52`}
                    placeholder="Кому выдано или номер дела"
                    value={q}
                    onChange={(event) => setQ(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') apply({ q });
                    }}
                />

                <select className={inputCls} value={filters.state} onChange={(event) => apply({ state: event.target.value })}>
                    <option value="open">Открытые</option>
                    <option value="overdue">Просроченные</option>
                    <option value="closed">Закрытые</option>
                    <option value="">Все</option>
                </select>

                <label className="flex items-center gap-1 text-sm text-slate-600 dark:text-slate-300">
                    с
                    <input type="date" className={inputCls} value={filters.date_from} onChange={(e) => apply({ date_from: e.target.value })} />
                </label>
                <label className="flex items-center gap-1 text-sm text-slate-600 dark:text-slate-300">
                    по
                    <input type="date" className={inputCls} value={filters.date_to} onChange={(e) => apply({ date_to: e.target.value })} />
                </label>

                <button type="button" className={btnGhost} onClick={() => apply({ q })}>
                    Найти
                </button>
            </div>

            <div className="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                <table className="w-full text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th className="px-3 py-2 font-semibold">Дело</th>
                            <th className="px-3 py-2 font-semibold">ФИО</th>
                            <th className="px-3 py-2 font-semibold">Кому выдано</th>
                            <th className="px-3 py-2 font-semibold">Выдано</th>
                            <th className="px-3 py-2 font-semibold">Срок</th>
                            <th className="px-3 py-2 font-semibold">Возвращено</th>
                            <th className="px-3 py-2 font-semibold">Состояние</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {loans.data.length === 0 && (
                            <tr>
                                <td colSpan={7} className="px-3 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Записей нет.
                                </td>
                            </tr>
                        )}

                        {loans.data.map((loan) => (
                            <tr key={loan.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td className="whitespace-nowrap px-3 py-2">
                                    <Link
                                        href={`/admin/cases/${loan.case_id}`}
                                        className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                    >
                                        {loan.case_number}
                                        {loan.volume_no ? `, т. ${loan.volume_no}` : ''}
                                    </Link>
                                </td>
                                <td className="px-3 py-2">{loan.employee_fio}</td>
                                <td className="px-3 py-2">
                                    {loan.issued_to}
                                    {loan.issued_department && (
                                        <div className="text-xs text-slate-400 dark:text-slate-500">
                                            {loan.issued_department}
                                        </div>
                                    )}
                                </td>
                                <td className="whitespace-nowrap px-3 py-2">{loan.issued_at}</td>
                                <td className="whitespace-nowrap px-3 py-2">{loan.due_at ?? '—'}</td>
                                <td className="whitespace-nowrap px-3 py-2">{loan.returned_at ?? '—'}</td>
                                <td className="whitespace-nowrap px-3 py-2">
                                    {loan.is_open ? (
                                        <div className="flex items-center gap-2">
                                            {loan.days_overdue > 0 && (
                                                <span className="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700 dark:bg-red-950/50 dark:text-red-300">
                                                    просрочен на {loan.days_overdue} дн.
                                                </span>
                                            )}
                                            <ReturnForm loan={loan} />
                                        </div>
                                    ) : (
                                        <span className="text-slate-500 dark:text-slate-400">закрыта</span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-sm text-slate-600 dark:text-slate-400">
                <button
                    type="button"
                    disabled={!loans.prev_page_url}
                    onClick={() => loans.prev_page_url && router.get(loans.prev_page_url, {}, { preserveState: true })}
                    className={`${btnGhost} disabled:opacity-40`}
                >
                    Назад
                </button>
                <span>
                    Стр. {loans.current_page} из {loans.last_page}
                </span>
                <button
                    type="button"
                    disabled={!loans.next_page_url}
                    onClick={() => loans.next_page_url && router.get(loans.next_page_url, {}, { preserveState: true })}
                    className={`${btnGhost} disabled:opacity-40`}
                >
                    Вперёд
                </button>
            </div>
        </AdminLayout>
    );
}
