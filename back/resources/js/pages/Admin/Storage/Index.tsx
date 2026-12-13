import { Head, Link, useForm } from '@inertiajs/react';
import { Boxes, PackagePlus, Plus, Warehouse } from 'lucide-react';
import { useState } from 'react';
import { Modal } from '../../../Components/Modal';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface Box {
    id: number;
    code: string;
    capacity_pages: number;
    position: number;
    cases_count: number;
    pages_count: number;
    fill_percent: number;
}

interface Shelf {
    id: number;
    level: number;
    code: string;
    boxes: Box[];
}

interface Rack {
    id: number;
    code: string;
    name: string;
    shelves: Shelf[];
}

interface FloorBox {
    id: number;
    code: string;
    capacity_pages: number;
    floor_note: string | null;
}

interface Props {
    racks: Rack[];
    floorBoxes: FloorBox[];
    shelves: { id: number; label: string }[];
    stats: { racks: number; shelves: number; boxes: number; on_floor: number; removed: number };
}

const inputCls =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-blue-900';
const labelCls = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';

function AddBoxModal({ shelf, onClose }: { shelf: Shelf | null; onClose: () => void }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        code: '',
        capacity_pages: 1000,
        position: 0,
        shelf_id: shelf?.id ?? null as number | null,
        note: '',
        floor_note: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/admin/boxes', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <Modal
            open={shelf !== null}
            onClose={onClose}
            title="Новая коробка"
            subtitle={shelf ? `Полка ${shelf.code}` : ''}
        >
            <form onSubmit={submit} className="space-y-4">
                <div>
                    <label className={labelCls} htmlFor="box-code">
                        Код коробки <span className="text-red-500">*</span>
                    </label>
                    <input
                        id="box-code"
                        className={inputCls}
                        value={data.code}
                        onChange={(event) => setData('code', event.target.value)}
                        placeholder={shelf ? `${shelf.code}-03` : 'X-F04'}
                        required
                        autoFocus
                    />
                    {errors.code && <p className="mt-1 text-xs text-red-600 dark:text-red-400">{errors.code}</p>}
                </div>

                <div className="grid grid-cols-2 gap-3">
                    <div>
                        <label className={labelCls} htmlFor="box-capacity">
                            Ёмкость, страниц
                        </label>
                        <input
                            id="box-capacity"
                            type="number"
                            min={1}
                            className={inputCls}
                            value={data.capacity_pages}
                            onChange={(event) => setData('capacity_pages', Number(event.target.value))}
                        />
                        {errors.capacity_pages && (
                            <p className="mt-1 text-xs text-red-600 dark:text-red-400">{errors.capacity_pages}</p>
                        )}
                    </div>
                    <div>
                        <label className={labelCls} htmlFor="box-position">
                            Позиция на полке
                        </label>
                        <input
                            id="box-position"
                            type="number"
                            min={0}
                            className={inputCls}
                            value={data.position}
                            onChange={(event) => setData('position', Number(event.target.value))}
                        />
                    </div>
                </div>

                <div>
                    <label className={labelCls} htmlFor="box-note">
                        Примечание
                    </label>
                    <input
                        id="box-note"
                        className={inputCls}
                        value={data.note}
                        onChange={(event) => setData('note', event.target.value)}
                        placeholder="Необязательно"
                    />
                </div>

                <div className="flex justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Отмена
                    </button>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60"
                    >
                        {processing ? 'Сохраняем…' : 'Добавить'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

function fillColor(percent: number): string {
    if (percent > 100) return 'bg-red-500';
    if (percent >= 70) return 'bg-amber-500';
    return 'bg-emerald-500';
}

export default function StorageIndex({ racks, floorBoxes, stats }: Props) {
    const [addShelf, setAddShelf] = useState<Shelf | null>(null);

    return (
        <AdminLayout>
            <Head title="Хранение" />

            <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Хранение</h1>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                        {stats.racks} стеллажей · {stats.shelves} полок · {stats.boxes} коробок ·{' '}
                        {stats.on_floor} на полу
                    </p>
                </div>

                <Link
                    href="/admin/racks"
                    className="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-white dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    <Warehouse size={16} />
                    Стеллажи и полки
                </Link>
            </div>

            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                {racks.map((rack) => (
                    <div
                        key={rack.id}
                        className="rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800"
                    >
                        <div className="mb-2 flex items-center justify-between">
                            <h2 className="text-sm font-bold text-slate-900 dark:text-slate-100">
                                Стеллаж {rack.code}
                            </h2>
                            <span className="text-xs text-slate-400 dark:text-slate-500">
                                {rack.shelves.reduce((sum, shelf) => sum + shelf.boxes.length, 0)} кор.
                            </span>
                        </div>

                        <div className="space-y-2">
                            {rack.shelves.map((shelf) => (
                                <div
                                    key={shelf.id}
                                    className="rounded-lg border border-slate-200 bg-slate-50 p-2 dark:border-slate-700 dark:bg-slate-800/50"
                                >
                                    <div className="mb-1 flex items-center justify-between">
                                        <span className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                            {shelf.code}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => setAddShelf(shelf)}
                                            className="rounded p-0.5 text-slate-400 transition hover:bg-white hover:text-blue-600 dark:hover:bg-slate-700"
                                            title="Добавить коробку на полку"
                                        >
                                            <Plus size={14} />
                                        </button>
                                    </div>

                                    {shelf.boxes.length === 0 ? (
                                        <p className="text-xs text-slate-400 dark:text-slate-500">пусто</p>
                                    ) : (
                                        <div className="flex flex-wrap gap-1">
                                            {shelf.boxes.map((box) => (
                                                <Link
                                                    key={box.id}
                                                    href={`/admin/boxes/${box.id}`}
                                                    className="group flex w-full items-center gap-2 rounded-md bg-white px-2 py-1 text-xs shadow-sm ring-1 ring-slate-200 transition hover:ring-blue-400 dark:bg-slate-900 dark:ring-slate-700 dark:hover:ring-blue-500"
                                                    title={`${box.code}: ${box.cases_count} дел, ${box.pages_count} из ${box.capacity_pages} страниц`}
                                                >
                                                    <Boxes size={12} className="shrink-0 text-slate-400" />
                                                    <span className="font-medium text-slate-700 dark:text-slate-200">
                                                        {box.code}
                                                    </span>
                                                    <span className="ml-auto flex items-center gap-1">
                                                        <span className="h-1.5 w-10 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                                            <span
                                                                className={`block h-full ${fillColor(box.fill_percent)}`}
                                                                style={{ width: `${Math.min(box.fill_percent, 100)}%` }}
                                                            />
                                                        </span>
                                                        <span className="w-8 text-right tabular-nums text-slate-400 dark:text-slate-500">
                                                            {box.fill_percent}%
                                                        </span>
                                                    </span>
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>

            <div className="mt-5 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                <h2 className="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <PackagePlus size={16} className="text-amber-500" />
                    Коробки на полу ({floorBoxes.length})
                </h2>

                {floorBoxes.length === 0 ? (
                    <p className="text-sm text-slate-500 dark:text-slate-400">Все коробки стоят на полках.</p>
                ) : (
                    <ul className="divide-y divide-slate-100 dark:divide-slate-800">
                        {floorBoxes.map((box) => (
                            <li key={box.id} className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                                <Link
                                    href={`/admin/boxes/${box.id}`}
                                    className="font-medium text-slate-800 hover:text-blue-600 dark:text-slate-200 dark:hover:text-blue-400"
                                >
                                    {box.code}
                                </Link>
                                <span className="text-slate-500 dark:text-slate-400">{box.floor_note ?? '—'}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <p className="mt-4 text-xs text-slate-400 dark:text-slate-500">
                Заполненность по страницам появится вместе с делами (п.4): сейчас у коробок нет содержимого.
            </p>

            <AddBoxModal shelf={addShelf} onClose={() => setAddShelf(null)} />
        </AdminLayout>
    );
}
