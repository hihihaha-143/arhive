import { useForm } from '@inertiajs/react';
import { useMemo } from 'react';
import type { DepartmentOption, EmployeeOption } from '../types';
import { Modal } from './Modal';

interface Props {
    open: boolean;
    onClose: () => void;
    departments: DepartmentOption[];
    employees: EmployeeOption[];
    defaultNeededUntil: string;
}

interface FormData {
    applicant_lastname: string;
    department_id: string;
    case_description: string;
    needed_until: string;
    reason: string;
    website: string;
}

const label = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
const input =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-blue-500 dark:focus:ring-blue-900';
const errorText = 'mt-1 text-xs text-red-600 dark:text-red-400';

function isoPlusDays(days: number): string {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

export function RequestModal({ open, onClose, departments, employees, defaultNeededUntil }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm<FormData>({
        applicant_lastname: '',
        department_id: '',
        case_description: '',
        needed_until: defaultNeededUntil,
        reason: '',
        website: '',
    });

    // Подсказка ФИО: список сотрудников приходит с сервера, фильтруем на клиенте.
    const employeeIndex = useMemo(() => {
        const index = new Map<string, EmployeeOption>();

        employees.forEach((employee) => index.set(employee.fio, employee));

        return index;
    }, [employees]);

    const onFioChange = (value: string) => {
        const match = employeeIndex.get(value.trim());

        setData((current) => ({
            ...current,
            applicant_lastname: value,
            department_id: match?.department_id ? String(match.department_id) : current.department_id,
        }));
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        post('/requests', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <Modal
            open={open}
            onClose={onClose}
            title="Оставить заявку"
            subtitle="Пять полей. Номер заявки и ссылка на статус появятся сразу после отправки."
        >
            <form onSubmit={submit} className="space-y-4">
                <div>
                    <label className={label} htmlFor="applicant_lastname">
                        Ваша фамилия или ФИО <span className="text-red-500">*</span>
                    </label>
                    <input
                        id="applicant_lastname"
                        className={input}
                        value={data.applicant_lastname}
                        onChange={(event) => onFioChange(event.target.value)}
                        list="employees-list"
                        placeholder="Начните вводить фамилию"
                        autoComplete="off"
                        required
                    />
                    <datalist id="employees-list">
                        {employees.map((employee) => (
                            <option key={employee.id} value={employee.fio}>
                                {employee.department ?? ''}
                            </option>
                        ))}
                    </datalist>
                    {errors.applicant_lastname && <p className={errorText}>{errors.applicant_lastname}</p>}
                </div>

                <div>
                    <label className={label} htmlFor="department_id">
                        Отдел
                    </label>
                    <select
                        id="department_id"
                        className={input}
                        value={data.department_id}
                        onChange={(event) => setData('department_id', event.target.value)}
                    >
                        <option value="">Не указан</option>
                        {departments.map((department) => (
                            <option key={department.id} value={department.id}>
                                {department.name}
                            </option>
                        ))}
                    </select>
                    <p className="mt-1 text-xs text-slate-400 dark:text-slate-500">
                        Подставляется само, если выбрали себя из списка.
                    </p>
                    {errors.department_id && <p className={errorText}>{errors.department_id}</p>}
                </div>

                <div>
                    <label className={label} htmlFor="case_description">
                        Какое дело поднять <span className="text-red-500">*</span>
                    </label>
                    <input
                        id="case_description"
                        className={input}
                        value={data.case_description}
                        onChange={(event) => setData('case_description', event.target.value)}
                        placeholder="Номер дела или ФИО, на кого заведено"
                        required
                    />
                    {errors.case_description && <p className={errorText}>{errors.case_description}</p>}
                </div>

                <div>
                    <label className={label} htmlFor="needed_until">
                        На какой срок
                    </label>
                    <input
                        id="needed_until"
                        type="date"
                        className={input}
                        value={data.needed_until}
                        onChange={(event) => setData('needed_until', event.target.value)}
                    />
                    <div className="mt-2 flex flex-wrap gap-2">
                        {[
                            { days: 7, text: 'Неделя' },
                            { days: 14, text: '2 недели' },
                            { days: 30, text: 'Месяц' },
                        ].map((chip) => (
                            <button
                                key={chip.days}
                                type="button"
                                onClick={() => setData('needed_until', isoPlusDays(chip.days))}
                                className="rounded-full border border-slate-300 px-3 py-1 text-xs font-medium text-slate-600 transition hover:border-blue-400 hover:text-blue-600 dark:border-slate-700 dark:text-slate-300 dark:hover:border-blue-500 dark:hover:text-blue-400"
                            >
                                {chip.text}
                            </button>
                        ))}
                    </div>
                    {errors.needed_until && <p className={errorText}>{errors.needed_until}</p>}
                </div>

                <div>
                    <label className={label} htmlFor="reason">
                        Причина
                    </label>
                    <textarea
                        id="reason"
                        className={`${input} min-h-[72px] resize-y`}
                        value={data.reason}
                        onChange={(event) => setData('reason', event.target.value)}
                        placeholder="Необязательно: для суда, уточнение стажа"
                    />
                    {errors.reason && <p className={errorText}>{errors.reason}</p>}
                </div>

                {/* Honeypot: скрыт от людей, приманка для ботов. */}
                <div className="hidden" aria-hidden="true">
                    <label htmlFor="website">Не заполняйте</label>
                    <input
                        id="website"
                        tabIndex={-1}
                        autoComplete="off"
                        value={data.website}
                        onChange={(event) => setData('website', event.target.value)}
                    />
                </div>

                <div className="flex items-center justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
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
                        className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-60"
                    >
                        {processing ? 'Отправляем…' : 'Отправить заявку'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
