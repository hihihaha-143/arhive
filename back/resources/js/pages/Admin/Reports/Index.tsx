import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { FileSpreadsheet, FileText } from 'lucide-react';
import { useEffect, useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface ExportRow {
    id: number;
    type: string;
    format: string;
    status: string;
    status_label: string;
    created_at: string | null;
    error: string | null;
}

interface Props {
    boxes: { id: number; code: string; place: string }[];
    years: number[];
    stats: { cases: number; boxes: number; requests: number };
    exports: ExportRow[];
}

const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const inputCls =
    'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100';
const linkBtn =
    'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

function Formats({ base }: { base: string }) {
    return (
        <div className="flex flex-wrap gap-2">
            <a className={linkBtn} href={`${base}${base.includes('?') ? '&' : '?'}format=xlsx`}>
                <FileSpreadsheet size={14} />
                Excel
            </a>
            <a className={linkBtn} href={`${base}${base.includes('?') ? '&' : '?'}format=docx`}>
                <FileText size={14} />
                Word
            </a>
            <a className={linkBtn} href={`${base}${base.includes('?') ? '&' : '?'}format=pdf`}>
                <FileText size={14} />
                PDF
            </a>
        </div>
    );
}

export default function ReportsIndex({ boxes, years, stats, exports }: Props) {
    const [queueFormat, setQueueFormat] = useState('xlsx');

    const pending = exports.some((item) => item.status === 'pending' || item.status === 'processing');

    // Пока есть незавершённые выгрузки — обновляем список (I7).
    useEffect(() => {
        if (!pending) return;

        const timer = setInterval(() => {
            router.reload({ only: ['exports'] });
        }, 4000);

        return () => clearInterval(timer);
    }, [pending]);

    const enqueue = () => {
        router.post('/admin/exports', { type: 'inventory', format: queueFormat }, { preserveScroll: true });
    };
    const [boxId, setBoxId] = useState(boxes[0]?.id ?? 0);
    const [months, setMonths] = useState(12);
    const [year, setYear] = useState(years[0] ?? new Date().getFullYear());
    const [from, setFrom] = useState(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10));
    const [to, setTo] = useState(new Date().toISOString().slice(0, 10));

    return (
        <AdminLayout>
            <Head title="Отчёты" />

            <div className="mb-4">
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Отчёты и описи</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">
                    Дел: {stats.cases} · коробок: {stats.boxes} · заявок: {stats.requests}. Все выгрузки — с шапкой
                    организации, датой и подписью ответственного.
                </p>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <div className={cardCls}>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Полная опись по архиву</h2>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Стеллаж → полка → коробка → дела. Все дела, у которых указано место.
                    </p>
                    <div className="mt-3">
                        <Formats base="/admin/reports/inventory" />
                    </div>
                </div>

                <div className={cardCls}>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Опись коробки</h2>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Печатная форма со списком томов внутри коробки.
                    </p>
                    <div className="mt-3 flex flex-wrap items-end gap-2">
                        <select className={inputCls} value={boxId} onChange={(event) => setBoxId(Number(event.target.value))}>
                            {boxes.map((box) => (
                                <option key={box.id} value={box.id}>
                                    {box.code} · {box.place}
                                </option>
                            ))}
                        </select>
                        <Formats base={`/admin/reports/box?box_id=${boxId}`} />
                    </div>
                </div>

                <div className={cardCls}>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">К уничтожению по годам</h2>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Дела, у которых срок истёк в выбранном году.
                    </p>
                    <div className="mt-3 flex flex-wrap items-end gap-2">
                        <select className={inputCls} value={year} onChange={(event) => setYear(Number(event.target.value))}>
                            {[...new Set([...years, new Date().getFullYear()])].sort((a, b) => b - a).map((option) => (
                                <option key={option} value={option}>
                                    {option} год
                                </option>
                            ))}
                        </select>
                        <Formats base={`/admin/reports/destruction?year=${year}`} />
                    </div>
                </div>

                <div className={cardCls}>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Истекает в ближайшие N месяцев
                    </h2>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Что попадёт в уничтожение в ближайшее время.
                    </p>
                    <div className="mt-3 flex flex-wrap items-end gap-2">
                        <input
                            type="number"
                            min={1}
                            max={60}
                            className={`${inputCls} w-20`}
                            value={months}
                            onChange={(event) => setMonths(Number(event.target.value))}
                        />
                        <span className="text-sm text-slate-500 dark:text-slate-400">мес.</span>
                        <Formats base={`/admin/reports/expiring?months=${months}`} />
                    </div>
                </div>

                <div className={`${cardCls} lg:col-span-2`}>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Заявки за период</h2>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Все заявки, поданные с … по …, с текущими статусами.
                    </p>
                    <div className="mt-3 flex flex-wrap items-end gap-2">
                        <input type="date" className={inputCls} value={from} onChange={(event) => setFrom(event.target.value)} />
                        <span className="text-sm text-slate-500 dark:text-slate-400">—</span>
                        <input type="date" className={inputCls} value={to} onChange={(event) => setTo(event.target.value)} />
                        <Formats base={`/admin/reports/requests?date_from=${from}&date_to=${to}`} />
                    </div>
                </div>
                <div className={`${cardCls} lg:col-span-2`}>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Большие выгрузки (в очереди)
                    </h2>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Полная опись на 4 000+ дел готовится в фоне: страница не блокируется, результат
                        появится в списке ниже и его можно скачать.
                    </p>

                    <div className="mt-3 flex flex-wrap items-end gap-2">
                        <select className={inputCls} value={queueFormat} onChange={(event) => setQueueFormat(event.target.value)}>
                            <option value="xlsx">Excel</option>
                            <option value="docx">Word</option>
                            <option value="pdf">PDF</option>
                        </select>
                        <button type="button" onClick={enqueue} className={linkBtn}>
                            Опись в очередь
                        </button>
                    </div>

                    {exports.length > 0 && (
                        <table className="mt-4 w-full text-left text-sm">
                            <thead className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                <tr>
                                    <th className="py-1.5 pr-3 font-semibold">Когда</th>
                                    <th className="py-1.5 pr-3 font-semibold">Что</th>
                                    <th className="py-1.5 pr-3 font-semibold">Статус</th>
                                    <th className="py-1.5 pr-3 font-semibold" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {exports.map((row) => (
                                    <tr key={row.id}>
                                        <td className="py-1.5 pr-3 text-slate-500 dark:text-slate-400">{row.created_at}</td>
                                        <td className="py-1.5 pr-3">
                                            Опись по архиву · {row.format.toUpperCase()}
                                        </td>
                                        <td className="py-1.5 pr-3">
                                            <span
                                                className={
                                                    row.status === 'ready'
                                                        ? 'text-emerald-700 dark:text-emerald-400'
                                                        : row.status === 'failed'
                                                          ? 'text-red-600 dark:text-red-400'
                                                          : 'text-amber-700 dark:text-amber-400'
                                                }
                                            >
                                                {row.status_label}
                                            </span>
                                            {row.error && (
                                                <span className="ml-2 text-xs text-red-600 dark:text-red-400">{row.error}</span>
                                            )}
                                        </td>
                                        <td className="py-1.5 pr-3">
                                            {row.status === 'ready' && (
                                                <a href={`/admin/exports/${row.id}/download`} className={linkBtn}>
                                                    <Download size={14} />
                                                    Скачать
                                                </a>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
