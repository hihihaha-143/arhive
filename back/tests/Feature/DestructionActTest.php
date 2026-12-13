<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\DestructionAct;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DestructionActTest extends TestCase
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
            'box_id' => $this->box->id,
            'archived_at' => $attributes['archived_at'] ?? '2010-01-01',
            'retention_years' => $attributes['retention_years'] ?? 5,
            'is_permanent' => $attributes['is_permanent'] ?? false,
            'pages_count' => $attributes['pages_count'] ?? 100,
            'status' => $attributes['status'] ?? 'active',
        ]);
    }

    public function test_act_is_created_and_marks_cases_destroyed(): void
    {
        $v1 = $this->makeCase(['case_number' => '4-4', 'volume_no' => 1]);
        $v2 = $this->makeCase(['case_number' => '4-4', 'volume_no' => 2]);

        $this->actingAs($this->admin)
            ->post('/admin/destruction/acts', ['case_numbers' => ['4-4'], 'year' => now()->year])
            ->assertRedirect();

        $act = DestructionAct::firstOrFail();
        $this->assertMatchesRegularExpression('/^А-\d{4}-0001$/', $act->act_number);
        $this->assertCount(2, $act->snapshot['items']);

        foreach ([$v1, $v2] as $volume) {
            $volume->refresh();
            $this->assertSame('destroyed', $volume->status);
            $this->assertSame($act->id, $volume->destruction_act_id);
            $this->assertNotNull($volume->destroyed_at);
        }
    }

    public function test_act_creation_is_logged(): void
    {
        $this->makeCase(['case_number' => '11-1']);

        $this->actingAs($this->admin)
            ->post('/admin/destruction/acts', ['case_numbers' => ['11-1'], 'year' => now()->year]);

        $act = DestructionAct::firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => DestructionAct::class,
            'subject_id' => $act->id,
            'event' => 'created',
            'log_name' => 'act',
        ]);
    }

    public function test_act_numbers_increment(): void
    {
        $this->makeCase(['case_number' => '1-1']);

        $this->actingAs($this->admin)->post('/admin/destruction/acts', ['case_numbers' => ['1-1'], 'year' => now()->year]);

        $this->makeCase(['case_number' => '2-2']);
        $this->actingAs($this->admin)->post('/admin/destruction/acts', ['case_numbers' => ['2-2'], 'year' => now()->year]);

        $this->assertSame(
            ['А-'.now()->year.'-0001', 'А-'.now()->year.'-0002'],
            DestructionAct::orderBy('id')->pluck('act_number')->all(),
        );
    }

    public function test_act_is_blocked_when_volume_not_expired(): void
    {
        $this->makeCase(['case_number' => '5-5', 'volume_no' => 1]);
        $this->makeCase([
            'case_number' => '5-5', 'volume_no' => 2,
            'archived_at' => '2024-01-01', 'retention_years' => 10,
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/destruction/acts', ['case_numbers' => ['5-5'], 'year' => now()->year])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $text): bool => str_contains($text, 'том 2'));

        $this->assertSame(0, DestructionAct::count());
        $this->assertSame(0, ArchiveCase::where('status', 'destroyed')->count());
    }

    public function test_act_is_blocked_for_issued_volume(): void
    {
        $this->makeCase(['case_number' => '6-6', 'status' => 'issued']);

        $this->actingAs($this->admin)
            ->post('/admin/destruction/acts', ['case_numbers' => ['6-6'], 'year' => now()->year])
            ->assertSessionHas('error', fn (string $text): bool => str_contains($text, 'выдан'));

        $this->assertSame(0, DestructionAct::count());
    }

    public function test_act_is_blocked_for_permanent_case(): void
    {
        $this->makeCase(['case_number' => '7-7', 'is_permanent' => true, 'retention_years' => null]);

        $this->actingAs($this->admin)
            ->post('/admin/destruction/acts', ['case_numbers' => ['7-7'], 'year' => now()->year])
            ->assertSessionHas('error', fn (string $text): bool => str_contains($text, 'постоянное'));

        $this->assertSame(0, DestructionAct::count());
    }

    public function test_snapshot_does_not_change_after_case_edit(): void
    {
        $case = $this->makeCase(['case_number' => '8-8', 'employee_fio' => 'Старое ФИО']);

        $this->actingAs($this->admin)->post('/admin/destruction/acts', ['case_numbers' => ['8-8'], 'year' => now()->year]);

        $act = DestructionAct::firstOrFail();

        $case->forceFill(['employee_fio' => 'Новое ФИО'])->saveQuietly();
        $case->delete();

        $this->assertSame('Старое ФИО', $act->fresh()->snapshot['items'][0]['employee_fio']);

        $response = $this->actingAs($this->admin)
            ->get("/admin/destruction/acts/{$act->id}/download?format=docx");
        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'act').'.docx';
        file_put_contents($path, $response->getFile()->getContent());
        $zip = new \ZipArchive();
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($path);

        $text = preg_replace('/\s+/', ' ', strip_tags((string) $xml));
        $this->assertStringContainsString('Старое ФИО', $text);
        $this->assertStringNotContainsString('Новое ФИО', $text);
    }

    public function test_act_downloads_in_two_formats(): void
    {
        $this->makeCase(['case_number' => '9-9']);
        $this->actingAs($this->admin)->post('/admin/destruction/acts', ['case_numbers' => ['9-9'], 'year' => now()->year]);

        $act = DestructionAct::firstOrFail();

        $this->actingAs($this->admin)
            ->get("/admin/destruction/acts/{$act->id}/download?format=pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_acts_list_and_card_render(): void
    {
        $this->makeCase(['case_number' => '3-3']);
        $this->actingAs($this->admin)->post('/admin/destruction/acts', ['case_numbers' => ['3-3'], 'year' => now()->year]);
        $act = DestructionAct::firstOrFail();

        $this->actingAs($this->admin)
            ->get('/admin/destruction/acts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Destruction/Acts')->has('acts', 1));

        $this->actingAs($this->admin)
            ->get("/admin/destruction/acts/{$act->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Destruction/ActShow')
                ->where('act.number', $act->act_number)
                ->has('act.items', 1));
    }

    public function test_destroyed_cases_leave_the_destruction_list(): void
    {
        $this->makeCase(['case_number' => '2-2']);
        $this->actingAs($this->admin)->post('/admin/destruction/acts', ['case_numbers' => ['2-2'], 'year' => now()->year]);

        $this->actingAs($this->admin)
            ->get('/admin/destruction')
            ->assertInertia(fn (Assert $page) => $page->has('groups', 0));
    }
}
