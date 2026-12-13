import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { FilePlus2, LogIn } from 'lucide-react';
import { RequestModal } from '../../Components/RequestModal';
import { ThemeToggle } from '../../Components/ThemeToggle';
import type { DepartmentOption, EmployeeOption } from '../../types';

interface Props {
    departments: DepartmentOption[];
    employees: EmployeeOption[];
    defaults: { needed_until: string };
}

export default function Login({ departments, employees, defaults }: Props) {
    // Ссылка /#request открывает модалку сразу — удобно для сотрудников.
    const [modalOpen, setModalOpen] = useState(() => window.location.hash === '#request');
    const { data, setData, post, processing, errors, reset } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/login', {
            onFinish: () => reset('password'),
        });
    };

    return (
        <>
            <Head title="Вход" />

            <div className="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
                <div className="absolute right-4 top-4">
                    <ThemeToggle />
                </div>

                <div className="w-full max-w-md">
                    <div className="mb-6 text-center">
                        <h1 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                            Архив личных дел
                        </h1>
                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">Учёт и выдача дел архива</p>
                    </div>

                    <div className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                        <h2 className="text-base font-semibold text-slate-900 dark:text-slate-100">
                            Вход для администратора
                        </h2>

                        <form onSubmit={submit} className="mt-4 space-y-4">
                            <div>
                                <label
                                    className="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300"
                                    htmlFor="login"
                                >
                                    Логин
                                </label>
                                <input
                                    id="login"
                                    className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900"
                                    value={data.login}
                                    onChange={(event) => setData('login', event.target.value)}
                                    autoComplete="username"
                                    autoFocus
                                    required
                                />
                                {errors.login && (
                                    <p className="mt-1 text-xs text-red-600 dark:text-red-400">{errors.login}</p>
                                )}
                            </div>

                            <div>
                                <label
                                    className="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300"
                                    htmlFor="password"
                                >
                                    Пароль
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900"
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    autoComplete="current-password"
                                    required
                                />
                                {errors.password && (
                                    <p className="mt-1 text-xs text-red-600 dark:text-red-400">{errors.password}</p>
                                )}
                            </div>

                            <label className="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300 text-blue-600 dark:border-slate-600 dark:bg-slate-950"
                                    checked={data.remember}
                                    onChange={(event) => setData('remember', event.target.checked)}
                                />
                                Запомнить меня
                            </label>

                            <button
                                type="submit"
                                disabled={processing}
                                className="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60 dark:bg-blue-600 dark:hover:bg-blue-700"
                            >
                                <LogIn size={16} />
                                Войти
                            </button>
                        </form>
                    </div>

                    <div className="my-5 flex items-center gap-3 text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                        <span className="h-px flex-1 bg-slate-300 dark:bg-slate-700" />
                        или
                        <span className="h-px flex-1 bg-slate-300 dark:bg-slate-700" />
                    </div>

                    <div className="rounded-2xl border border-dashed border-blue-300 bg-blue-50/60 p-6 text-center dark:border-blue-800 dark:bg-blue-950/40">
                        <p className="text-sm text-slate-600 dark:text-slate-300">
                            Подать заявку на выдачу дела может любой сотрудник — без входа и регистрации.
                        </p>
                        <button
                            type="button"
                            onClick={() => setModalOpen(true)}
                            className="mt-4 inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                        >
                            <FilePlus2 size={16} />
                            Оставить заявку
                        </button>

                        <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                            Нужен бланк для начальства?{' '}
                            <a href="/blank?format=docx" className="underline hover:text-blue-600 dark:hover:text-blue-400">
                                Word
                            </a>{' '}
                            ·{' '}
                            <a href="/blank?format=pdf" className="underline hover:text-blue-600 dark:hover:text-blue-400">
                                PDF
                            </a>
                        </p>
                    </div>
                </div>
            </div>

            <RequestModal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                departments={departments}
                employees={employees}
                defaultNeededUntil={defaults.needed_until}
            />
        </>
    );
}
