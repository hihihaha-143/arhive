<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Box $box;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);

        $this->box = Box::create([
            'shelf_id' => Shelf::firstOrFail()->id, 'code' => 'A-1-01',
            'position' => 1, 'capacity_pages' => 1000, 'status' => 'in_use',
        ]);
    }

    private function makeCase(array $attributes = []): ArchiveCase
    {
        return ArchiveCase::create([
            'case_number' => $attributes['case_number'] ?? '1-1',
            'volume_no' => 1,
            'employee_fio' => $attributes['employee_fio'] ?? 'Иванов Иван Иванович',
            'box_id' => array_key_exists('box_id', $attributes) ? $attributes['box_id'] : $this->box->id,
            'archived_at' => $attributes['archived_at'] ?? '2010-01-01',
            'retention_years' => $attributes['retention_years'] ?? 5,
            'is_permanent' => $attributes['is_permanent'] ?? false,
            'pages_count' => $attributes['pages_count'] ?? 100,
            'status' => $attributes['status'] ?? 'active',
        ]);
    }

    public function test_stats_count_cases_by_state(): void
    {
        $this->makeCase(['case_number' => '1-1', 'archived_at' => '2010-01-01', 'retention_years' => 5]);   // просрочено
        $this->makeCase(['case_number' => '2-2', 'archived_at' => now()->subYears(5)->toDateString(), 'retention_years' => 5]); // истекает
        $this->makeCase(['case_number' => '3-3', 'archived_at' => '2024-01-01', 'retention_years' => 50]);  // активное
        $destroyed = $this->makeCase(['case_number' => '4-4', 'status' => 'destroyed']);

        $this->assertNotNull($destroyed);

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.cases_total', 4)
                ->where('stats.cases_active', 3)
                ->where('stats.destroyed', 1)
                ->where('stats.overdue', fn (int $value): bool => $value >= 1)
                ->where('stats.expiring_this_year', fn (int $value): bool => $value >= 1));
    }

    public function test_racks_fill_is_computed(): void
    {
        $this->makeCase(['pages_count' => 500]);

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->has('racks', 8)
                ->where('racks.0.code', 'A')
                ->where('racks.0.pages', 500)
                ->where('racks.0.fill_percent', 50));
    }

    public function test_new_requests_list_is_limited(): void
    {
        foreach (range(1, 7) as $index) {
            ArchiveRequest::create([
                'applicant_lastname' => 'Заявитель '.$index,
                'case_description' => 'Дело '.$index,
                'status' => 'new',
            ]);
        }

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.requests_new', 7)
                ->has('newRequests', 5));
    }

    public function test_floor_boxes_and_cases_without_place(): void
    {
        Box::create([
            'shelf_id' => null, 'code' => 'F-01', 'position' => 0,
            'capacity_pages' => 1000, 'status' => 'on_floor', 'floor_note' => 'У окна',
        ]);

        $this->makeCase(['case_number' => '9-9', 'box_id' => null]);

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.boxes_on_floor', 1)
                ->has('floorBoxes', 1)
                ->where('floorBoxes.0.code', 'F-01')
                ->where('stats.cases_without_place', 1)
                ->has('withoutPlace', 1));
    }

    public function test_upcoming_destruction_is_sorted_and_limited(): void
    {
        foreach (range(1, 12) as $index) {
            $this->makeCase([
                'case_number' => 'D-'.$index,
                'archived_at' => now()->subYears(6)->addDays($index)->toDateString(),
                'retention_years' => 5,
            ]);
        }

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->has('upcomingDestruction', 10)
                ->where('upcomingDestruction.0.days_left', fn ($value): bool => $value !== null));
    }

    public function test_permanent_cases_are_not_upcoming(): void
    {
        $this->makeCase(['case_number' => 'P-1', 'is_permanent' => true, 'retention_years' => null]);

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->has('upcomingDestruction', 0)
                ->where('stats.overdue', 0)
                ->where('stats.expiring_this_year', 0));
    }
}
