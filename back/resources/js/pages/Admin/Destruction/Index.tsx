import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { AlertTriangle, CheckCircle2, FileSpreadsheet, FileText, FileX2 } from 'lucide-react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface Volume {
    id: number;
    volume_no: number;
    display_number: string;
    place: string;
    archived_at: string | null;
    retention_years: number | null;
    destroy_after: string | null;
    status: string;
    status_label: string;
}

interface Group {
    case_number: string;
    employee_fio: string;
    destroy_after: string | null;
    days_overdue: number;
    pages: number | null;
    can_destroy: boolean;
    blockers: string[];
    volumes: Volume[];
}

interface Props {
    year: number;
    years: number[];
    groups: Group[];
    stats: { groups: number; volumes: number; ready: number; pages: number };
}

const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnGhost =
    'inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-white dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';
const inputCls =
    'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100';

export default function DestructionIndex({ year, years, groups, stats }: Props) {
    const [selected, setSelected] = useState<string[]>([]);

    const toggle = (caseNumber: string) => {
        setSelected((current) =>
            current.includes(caseNumber) ? current.filter((item) => item !== caseNumber) : [...current, caseNumber],
        );
    };

    const createAct = () => {
        if (selected.length === 0) return;

        if (!window.confirm(`Сформировать акт по ${selected.length} делам? Дела будут помечены как уничтоженные.`)) {
            return;
        }

        router.post('/admin/destruction/acts', { case_numbers: selected, year });
    };

    return (
        <AdminLayout>
            <Head title="Уничтожение" />

            <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Уничтожение</h1>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                        Список формируется в конце года: дела, у которых срок истёк в {year} году.
                    </p>
                    {selected.length > 0 && (
                        <button
                            type="button"
                            onClick={createAct}
                            className="mt-2 inline-flex items-center gap-2 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-700"
                        >
                            <FileX2 size={15} />
                            Сформировать акт ({selected.length})
                        </button>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <a className={btnGhost} href="/admin/destruction/acts">
                        <FileX2 size={15} />
                        Акты
                    </a>

                    <select
                        className={inputCls}
                        value={year}
                        onChange={(event) => router.get('/admin/destruction', { year: event.target.value }, { preserveState: true })}
                    >
                        {years.map((option) => (
                            <option key={option} value={option}>
                                {option} год
                            </option>
                        ))}
                    </select>

                    <a className={btnGhost} href={`/admin/destruction/export?year=${year}&format=xlsx`}>
                        <FileSpreadsheet size={15} />
                        Excel
                    </a>
                    <a className={btnGhost} href={`/admin/destruction/export?year=${year}&format=docx`}>
                        <FileText size={15} />
                        Word
                    </a>
                    <a className={btnGhost} href={`/admin/destruction/export?year=${year}&format=pdf`}>
                        <FileText size={15} />
                        PDF
                    </a>
                </div>
            </div>

            <div className="mb-4 grid gap-3 sm:grid-cols-4">
                {[
                    { label: 'Номеров дел', value: stats.groups },
                    { label: 'Томов', value: stats.volumes },
                    { label: 'Готово к акту', value: stats.ready },
                    { label: 'Страниц', value: stats.pages },
                ].map((item) => (
                    <div key={item.label} className={cardCls}>
                        <p className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">{item.label}</p>
                        <p className="mt-1 text-2xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{item.value}</p>
                    </div>
                ))}
            </div>

            {groups.length === 0 ? (
                <div className={`${cardCls} text-sm text-slate-500 dark:text-slate-400`}>
                    В {year} году уничтожать нечего: нет дел с истёкшим сроком.
                </div>
            ) : (
                <div className="space-y-3">
                    {groups.map((group) => (
                        <div key={group.case_number} className={cardCls}>
                            <div className="mb-2 flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h2 className="text-sm font-bold text-slate-900 dark:text-slate-100">
                                        Дело {group.case_number}
                                        {group.volumes.length > 1 && (
                                            <span className="ml-2 text-xs font-normal text-slate-400 dark:text-slate-500">
                                                {group.volumes.length} тома
                                            </span>
                                        )}
                                    </h2>
                                    <p className="text-sm text-slate-500 dark:text-slate-400">{group.employee_fio}</p>
                                </div>

                                <div className="flex flex-wrap items-center gap-2 text-xs">
                                    <label className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                        <input
                                            type="checkbox"
                                            className="h-4 w-4 rounded border-slate-300 text-red-600"
                                            checked={selected.includes(group.case_number)}
                                            disabled={!group.can_destroy}
                                            onChange={() => toggle(group.case_number)}
                                        />
                                        в акт
                                    </label>
                                    {group.days_overdue > 0 && (
                                        <span className="rounded-full bg-red-100 px-2 py-0.5 font-medium text-red-700 dark:bg-red-950/50 dark:text-red-300">
                                            просрочено на {group.days_overdue} дн.
                                        </span>
                                    )}
                                    <span className="text-slate-500 dark:text-slate-400">
                                        срок до {group.destroy_after ?? '—'}
                                    </span>
                                    {group.can_destroy ? (
                                        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            <CheckCircle2 size={12} /> комплект готов
                                        </span>
                                    ) : (
                                        <span className="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                            <AlertTriangle size={12} /> нельзя
                                        </span>
                                    )}
                                </div>
                            </div>

                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                    <tr>
                                        <th className="py-1.5 pr-3 font-semibold">Том</th>
                                        <th className="py-1.5 pr-3 font-semibold">Место</th>
                                        <th className="py-1.5 pr-3 font-semibold">Архив</th>
                                        <th className="py-1.5 pr-3 font-semibold">Срок</th>
                                        <th className="py-1.5 pr-3 font-semibold">Уничтожить после</th>
                                        <th className="py-1.5 pr-3 font-semibold">Статус</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                    {group.volumes.map((volume) => (
                                        <tr key={volume.id}>
                                            <td className="py-1.5 pr-3 font-medium text-slate-900 dark:text-slate-100">
                                                т. {volume.volume_no}
                                            </td>
                                            <td className="py-1.5 pr-3">{volume.place}</td>
                                            <td className="py-1.5 pr-3">{volume.archived_at ?? '—'}</td>
                                            <td className="py-1.5 pr-3">{volume.retention_years ?? '—'} лет</td>
                                            <td className="py-1.5 pr-3">{volume.destroy_after ?? '—'}</td>
                                            <td className="py-1.5 pr-3">{volume.status_label}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>

                            {group.blockers.length > 0 && (
                                <ul className="mt-2 list-disc pl-5 text-xs text-amber-700 dark:text-amber-300">
                                    {group.blockers.map((blocker) => (
                                        <li key={blocker}>{blocker}</li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    ))}
                </div>
            )}

            <p className="mt-4 text-xs text-slate-400 dark:text-slate-500">
                Акт формируется только на готовые комплекты целиком; после акта дела помечаются уничтоженными,
                а печатная форма берётся из снапшота.
            </p>
        </AdminLayout>
    );
}
