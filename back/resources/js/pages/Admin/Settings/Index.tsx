import { Head, useForm } from '@inertiajs/react';
import { Save, Trash2, Upload, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface UserRow {
    id: number;
    name: string;
    login: string;
    is_admin: boolean;
    is_active: boolean;
    created_at: string | null;
}

interface DepartmentRow {
    id: number;
    name: string;
    is_active: boolean;
    employees_count: number;
}

interface EmployeeRow {
    id: number;
    lastname: string;
    firstname: string;
    fio: string;
    department_id: number | null;
    department: string | null;
    is_active: boolean;
}

interface PeriodRow {
    id: number;
    label: string;
    years: number | null;
    is_permanent: boolean;
}

interface Props {
    users: UserRow[];
    departments: DepartmentRow[];
    employees: EmployeeRow[];
    periods: PeriodRow[];
    params: { org_name: string; org_responsible: string; logo_url: string | null };
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900';
const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnPrimary =
    'inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60';
const btnGhost =
    'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';
const errCls = 'mt-1 text-xs text-red-600 dark:text-red-400';
const tabs = ['Пользователи', 'Справочники', 'Параметры'];

function UserCard({ user }: { user: UserRow }) {
    const form = useForm({ name: user.name, login: user.login, is_active: user.is_active });
    const password = useForm({ password: '' });

    return (
        <div className="border-b border-slate-100 py-3 last:border-0 dark:border-slate-800">
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(`/admin/settings/users/${user.id}`, { preserveScroll: true });
                }}
                className="flex flex-wrap items-end gap-2"
            >
                <div className="w-48">
                    <input
                        className={inputCls}
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        aria-label="Имя"
                    />
                </div>
                <div className="w-36">
                    <input
                        className={inputCls}
                        value={form.data.login}
                        onChange={(event) => form.setData('login', event.target.value)}
                        aria-label="Логин"
                    />
                </div>
                <label className="flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-300">
                    <input
                        type="checkbox"
                        className="h-4 w-4 rounded border-slate-300 text-blue-600"
                        checked={form.data.is_active}
                        onChange={(event) => form.setData('is_active', event.target.checked)}
                    />
                    активен
                </label>

                {user.is_admin && <span className="text-xs text-slate-400 dark:text-slate-500">админ</span>}

                <button type="submit" disabled={form.processing} className={btnGhost}>
                    <Save size={14} />
                    Сохранить
                </button>
            </form>
            {(form.errors.login || form.errors.name) && (
                <p className={errCls}>{form.errors.login ?? form.errors.name}</p>
            )}

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    password.post(`/admin/settings/users/${user.id}/password`, {
                        preserveScroll: true,
                        onSuccess: () => password.reset(),
                    });
                }}
                className="mt-2 flex flex-wrap items-center gap-2"
            >
                <input
                    type="password"
                    className={`${inputCls} w-48`}
                    placeholder="Новый пароль (мин. 8)"
                    value={password.data.password}
                    onChange={(event) => password.setData('password', event.target.value)}
                />
                <button type="submit" disabled={password.processing} className={btnGhost}>
                    Сбросить пароль
                </button>
                {password.errors.password && <span className={errCls}>{password.errors.password}</span>}
            </form>

            <p className="mt-1 text-xs text-slate-400 dark:text-slate-500">создан {user.created_at ?? '—'}</p>
        </div>
    );
}

function DepartmentRowForm({ department }: { department: DepartmentRow }) {
    const form = useForm({ name: department.name, is_active: department.is_active });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.put(`/admin/settings/departments/${department.id}`, { preserveScroll: true });
            }}
            className="flex flex-wrap items-center gap-2 border-b border-slate-100 py-2 last:border-0 dark:border-slate-800"
        >
            <input
                className={`${inputCls} max-w-xs`}
                value={form.data.name}
                onChange={(event) => form.setData('name', event.target.value)}
            />
            <label className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                <input
                    type="checkbox"
                    className="h-4 w-4 rounded border-slate-300 text-blue-600"
                    checked={form.data.is_active}
                    onChange={(event) => form.setData('is_active', event.target.checked)}
                />
                активен
            </label>
            <span className="text-xs text-slate-400 dark:text-slate-500">{department.employees_count} сотр.</span>
            <button type="submit" className="rounded p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                <Save size={14} />
            </button>
            {form.errors.name && <span className={errCls}>{form.errors.name}</span>}
        </form>
    );
}

