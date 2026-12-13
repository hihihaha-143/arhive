<?php

namespace Tests\Feature;

use App\Models\Box;
use App\Models\Rack;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StorageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор',
            'login' => 'admin',
            'password' => 'secret123',
            'is_admin' => true,
            'is_active' => true,
        ]);
    }

    private function makeBox(array $attributes = []): Box
    {
        return Box::create([
            'shelf_id' => $attributes['shelf_id'] ?? Shelf::firstOrFail()->id,
            'code' => $attributes['code'] ?? 'A-1-01',
            'position' => 1,
            'capacity_pages' => 1000,
            'status' => $attributes['status'] ?? 'in_use',
            'floor_note' => $attributes['floor_note'] ?? null,
            'note' => $attributes['note'] ?? null,
        ]);
    }

    public function test_storage_schema_shows_racks_shelves_and_boxes(): void
    {
        $this->makeBox();

        $this->actingAs($this->admin)
            ->get('/admin/storage')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Storage/Index')
                ->has('racks', 8)
                ->has('floorBoxes')
                ->where('stats.racks', 8)
                ->where('stats.shelves', 32)
                ->where('stats.boxes', 1));
    }

    public function test_box_is_created_on_shelf(): void
    {
        $shelf = Shelf::firstOrFail();

        $this->actingAs($this->admin)
            ->post('/admin/boxes', [
                'code' => 'A-1-99',
                'shelf_id' => $shelf->id,
                'capacity_pages' => 1200,
                'position' => 3,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('boxes', [
            'code' => 'A-1-99',
            'shelf_id' => $shelf->id,
            'status' => 'in_use',
            'capacity_pages' => 1200,
        ]);
    }

    public function test_duplicate_box_code_is_rejected(): void
    {
        $this->makeBox(['code' => 'DUP-01']);

        $this->actingAs($this->admin)
            ->post('/admin/boxes', [
                'code' => 'DUP-01',
                'shelf_id' => Shelf::firstOrFail()->id,
                'capacity_pages' => 1000,
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Box::where('code', 'DUP-01')->count());
    }

    public function test_box_can_be_moved_to_floor_and_back(): void
    {
        $box = $this->makeBox();

        $this->actingAs($this->admin)
            ->post("/admin/boxes/{$box->id}/floor", ['floor_note' => 'У окна'])
            ->assertRedirect();

        $box->refresh();
        $this->assertNull($box->shelf_id);
        $this->assertSame('on_floor', $box->status);
        $this->assertSame('У окна', $box->floor_note);

        $shelf = Shelf::skip(1)->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/boxes/{$box->id}/shelf", ['shelf_id' => $shelf->id])
            ->assertRedirect();

        $box->refresh();
        $this->assertSame($shelf->id, $box->shelf_id);
        $this->assertSame('in_use', $box->status);
        $this->assertNull($box->floor_note);
    }

    public function test_floor_note_is_required(): void
    {
        $box = $this->makeBox();

        $this->actingAs($this->admin)
            ->post("/admin/boxes/{$box->id}/floor", ['floor_note' => ''])
            ->assertSessionHasErrors('floor_note');

        $this->assertSame('in_use', $box->fresh()->status);
    }

    public function test_shelf_with_boxes_cannot_be_deleted(): void
    {
        $box = $this->makeBox();
        $shelf = $box->shelf;

        $this->actingAs($this->admin)
            ->delete("/admin/shelves/{$shelf->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('shelves', ['id' => $shelf->id]);
    }

    public function test_empty_shelf_can_be_deleted(): void
    {
        $shelf = Shelf::whereDoesntHave('boxes')->firstOrFail();

        $this->actingAs($this->admin)
            ->delete("/admin/shelves/{$shelf->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('shelves', ['id' => $shelf->id]);
    }

    public function test_box_is_removed_from_use_with_soft_delete(): void
    {
        $box = $this->makeBox();

        $this->actingAs($this->admin)
            ->delete("/admin/boxes/{$box->id}")
            ->assertRedirect(route('admin.storage'));

        $this->assertSoftDeleted('boxes', ['id' => $box->id]);
    }

    public function test_box_with_cases_is_not_removed_without_reassign(): void
    {
        $box = $this->makeBox(['code' => 'HAS-01']);

        \App\Models\ArchiveCase::create([
            'case_number' => '5-5', 'volume_no' => 1, 'employee_fio' => 'Иванов И.И.',
            'box_id' => $box->id, 'archived_at' => '2020-01-01', 'retention_years' => 5,
            'pages_count' => 100, 'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->delete("/admin/boxes/{$box->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('boxes', ['id' => $box->id, 'deleted_at' => null]);
    }

    public function test_box_with_cases_is_removed_after_reassign(): void
    {
        $source = $this->makeBox(['code' => 'FROM-01']);
        $target = $this->makeBox(['code' => 'TO-01', 'shelf_id' => Shelf::skip(2)->firstOrFail()->id]);

        \App\Models\ArchiveCase::create([
            'case_number' => '6-6', 'volume_no' => 1, 'employee_fio' => 'Петров П.П.',
            'box_id' => $source->id, 'archived_at' => '2020-01-01', 'retention_years' => 5,
            'pages_count' => 100, 'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->delete("/admin/boxes/{$source->id}", ['reassign_to' => $target->id])
            ->assertRedirect(route('admin.storage'));

        $this->assertSoftDeleted('boxes', ['id' => $source->id]);
        $this->assertSame($target->id, \App\Models\ArchiveCase::where('case_number', '6-6')->value('box_id'));
    }

    public function test_box_card_shows_place_and_capacity(): void
    {
        $box = $this->makeBox();

        $this->actingAs($this->admin)
            ->get("/admin/boxes/{$box->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Boxes/Show')
                ->where('box.code', $box->code)
                ->where('box.capacity_pages', 1000)
                ->where('box.status', 'in_use')
                ->has('shelves'));
    }

    public function test_box_fullness_is_computed_by_pages(): void
    {
        $box = $this->makeBox(['code' => 'F-01']);

        \App\Models\ArchiveCase::create([
            'case_number' => '1-1', 'volume_no' => 1, 'employee_fio' => 'Иванов И.И.',
            'box_id' => $box->id, 'archived_at' => '2020-01-01', 'retention_years' => 5,
            'pages_count' => 300, 'status' => 'active',
        ]);
        \App\Models\ArchiveCase::create([
            'case_number' => '1-2', 'volume_no' => 1, 'employee_fio' => 'Петров П.П.',
            'box_id' => $box->id, 'archived_at' => '2020-01-01', 'retention_years' => 5,
            'pages_count' => 400, 'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/storage')
            ->assertInertia(function (Assert $page): void {
                $boxes = collect($page->toArray()['props']['racks'])
                    ->flatMap(fn (array $rack) => $rack['shelves'])
                    ->flatMap(fn (array $shelf) => $shelf['boxes'])
                    ->keyBy('code');

                $this->assertSame(700, $boxes['F-01']['pages_count']);
                $this->assertSame(2, $boxes['F-01']['cases_count']);
                $this->assertSame(70, $boxes['F-01']['fill_percent']);
            });
    }

    public function test_box_over_capacity_is_soft_warning_not_blocker(): void
    {
        $box = $this->makeBox(['code' => 'OVER-01']);

        \App\Models\ArchiveCase::create([
            'case_number' => '9-1', 'volume_no' => 1, 'employee_fio' => 'Сидоров С.С.',
            'box_id' => $box->id, 'archived_at' => '2020-01-01', 'retention_years' => 5,
            'pages_count' => 1500, 'status' => 'active',
        ]);

        $this->actingAs($this->admin)->get('/admin/storage')->assertOk();

        $this->assertSame(150, $this->fillPercentFor('OVER-01'));
    }

    private function fillPercentFor(string $code): int
    {
        $response = $this->actingAs($this->admin)->get('/admin/storage');
        $props = $response->viewData('page')['props'];

        return collect($props['racks'])
            ->flatMap(fn (array $rack) => $rack['shelves'])
            ->flatMap(fn (array $shelf) => $shelf['boxes'])
            ->firstWhere('code', $code)['fill_percent'];
    }

    public function test_racks_page_lists_shelves(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/racks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Racks/Index')
                ->has('racks', 8)
                ->where('racks.0.shelves_count', 4));
    }

    public function test_rack_name_can_be_edited(): void
    {
        $rack = Rack::firstOrFail();

        $this->actingAs($this->admin)
            ->put("/admin/racks/{$rack->id}", ['name' => 'Стеллаж у входа'])
            ->assertRedirect();

        $this->assertSame('Стеллаж у входа', $rack->fresh()->name);
    }

    public function test_new_shelf_can_be_added(): void
    {
        $rack = Rack::firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/racks/{$rack->id}/shelves", ['level' => 5, 'code' => $rack->code.'-5'])
            ->assertRedirect();

        $this->assertDatabaseHas('shelves', ['rack_id' => $rack->id, 'level' => 5, 'code' => $rack->code.'-5']);
    }

    public function test_duplicate_shelf_level_is_rejected(): void
    {
        $rack = Rack::firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/racks/{$rack->id}/shelves", ['level' => 1, 'code' => 'ZZ-1'])
            ->assertSessionHasErrors('level');
    }
}
