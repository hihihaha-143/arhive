<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\StoragePeriod;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class SettingsPageController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Settings/Index', [
            'users' => User::query()->orderBy('id')->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'login' => $user->login,
                    'is_admin' => $user->is_admin,
                    'is_active' => $user->is_active,
                    'created_at' => $user->created_at?->format('d.m.Y'),
                ]),
            'departments' => Department::query()->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (Department $department): array => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'is_active' => $department->is_active,
                    'employees_count' => $department->employees()->count(),
                ]),
            'employees' => Employee::query()->with('department:id,name')->orderBy('lastname')->get()
                ->map(fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'lastname' => $employee->lastname,
                    'firstname' => $employee->firstname,
                    'fio' => $employee->fio,
                    'department_id' => $employee->department_id,
                    'department' => $employee->department?->name,
                    'is_active' => $employee->is_active,
                ]),
            'periods' => StoragePeriod::query()->orderBy('sort_order')->get()
                ->map(fn (StoragePeriod $period): array => [
                    'id' => $period->id,
                    'label' => $period->label,
                    'years' => $period->years,
                    'is_permanent' => $period->is_permanent,
                ]),
            'params' => [
                'org_name' => Setting::get(Setting::ORG_NAME) ?? '',
                'org_responsible' => Setting::get(Setting::ORG_RESPONSIBLE) ?? '',
                'logo_url' => Setting::get(SettingController::LOGO_KEY) ? '/admin/settings/logo' : null,
            ],
        ]);
    }
}
