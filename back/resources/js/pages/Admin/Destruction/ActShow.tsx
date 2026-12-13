import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface Item {
    case_number: string;
    volume_no: number;
    employee_fio: string;
    archived_at: string | null;
    retention_years: number | null;
    retention_basis: string | null;
    destroy_after: string | null;
    pages_count: number | null;
    box_code: string | null;
}

interface Props {
    act: { id: number; number: string; date: string | null; author: string | null; items: Item[] };
}

const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnGhost =
    'inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

export default function ActShow({ act }: Props) {
    return (
        <AdminLayout>
            <Head title={`Акт ${act.number}`} />

            <div className="mb-4">
                <Link
                    href="/admin/destruction/acts"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К списку актов
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">{act.number}</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400">
                            от {act.date} · {act.items.length} ед. хранения {act.author ? `· ${act.author}` : ''}
                        </p>
                    </div>

                    <div className="flex gap-2">
                        <a className={btnGhost} href={`/admin/destruction/acts/${act.id}/download?format=docx`}>
                            <FileText size={15} />
                            Word
                        </a>
                        <a className={btnGhost} href={`/admin/destruction/acts/${act.id}/download?format=pdf`}>
                            <FileText size={15} />
                            PDF
                        </a>
                    </div>
                </div>
            </div>

            <div className={cardCls}>
                <h2 className="mb-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    Состав акта (снапшот на момент формирования)
                </h2>

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                            <tr>
                                <th className="py-1.5 pr-3 font-semibold">Дело</th>
                                <th className="py-1.5 pr-3 font-semibold">Том</th>
                                <th className="py-1.5 pr-3 font-semibold">ФИО</th>
                                <th className="py-1.5 pr-3 font-semibold">Архив</th>
                                <th className="py-1.5 pr-3 font-semibold">Срок</th>
                                <th className="py-1.5 pr-3 font-semibold">Уничтожить после</th>
                                <th className="py-1.5 pr-3 font-semibold">Стр.</th>
                                <th className="py-1.5 pr-3 font-semibold">Коробка</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {act.items.map((item, index) => (
                                <tr key={index}>
                                    <td className="py-1.5 pr-3 font-medium text-slate-900 dark:text-slate-100">
                                        {item.case_number}
                                    </td>
                                    <td className="py-1.5 pr-3">{item.volume_no}</td>
                                    <td className="py-1.5 pr-3">{item.employee_fio}</td>
                                    <td className="py-1.5 pr-3">{item.archived_at ?? '—'}</td>
                                    <td className="py-1.5 pr-3">{item.retention_years ?? 'постоянно'}</td>
                                    <td className="py-1.5 pr-3">{item.destroy_after ?? '—'}</td>
                                    <td className="py-1.5 pr-3">{item.pages_count ?? '—'}</td>
                                    <td className="py-1.5 pr-3">{item.box_code ?? '—'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <p className="mt-3 text-xs text-slate-400 dark:text-slate-500">
                    Печатная форма собирается из этого снапшота: последующие правки или удаление дел акт не меняют.
                </p>
            </div>
        </AdminLayout>
    );
}
