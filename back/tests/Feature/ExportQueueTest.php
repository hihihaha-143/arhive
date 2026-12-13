<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\Export;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExportQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(\Database\Seeders\StorageSeeder::class);
        $this->seed(\Database\Seeders\SettingsSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);

        $box = Box::create([
            'shelf_id' => Shelf::firstOrFail()->id, 'code' => 'A-1-01',
            'position' => 1, 'capacity_pages' => 1000, 'status' => 'in_use',
        ]);

        ArchiveCase::create([
            'case_number' => '12-3', 'volume_no' => 1, 'employee_fio' => 'Иванов Иван Иванович',
            'box_id' => $box->id, 'archived_at' => '2018-03-01', 'retention_years' => 10,
            'pages_count' => 120, 'status' => 'active',
        ]);
    }

    public function test_inventory_export_is_queued_and_ready(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/exports', ['type' => 'inventory', 'format' => 'xlsx'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $export = Export::firstOrFail();

        // В тестах очередь синхронная, поэтому задание выполняется сразу.
        $this->assertSame('ready', $export->status);
        $this->assertNotNull($export->file_path);
        Storage::disk('local')->assertExists($export->file_path);
    }

    public function test_ready_export_can_be_downloaded(): void
    {
        $this->actingAs($this->admin)->post('/admin/exports', ['type' => 'inventory', 'format' => 'pdf']);

        $export = Export::firstOrFail();

        $this->actingAs($this->admin)
            ->get("/admin/exports/{$export->id}/download")
            ->assertOk();
    }

    public function test_pending_export_cannot_be_downloaded(): void
    {
        $export = Export::create([
            'user_id' => $this->admin->id,
            'type' => 'inventory',
            'format' => 'xlsx',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->get("/admin/exports/{$export->id}/download")
            ->assertNotFound();
    }

    public function test_unknown_type_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/exports', ['type' => 'unknown', 'format' => 'xlsx'])
            ->assertSessionHasErrors('type');

        $this->assertSame(0, Export::count());
    }

    public function test_export_failure_is_recorded(): void
    {
        $export = Export::create([
            'user_id' => $this->admin->id,
            'type' => 'нет-такого',
            'format' => 'xlsx',
            'status' => 'pending',
        ]);

        (new \App\Jobs\ExportJob($export->id))->handle(app(\App\Exports\DocumentBuilder::class));

        $export->refresh();
        $this->assertSame('failed', $export->status);
        $this->assertStringContainsString('Неизвестный тип', (string) $export->error);
    }

    public function test_reports_page_lists_exports(): void
    {
        $this->actingAs($this->admin)->post('/admin/exports', ['type' => 'inventory', 'format' => 'xlsx']);

        $this->actingAs($this->admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Index')
                ->has('exports', 1)
                ->where('exports.0.status', 'ready'));
    }
}
