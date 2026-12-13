<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Rack;
use App\Models\Shelf;
use App\Models\StoragePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_one_admin_account_is_seeded(): void
    {
        $this->assertSame(1, User::count());
        $this->assertTrue(User::firstOrFail()->is_admin);
    }

    public function test_eight_racks_with_four_shelves_each(): void
    {
        $this->assertSame(8, Rack::count());
        $this->assertSame(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'], Rack::orderBy('sort_order')->pluck('code')->all());
        $this->assertSame(32, Shelf::count());

        $rackA = Rack::where('code', 'A')->firstOrFail();
        $this->assertSame(['A-1', 'A-2', 'A-3', 'A-4'], $rackA->shelves->pluck('code')->all());
        $this->assertSame([1, 2, 3, 4], $rackA->shelves->pluck('level')->all());
    }

    public function test_storage_periods_cover_fixed_values_and_permanent(): void
    {
        $this->assertSame(8, StoragePeriod::count());
        $this->assertTrue(StoragePeriod::where('is_permanent', true)->exists());
        $this->assertSame(
            [3, 5, 10, 15, 25, 50, 75],
            StoragePeriod::where('is_permanent', false)->orderBy('years')->pluck('years')->all(),
        );
    }

    public function test_three_departments_are_seeded(): void
    {
        $this->assertSame(
            [
                'Отдел опеки и попечительства',
                'Отдел социальной политики',
                'Отдел по социальным выплатам',
            ],
            Department::orderBy('sort_order')->pluck('name')->all(),
        );
    }

    public function test_employees_are_linked_to_departments(): void
    {
        $this->assertSame(5, Employee::count());
        $this->assertSame(0, Employee::whereNull('department_id')->count());
    }
}
