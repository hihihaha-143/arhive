import { Head, Link } from '@inertiajs/react';
import { Check, Copy, FileText } from 'lucide-react';
import { useState } from 'react';
import { ThemeToggle } from '../../Components/ThemeToggle';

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
    new: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    in_progress: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200',
    found: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200',
    ready: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
    issued: 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
    rejected: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-200',
    closed: 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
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
    const statusClass = statusStyles[request.status] ?? 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200';

    const copyLink = async () => {
        await navigator.clipboard.writeText(window.location.href);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <>
            <Head title={`Заявка ${request.number}`} />

            <div className="relative flex min-h-screen items-start justify-center px-4 py-10">
                <div className="absolute right-4 top-4">
                    <ThemeToggle />
                </div>

                <div className="w-full max-w-xl">
                    <div className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                    Заявка
                                </p>
                                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">
                                    {request.number}
                                </h1>
                            </div>
                            <span className={`rounded-full px-3 py-1 text-xs font-semibold ${statusClass}`}>
                                {request.status_label}
                            </span>
                        </div>

                        <dl className="mt-6 space-y-3 text-sm">
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <dt className="text-slate-500 dark:text-slate-400">Заявитель</dt>
                                <dd className="text-right font-medium text-slate-900 dark:text-slate-100">
                                    {request.applicant}
                                </dd>
                            </div>
                            {request.department && (
                                <div className="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                                    <dt className="text-slate-500 dark:text-slate-400">Отдел</dt>
                                    <dd className="text-right text-slate-900 dark:text-slate-100">
                                        {request.department}
                                    </dd>
                                </div>
                            )}
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <dt className="text-slate-500 dark:text-slate-400">Дело</dt>
                                <dd className="text-right text-slate-900 dark:text-slate-100">
                                    {request.case_description}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <dt className="text-slate-500 dark:text-slate-400">Нужно до</dt>
                                <dd className="text-right text-slate-900 dark:text-slate-100">
                                    {formatDate(request.needed_until)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 border-b border-slate-100 pb-2 dark:border-slate-800">
                                <dt className="text-slate-500 dark:text-slate-400">Подана</dt>
                                <dd className="text-right text-slate-900 dark:text-slate-100">
                                    {request.created_at ?? '—'}
                                </dd>
                            </div>
                        </dl>

                        {request.admin_comment && (
                            <div className="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 dark:bg-slate-800/70 dark:text-slate-200">
                                <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                    Комментарий администратора
                                </p>
                                {request.admin_comment}
                            </div>
                        )}

                        <div className="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                            Сохраните эту ссылку — другого способа открыть статус нет. Email не используется.
                        </div>

                        <div className="mt-4 flex flex-wrap gap-2">
                            <button
                                type="button"
                                onClick={copyLink}
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                {copied ? <Check size={16} /> : <Copy size={16} />}
                                {copied ? 'Скопировано' : 'Скопировать ссылку'}
                            </button>

                            <a
                                href={`/r/${request.token}/blank?format=docx`}
                                className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-700"
                            >
                                <FileText size={16} />
                                Бланк Word
                            </a>

                            <a
                                href={`/r/${request.token}/blank?format=pdf`}
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <FileText size={16} />
                                Бланк PDF
                            </a>

                            <Link
                                href="/"
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                На страницу входа
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
