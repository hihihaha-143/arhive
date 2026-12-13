import { Head } from '@inertiajs/react';
import { Construction } from 'lucide-react';
import { AdminLayout } from '../../Layouts/AdminLayout';

interface Props {
    title: string;
    lead: string;
    stage: string;
}

export default function Placeholder({ title, lead, stage }: Props) {
    return (
        <AdminLayout>
            <Head title={title} />

            <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">{title}</h1>

            <div className="mt-4 flex items-start gap-3 rounded-xl border border-dashed border-slate-300 bg-white p-6 dark:border-slate-700 dark:bg-slate-900">
                <Construction className="mt-0.5 shrink-0 text-slate-400 dark:text-slate-500" size={22} />
                <div>
                    <p className="text-sm text-slate-700 dark:text-slate-300">{lead}</p>
                    <p className="mt-1 text-xs uppercase tracking-wide text-slate-400 dark:text-slate-500">
                        Появится в {stage}
                    </p>
                </div>
            </div>
        </AdminLayout>
    );
}
