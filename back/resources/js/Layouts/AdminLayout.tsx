import { Link, router, usePage } from '@inertiajs/react';
import { Archive, BookOpenCheck, FileText, LayoutDashboard, LogOut, PackageOpen, ScrollText, Settings, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { ThemeToggle } from '../Components/ThemeToggle';
import type { SharedProps } from '../types';

const nav = [
    { href: '/admin', label: 'Дашборд', icon: LayoutDashboard, exact: true },
    { href: '/admin/requests', label: 'Заявки', icon: FileText },
    { href: '/admin/cases', label: 'Дела', icon: Archive },
    { href: '/admin/storage', label: 'Хранение', icon: PackageOpen },
    { href: '/admin/loans', label: 'Выдачи', icon: BookOpenCheck },
    { href: '/admin/destruction', label: 'Уничтожение', icon: Trash2 },
    { href: '/admin/reports', label: 'Отчёты', icon: ScrollText },
    { href: '/admin/settings', label: 'Настройки', icon: Settings },
];

export function AdminLayout({ children }: { children: ReactNode }) {
    const page = usePage<SharedProps>();
    const { url } = page;
    const user = page.props.auth?.user;
    const flash = page.props.flash ?? {};
    const newRequests = (page.props as { requests_new_count?: number }).requests_new_count ?? 0;

    const isActive = (href: string, exact?: boolean) =>
        exact ? url === href || url.startsWith(`${href}?`) : url.startsWith(href);

    return (
        <div className="min-h-screen bg-slate-100 dark:bg-slate-950">
            <header className="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
                    <Link
                        href="/admin"
                        className="flex items-center gap-2 text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100"
                    >
                        <Archive size={18} className="text-blue-600 dark:text-blue-400" />
                        Архив личных дел
                    </Link>

                    <nav className="order-3 flex w-full flex-wrap items-center gap-1 sm:order-none sm:w-auto">
                        {nav.map((item) => {
                            const Icon = item.icon;

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className={`flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                                        isActive(item.href, item.exact)
                                            ? 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300'
                                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    <Icon size={15} />
                                    {item.label}
                                    {item.href === '/admin/requests' && newRequests > 0 && (
                                        <span className="ml-0.5 rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                                            {newRequests}
                                        </span>
                                    )}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="ml-auto flex items-center gap-2">
                        <span className="hidden text-sm text-slate-500 sm:inline dark:text-slate-400">
                            {user?.name}
                        </span>

                        <ThemeToggle />

                        <button
                            type="button"
                            onClick={() => router.post('/logout')}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <LogOut size={15} />
                            Выйти
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-6">
                {flash.success && (
                    <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}
                {flash.error && (
                    <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200">
                        {flash.error}
                    </div>
                )}

                {children}
            </main>
        </div>
    );
}
