import { Head } from '@inertiajs/react';
import { AdminLayout } from '../../Layouts/AdminLayout';

interface Stats {
    requests_new: number;
    requests_total: number;
    departments: number;
    employees: number;
    users: number;
}

const cards = [
    { key: 'requests_new', label: 'Новые заявки', accent: 'text-amber-600' },
    { key: 'requests_total', label: 'Заявок всего', accent: 'text-slate-900' },
    { key: 'departments', label: 'Отделов в справочнике', accent: 'text-slate-900' },
    { key: 'employees', label: 'Сотрудников', accent: 'text-slate-900' },
    { key: 'users', label: 'Учётных записей', accent: 'text-slate-900' },
] as const;

export default function Dashboard({ stats }: { stats: Stats }) {
    return (
        <AdminLayout>
            <Head title="Дашборд" />

            <div className="mb-5">
                <h1 className="text-xl font-bold text-slate-900">Дашборд</h1>
                <p className="text-sm text-slate-500">Каркас п.1: здесь появятся цифры по делам, срокам и выдачам.</p>
            </div>

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map((card) => (
                    <div key={card.key} className="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <p className="text-xs uppercase tracking-wide text-slate-400">{card.label}</p>
                        <p className={`mt-1 text-3xl font-bold tabular-nums ${card.accent}`}>{stats[card.key]}</p>
                    </div>
                ))}
            </div>

            <div className="mt-5 rounded-xl border border-dashed border-slate-300 bg-white p-5 text-sm text-slate-600">
                <p className="font-semibold text-slate-800">Что дальше</p>
                <p className="mt-1">
                    п.2 — миграции, модели и сидеры: 8 стеллажей × 4 полки, сроки хранения, реальные справочники.
                    Текущие отделы и сотрудники — временные, для проверки каркаса.
                </p>
            </div>
        </AdminLayout>
    );
}