function EmployeeRowForm({
    employee,
    departments,
}: {
    employee: EmployeeRow;
    departments: DepartmentRow[];
}) {
    const form = useForm({
        lastname: employee.lastname,
        firstname: employee.firstname,
        department_id: employee.department_id ? String(employee.department_id) : '',
        is_active: employee.is_active,
    });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.put(`/admin/settings/employees/${employee.id}`, { preserveScroll: true });
            }}
            className="flex flex-wrap items-center gap-2 border-b border-slate-100 py-2 last:border-0 dark:border-slate-800"
        >
            <input
                className={`${inputCls} w-40`}
                value={form.data.lastname}
                onChange={(event) => form.setData('lastname', event.target.value)}
                aria-label="Фамилия"
            />
            <input
                className={`${inputCls} w-48`}
                value={form.data.firstname}
                onChange={(event) => form.setData('firstname', event.target.value)}
                aria-label="Имя, отчество"
            />
            <select
                className={`${inputCls} w-56`}
                value={form.data.department_id}
                onChange={(event) => form.setData('department_id', event.target.value)}
            >
                <option value="">Без отдела</option>
                {departments.map((department) => (
                    <option key={department.id} value={department.id}>
                        {department.name}
                    </option>
                ))}
            </select>
            <label className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                <input
                    type="checkbox"
                    className="h-4 w-4 rounded border-slate-300 text-blue-600"
                    checked={form.data.is_active}
                    onChange={(event) => form.setData('is_active', event.target.checked)}
                />
                активен
            </label>
            <button type="submit" className="rounded p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                <Save size={14} />
            </button>
            <button
                type="button"
                onClick={() => {
                    if (window.confirm(`Удалить сотрудника ${employee.fio}?`)) {
                        form.delete(`/admin/settings/employees/${employee.id}`, { preserveScroll: true });
                    }
                }}
                className="rounded p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40"
            >
                <Trash2 size={14} />
            </button>
        </form>
    );
}

