import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface CaseData {
    id: number;
    case_number: string;
    volume_no: number;
    display_number: string;
    employee_fio: string;
    employee_address: string | null;
    employee_birth_date: string | null;
    employee_position: string | null;
    box_id: number | null;
    box_code: string | null;
    place: string;
    archived_at: string | null;
    retention_years: number | null;
    retention_basis: string | null;
    is_permanent: boolean;
    destroy_after: string | null;
    pages_count: number | null;
    status: string;
    status_label: string;
    notes: string | null;
}

interface Volume {
    id: number;
    volume_no: number;
    display_number: string;
    box_code: string | null;
    place: string;
    archived_at: string | null;
    destroy_after: string | null;
    pages_count: number | null;
    status_label: string;
    is_current: boolean;
}

const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnGhost =
    'inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

function Row({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex justify-between gap-4 border-b border-slate-100 py-2 last:border-0 dark:border-slate-800">
            <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
            <dd className="text-right text-slate-900 dark:text-slate-100">{value ?? '—'}</dd>
        </div>
    );
}

function formatDate(value: string | null): string {
    if (!value) return '—';
    const [year, month, day] = value.split('-');
    return `${day}.${month}.${year}`;
}

interface ActivityChange {
    field: string;
    old: string | number | boolean | null;
    new: string | number | boolean | null;
}

interface Activity {
    id: number;
    event: string | null;
    causer: string | null;
    created_at: string | null;
    changes: ActivityChange[];
}

const FIELD_LABELS: Record<string, string> = {
    case_number: 'номер',
    volume_no: 'том',
    employee_fio: 'ФИО',
    box_id: 'коробка',
    archived_at: 'дата архивации',
    retention_years: 'срок',
    is_permanent: 'постоянно',
    destroy_after: 'уничтожить после',
    pages_count: 'страниц',
    status: 'статус',
    notes: 'примечания',
};

interface OpenLoan {
    id: number;
    issued_to: string;
    issued_department: string | null;
    issued_at: string | null;
    due_at: string | null;
    days_overdue: number;
}

