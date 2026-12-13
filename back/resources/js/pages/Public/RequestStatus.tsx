import { Head, Link } from '@inertiajs/react';
import { Check, Copy, FileText } from 'lucide-react';
import { useState } from 'react';

interface RequestData {
    number: string;
    status: string;
    status_label: string;
    applicant: string;
    department: string | null;
    case_description: string;
    reason: string | null;
    needed_until: string | null;
    created_at: string | null;
    admin_comment: string | null;
    token: string;
}

const statusStyles: Record<string, string> = {
    new: 'bg-amber-100 text-amber-800',
    in_progress: 'bg-blue-100 text-blue-800',
    found: 'bg-indigo-100 text-indigo-800',
    ready: 'bg-emerald-100 text-emerald-800',
    issued: 'bg-slate-200 text-slate-700',
    rejected: 'bg-red-100 text-red-700',
    closed: 'bg-slate-200 text-slate-600',
};

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    const [year, month, day] = value.slice(0, 10).split('-');

    return `${day}.${month}.${year}`;
}

export default function RequestStatus({ request }: { request: RequestData }) {
    const [copied, setCopied] = useState(false);
    const statusClass = statusStyles[request.status] ?? 'bg-slate-200 text-slate-700';

    const copyLink = async () => {
        await navigator.clipboard.writeText(window.location.href);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <>
            <Head title={`Заявка ${request.number}`} />

            <div className="flex min-h-screen items-start justify-center px-4 py-10">
                <div className="w-full max-w-xl">
                    <div className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="text-xs uppercase tracking-wide text-slate-400">Заявка</p>
                                <h1 className="text-xl font-bold text-slate-900">{request.number}</h1>
                            </div>
                            <span className={`rounded-full px-3 py-1 text-xs font-semibold ${statusClass}`}>
                                {request.status_label}
                            </span>
                        </div>

                        <dl className="mt-6 space-y-3 text-sm">
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                <dt className="text-slate-500">Заявитель</dt>
                                <dd className="text-right font-medium text-slate-900">{request.applicant}</dd>
                            </div>
                            {request.department && (
                                <div className="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                    <dt className="text-slate-500">Отдел</dt>
                                    <dd className="text-right text-slate-900">{request.department}</dd>
                                </div>
                            )}
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                <dt className="text-slate-500">Дело</dt>
                                <dd className="text-right text-slate-900">{request.case_description}</dd>
                            </div>
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                <dt className="text-slate-500">Нужно до</dt>
                                <dd className="text-right text-slate-900">{formatDate(request.needed_until)}</dd>
                            </div>
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                <dt className="text-slate-500">Подана</dt>
                                <dd className="text-right text-slate-900">{request.created_at ?? '—'}</dd>
                            </div>
                        </dl>

                        {request.admin_comment && (
                            <div className="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
                                <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
                                    Комментарий администратора
                                </p>
                                {request.admin_comment}
                            </div>
                        )}

                        <div className="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                            Сохраните эту ссылку — другого способа открыть статус нет. Email не используется.
                        </div>

                        <div className="mt-4 flex flex-wrap gap-2">
                            <button
                                type="button"
                                onClick={copyLink}
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                {copied ? <Check size={16} /> : <Copy size={16} />}
                                {copied ? 'Скопировано' : 'Скопировать ссылку'}
                            </button>

                            <Link
                                href="/"
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                <FileText size={16} />
                                На страницу входа
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
