<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DestructionTest extends TestCase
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
            'volume_no' => $attributes['volume_no'] ?? 1,
            'employee_fio' => $attributes['employee_fio'] ?? 'Иванов Иван Иванович',
            'box_id' => $attributes['box_id'] ?? $this->box->id,
            'archived_at' => $attributes['archived_at'] ?? '2010-01-01',
            'retention_years' => $attributes['retention_years'] ?? 5,
            'is_permanent' => $attributes['is_permanent'] ?? false,
            'pages_count' => $attributes['pages_count'] ?? 100,
            'status' => $attributes['status'] ?? 'active',
        ]);
    }

    public function test_list_includes_only_expired_non_permanent_cases(): void
    {
        $this->makeCase(['case_number' => 'OLD-1']);
        $this->makeCase(['case_number' => 'FUTURE-1', 'archived_at' => '2025-01-01', 'retention_years' => 10]);
        $this->makeCase(['case_number' => 'PERM-1', 'is_permanent' => true, 'retention_years' => null]);
        $this->makeCase(['case_number' => 'GONE-1', 'status' => 'destroyed']);

        $this->actingAs($this->admin)
            ->get('/admin/destruction')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Destruction/Index')
                ->has('groups', 1)
                ->where('groups.0.case_number', 'OLD-1')
                ->where('groups.0.can_destroy', true));
    }

    public function test_group_contains_all_volumes_of_case(): void
    {
        $this->makeCase(['case_number' => '5-5', 'volume_no' => 1]);
        $this->makeCase(['case_number' => '5-5', 'volume_no' => 2]);

        $this->actingAs($this->admin)
            ->get('/admin/destruction')
            ->assertInertia(fn (Assert $page) => $page
                ->has('groups', 1)
                ->has('groups.0.volumes', 2)
                ->where('groups.0.can_destroy', true));
    }

    public function test_case_with_unexpired_volume_is_blocked_with_reason(): void
    {
        $this->makeCase(['case_number' => '6-6', 'volume_no' => 1]);
        $this->makeCase([
            'case_number' => '6-6', 'volume_no' => 2,
            'archived_at' => '2024-01-01', 'retention_years' => 10,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/destruction')
            ->assertInertia(fn (Assert $page) => $page
                ->where('groups.0.can_destroy', false)
                ->where('groups.0.blockers.0', fn (string $text): bool => str_contains($text, 'том 2')));
    }

    public function test_issued_volume_blocks_destruction(): void
    {
        $this->makeCase(['case_number' => '7-7', 'status' => 'issued']);

        $this->actingAs($this->admin)
            ->get('/admin/destruction')
            ->assertInertia(fn (Assert $page) => $page
                ->where('groups.0.can_destroy', false)
                ->where('groups.0.blockers.0', fn (string $text): bool => str_contains($text, 'выдан')));
    }

    public function test_list_can_be_switched_by_year(): void
    {
        $this->makeCase(['case_number' => 'OLD-1']);

        $this->actingAs($this->admin)
            ->get('/admin/destruction?year='.(now()->year - 20))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('groups', 0));
    }

    public function test_export_works_in_three_formats(): void
    {
        $this->makeCase();

        foreach (['xlsx' => 'spreadsheetml', 'docx' => 'wordprocessingml', 'pdf' => 'application/pdf'] as $format => $type) {
            $response = $this->actingAs($this->admin)->get("/admin/destruction/export?format={$format}");

            $response->assertOk();
            $this->assertStringContainsString($type, (string) $response->headers->get('Content-Type'));
        }
    }

    public function test_recalc_command_fixes_destroy_after(): void
    {
        $case = $this->makeCase(['archived_at' => '2010-01-01', 'retention_years' => 5]);

        DB::table('cases')->where('id', $case->id)->update(['destroy_after' => '1999-01-01']);

        $this->artisan('cases:recalc-retention')->assertSuccessful();

        $this->assertSame('2015-01-01', $case->fresh()->destroy_after->toDateString());
    }

    public function test_recalc_command_dry_run_does_not_change(): void
    {
        $case = $this->makeCase();

        DB::table('cases')->where('id', $case->id)->update(['destroy_after' => '1999-01-01']);

        $this->artisan('cases:recalc-retention', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame('1999-01-01', $case->fresh()->destroy_after->toDateString());
    }

    public function test_retention_schedule_is_registered(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('cases:recalc-retention')->assertSuccessful();
    }
}
