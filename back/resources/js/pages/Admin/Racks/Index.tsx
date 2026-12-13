import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Save, Trash2 } from 'lucide-react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface Shelf {
    id: number;
    level: number;
    code: string;
    boxes_count: number;
}

interface Rack {
    id: number;
    code: string;
    name: string;
    sort_order: number;
    shelves_count: number;
    boxes_count: number;
    shelves: Shelf[];
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900';
const cardCls = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnPrimary =
    'inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60';
const btnGhost =
    'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';
const errCls = 'text-xs text-red-600 dark:text-red-400';

function RackNameForm({ rack }: { rack: Rack }) {
    const { data, setData, put, processing, errors } = useForm({ name: rack.name });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                put(`/admin/racks/${rack.id}`, { preserveScroll: true });
            }}
            className="flex flex-wrap items-center gap-2"
        >
            <span className="rounded bg-slate-100 px-2 py-1 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                {rack.code}
            </span>
            <input
                className={`${inputCls} max-w-xs`}
                value={data.name}
                onChange={(event) => setData('name', event.target.value)}
                aria-label={`Название стеллажа ${rack.code}`}
            />
            <button type="submit" disabled={processing} className={btnGhost}>
                <Save size={14} />
                Сохранить
            </button>
            {errors.name && <span className={errCls}>{errors.name}</span>}
        </form>
    );
}

function ShelfRow({ shelf, onDelete }: { shelf: Shelf; onDelete: (shelf: Shelf) => void }) {
    const { data, setData, put, processing, errors } = useForm({ level: shelf.level, code: shelf.code });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                put(`/admin/shelves/${shelf.id}`, { preserveScroll: true });
            }}
            className="flex flex-wrap items-center gap-2 border-b border-slate-100 py-2 last:border-0 dark:border-slate-800"
        >
            <input
                type="number"
                min={1}
                className={`${inputCls} w-20`}
                value={data.level}
                onChange={(event) => setData('level', Number(event.target.value))}
                aria-label="Уровень"
            />
            <input
                className={`${inputCls} w-28`}
                value={data.code}
                onChange={(event) => setData('code', event.target.value)}
                aria-label="Код полки"
            />
            <span className="text-xs text-slate-400 dark:text-slate-500">{shelf.boxes_count} кор.</span>

            <button type="submit" disabled={processing} className="rounded p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-blue-600 dark:hover:bg-slate-800">
                <Save size={14} />
            </button>
            <button
                type="button"
                onClick={() => onDelete(shelf)}
                className="rounded p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40"
                title="Удалить полку"
            >
                <Trash2 size={14} />
            </button>

            {(errors.level || errors.code) && (
                <span className={errCls}>{errors.level ?? errors.code}</span>
            )}
        </form>
    );
}

function AddShelfForm({ rackId }: { rackId: number }) {
    const { data, setData, post, processing, errors, reset } = useForm({ level: '', code: '' });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                post(`/admin/racks/${rackId}/shelves`, {
                    preserveScroll: true,
                    onSuccess: () => reset(),
                });
            }}
            className="mt-2 flex flex-wrap items-center gap-2"
        >
            <input
                type="number"
                min={1}
                placeholder="Уровень"
                className={`${inputCls} w-24`}
                value={data.level}
                onChange={(event) => setData('level', event.target.value)}
            />
            <input
                placeholder="Код, например A-5"
                className={`${inputCls} w-36`}
                value={data.code}
                onChange={(event) => setData('code', event.target.value)}
            />
            <button type="submit" disabled={processing} className={btnPrimary}>
                <Plus size={14} />
                Полка
            </button>
            {(errors.level || errors.code) && <span className={errCls}>{errors.level ?? errors.code}</span>}
        </form>
    );
}

export default function RacksIndex({ racks }: { racks: Rack[] }) {
    const removeShelf = (shelf: Shelf) => {
        if (!window.confirm(`Удалить полку ${shelf.code}?`)) {
            return;
        }

        router.delete(`/admin/shelves/${shelf.id}`, { preserveScroll: true });
    };

    return (
        <AdminLayout>
            <Head title="Стеллажи и полки" />

            <div className="mb-4">
                <Link
                    href="/admin/storage"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К схеме хранения
                </Link>
                <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Стеллажи и полки</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400">
                    Названия стеллажей, уровни и коды полок. Полку с коробками удалить нельзя.
                </p>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                {racks.map((rack) => (
                    <div key={rack.id} className={cardCls}>
                        <div className="mb-3 flex items-center justify-between">
                            <RackNameForm rack={rack} />
                            <span className="text-xs text-slate-400 dark:text-slate-500">
                                {rack.shelves_count} полок · {rack.boxes_count} коробок
                            </span>
                        </div>

                        <div>
                            {rack.shelves.map((shelf) => (
                                <ShelfRow key={shelf.id} shelf={shelf} onDelete={removeShelf} />
                            ))}
                        </div>

                        <AddShelfForm rackId={rack.id} />
                    </div>
                ))}
            </div>
        </AdminLayout>
    );
}
