import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Archive, Boxes, PackageOpen } from 'lucide-react';
import { AdminLayout } from '../../Layouts/AdminLayout';

interface Stats {
    cases_total: number;
    cases_active: number;
    expiring_this_year: number;
    overdue: number;
    destroyed: number;
    requests_new: number;
    requests_total: number;
    boxes: number;
    boxes_on_floor: number;
    cases_without_place: number;
    users: number;
    issued_now: number;
    overdue_returns: number;
}

interface RackFill {
    id: number;
    code: string;
    name: string;
    boxes: number;
    cases: number;
    capacity_pages: number;
    pages: number;
    fill_percent: number;
}

interface NewRequest {
    id: number;
    number: string;
    applicant: string;
    department: string | null;
    case_description: string;
    created_at: string | null;
}

interface FloorBox {
    id: number;
    code: string;
    floor_note: string | null;
}

interface WithoutPlace {
    id: number;
    display_number: string;
    employee_fio: string;
}

interface Upcoming {
    id: number;
    display_number: string;
    employee_fio: string;
    destroy_after: string | null;
    days_left: number | null;
}

interface Props {
    stats: Stats;
    racks: RackFill[];
    newRequests: NewRequest[];
    floorBoxes: FloorBox[];
    withoutPlace: WithoutPlace[];
    upcomingDestruction: Upcoming[];
}

const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const sectionTitle = 'mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500';

function fillColor(percent: number): string {
    if (percent > 100) return 'bg-red-500';
    if (percent >= 70) return 'bg-amber-500';
    return 'bg-emerald-500';
}

