import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRightLeft, PackageMinus, Save, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface ShelfRef {
    id: number;
    code: string;
    level: number;
    rack_code: string | null;
}

interface BoxData {
    id: number;
    code: string;
    position: number;
    capacity_pages: number;
    status: string;
    status_label: string;
    floor_note: string | null;
    note: string | null;
    shelf: ShelfRef | null;
    cases_count: number;
    pages_count: number;
    fill_percent: number;
}

interface Props {
    box: BoxData;
    shelves: { id: number; label: string }[];
    otherBoxes: { id: number; code: string }[];
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900';
const labelCls = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
const cardCls =
    'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800';
const btnPrimary =
    'inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60';
const btnGhost =
    'inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';
const errCls = 'mt-1 text-xs text-red-600 dark:text-red-400';

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
    return (
        <div>
            <span className={labelCls}>{label}</span>
            {children}
            {error && <p className={errCls}>{error}</p>}
        </div>
    );
}

export default function BoxShow({ box, shelves, otherBoxes }: Props) {
    const [editOpen, setEditOpen] = useState(false);
    const [floorOpen, setFloorOpen] = useState(false);
    const [moveOpen, setMoveOpen] = useState(false);
    const [reassignOpen, setReassignOpen] = useState(false);
    const [reassignTo, setReassignTo] = useState('');

    const edit = useForm({
        code: box.code,
        capacity_pages: box.capacity_pages,
        note: box.note ?? '',
        shelf_id: box.shelf?.id ?? null as number | null,
        position: box.position,
    });

    const floor = useForm({ floor_note: box.floor_note ?? '' });

    const move = useForm({ shelf_id: box.shelf?.id ? String(box.shelf.id) : '' });

    const saveEdit = (event: React.FormEvent) => {
        event.preventDefault();
        edit.put(`/admin/boxes/${box.id}`, { preserveScroll: true, onSuccess: () => setEditOpen(false) });
    };

    const saveFloor = (event: React.FormEvent) => {
        event.preventDefault();
        floor.post(`/admin/boxes/${box.id}/floor`, {
            preserveScroll: true,
            onSuccess: () => {
                setFloorOpen(false);
            },
        });
    };

    const saveMove = (event: React.FormEvent) => {
        event.preventDefault();
        move.post(`/admin/boxes/${box.id}/shelf`, {
            preserveScroll: true,
            onSuccess: () => {
                setMoveOpen(false);
                setEditOpen(false);
            },
        });
    };

    const removeBox = () => {
        // В коробке есть дела — сначала выбираем, куда их перенести.
        if (box.cases_count > 0) {
            setReassignOpen(true);
            return;
        }

        if (!window.confirm('Вывести коробку из использования? Она останется в истории, но пропадёт из схемы.')) {
            return;
        }

        router.delete(`/admin/boxes/${box.id}`);
    };

    const removeWithReassign = () => {
        router.delete(`/admin/boxes/${box.id}`, {
            data: { reassign_to: reassignTo },
            onSuccess: () => setReassignOpen(false),
        });
    };

    const place = box.shelf
        ? `Стеллаж ${box.shelf.rack_code}, полка ${box.shelf.code}`
        : `На полу${box.floor_note ? `: ${box.floor_note}` : ''}`;

    return (
        <AdminLayout>
            <Head title={`Коробка ${box.code}`} />

            <div className="mb-4">
                <Link
                    href="/admin/storage"
                    className="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                >
                    <ArrowLeft size={14} />
                    К схеме хранения
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">{box.code}</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400">{place}</p>
                    </div>
                    <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        {box.status_label}
                    </span>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <div className={`${cardCls} lg:col-span-2`}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Содержимое</h2>

                    <div className="mb-3 flex items-center justify-between text-sm">
                        <span className="text-slate-500 dark:text-slate-400">
                            {box.cases_count} дел · {box.pages_count} из {box.capacity_pages} страниц
                        </span>
                        <span className="font-semibold tabular-nums text-slate-900 dark:text-slate-100">
                            {box.fill_percent}%
                        </span>
                    </div>

                    <div className="h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div
                            className="h-full bg-emerald-500"
                            style={{ width: `${Math.min(box.fill_percent, 100)}%` }}
                        />
                    </div>

                    <div className="mt-4 rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        Дел в коробке пока нет — список появится вместе с делами (п.4). Это основной путь поиска:
                        «найти коробку и посмотреть, что в ней».
                    </div>

                    {box.note && (
                        <p className="mt-3 text-sm text-slate-600 dark:text-slate-300">
                            <span className="font-medium">Примечание:</span> {box.note}
                        </p>
                    )}
                </div>

                <div className={cardCls}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Данные</h2>

                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-3">
                            <dt className="text-slate-500 dark:text-slate-400">Позиция</dt>
                            <dd className="text-slate-900 dark:text-slate-100">{box.position}</dd>
                        </div>
                        <div className="flex justify-between gap-3">
                            <dt className="text-slate-500 dark:text-slate-400">Ёмкость</dt>
                            <dd className="text-slate-900 dark:text-slate-100">{box.capacity_pages} стр.</dd>
                        </div>
                        <div className="flex justify-between gap-3">
                            <dt className="text-slate-500 dark:text-slate-400">Место</dt>
                            <dd className="text-right text-slate-900 dark:text-slate-100">{place}</dd>
                        </div>
                    </dl>

                    <div className="mt-4 space-y-2 border-t border-slate-200 pt-3 dark:border-slate-800">
                        <button type="button" onClick={() => setEditOpen(!editOpen)} className={`${btnGhost} w-full justify-center`}>
                            <Save size={15} />
                            Изменить данные
                        </button>
                        <button type="button" onClick={() => setMoveOpen(!moveOpen)} className={`${btnGhost} w-full justify-center`}>
                            <ArrowRightLeft size={15} />
                            Переместить на полку
                        </button>
                        <button type="button" onClick={() => setFloorOpen(!floorOpen)} className={`${btnGhost} w-full justify-center`}>
                            <PackageMinus size={15} />
                            Переложить на пол
                        </button>
                        <button
                            type="button"
                            onClick={removeBox}
                            className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 dark:border-red-900/60 dark:text-red-300 dark:hover:bg-red-950/40"
                        >
                            <Trash2 size={15} />
                            Вывести из использования
                        </button>
                    </div>
                </div>
            </div>

            {editOpen && (
                <form onSubmit={saveEdit} className={`${cardCls} mt-4`}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Данные коробки</h2>

                    <div className="grid gap-3 sm:grid-cols-3">
                        <Field label="Код" error={edit.errors.code}>
                            <input
                                className={inputCls}
                                value={edit.data.code}
                                onChange={(event) => edit.setData('code', event.target.value)}
                            />
                        </Field>
                        <Field label="Ёмкость, страниц" error={edit.errors.capacity_pages}>
                            <input
                                type="number"
                                min={1}
                                className={inputCls}
                                value={edit.data.capacity_pages}
                                onChange={(event) => edit.setData('capacity_pages', Number(event.target.value))}
                            />
                        </Field>
                        <Field label="Позиция" error={edit.errors.position}>
                            <input
                                type="number"
                                min={0}
                                className={inputCls}
                                value={edit.data.position}
                                onChange={(event) => edit.setData('position', Number(event.target.value))}
                            />
                        </Field>
                    </div>

                    <div className="mt-3">
                        <Field label="Примечание" error={edit.errors.note}>
                            <input
                                className={inputCls}
                                value={edit.data.note}
                                onChange={(event) => edit.setData('note', event.target.value)}
                            />
                        </Field>
                    </div>

                    <div className="mt-4 flex justify-end gap-2">
                        <button type="button" onClick={() => setEditOpen(false)} className={btnGhost}>
                            Отмена
                        </button>
                        <button type="submit" disabled={edit.processing} className={btnPrimary}>
                            Сохранить
                        </button>
                    </div>
                </form>
            )}

            {moveOpen && (
                <form onSubmit={saveMove} className={`${cardCls} mt-4`}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Переместить на полку</h2>

                    <Field label="Полка" error={move.errors.shelf_id}>
                        <select
                            className={inputCls}
                            value={move.data.shelf_id}
                            onChange={(event) => move.setData('shelf_id', event.target.value)}
                        >
                            <option value="">— выберите полку —</option>
                            {shelves.map((shelf) => (
                                <option key={shelf.id} value={shelf.id}>
                                    {shelf.label}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <div className="mt-4 flex justify-end gap-2">
                        <button type="button" onClick={() => setMoveOpen(false)} className={btnGhost}>
                            Отмена
                        </button>
                        <button type="submit" disabled={move.processing} className={btnPrimary}>
                            Переместить
                        </button>
                    </div>
                </form>
            )}

            {floorOpen && (
                <form onSubmit={saveFloor} className={`${cardCls} mt-4`}>
                    <h2 className="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Коробка на полу</h2>

                    <Field label="Где именно лежит" error={floor.errors.floor_note}>
                        <input
                            className={inputCls}
                            value={floor.data.floor_note}
                            onChange={(event) => floor.setData('floor_note', event.target.value)}
                            placeholder="Например: у стены слева от стеллажа A"
                        />
                    </Field>

                    <div className="mt-4 flex justify-end gap-2">
                        <button type="button" onClick={() => setFloorOpen(false)} className={btnGhost}>
                            Отмена
                        </button>
                        <button type="submit" disabled={floor.processing} className={btnPrimary}>
                            Переложить на пол
                        </button>
                    </div>
                </form>
            )}
            {reassignOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 dark:bg-black/70">
                    <div className="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl dark:bg-slate-900 dark:ring-1 dark:ring-slate-800">
                        <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-100">
                            Куда перенести дела
                        </h2>
                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            В коробке {box.cases_count} дел. Выберите коробку — дела переедут, после этого
                            коробку можно вывести из использования.
                        </p>

                        <select
                            className={`${inputCls} mt-3`}
                            value={reassignTo}
                            onChange={(event) => setReassignTo(event.target.value)}
                        >
                            <option value="">— выберите коробку —</option>
                            {otherBoxes.map((other) => (
                                <option key={other.id} value={other.id}>
                                    {other.code}
                                </option>
                            ))}
                        </select>

                        <div className="mt-4 flex justify-end gap-2">
                            <button type="button" onClick={() => setReassignOpen(false)} className={btnGhost}>
                                Отмена
                            </button>
                            <button
                                type="button"
                                disabled={!reassignTo}
                                onClick={removeWithReassign}
                                className="inline-flex items-center gap-2 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
                            >
                                Перенести и вывести
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
