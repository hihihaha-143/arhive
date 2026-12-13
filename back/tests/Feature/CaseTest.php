<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CaseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Box $box;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);
        $this->seed(\Database\Seeders\StoragePeriodSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор',
            'login' => 'admin',
            'password' => 'secret123',
            'is_admin' => true,
            'is_active' => true,
        ]);

        $shelf = Shelf::firstOrFail();
        $this->box = Box::create([
            'shelf_id' => $shelf->id,
            'code' => 'A-1-01',
            'position' => 1,
            'capacity_pages' => 1000,
            'status' => 'in_use',
        ]);
    }

    private function makeCase(array $attributes = []): ArchiveCase
    {
        return ArchiveCase::create([
            'case_number' => $attributes['case_number'] ?? '12-3',
            'volume_no' => $attributes['volume_no'] ?? 1,
            'employee_fio' => $attributes['employee_fio'] ?? 'Иванов Иван Иванович',
            'box_id' => array_key_exists('box_id', $attributes) ? $attributes['box_id'] : $this->box->id,
            'archived_at' => $attributes['archived_at'] ?? '2018-03-01',
            'retention_years' => $attributes['retention_years'] ?? 10,
            'is_permanent' => $attributes['is_permanent'] ?? false,
            'pages_count' => $attributes['pages_count'] ?? 120,
            'status' => $attributes['status'] ?? 'active',
        ]);
    }

    public function test_cases_index_is_available(): void
    {
        $this->makeCase();

        $this->actingAs($this->admin)
            ->get('/admin/cases')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Cases/Index')
                ->has('cases.data', 1)
                ->where('cases.data.0.display_number', '12-3')
                ->has('options.racks'));
    }

    public function test_destroy_after_is_computed_from_archived_at_and_retention(): void
    {
        $case = $this->makeCase(['archived_at' => '2018-03-01', 'retention_years' => 10]);

        $this->assertSame('2028-03-01', $case->destroy_after->toDateString());
    }

    public function test_permanent_case_has_no_destroy_date_and_archived_forever_status(): void
    {
        $case = $this->makeCase(['is_permanent' => true, 'retention_years' => null]);

        $this->assertNull($case->destroy_after);
        $this->assertSame('archived_forever', $case->status);
    }

    public function test_case_can_be_created_through_form(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/cases', [
                'case_number' => '77-1',
                'volume_no' => 1,
                'employee_fio' => 'Петрова Мария Сергеевна',
                'box_id' => $this->box->id,
                'archived_at' => '2020-05-05',
                'retention_years' => 25,
                'is_permanent' => false,
                'status' => 'active',
                'pages_count' => 210,
            ])
            ->assertRedirect();

        $created = ArchiveCase::where('case_number', '77-1')->firstOrFail();

        // Дата хранится как DATE; в SQLite строка содержит ещё время, поэтому сравниваем дату.
        $this->assertSame('2045-05-05', $created->destroy_after->toDateString());
    }

    public function test_duplicate_volume_number_is_rejected(): void
    {
        $this->makeCase(['case_number' => '12-3', 'volume_no' => 1]);

        $this->actingAs($this->admin)
            ->post('/admin/cases', [
                'case_number' => '12-3',
                'volume_no' => 1,
                'employee_fio' => 'Другой Человек',
                'archived_at' => '2020-01-01',
                'retention_years' => 5,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('volume_no');
    }

    public function test_case_card_lists_all_volumes(): void
    {
        $first = $this->makeCase(['case_number' => '5-5', 'volume_no' => 1]);
        $this->makeCase(['case_number' => '5-5', 'volume_no' => 2, 'archived_at' => '2019-01-01']);
        $this->makeCase(['case_number' => '5-5', 'volume_no' => 3, 'archived_at' => '2020-01-01']);

        $this->actingAs($this->admin)
            ->get("/admin/cases/{$first->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Cases/Show')
                ->has('volumes', 3)
                ->where('volumes.0.volume_no', 1)
                ->where('volumes.2.volume_no', 3));
    }

    public function test_search_filters_by_number_and_fio(): void
    {
        $this->makeCase(['case_number' => '12-3', 'employee_fio' => 'Иванов Иван']);
        $this->makeCase(['case_number' => '77-9', 'employee_fio' => 'Петрова Мария']);

        $this->actingAs($this->admin)
            ->get('/admin/cases?q=Петрова')
            ->assertInertia(fn (Assert $page) => $page
                ->has('cases.data', 1)
                ->where('cases.data.0.case_number', '77-9'));
    }

    public function test_filter_without_place_shows_only_unassigned(): void
    {
        $this->makeCase(['case_number' => '1-1']);
        $this->makeCase(['case_number' => '2-2', 'box_id' => null]);

        $this->actingAs($this->admin)
            ->get('/admin/cases?place=none')
            ->assertInertia(fn (Assert $page) => $page
                ->has('cases.data', 1)
                ->where('cases.data.0.case_number', '2-2'));
    }

    public function test_bulk_move_to_box(): void
    {
        $first = $this->makeCase(['case_number' => '1-1', 'box_id' => null]);
        $second = $this->makeCase(['case_number' => '2-2', 'box_id' => null]);

        $this->actingAs($this->admin)
            ->post('/admin/cases/bulk', [
                'ids' => [$first->id, $second->id],
                'action' => 'move_box',
                'box_id' => $this->box->id,
            ])
            ->assertRedirect();

        $this->assertSame(2, ArchiveCase::where('box_id', $this->box->id)->count());
    }

    public function test_bulk_with_volumes_covers_whole_set(): void
    {
        $v1 = $this->makeCase(['case_number' => '9-9', 'volume_no' => 1, 'box_id' => null]);
        $v2 = $this->makeCase(['case_number' => '9-9', 'volume_no' => 2, 'box_id' => null]);

        // Выбран только первый том, но с флагом «весь комплект» переносится и второй.
        $this->actingAs($this->admin)
            ->post('/admin/cases/bulk', [
                'ids' => [$v1->id],
                'action' => 'move_box',
                'box_id' => $this->box->id,
                'with_volumes' => 1,
            ])
            ->assertRedirect();

        $this->assertSame($this->box->id, $v1->fresh()->box_id);
        $this->assertSame($this->box->id, $v2->fresh()->box_id);
    }

    public function test_bulk_retention_recalculates_destroy_after(): void
    {
        $case = $this->makeCase(['archived_at' => '2015-06-01', 'retention_years' => 5]);
        $this->assertSame('2020-06-01', $case->destroy_after->toDateString());

        $this->actingAs($this->admin)
            ->post('/admin/cases/bulk', [
                'ids' => [$case->id],
                'action' => 'retention',
                'retention_years' => 50,
            ])
            ->assertRedirect();

        $this->assertSame('2065-06-01', $case->fresh()->destroy_after->toDateString());
    }

    public function test_bulk_delete_and_restore(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->admin)
            ->post('/admin/cases/bulk', ['ids' => [$case->id], 'action' => 'delete'])
            ->assertRedirect();

        $this->assertSoftDeleted('cases', ['id' => $case->id]);

        $this->actingAs($this->admin)
            ->post("/admin/cases/{$case->id}/restore")
            ->assertRedirect();

        $this->assertNotSoftDeleted('cases', ['id' => $case->id]);
    }

    public function test_expired_filter_finds_destroyable_cases(): void
    {
        $this->makeCase(['case_number' => 'OLD-1', 'archived_at' => '2000-01-01', 'retention_years' => 3]);
        $this->makeCase(['case_number' => 'NEW-1', 'archived_at' => now()->subYear()->toDateString(), 'retention_years' => 50]);

        $this->actingAs($this->admin)
            ->get('/admin/cases?expiring=expired')
            ->assertInertia(fn (Assert $page) => $page
                ->has('cases.data', 1)
                ->where('cases.data.0.case_number', 'OLD-1'));
    }

    public function test_trashed_cases_are_listed_separately(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->admin)->delete("/admin/cases/{$case->id}");

        $this->actingAs($this->admin)
            ->get('/admin/cases')
            ->assertInertia(fn (Assert $page) => $page->has('cases.data', 0));

        $this->actingAs($this->admin)
            ->get('/admin/cases?trashed=1')
            ->assertInertia(fn (Assert $page) => $page->has('cases.data', 1));
    }

    public function test_case_change_is_written_to_activity_log(): void
    {
        $case = $this->makeCase(['employee_fio' => 'Иванов Иван Иванович']);

        $this->actingAs($this->admin)
            ->put("/admin/cases/{$case->id}", [
                'case_number' => $case->case_number,
                'volume_no' => $case->volume_no,
                'employee_fio' => 'Петрова Мария Сергеевна',
                'archived_at' => $case->archived_at->toDateString(),
                'retention_years' => $case->retention_years,
                'status' => 'active',
                'box_id' => $this->box->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => \App\Models\ArchiveCase::class,
            'subject_id' => $case->id,
            'event' => 'updated',
            'log_name' => 'case',
        ]);

        $activity = \Spatie\Activitylog\Models\Activity::where('subject_id', $case->id)
            ->where('event', 'updated')
            ->latest()
            ->firstOrFail();

        $this->assertSame('Петрова Мария Сергеевна', $activity->attribute_changes['attributes']['employee_fio']);
        $this->assertSame('Иванов Иван Иванович', $activity->attribute_changes['old']['employee_fio']);
    }

    public function test_non_admin_cannot_reach_cases(): void
    {
        $user = User::create([
            'name' => 'Гость',
            'login' => 'guest',
            'password' => 'secret123',
            'is_admin' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/admin/cases')->assertForbidden();
    }
}