export default function Dashboard({
    stats,
    racks,
    newRequests,
    floorBoxes,
    withoutPlace,
    upcomingDestruction,
}: Props) {
    const cards = [
        { label: 'Всего дел (томов)', value: stats.cases_total, accent: 'text-slate-900 dark:text-slate-100' },
        { label: 'На хранении', value: stats.cases_active, accent: 'text-slate-900 dark:text-slate-100' },
        { label: 'Истекает в этом году', value: stats.expiring_this_year, accent: 'text-amber-600 dark:text-amber-400' },
        { label: 'Просрочено', value: stats.overdue, accent: 'text-red-600 dark:text-red-400' },
        { label: 'Уничтожено', value: stats.destroyed, accent: 'text-slate-500 dark:text-slate-400' },
        { label: 'Выдано сейчас', value: stats.issued_now, accent: 'text-blue-600 dark:text-blue-400' },
        { label: 'Просрочено возвратов', value: stats.overdue_returns, accent: 'text-red-600 dark:text-red-400' },
    ];

    return (
        <AdminLayout>
            <Head title="Дашборд" />

            <div className="mb-4">
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Дашборд</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">
                    Коробок: {stats.boxes} · заявок: {stats.requests_total} · учётных записей: {stats.users}
                </p>
            </div>

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {cards.map((card) => (
                    <div key={card.label} className={cardCls}>
                        <p className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">{card.label}</p>
                        <p className={`mt-1 text-3xl font-bold tabular-nums ${card.accent}`}>{card.value}</p>
                    </div>
                ))}
            </div>

            <div className="mt-5 grid gap-4 lg:grid-cols-2">
                <div className={cardCls}>
                    <div className="mb-2 flex items-center justify-between">
                        <h2 className={sectionTitle}>Новые заявки ({stats.requests_new})</h2>
                        <Link href="/admin/requests?status=new" className="text-xs text-blue-700 hover:underline dark:text-blue-400">
                            все заявки →
                        </Link>
                    </div>

                    {newRequests.length === 0 ? (
                        <p className="text-sm text-slate-500 dark:text-slate-400">Новых заявок нет.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {newRequests.map((request) => (
                                <li key={request.id} className="py-2">
                                    <Link
                                        href={`/admin/requests/${request.id}`}
                                        className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                    >
                                        {request.number}
                                    </Link>
                                    <span className="ml-2 text-slate-900 dark:text-slate-100">{request.applicant}</span>
                                    <div className="text-xs text-slate-500 dark:text-slate-400">
                                        {request.case_description}
                                        {request.department ? ` · ${request.department}` : ''} · {request.created_at}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className={cardCls}>
                    <div className="mb-2 flex items-center justify-between">
                        <h2 className={sectionTitle}>Заполненность стеллажей</h2>
                        <Link href="/admin/storage" className="text-xs text-blue-700 hover:underline dark:text-blue-400">
                            схема хранения →
                        </Link>
                    </div>

                    <ul className="space-y-2">
                        {racks.map((rack) => (
                            <li key={rack.id} className="text-sm">
                                <div className="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                    <span className="font-medium text-slate-700 dark:text-slate-200">
                                        {rack.code} · {rack.name}
                                    </span>
                                    <span className="tabular-nums">
                                        {rack.pages} / {rack.capacity_pages} стр. · {rack.fill_percent}%
                                    </span>
                                </div>
                                <div className="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                    <div
                                        className={`h-full ${fillColor(rack.fill_percent)}`}
                                        style={{ width: `${Math.min(rack.fill_percent, 100)}%` }}
                                    />
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>

                <div className={cardCls}>
                    <h2 className={`${sectionTitle} flex items-center gap-1.5`}>
                        <PackageOpen size={14} />
                        Коробки на полу ({stats.boxes_on_floor})
                    </h2>
                    {floorBoxes.length === 0 ? (
                        <p className="text-sm text-slate-500 dark:text-slate-400">Все коробки на полках.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {floorBoxes.map((box) => (
                                <li key={box.id} className="flex justify-between gap-3 py-1.5">
                                    <Link
                                        href={`/admin/boxes/${box.id}`}
                                        className="font-medium text-slate-800 hover:text-blue-600 dark:text-slate-200 dark:hover:text-blue-400"
                                    >
                                        {box.code}
                                    </Link>
                                    <span className="text-right text-slate-500 dark:text-slate-400">
                                        {box.floor_note ?? '—'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className={cardCls}>
                    <h2 className={`${sectionTitle} flex items-center gap-1.5`}>
                        <Boxes size={14} />
                        Дела без места ({stats.cases_without_place})
                    </h2>
                    {withoutPlace.length === 0 ? (
                        <p className="text-sm text-slate-500 dark:text-slate-400">У всех дел указано место.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            {withoutPlace.map((item) => (
                                <li key={item.id} className="flex justify-between gap-3 py-1.5">
                                    <Link
                                        href={`/admin/cases/${item.id}`}
                                        className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                    >
                                        {item.display_number}
                                    </Link>
                                    <span className="text-right text-slate-500 dark:text-slate-400">{item.employee_fio}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className={`${cardCls} lg:col-span-2`}>
                    <div className="mb-2 flex items-center justify-between">
                        <h2 className={`${sectionTitle} flex items-center gap-1.5`}>
                            <AlertTriangle size={14} />
                            Ближайшие уничтожения (топ-10)
                        </h2>
                        <Link href="/admin/destruction" className="text-xs text-blue-700 hover:underline dark:text-blue-400">
                            к уничтожению →
                        </Link>
                    </div>

                    {upcomingDestruction.length === 0 ? (
                        <p className="text-sm text-slate-500 dark:text-slate-400">Нет дел с истекающим сроком.</p>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                <tr>
                                    <th className="py-1.5 pr-3 font-semibold">Дело</th>
                                    <th className="py-1.5 pr-3 font-semibold">ФИО</th>
                                    <th className="py-1.5 pr-3 font-semibold">Уничтожить после</th>
                                    <th className="py-1.5 pr-3 font-semibold">Осталось</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {upcomingDestruction.map((item) => (
                                    <tr key={item.id}>
                                        <td className="py-1.5 pr-3">
                                            <Link
                                                href={`/admin/cases/${item.id}`}
                                                className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                            >
                                                {item.display_number}
                                            </Link>
                                        </td>
                                        <td className="py-1.5 pr-3">{item.employee_fio}</td>
                                        <td className="py-1.5 pr-3">{item.destroy_after ?? '—'}</td>
                                        <td className="py-1.5 pr-3">
                                            {item.days_left !== null && item.days_left < 0 ? (
                                                <span className="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700 dark:bg-red-950/50 dark:text-red-300">
                                                    просрочено на {Math.abs(item.days_left)} дн.
                                                </span>
                                            ) : (
                                                <span className="text-slate-500 dark:text-slate-400">
                                                    {item.days_left ?? '—'} дн.
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