export default function SettingsIndex({ users, departments, employees, periods, params }: Props) {
    const [tab, setTab] = useState(0);

    const newUser = useForm({ name: '', login: '', password: '', is_active: true });
    const newDepartment = useForm({ name: '', sort_order: 0 });
    const newEmployee = useForm({ lastname: '', firstname: '', department_id: '' });
    const newPeriod = useForm({ label: '', years: 5, is_permanent: false });
    const settings = useForm({ org_name: params.org_name, org_responsible: params.org_responsible });
    const logo = useForm({ logo: null as File | null });

    return (
        <AdminLayout>
            <Head title="Настройки" />

            <div className="mb-4">
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Настройки</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">
                    Пользователи, справочники и параметры документов.
                </p>
            </div>

            <div className="mb-4 flex gap-1 border-b border-slate-200 dark:border-slate-800">
                {tabs.map((title, index) => (
                    <button
                        key={title}
                        type="button"
                        onClick={() => setTab(index)}
                        className={`-mb-px border-b-2 px-4 py-2 text-sm font-medium transition ${
                            tab === index
                                ? 'border-blue-600 text-blue-700 dark:text-blue-400'
                                : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'
                        }`}
                    >
                        {title}
                    </button>
                ))}
            </div>

            {tab === 0 && (
                <div className={cardCls}>
                    <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Пользователи ({users.length})
                    </h2>

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            newUser.post('/admin/settings/users', {
                                preserveScroll: true,
                                onSuccess: () => newUser.reset(),
                            });
                        }}
                        className="mb-4 flex flex-wrap items-end gap-2 rounded-lg bg-slate-50 p-3 dark:bg-slate-800/50"
                    >
                        <input
                            className={`${inputCls} w-52`}
                            placeholder="Имя"
                            value={newUser.data.name}
                            onChange={(event) => newUser.setData('name', event.target.value)}
                        />
                        <input
                            className={`${inputCls} w-36`}
                            placeholder="Логин"
                            value={newUser.data.login}
                            onChange={(event) => newUser.setData('login', event.target.value)}
                        />
                        <input
                            type="password"
                            className={`${inputCls} w-44`}
                            placeholder="Пароль (мин. 8)"
                            value={newUser.data.password}
                            onChange={(event) => newUser.setData('password', event.target.value)}
                        />
                        <button type="submit" disabled={newUser.processing} className={btnPrimary}>
                            <UserPlus size={14} />
                            Добавить
                        </button>
                        {(newUser.errors.login || newUser.errors.password || newUser.errors.name) && (
                            <span className={errCls}>
                                {newUser.errors.login ?? newUser.errors.password ?? newUser.errors.name}
                            </span>
                        )}
                    </form>

                    {users.map((user) => (
                        <UserCard key={user.id} user={user} />
                    ))}
                </div>
            )}

            {tab === 1 && (
                <div className="grid gap-4 lg:grid-cols-2">
                    <div className={cardCls}>
                        <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            Отделы ({departments.length})
                        </h2>

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                newDepartment.post('/admin/settings/departments', {
                                    preserveScroll: true,
                                    onSuccess: () => newDepartment.reset(),
                                });
                            }}
                            className="mb-3 flex flex-wrap gap-2"
                        >
                            <input
                                className={`${inputCls} max-w-xs`}
                                placeholder="Название отдела"
                                value={newDepartment.data.name}
                                onChange={(event) => newDepartment.setData('name', event.target.value)}
                            />
                            <button type="submit" className={btnPrimary}>
                                Добавить
                            </button>
                            {newDepartment.errors.name && <span className={errCls}>{newDepartment.errors.name}</span>}
                        </form>

                        {departments.map((department) => (
                            <DepartmentRowForm key={department.id} department={department} />
                        ))}
                    </div>

                    <div className={cardCls}>
                        <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            Сроки хранения ({periods.length})
                        </h2>

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                newPeriod.post('/admin/settings/periods', {
                                    preserveScroll: true,
                                    onSuccess: () => newPeriod.reset(),
                                });
                            }}
                            className="mb-3 flex flex-wrap items-end gap-2"
                        >
                            <input
                                className={`${inputCls} w-32`}
                                placeholder="Название"
                                value={newPeriod.data.label}
                                onChange={(event) => newPeriod.setData('label', event.target.value)}
                            />
                            <input
                                type="number"
                                min={1}
                                className={`${inputCls} w-20`}
                                value={newPeriod.data.years}
                                disabled={newPeriod.data.is_permanent}
                                onChange={(event) => newPeriod.setData('years', Number(event.target.value))}
                            />
                            <label className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300 text-blue-600"
                                    checked={newPeriod.data.is_permanent}
                                    onChange={(event) => newPeriod.setData('is_permanent', event.target.checked)}
                                />
                                постоянно
                            </label>
                            <button type="submit" className={btnPrimary}>
                                Добавить
                            </button>
                            {newPeriod.errors.years && <span className={errCls}>{newPeriod.errors.years}</span>}
                        </form>

                        <ul className="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {periods.map((period) => (
                                <li key={period.id} className="flex items-center justify-between py-2">
                                    <span>{period.label}</span>
                                    <span className="flex items-center gap-3 text-xs text-slate-400 dark:text-slate-500">
                                        {period.is_permanent ? 'постоянно' : `${period.years} лет`}
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (window.confirm(`Удалить срок «${period.label}»?`)) {
                                                    newPeriod.delete(`/admin/settings/periods/${period.id}`, {
                                                        preserveScroll: true,
                                                    });
                                                }
                                            }}
                                            className="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40"
                                        >
                                            <Trash2 size={13} />
                                        </button>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className={`${cardCls} lg:col-span-2`}>
                        <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            Сотрудники ({employees.length})
                        </h2>

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                newEmployee.post('/admin/settings/employees', {
                                    preserveScroll: true,
                                    onSuccess: () => newEmployee.reset(),
                                });
                            }}
                            className="mb-3 flex flex-wrap gap-2"
                        >
                            <input
                                className={`${inputCls} w-40`}
                                placeholder="Фамилия"
                                value={newEmployee.data.lastname}
                                onChange={(event) => newEmployee.setData('lastname', event.target.value)}
                            />
                            <input
                                className={`${inputCls} w-52`}
                                placeholder="Имя, отчество"
                                value={newEmployee.data.firstname}
                                onChange={(event) => newEmployee.setData('firstname', event.target.value)}
                            />
                            <select
                                className={`${inputCls} w-56`}
                                value={newEmployee.data.department_id}
                                onChange={(event) => newEmployee.setData('department_id', event.target.value)}
                            >
                                <option value="">Без отдела</option>
                                {departments.map((department) => (
                                    <option key={department.id} value={department.id}>
                                        {department.name}
                                    </option>
                                ))}
                            </select>
                            <button type="submit" className={btnPrimary}>
                                Добавить
                            </button>
                        </form>

                        {employees.map((employee) => (
                            <EmployeeRowForm key={employee.id} employee={employee} departments={departments} />
                        ))}
                    </div>
                </div>
            )}

            {tab === 2 && (
                <div className="grid gap-4 lg:grid-cols-2">
                    <div className={cardCls}>
                        <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            Реквизиты для документов
                        </h2>

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                settings.put('/admin/settings/params', { preserveScroll: true });
                            }}
                            className="space-y-3"
                        >
                            <div>
                                <label className="mb-1 block text-xs text-slate-500 dark:text-slate-400" htmlFor="org_name">
                                    Название организации
                                </label>
                                <input
                                    id="org_name"
                                    className={inputCls}
                                    value={settings.data.org_name}
                                    onChange={(event) => settings.setData('org_name', event.target.value)}
                                />
                                {settings.errors.org_name && <p className={errCls}>{settings.errors.org_name}</p>}
                            </div>

                            <div>
                                <label
                                    className="mb-1 block text-xs text-slate-500 dark:text-slate-400"
                                    htmlFor="org_responsible"
                                >
                                    Ответственный (для подписи)
                                </label>
                                <input
                                    id="org_responsible"
                                    className={inputCls}
                                    value={settings.data.org_responsible}
                                    onChange={(event) => settings.setData('org_responsible', event.target.value)}
                                />
                            </div>

                            <button type="submit" disabled={settings.processing} className={btnPrimary}>
                                <Save size={14} />
                                Сохранить
                            </button>
                        </form>
                    </div>

                    <div className={cardCls}>
                        <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">Логотип</h2>

                        {params.logo_url ? (
                            <img
                                src={`${params.logo_url}?v=${Date.now()}`}
                                alt="Логотип"
                                className="mb-3 max-h-24 rounded border border-slate-200 bg-white p-2 dark:border-slate-700"
                            />
                        ) : (
                            <p className="mb-3 text-sm text-slate-500 dark:text-slate-400">Логотип не загружен.</p>
                        )}

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                logo.post('/admin/settings/logo', { forceFormData: true, preserveScroll: true });
                            }}
                            className="space-y-2"
                        >
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/svg+xml"
                                onChange={(event) => logo.setData('logo', event.target.files?.[0] ?? null)}
                                className="block w-full text-xs text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2 file:py-1.5 file:text-xs dark:text-slate-300 dark:file:bg-slate-800"
                            />
                            {logo.errors.logo && <p className={errCls}>{logo.errors.logo}</p>}
                            <button type="submit" disabled={logo.processing} className={btnGhost}>
                                <Upload size={14} />
                                Загрузить
                            </button>
                        </form>

                        <p className="mt-3 text-xs text-slate-400 dark:text-slate-500">
                            Логотип подставляется в шапку PDF-документов. Бланки заявки и акта формируются
                            программно по типовому образцу.
                        </p>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
