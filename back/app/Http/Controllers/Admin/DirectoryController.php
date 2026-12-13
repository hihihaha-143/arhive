<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\StoragePeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DirectoryController extends Controller
{
    public function departments(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'name.unique' => 'Такой отдел уже есть.',
        ]);

        Department::create([
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Отдел добавлен.');
    }

    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department->id)],
            'is_active' => ['boolean'],
        ]);

        $department->update([
            'name' => $data['name'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Отдел сохранён.');
    }

    public function employees(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lastname' => ['required', 'string', 'max:255'],
            'firstname' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        Employee::create([...$data, 'is_active' => true]);

        return back()->with('success', 'Сотрудник добавлен.');
    }

    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'lastname' => ['required', 'string', 'max:255'],
            'firstname' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'is_active' => ['boolean'],
        ]);

        $employee->update([
            ...$data,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Сотрудник сохранён.');
    }

    public function destroyEmployee(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return back()->with('success', 'Сотрудник удалён.');
    }

    public function periods(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:64'],
            'years' => ['nullable', 'integer', 'min:1', 'max:200', 'required_without:is_permanent'],
            'is_permanent' => ['boolean'],
        ], [
            'years.required_without' => 'Укажите количество лет или отметьте «постоянно».',
        ]);

        StoragePeriod::create([
            'label' => $data['label'],
            'years' => ($data['is_permanent'] ?? false) ? null : ($data['years'] ?? null),
            'is_permanent' => (bool) ($data['is_permanent'] ?? false),
            'sort_order' => (int) StoragePeriod::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Срок хранения добавлен.');
    }

    public function destroyPeriod(StoragePeriod $period): RedirectResponse
    {
        $period->delete();

        return back()->with('success', 'Срок хранения удалён.');
    }
}
