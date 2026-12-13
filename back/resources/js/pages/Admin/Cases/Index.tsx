import { Head, Link, router } from '@inertiajs/react';
import {
    createColumnHelper,
    flexRender,
    getCoreRowModel,
    useReactTable,
    type RowSelectionState,
} from '@tanstack/react-table';
import { ArrowDown, ArrowUp, Filter, Plus, X } from 'lucide-react';
import { useVirtualizer } from '@tanstack/react-virtual';
import { useMemo, useRef, useState } from 'react';
import { AdminLayout } from '../../../Layouts/AdminLayout';

interface CaseRow {
    id: number;
    case_number: string;
    volume_no: number;
    display_number: string;
    employee_fio: string;
    box_code: string | null;
    place: string;
    archived_at: string | null;
    retention: string | number | null;
    destroy_after: string | null;
    pages_count: number | null;
    status: string;
    status_label: string;
    is_permanent: boolean;
    days_overdue: number;
}

interface Filters {
    q: string;
    rack_id: string;
    shelf_id: string;
    box_id: string;
    status: string;
    year: string;
    place: string;
    expiring: string;
    trashed: string;
}

interface Paginator {
    data: CaseRow[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    cases: Paginator;
    filters: Filters;
    sort: { field: string; dir: string };
    options: {
        racks: { id: number; code: string }[];
        shelves: { id: number; label: string }[];
        boxes: { id: number; code: string }[];
        floorBoxes: { id: number; code: string }[];
        statuses: Record<string, string>;
        years: number[];
    };
}

const inputCls =
    'rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-900';
const btnPrimary =
    'inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60';
const btnGhost =
    'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-white dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

const columnHelper = createColumnHelper<CaseRow>();

function today(): string {
    const now = new Date();
    return [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
}

function expiryBadge(row: CaseRow): React.ReactNode {
    if (row.is_permanent || !row.destroy_after) {
        return <span className="text-xs text-slate-400 dark:text-slate-500">—</span>;
    }

    const [day, month, year] = row.destroy_after.split('.');
    const iso = `${year}-${month}-${day}`;
    const todayIso = today();

    if (iso <= todayIso) {
        return (
            <span className="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-950/50 dark:text-red-300">
                {row.days_overdue > 0 ? `просрочено на ${row.days_overdue} дн.` : 'просрочено'}
            </span>
        );
    }

    if (year === todayIso.slice(0, 4)) {
        return (
            <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                в этом году
            </span>
        );
    }

    return null;
}

export default function CasesIndex({ cases, filters, sort, options }: Props) {
    const [search, setSearch] = useState(filters.q);
    const [selection, setSelection] = useState<RowSelectionState>({});

    const [action, setAction] = useState('move_box');
    const [boxId, setBoxId] = useState('');
    const [status, setStatus] = useState('active');
    const [retention, setRetention] = useState('');
    const [permanent, setPermanent] = useState(false);
    const [withVolumes, setWithVolumes] = useState(true);
    const [exportFormat, setExportFormat] = useState('xlsx');

    const selectedIds = useMemo(
        () => Object.keys(selection).filter((key) => selection[key]).map(Number),
        [selection],
    );

    const applyFilters = (patch: Partial<Filters>) => {
        const next: Record<string, string> = { ...filters, ...patch };
        Object.keys(next).forEach((key) => {
            if (!next[key]) delete next[key];
        });
        router.get('/admin/cases', next, { preserveState: true, replace: true });
    };

    const applySort = (field: string) => {
        const dir = sort.field === field && sort.dir === 'asc' ? 'desc' : 'asc';
        router.get('/admin/cases', { ...filters, sort: field, dir }, { preserveState: true, replace: true });
    };

    const applyBulk = () => {
        if (selectedIds.length === 0) return;

        if (action === 'delete' && !window.confirm(`Удалить выбранные записи (${selectedIds.length})?`)) {
            return;
        }

        const payload: Record<string, unknown> = {
            ids: selectedIds,
            action,
            with_volumes: withVolumes ? 1 : 0,
        };

        if (action === 'move_box' || action === 'to_floor') payload.box_id = boxId;
        if (action === 'status') payload.status = status;
        if (action === 'retention') {
            payload.retention_years = permanent ? null : retention;
            payload.is_permanent = permanent ? 1 : 0;
        }

        router.post('/admin/cases/bulk', payload, {
            preserveScroll: true,
            onSuccess: () => setSelection({}),
        });
    };

    const columns = useMemo(
        () => [
            columnHelper.display({
                id: 'select',
                header: ({ table }) => (
                    <input
                        type="checkbox"
                        className="h-4 w-4 rounded border-slate-300 text-blue-600"
                        checked={table.getIsAllRowsSelected()}
                        onChange={table.getToggleAllRowsSelectedHandler()}
                    />
                ),
                cell: ({ row }) => (
                    <input
                        type="checkbox"
                        className="h-4 w-4 rounded border-slate-300 text-blue-600"
                        checked={row.getIsSelected()}
                        onChange={row.getToggleSelectedHandler()}
                    />
                ),
            }),
            columnHelper.accessor('display_number', {
                header: 'Дело',
                cell: (info) => (
                    <div>
                        <Link
                            href={`/admin/cases/${info.row.original.id}`}
                            className="font-medium text-blue-700 hover:underline dark:text-blue-400"
                        >
                            {info.getValue()}
                        </Link>
                        <div className="text-xs text-slate-400 dark:text-slate-500">
                            {info.row.original.case_number}
                        </div>
                    </div>
                ),
            }),
            columnHelper.accessor('employee_fio', { header: 'ФИО' }),
            columnHelper.accessor('place', {
                header: 'Место',
                cell: (info) => (
                    <span className={info.getValue() === 'без места' ? 'text-red-600 dark:text-red-400' : ''}>
                        {info.getValue()}
                    </span>
                ),
            }),
            columnHelper.accessor('archived_at', { header: 'Архив' }),
            columnHelper.accessor('retention', {
                header: 'Срок',
                cell: (info) => (info.row.original.is_permanent ? 'постоянно' : `${info.getValue()} лет`),
            }),
            columnHelper.accessor('destroy_after', {
                header: 'Уничтожить после',
                cell: (info) => (
                    <div className="flex items-center gap-2">
                        <span>{info.row.original.is_permanent ? '—' : info.getValue()}</span>
                        {expiryBadge(info.row.original)}
                    </div>
                ),
            }),
            columnHelper.accessor('pages_count', { header: 'Стр.' }),
            columnHelper.accessor('status_label', { header: 'Статус' }),
        ],
        [],
    );

    const tableScrollRef = useRef<HTMLDivElement>(null);

    const table = useReactTable({
        data: cases.data,
        columns,
        getCoreRowModel: getCoreRowModel(),
        getRowId: (row) => String(row.id),
        enableRowSelection: true,
        state: { rowSelection: selection },
        onRowSelectionChange: setSelection,
    });

    const rows = table.getRowModel().rows;

    const virtualizer = useVirtualizer({
        count: rows.length,
        getScrollElement: () => tableScrollRef.current,
        estimateSize: () => 44,
        overscan: 10,
    });

    const sortArrow = (field: string) =>
        sort.field === field ? (sort.dir === 'asc' ? <ArrowUp size={12} /> : <ArrowDown size={12} />) : null;

    const hasFilters = Object.values(filters).some((value) => value !== '');

    return (
        <AdminLayout>
            <Head title="Дела" />

            <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-xl font-bold text-slate-900 dark:text-slate-100">Дела</h1>
                    <p className="text-sm text-slate-500 dark:text-slate-400">
                        Строка — физический том. Всего записей: {cases.total}
                    </p>
                </div>

                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={() => router.get('/admin/cases', filters.trashed === '1' ? {} : { trashed: 1 }, { preserveState: true, replace: true })}
                        className={btnGhost}
                    >
                        {filters.trashed === '1' ? 'К активным' : 'Корзина'}
                    </button>
                    <span className={`${btnGhost} cursor-default`}>
                        <Filter size={14} />
                        {hasFilters ? 'Фильтры активны' : 'Без фильтров'}
                    </span>
                    <Link href="/admin/cases/import" className={btnGhost}>
                        Импорт
                    </Link>
                    <Link href="/admin/cases/create" className={btnPrimary}>
                        <Plus size={14} />
                        Новое дело
                    </Link>
                </div>
            </div>

            <div className="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800">
                <input
                    className={`${inputCls} w-56`}
                    placeholder="Номер дела или ФИО"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') applyFilters({ q: search });
                    }}
                />

                <select className={inputCls} value={filters.rack_id} onChange={(e) => applyFilters({ rack_id: e.target.value })}>
                    <option value="">Все стеллажи</option>
                    {options.racks.map((rack) => (
                        <option key={rack.id} value={rack.id}>
                            {rack.code}
                        </option>
                    ))}
                </select>

                <select className={inputCls} value={filters.shelf_id} onChange={(e) => applyFilters({ shelf_id: e.target.value })}>
                    <option value="">Все полки</option>
                    {options.shelves.map((shelf) => (
                        <option key={shelf.id} value={shelf.id}>
                            {shelf.label}
                        </option>
                    ))}
                </select>

                <select className={inputCls} value={filters.box_id} onChange={(e) => applyFilters({ box_id: e.target.value })}>
                    <option value="">Все коробки</option>
                    {options.boxes.map((box) => (
                        <option key={box.id} value={box.id}>
                            {box.code}
                        </option>
                    ))}
                </select>

                <select className={inputCls} value={filters.status} onChange={(e) => applyFilters({ status: e.target.value })}>
                    <option value="">Все статусы</option>
                    {Object.entries(options.statuses).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>

                <select className={inputCls} value={filters.place} onChange={(e) => applyFilters({ place: e.target.value })}>
                    <option value="">Любое место</option>
                    <option value="floor">На полу</option>
                    <option value="none">Без места</option>
                </select>

                <select className={inputCls} value={filters.expiring} onChange={(e) => applyFilters({ expiring: e.target.value })}>
                    <option value="">Любой срок</option>
                    <option value="expired">Просрочено</option>
                    <option value="this_year">Истекает в этом году</option>
                </select>

                <select className={inputCls} value={filters.year} onChange={(e) => applyFilters({ year: e.target.value })}>
                    <option value="">Все годы</option>
                    {options.years.map((year) => (
                        <option key={year} value={year}>
                            {year}
                        </option>
                    ))}
                </select>

                <button type="button" onClick={() => applyFilters({ q: search })} className={btnGhost}>
                    Найти
                </button>

                {hasFilters && (
                    <button
                        type="button"
                        onClick={() => {
                            setSearch('');
                            router.get('/admin/cases', {}, { preserveState: true, replace: true });
                        }}
                        className="text-sm text-slate-500 underline-offset-2 hover:underline dark:text-slate-400"
                    >
                        сбросить
                    </button>
                )}
            </div>

            {selectedIds.length > 0 && (
                <div className="mb-3 flex flex-wrap items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 p-3 dark:border-blue-900 dark:bg-blue-950/40">
                    <span className="text-sm font-medium text-blue-900 dark:text-blue-200">
                        Выбрано: {selectedIds.length}
                    </span>

                    <select className={inputCls} value={action} onChange={(event) => setAction(event.target.value)}>
                        <option value="move_box">Переместить в коробку</option>
                        <option value="to_floor">На пол (коробка на полу)</option>
                        <option value="clear_place">Снять с места</option>
                        <option value="status">Изменить статус</option>
                        <option value="retention">Изменить срок</option>
                        <option value="delete">Удалить</option>
                        <option value="restore">Восстановить</option>
                    </select>

                    {action === 'move_box' && (
                        <select className={inputCls} value={boxId} onChange={(event) => setBoxId(event.target.value)}>
                            <option value="">— коробка —</option>
                            {options.boxes.map((box) => (
                                <option key={box.id} value={box.id}>
                                    {box.code}
                                </option>
                            ))}
                        </select>
                    )}

                    {action === 'to_floor' && (
                        <select className={inputCls} value={boxId} onChange={(event) => setBoxId(event.target.value)}>
                            <option value="">— коробка на полу —</option>
                            {options.floorBoxes.map((box) => (
                                <option key={box.id} value={box.id}>
                                    {box.code}
                                </option>
                            ))}
                        </select>
                    )}

                    {action === 'status' && (
                        <select className={inputCls} value={status} onChange={(event) => setStatus(event.target.value)}>
                            {Object.entries(options.statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    )}

                    {action === 'retention' && (
                        <>
                            <input
                                className={`${inputCls} w-24`}
                                type="number"
                                min={1}
                                placeholder="лет"
                                value={retention}
                                disabled={permanent}
                                onChange={(event) => setRetention(event.target.value)}
                            />
                            <label className="flex items-center gap-1.5 text-sm text-slate-700 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-slate-300 text-blue-600"
                                    checked={permanent}
                                    onChange={(event) => setPermanent(event.target.checked)}
                                />
                                постоянно
                            </label>
                        </>
                    )}

                    <label className="flex items-center gap-1.5 text-sm text-slate-700 dark:text-slate-300">
                        <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-slate-300 text-blue-600"
                            checked={withVolumes}
                            onChange={(event) => setWithVolumes(event.target.checked)}
                        />
                        весь комплект
                    </label>

                    <button type="button" onClick={applyBulk} className={btnPrimary}>
                        Применить
                    </button>

                    <form
                        method="post"
                        action="/admin/cases/export"
                        target="_blank"
                        className="flex items-center gap-2 border-l border-blue-200 pl-2 dark:border-blue-900"
                    >
                        <input
                            type="hidden"
                            name="_token"
                            value={document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''}
                        />
                        {selectedIds.map((id) => (
                            <input key={id} type="hidden" name="ids[]" value={id} />
                        ))}

                        <select
                            name="format"
                            className={inputCls}
                            value={exportFormat}
                            onChange={(event) => setExportFormat(event.target.value)}
                        >
                            <option value="xlsx">Excel</option>
                            <option value="docx">Word</option>
                            <option value="pdf">PDF</option>
                        </select>

                        <button type="submit" className={btnGhost}>
                            Экспорт
                        </button>
                    </form>

                    <button
                        type="button"
                        onClick={() => setSelection({})}
                        className="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                    >
                        <X size={14} />
                        снять выбор
                    </button>
                </div>
            )}

            <div
                ref={tableScrollRef}
                className="max-h-[640px] overflow-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-800"
            >
                <table className="w-full text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        {table.getHeaderGroups().map((group) => (
                            <tr key={group.id}>
                                {group.headers.map((header) => {
                                    const sortField: Record<string, string> = {
                                        display_number: 'number',
                                        employee_fio: 'fio',
                                        archived_at: 'archived',
                                        destroy_after: 'destroy',
                                        pages_count: 'pages',
                                    };
                                    const field = sortField[header.column.id];

                                    return (
                                        <th key={header.id} className="whitespace-nowrap px-3 py-2 font-semibold">
                                            {field ? (
                                                <button
                                                    type="button"
                                                    onClick={() => applySort(field)}
                                                    className="inline-flex items-center gap-1 hover:text-slate-800 dark:hover:text-slate-200"
                                                >
                                                    {flexRender(header.column.columnDef.header, header.getContext())}
                                                    {sortArrow(field)}
                                                </button>
                                            ) : (
                                                flexRender(header.column.columnDef.header, header.getContext())
                                            )}
                                        </th>
                                    );
                                })}
                            </tr>
                        ))}
                    </thead>

                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {cases.data.length === 0 && (
                            <tr>
                                <td colSpan={9} className="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Ничего не найдено. Измените фильтры или заведите дело.
                                </td>
                            </tr>
                        )}

                        {virtualizer.getVirtualItems().map((virtualRow) => {
                            const row = rows[virtualRow.index];

                            if (!row) {
                                return null;
                            }

                            return (
                                <tr
                                    key={row.id}
                                    data-index={virtualRow.index}
                                    ref={virtualizer.measureElement}
                                    className="hover:bg-slate-50 dark:hover:bg-slate-800/50"
                                >
                                    {row.getVisibleCells().map((cell) => (
                                        <td key={cell.id} className="whitespace-nowrap px-3 py-2">
                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                        </td>
                                    ))}
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-sm text-slate-600 dark:text-slate-400">
                <button
                    type="button"
                    disabled={!cases.prev_page_url}
                    onClick={() => cases.prev_page_url && router.get(cases.prev_page_url, {}, { preserveState: true })}
                    className={`${btnGhost} disabled:opacity-40`}
                >
                    Назад
                </button>
                <span>
                    {cases.from ?? 0}–{cases.to ?? 0} из {cases.total} · стр. {cases.current_page} из {cases.last_page}
                </span>
                <button
                    type="button"
                    disabled={!cases.next_page_url}
                    onClick={() => cases.next_page_url && router.get(cases.next_page_url, {}, { preserveState: true })}
                    className={`${btnGhost} disabled:opacity-40`}
                >
                    Вперёд
                </button>
            </div>
        </AdminLayout>
    );
}
