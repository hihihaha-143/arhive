import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface ActRow {
    id: number;
    number: string;
    date: string | null;
    cases_count: number;
    author: string | null;
    created_at: string | null;
}

const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';

export default function Acts({ acts }: { acts: ActRow[] }) {
    return (
        <AdminLayout>
            <Head title="Акты об уничтожении" />

            <div className="mb-4">
                <Link
                    href="/admin/destruction"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К списку «К уничтожению»
                </Link>
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Акты об уничтожении</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">Всего: {acts.length}</p>
            </div>

            <div className={cardCls}>
                {acts.length === 0 ? (
                    <p className="text-sm text-slate-500 dark:text-slate-400">Актов пока нет.</p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead className="text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                            <tr>
                                <th className="py-2 pr-3 font-semibold">Номер</th>
                                <th className="py-2 pr-3 font-semibold">Дата</th>
                                <th className="py-2 pr-3 font-semibold">Ед. хранения</th>
                                <th className="py-2 pr-3 font-semibold">Кто сформировал</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {acts.map((act) => (
                                <tr key={act.id}>
                                    <td className="py-2 pr-3">
                                        <Link
                                            href={`/admin/destruction/acts/${act.id}`}
                                            className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                                        >
                                            {act.number}
                                        </Link>
                                    </td>
                                    <td className="py-2 pr-3">{act.date}</td>
                                    <td className="py-2 pr-3">{act.cases_count}</td>
                                    <td className="py-2 pr-3 text-slate-500 dark:text-slate-400">
                                        {act.author ?? '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>
        </AdminLayout>
    );
}
