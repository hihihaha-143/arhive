import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Download, FileSpreadsheet, Upload } from 'lucide-react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface ImportError {
    row: number;
    message: string;
}

interface ImportReport {
    created: number;
    updated: number;
    skipped: number;
    errors: ImportError[];
}

interface Props {
    boxes: { id: number; code: string; place: string }[];
    periods: { id: number; label: string; years: number | null; is_permanent: boolean }[];
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900';
const labelCls = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const errCls = 'mt-1 text-xs text-red-600 dark:text-red-400';

export default function ImportPage({ boxes, periods }: Props) {
    const page = usePage<{ flash: { import_report?: ImportReport | null } }>();
    const report = page.props.flash?.import_report ?? null;

    const form = useForm({
        file: null as File | null,
        archived_at: new Date().toISOString().slice(0, 10),
        retention_years: 10,
        is_permanent: false,
        box_id: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/admin/cases/import', {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <AdminLayout>
            <Head title="Импорт дел" />

            <div className="mb-4">
                <Link
                    href="/admin/cases"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К списку дел
                </Link>
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Импорт дел из Excel</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">
                    Колонки: номер, ФИО, адрес — обязательные. Дополнительно: том, дата архивации, срок, страниц, коробка.
                </p>
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <form onSubmit={submit} className={`${cardCls} lg:col-span-2`}>
                    <h2 className="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <FileSpreadySheetIcon />
                        Файл
                    </h2>

                    <div className="mb-4 flex flex-wrap gap-2">
                        <a
                            href="/admin/cases/import/template"
                            className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <Download size={15} />
                            Шаблон Excel
                        </a>
                        <a
                            href="/admin/cases/import/template?format=docx"
                            className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <Download size={15} />
                            Шаблон Word
                        </a>
                    </div>

                    <div>
                        <label className={labelCls} htmlFor="file">
                            Файл xlsx / xls / csv / docx
                        </label>
                        <input
                            id="file"
                            type="file"
                            accept=".xlsx,.xls,.csv,.docx"
                            onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)}
                            className="block w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 dark:text-slate-300 dark:file:bg-slate-800 dark:file:text-slate-200"
                        />
                        {form.errors.file && <p className={errCls}>{form.errors.file}</p>}
                    </div>

                    <h2 className="mb-3 mt-5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Значения по умолчанию
                    </h2>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label className={labelCls} htmlFor="archived_at">
                                Дата архивации
                            </label>
                            <input
                                id="archived_at"
                                type="date"
                                className={inputCls}
                                value={form.data.archived_at}
                                onChange={(event) => form.setData('archived_at', event.target.value)}
                            />
                            {form.errors.archived_at && <p className={errCls}>{form.errors.archived_at}</p>}
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="retention_years">
                                Срок хранения
                            </label>
                            <select
                                id="retention_years"
                                className={inputCls}
                                value={form.data.is_permanent ? 'permanent' : form.data.retention_years}
                                onChange={(event) => {
                                    if (event.target.value === 'permanent') {
                                        form.setData((data) => ({ ...data, is_permanent: true }));
                                    } else {
                                        form.setData((data) => ({
                                            ...data,
                                            is_permanent: false,
                                            retention_years: Number(event.target.value),
                                        }));
                                    }
                                }}
                            >
                                {periods.map((period) => (
                                    <option key={period.id} value={period.is_permanent ? 'permanent' : (period.years ?? '')}>
                                        {period.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="box_id">
                                Коробка по умолчанию
                            </label>
                            <select
                                id="box_id"
                                className={inputCls}
                                value={form.data.box_id}
                                onChange={(event) => form.setData('box_id', event.target.value)}
                            >
                                <option value="">Без места</option>
                                {boxes.map((box) => (
                                    <option key={box.id} value={box.id}>
                                        {box.code} · {box.place}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="mt-4 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60"
                    >
                        <Upload size={16} />
                        {form.processing ? 'Импортируем…' : 'Импортировать'}
                    </button>
                </form>

                <div className={cardCls}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Как это работает</h2>
                    <ul className="list-disc space-y-1 pl-4 text-sm text-slate-600 dark:text-slate-300">
                        <li>Колонки можно распознать по шапке или по порядку: номер, ФИО, адрес.</li>
                        <li>Word: таблица или строки вида «12-3 | Иванов | адрес».</li>
                        <li>Колонка «том» необязательна, по умолчанию 1.</li>
                        <li>Повторный импорт того же тома обновляет запись, а не создаёт дубль.</li>
                        <li>Пустые строки пропускаются.</li>
                        <li>Ошибки по строкам показываются после импорта.</li>
                    </ul>
                </div>
            </div>

            {report && (
                <div className={`${cardCls} mt-4`}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Результат импорта</h2>
                    <p className="text-sm text-slate-700 dark:text-slate-300">
                        Создано: <b>{report.created}</b> · обновлено: <b>{report.updated}</b> · ошибок:{' '}
                        <b className={report.errors.length > 0 ? 'text-red-600 dark:text-red-400' : ''}>
                            {report.errors.length}
                        </b>
                    </p>

                    {report.errors.length > 0 && (
                        <div className="mt-3 overflow-hidden rounded-lg border border-red-200 dark:border-red-900/60">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-red-50 text-xs uppercase tracking-wide text-red-700 dark:bg-red-950/40 dark:text-red-300">
                                    <tr>
                                        <th className="px-3 py-1.5 font-semibold">Строка</th>
                                        <th className="px-3 py-1.5 font-semibold">Ошибка</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-red-100 dark:divide-red-900/40">
                                    {report.errors.map((error, index) => (
                                        <tr key={index}>
                                            <td className="px-3 py-1.5 tabular-nums">{error.row}</td>
                                            <td className="px-3 py-1.5 text-red-700 dark:text-red-300">{error.message}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            )}
        </AdminLayout>
    );
}

function FileSpreadySheetIcon() {
    return <FileSpreadsheet size={16} className="text-emerald-600 dark:text-emerald-400" />;
}
