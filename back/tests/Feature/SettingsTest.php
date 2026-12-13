<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\StoragePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(\Database\Seeders\SettingsSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);
    }

    public function test_page_renders_with_directories(): void
    {
        $department = Department::create(['name' => 'Отдел кадров']);
        Employee::create(['lastname' => 'Иванов', 'firstname' => 'Иван', 'department_id' => $department->id]);
        StoragePeriod::create(['years' => 5, 'label' => '5 лет']);

        $this->actingAs($this->admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/Index')
                ->has('users', 1)
                ->has('departments', 1)
                ->has('employees', 1)
                ->has('periods', 1)
                ->has('params.org_name'));
    }

    public function test_user_can_be_created_and_login_must_be_unique(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/settings/users', [
                'name' => 'Помощник',
                'login' => 'helper',
                'password' => 'password123',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['login' => 'helper', 'is_admin' => true]);

        $this->actingAs($this->admin)
            ->post('/admin/settings/users', [
                'name' => 'Другой',
                'login' => 'helper',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('login');
    }

    public function test_password_can_be_reset(): void
    {
        $this->admin->update(['password' => 'oldpassword']);

        $this->actingAs($this->admin)
            ->post("/admin/settings/users/{$this->admin->id}/password", ['password' => 'newpassword1'])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newpassword1', $this->admin->fresh()->password));
    }

    public function test_short_password_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post("/admin/settings/users/{$this->admin->id}/password", ['password' => 'short'])
            ->assertSessionHasErrors('password');
    }

    public function test_last_active_user_cannot_be_deactivated(): void
    {
        $this->actingAs($this->admin)
            ->put("/admin/settings/users/{$this->admin->id}", [
                'name' => 'Администратор',
                'login' => 'admin',
                'is_active' => false,
            ])
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_department_crud(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/settings/departments', ['name' => 'Бухгалтерия'])
            ->assertRedirect();

        $department = Department::where('name', 'Бухгалтерия')->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/admin/settings/departments', ['name' => 'Бухгалтерия'])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->admin)
            ->put("/admin/settings/departments/{$department->id}", ['name' => 'Бухгалтерия и финансы', 'is_active' => false])
            ->assertRedirect();

        $department->refresh();
        $this->assertSame('Бухгалтерия и финансы', $department->name);
        $this->assertFalse($department->is_active);
    }

    public function test_employee_crud(): void
    {
        $department = Department::create(['name' => 'Отдел кадров']);

        $this->actingAs($this->admin)
            ->post('/admin/settings/employees', [
                'lastname' => 'Петров',
                'firstname' => 'Пётр Петрович',
                'department_id' => $department->id,
            ])
            ->assertRedirect();

        $employee = Employee::where('lastname', 'Петров')->firstOrFail();
        $this->assertSame($department->id, $employee->department_id);

        $this->actingAs($this->admin)
            ->put("/admin/settings/employees/{$employee->id}", [
                'lastname' => 'Петров',
                'firstname' => 'Пётр Петрович',
                'department_id' => null,
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertNull($employee->fresh()->department_id);
        $this->assertFalse($employee->fresh()->is_active);

        $this->actingAs($this->admin)
            ->delete("/admin/settings/employees/{$employee->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    public function test_storage_period_can_be_added_and_deleted(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/settings/periods', ['label' => '100 лет', 'years' => 100])
            ->assertRedirect();

        $period = StoragePeriod::where('label', '100 лет')->firstOrFail();
        $this->assertSame(100, $period->years);

        $this->actingAs($this->admin)
            ->post('/admin/settings/periods', ['label' => 'Постоянно 2', 'is_permanent' => true])
            ->assertRedirect();

        $this->assertTrue(StoragePeriod::where('label', 'Постоянно 2')->firstOrFail()->is_permanent);

        $this->actingAs($this->admin)
            ->delete("/admin/settings/periods/{$period->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('storage_periods', ['id' => $period->id]);
    }

    public function test_parameters_and_logo(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings/params', [
                'org_name' => 'Управление соцзащиты',
                'org_responsible' => 'Иванов А. А.',
            ])
            ->assertRedirect();

        $this->assertSame('Управление соцзащиты', Setting::get(Setting::ORG_NAME));

        $logo = UploadedFile::fake()->image('logo.png', 100, 40);

        $this->actingAs($this->admin)
            ->post('/admin/settings/logo', ['logo' => $logo])
            ->assertRedirect();

        $path = Setting::get('org_logo');
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);

        $this->actingAs($this->admin)->get('/admin/settings/logo')->assertOk();
        $this->assertNotNull(Setting::logoDataUri());
    }

    public function test_non_admin_cannot_open_settings(): void
    {
        $user = User::create([
            'name' => 'Гость', 'login' => 'guest', 'password' => 'secret123',
            'is_admin' => false, 'is_active' => true,
        ]);

        $this->actingAs($user)->get('/admin/settings')->assertForbidden();
    }
}