export default function CaseShow({
    case: data,
    volumes,
    activities,
    openLoan,
}: {
    case: CaseData;
    volumes: Volume[];
    activities: Activity[];
    openLoan: OpenLoan | null;
}) {
    const issue = useForm({
        case_id: data.id,
        with_volumes: data.volume_no > 1,
        issued_to: '',
        issued_department: '',
        issued_at: new Date().toISOString().slice(0, 10),
        due_at: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
        note: '',
    });

    const [returnDate, setReturnDate] = useState(new Date().toISOString().slice(0, 10));

    const remove = () => {
        if (!window.confirm(`Удалить дело ${data.display_number}? Запись можно будет восстановить.`)) return;
        router.delete(`/admin/cases/${data.id}`);
    };

    const expired = data.destroy_after !== null && data.destroy_after <= new Date().toISOString().slice(0, 10);

    return (
        <AdminLayout>
            <Head title={`Дело ${data.display_number}`} />

            <div className="mb-4">
                <Link
                    href="/admin/cases"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К списку дел
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">{data.display_number}</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400">
                            {data.employee_fio} · {data.status_label}
                        </p>
                    </div>

                    <div className="flex gap-2">
                        <Link href={`/admin/cases/${data.id}/edit`} className={btnGhost}>
                            <Pencil size={15} />
                            Изменить
                        </Link>
                        <button
                            type="button"
                            onClick={remove}
                            className="inline-flex items-center gap-2 rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 dark:border-red-900/60 dark:text-red-300 dark:hover:bg-red-950/40"
                        >
                            <Trash2 size={15} />
                            Удалить
                        </button>
                    </div>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <div className={`${cardCls} lg:col-span-2`}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Сведения о деле</h2>
                    <dl className="text-sm">
                        <Row label="Номер дела" value={data.case_number} />
                        <Row label="Том" value={data.volume_no} />
                        <Row label="ФИО" value={data.employee_fio} />
                        <Row label="Адрес" value={data.employee_address} />
                        <Row label="Дата рождения" value={formatDate(data.employee_birth_date)} />
                        <Row label="Должность" value={data.employee_position} />
                        <Row label="Страниц в томе" value={data.pages_count} />
                        <Row
                            label="Основание срока"
                            value={data.retention_basis ? <span className="italic">{data.retention_basis}</span> : null}
                        />
                        {data.notes && (
                            <Row label="Примечания" value={<span className="text-slate-600 dark:text-slate-300">{data.notes}</span>} />
                        )}
                    </dl>
                </div>

                <div className={cardCls}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Хранение и срок</h2>
                    <dl className="text-sm">
                        <Row label="Место" value={data.place} />
                        <Row label="Архивировано" value={formatDate(data.archived_at)} />
                        <Row
                            label="Срок хранения"
                            value={data.is_permanent ? 'постоянно' : `${data.retention_years ?? '—'} лет`}
                        />
                        <Row
                            label="Уничтожить после"
                            value={
                                <span className={expired ? 'font-semibold text-red-600 dark:text-red-400' : ''}>
                                    {data.is_permanent ? '—' : formatDate(data.destroy_after)}
                                    {expired && ' · просрочено'}
                                </span>
                            }
                        />
                        <Row label="Статус" value={data.status_label} />
                    </dl>

                    <div className="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        История изменений появится вместе с журналом (п.9). Выдача томов — п.6.
                    </div>
                </div>
            </div>

            <div className={`${cardCls} mt-4`}>
                <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    Тома этого дела ({volumes.length})
                </h2>

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                            <tr>
                                <th className="py-1.5 pr-3 font-semibold">Том</th>
                                <th className="py-1.5 pr-3 font-semibold">Место</th>
                                <th className="py-1.5 pr-3 font-semibold">Архив</th>
                                <th className="py-1.5 pr-3 font-semibold">Уничтожить после</th>
                                <th className="py-1.5 pr-3 font-semibold">Стр.</th>
                                <th className="py-1.5 pr-3 font-semibold">Статус</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {volumes.map((volume) => (
                                <tr key={volume.id} className={volume.is_current ? 'bg-blue-50/60 dark:bg-blue-950/30' : ''}>
                                    <td className="py-2 pr-3">
                                        {volume.is_current ? (
                                            <span className="font-semibold text-slate-900 dark:text-slate-100">
                                                т. {volume.volume_no}
                                            </span>
                                        ) : (
                                            <Link
                                                href={`/admin/cases/${volume.id}`}
                                                className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                            >
                                                т. {volume.volume_no}
                                            </Link>
                                        )}
                                    </td>
                                    <td className="py-2 pr-3">{volume.place}</td>
                                    <td className="py-2 pr-3">{formatDate(volume.archived_at)}</td>
                                    <td className="py-2 pr-3">{formatDate(volume.destroy_after)}</td>
                                    <td className="py-2 pr-3">{volume.pages_count ?? '—'}</td>
                                    <td className="py-2 pr-3">{volume.status_label}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <div className={`${cardCls} mt-4`}>
                <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Выдача тома</h2>

                {openLoan ? (
                    <div>
                        <p className="text-sm text-slate-700 dark:text-slate-300">
                            Выдан: <b>{openLoan.issued_to}</b>
                            {openLoan.issued_department ? ` (${openLoan.issued_department})` : ''} ·{' '}
                            {openLoan.issued_at} · срок {openLoan.due_at ?? '—'}
                            {openLoan.days_overdue > 0 && (
                                <span className="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700 dark:bg-red-950/50 dark:text-red-300">
                                    просрочен на {openLoan.days_overdue} дн.
                                </span>
                            )}
                        </p>

                        <div className="mt-3 flex flex-wrap items-end gap-2">
                            <label className="text-sm text-slate-600 dark:text-slate-300">
                                Дата возврата
                                <input
                                    type="date"
                                    className="mt-1 block rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
                                    value={returnDate}
                                    onChange={(event) => setReturnDate(event.target.value)}
                                />
                            </label>
                            <button
                                type="button"
                                onClick={() =>
                                    router.post(`/admin/loans/${openLoan.id}/return`, { returned_at: returnDate }, { preserveScroll: true })
                                }
                                className="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                            >
                                Зафиксировать возврат
                            </button>
                        </div>
                    </div>
                ) : (
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            issue.post('/admin/loans/issue', { preserveScroll: true });
                        }}
                        className="grid gap-2 sm:grid-cols-4"
                    >
                        <input
                            className="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
                            placeholder="Кому выдано (ФИО)"
                            value={issue.data.issued_to}
                            onChange={(event) => issue.setData('issued_to', event.target.value)}
                        />
                        <input
                            className="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
                            placeholder="Отдел"
                            value={issue.data.issued_department}
                            onChange={(event) => issue.setData('issued_department', event.target.value)}
                        />
                        <input
                            type="date"
                            className="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
                            value={issue.data.issued_at}
                            onChange={(event) => issue.setData('issued_at', event.target.value)}
                        />
                        <input
                            type="date"
                            className="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-950"
                            value={issue.data.due_at}
                            onChange={(event) => issue.setData('due_at', event.target.value)}
                        />

                        {data.volume_no > 1 && (
                            <label className="flex items-center gap-1.5 text-xs text-slate-600 sm:col-span-2 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300 text-blue-600"
                                    checked={issue.data.with_volumes}
                                    onChange={(event) => issue.setData('with_volumes', event.target.checked)}
                                />
                                выдать весь комплект
                            </label>
                        )}

                        <button
                            type="submit"
                            disabled={issue.processing}
                            className="rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-700 sm:col-span-2"
                        >
                            Выдать
                        </button>

                        {(issue.errors.issued_to || issue.errors.due_at) && (
                            <p className="text-xs text-red-600 sm:col-span-4 dark:text-red-400">
                                {issue.errors.issued_to ?? issue.errors.due_at}
                            </p>
                        )}
                    </form>
                )}
            </div>

            <div className={`${cardCls} mt-4`}>
                <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    История изменений ({activities.length})
                </h2>

                {activities.length === 0 ? (
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                        Изменений пока не было. Дальнейшие правки будут записываться сюда.
                    </p>
                ) : (
                    <ul className="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        {activities.map((activity) => (
                            <li key={activity.id} className="py-2">
                                <div className="flex flex-wrap items-center gap-2 text-xs text-slate-400 dark:text-slate-500">
                                    <span>{activity.created_at}</span>
                                    <span>·</span>
                                    <span>{activity.causer ?? 'система'}</span>
                                    <span>·</span>
                                    <span>{activity.event ?? 'изменение'}</span>
                                </div>

                                <div className="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-slate-700 dark:text-slate-300">
                                    {activity.changes.map((change) => (
                                        <span key={change.field}>
                                            {FIELD_LABELS[change.field] ?? change.field}:{' '}
                                            <span className="text-slate-400 line-through dark:text-slate-500">
                                                {String(change.old ?? '—')}
                                            </span>{' '}
                                            → <span className="font-medium">{String(change.new ?? '—')}</span>
                                        </span>
                                    ))}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AdminLayout>
    );
}
