import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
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
    archived_at: string | null;
    retention_years: number | null;
    retention_basis: string | null;
    is_permanent: boolean;
    pages_count: number | null;
    status: string;
    notes: string | null;
}

interface Props {
    case: CaseData | null;
    options: {
        boxes: { id: number; code: string; place: string }[];
        periods: { id: number; label: string; years: number | null; is_permanent: boolean }[];
        statuses: Record<string, string>;
    };
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900';
const labelCls = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
const errCls = 'mt-1 text-xs text-red-600 dark:text-red-400';
const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';

export default function CaseForm({ case: data, options }: Props) {
    const isEdit = data !== null;

    const form = useForm({
        case_number: data?.case_number ?? '',
        volume_no: data?.volume_no ?? 1,
        employee_fio: data?.employee_fio ?? '',
        employee_address: data?.employee_address ?? '',
        employee_birth_date: data?.employee_birth_date ?? '',
        employee_position: data?.employee_position ?? '',
        box_id: data?.box_id ? String(data.box_id) : '',
        archived_at: data?.archived_at ?? new Date().toISOString().slice(0, 10),
        retention_years: data?.retention_years ?? 5,
        retention_basis: data?.retention_basis ?? '',
        is_permanent: data?.is_permanent ?? false,
        pages_count: data?.pages_count ?? '',
        status: data?.status ?? 'active',
        notes: data?.notes ?? '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (isEdit) {
            form.put(`/admin/cases/${data.id}`, { preserveScroll: true });
        } else {
            form.post('/admin/cases');
        }
    };

    const previewDate = (() => {
        if (form.data.is_permanent || !form.data.archived_at || !form.data.retention_years) return null;
        const date = new Date(form.data.archived_at);
        date.setFullYear(date.getFullYear() + Number(form.data.retention_years));
        return date.toLocaleDateString('ru-RU');
    })();

    return (
        <AdminLayout>
            <Head title={isEdit ? `Изменить ${data.display_number}` : 'Новое дело'} />

            <div className="mb-4">
                <Link
                    href={isEdit ? `/admin/cases/${data.id}` : '/admin/cases'}
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    Назад
                </Link>
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">
                    {isEdit ? `Изменить ${data.display_number}` : 'Новое дело'}
                </h1>
            </div>

            <form onSubmit={submit} className="grid gap-4 lg:grid-cols-3">
                <div className={`${cardCls} lg:col-span-2`}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Дело и сотрудник</h2>

                    <div className="grid gap-3 sm:grid-cols-3">
                        <div className="sm:col-span-2">
                            <label className={labelCls} htmlFor="case_number">
                                Номер дела <span className="text-red-500">*</span>
                            </label>
                            <input
                                id="case_number"
                                className={inputCls}
                                value={form.data.case_number}
                                onChange={(event) => form.setData('case_number', event.target.value)}
                                placeholder="12-3"
                                required
                            />
                            {form.errors.case_number && <p className={errCls}>{form.errors.case_number}</p>}
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="volume_no">
                                Том
                            </label>
                            <input
                                id="volume_no"
                                type="number"
                                min={1}
                                className={inputCls}
                                value={form.data.volume_no}
                                onChange={(event) => form.setData('volume_no', Number(event.target.value))}
                            />
                            {form.errors.volume_no && <p className={errCls}>{form.errors.volume_no}</p>}
                        </div>
                    </div>

                    <div className="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label className={labelCls} htmlFor="employee_fio">
                                ФИО <span className="text-red-500">*</span>
                            </label>
                            <input
                                id="employee_fio"
                                className={inputCls}
                                value={form.data.employee_fio}
                                onChange={(event) => form.setData('employee_fio', event.target.value)}
                                placeholder="Иванов Иван Иванович"
                                required
                            />
                            {form.errors.employee_fio && <p className={errCls}>{form.errors.employee_fio}</p>}
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="employee_address">
                                Адрес
                            </label>
                            <input
                                id="employee_address"
                                className={inputCls}
                                value={form.data.employee_address}
                                onChange={(event) => form.setData('employee_address', event.target.value)}
                            />
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="employee_birth_date">
                                Дата рождения
                            </label>
                            <input
                                id="employee_birth_date"
                                type="date"
                                className={inputCls}
                                value={form.data.employee_birth_date}
                                onChange={(event) => form.setData('employee_birth_date', event.target.value)}
                            />
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="employee_position">
                                Должность
                            </label>
                            <input
                                id="employee_position"
                                className={inputCls}
                                value={form.data.employee_position}
                                onChange={(event) => form.setData('employee_position', event.target.value)}
                            />
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="pages_count">
                                Страниц в томе
                            </label>
                            <input
                                id="pages_count"
                                type="number"
                                min={0}
                                className={inputCls}
                                value={form.data.pages_count}
                                onChange={(event) => form.setData('pages_count', event.target.value)}
                            />
                            {form.errors.pages_count && <p className={errCls}>{form.errors.pages_count}</p>}
                        </div>

                        <div>
                            <label className={labelCls} htmlFor="status">
                                Статус
                            </label>
                            <select
                                id="status"
                                className={inputCls}
                                value={form.data.status}
                                onChange={(event) => form.setData('status', event.target.value)}
                            >
                                {Object.entries(options.statuses).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="mt-3">
                        <label className={labelCls} htmlFor="notes">
                            Примечания
                        </label>
                        <textarea
                            id="notes"
                            className={`${inputCls} min-h-[70px]`}
                            value={form.data.notes}
                            onChange={(event) => form.setData('notes', event.target.value)}
                        />
                    </div>
                </div>

                <div className={cardCls}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Место и срок</h2>

                    <div>
                        <label className={labelCls} htmlFor="box_id">
                            Коробка
                        </label>
                        <select
                            id="box_id"
                            className={inputCls}
                            value={form.data.box_id}
                            onChange={(event) => form.setData('box_id', event.target.value)}
                        >
                            <option value="">Без места</option>
                            {options.boxes.map((box) => (
                                <option key={box.id} value={box.id}>
                                    {box.code} · {box.place}
                                </option>
                            ))}
                        </select>
                        {form.errors.box_id && <p className={errCls}>{form.errors.box_id}</p>}
                    </div>

                    <div className="mt-3">
                        <label className={labelCls} htmlFor="archived_at">
                            Дата архивации <span className="text-red-500">*</span>
                        </label>
                        <input
                            id="archived_at"
                            type="date"
                            className={inputCls}
                            value={form.data.archived_at}
                            onChange={(event) => form.setData('archived_at', event.target.value)}
                            required
                        />
                        {form.errors.archived_at && <p className={errCls}>{form.errors.archived_at}</p>}
                    </div>

                    <div className="mt-3">
                        <label className="mb-1.5 flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                            <input
                                type="checkbox"
                                className="h-4 w-4 rounded border-slate-300 text-blue-600"
                                checked={form.data.is_permanent}
                                onChange={(event) => form.setData('is_permanent', event.target.checked)}
                            />
                            Постоянное хранение
                        </label>
                    </div>

                    {!form.data.is_permanent && (
                        <div className="mt-3">
                            <label className={labelCls} htmlFor="retention_years">
                                Срок хранения
                            </label>
                            <select
                                id="retention_years"
                                className={inputCls}
                                value={form.data.retention_years}
                                onChange={(event) => form.setData('retention_years', Number(event.target.value))}
                            >
                                {options.periods
                                    .filter((period) => !period.is_permanent && period.years !== null)
                                    .map((period) => (
                                        <option key={period.id} value={period.years ?? ''}>
                                            {period.label}
                                        </option>
                                    ))}
                            </select>
                            {form.errors.retention_years && <p className={errCls}>{form.errors.retention_years}</p>}
                        </div>
                    )}

                    <div className="mt-3">
                        <label className={labelCls} htmlFor="retention_basis">
                            Основание срока
                        </label>
                        <input
                            id="retention_basis"
                            className={inputCls}
                            value={form.data.retention_basis}
                            onChange={(event) => form.setData('retention_basis', event.target.value)}
                            placeholder="Перечень, п. 2.1"
                        />
                    </div>

                    <div className="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                        Уничтожить после: <span className="font-semibold">{previewDate ?? '—'}</span>
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60"
                    >
                        <Save size={16} />
                        {isEdit ? 'Сохранить' : 'Завести дело'}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}
