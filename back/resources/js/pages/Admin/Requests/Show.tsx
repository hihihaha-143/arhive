import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Download, FileText, Link2, Paperclip, Search, Upload } from 'lucide-react';
import { useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface RequestData {
    id: number;
    number: string;
    applicant: string;
    department: string | null;
    case_description: string;
    case_number: string | null;
    volume_no: number | null;
    reason: string | null;
    needed_until: string | null;
    status: string;
    status_label: string;
    admin_comment: string | null;
    has_scan: boolean;
    scan_name: string | null;
    created_at: string | null;
    ip_address: string | null;
    public_token: string;
}

interface CaseOption {
    id: number;
    number: string;
    fio: string;
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900';
const labelCls = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnPrimary =
    'inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60';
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

export default function RequestShow({
    request,
    statuses,
}: {
    request: RequestData;
    statuses: Record<string, string>;
}) {
    const statusForm = useForm({
        status: request.status,
        admin_comment: request.admin_comment ?? '',
    });

    const scanForm = useForm({ scan: null as File | null });

    const [query, setQuery] = useState('');
    const [results, setResults] = useState<CaseOption[]>([]);
    const [searching, setSearching] = useState(false);

    const search = async () => {
        if (query.trim().length < 2) return;

        setSearching(true);
        try {
            const response = await fetch(`/admin/cases/search?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            setResults(data.items ?? []);
        } finally {
            setSearching(false);
        }
    };

    const attach = (caseId: number) => {
        router.post(`/admin/requests/${request.id}/case`, { case_id: caseId }, { preserveScroll: true });
    };

    return (
        <AdminLayout>
            <Head title={`Заявка ${request.number}`} />

            <div className="mb-4">
                <Link
                    href="/admin/requests"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К списку заявок
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">{request.number}</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400">
                            {request.applicant} · {request.created_at}
                        </p>
                    </div>
                    <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        {request.status_label}
                    </span>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <div className={`${cardCls} lg:col-span-2`}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Данные заявки</h2>
                    <dl className="text-sm">
                        <Row label="Заявитель" value={request.applicant} />
                        <Row label="Отдел" value={request.department} />
                        <Row label="Что просит" value={request.case_description} />
                        <Row label="Причина" value={request.reason} />
                        <Row label="Нужно до" value={request.needed_until} />
                        <Row label="Подана" value={request.created_at} />
                        <Row label="IP" value={request.ip_address} />
                        <Row
                            label="Публичная ссылка"
                            value={
                                <a
                                    href={`/r/${request.public_token}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="text-blue-700 hover:underline dark:text-blue-400"
                                >
                                    страница статуса
                                </a>
                            }
                        />
                    </dl>

                    <div className="mt-3 flex flex-wrap gap-2 border-t border-slate-200 pt-3 dark:border-slate-800">
                        <a href={`/admin/requests/${request.id}/blank?format=docx`} className={btnGhost}>
                            <FileText size={15} />
                            Бланк Word
                        </a>
                        <a href={`/admin/requests/${request.id}/blank?format=pdf`} className={btnGhost}>
                            <FileText size={15} />
                            Бланк PDF
                        </a>
                    </div>
                </div>

                <div className={cardCls}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Статус</h2>

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            statusForm.patch(`/admin/requests/${request.id}/status`, { preserveScroll: true });
                        }}
                    >
                        <label className={labelCls} htmlFor="status">
                            Статус заявки
                        </label>
                        <select
                            id="status"
                            className={inputCls}
                            value={statusForm.data.status}
                            onChange={(event) => statusForm.setData('status', event.target.value)}
                        >
                            {Object.entries(statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>

                        <label className={`${labelCls} mt-3`} htmlFor="admin_comment">
                            Комментарий для заявителя
                        </label>
                        <textarea
                            id="admin_comment"
                            className={`${inputCls} min-h-[70px]`}
                            value={statusForm.data.admin_comment}
                            onChange={(event) => statusForm.setData('admin_comment', event.target.value)}
                        />

                        <button type="submit" disabled={statusForm.processing} className={`${btnPrimary} mt-3 w-full justify-center`}>
                            Сохранить
                        </button>
                    </form>

                    <div className="mt-4 border-t border-slate-200 pt-3 dark:border-slate-800">
                        <h3 className="mb-2 flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <Paperclip size={15} />
                            Скан подписанной заявки
                        </h3>

                        {request.has_scan ? (
                            <a
                                href={`/admin/requests/${request.id}/scan`}
                                className={`${btnGhost} w-full justify-center`}
                            >
                                <Download size={15} />
                                Скачать PDF
                            </a>
                        ) : (
                            <p className="text-xs text-slate-500 dark:text-slate-400">Скан не загружен.</p>
                        )}

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                scanForm.post(`/admin/requests/${request.id}/scan`, {
                                    forceFormData: true,
                                    preserveScroll: true,
                                });
                            }}
                            className="mt-2"
                        >
                            <input
                                type="file"
                                accept="application/pdf"
                                onChange={(event) => scanForm.setData('scan', event.target.files?.[0] ?? null)}
                                className="block w-full text-xs text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2 file:py-1.5 file:text-xs file:font-medium dark:text-slate-300 dark:file:bg-slate-800 dark:file:text-slate-200"
                            />
                            {scanForm.errors.scan && (
                                <p className="mt-1 text-xs text-red-600 dark:text-red-400">{scanForm.errors.scan}</p>
                            )}
                            <button type="submit" disabled={scanForm.processing} className={`${btnGhost} mt-2 w-full justify-center`}>
                                <Upload size={15} />
                                Загрузить скан
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div className={`${cardCls} mt-4`}>
                <h2 className="mb-2 flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <Link2 size={15} />
                    Привязка к делу
                </h2>

                <p className="mb-2 text-sm text-slate-600 dark:text-slate-300">
                    {request.case_number
                        ? `Привязано: ${request.case_number}${request.volume_no ? `, т. ${request.volume_no}` : ''}`
                        : 'Пока не привязано.'}
                </p>

                <div className="flex flex-wrap items-end gap-2">
                    <div className="w-full max-w-sm">
                        <label className={labelCls} htmlFor="case-search">
                            Поиск по номеру дела или ФИО
                        </label>
                        <input
                            id="case-search"
                            className={inputCls}
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter') {
                                    event.preventDefault();
                                    void search();
                                }
                            }}
                            placeholder="12-3 или Иванов"
                        />
                    </div>

                    <button type="button" onClick={() => void search()} className={btnGhost} disabled={searching}>
                        <Search size={15} />
                        {searching ? 'Ищу…' : 'Найти'}
                    </button>
                </div>

                {results.length > 0 && (
                    <ul className="mt-3 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        {results.map((option) => (
                            <li key={option.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    <span className="font-medium text-slate-900 dark:text-slate-100">{option.number}</span>
                                    <span className="ml-2 text-slate-500 dark:text-slate-400">{option.fio}</span>
                                </span>
                                <button type="button" onClick={() => attach(option.id)} className={btnGhost}>
                                    Привязать
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AdminLayout>
    );
}
