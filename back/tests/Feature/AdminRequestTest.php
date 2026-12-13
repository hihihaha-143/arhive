<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use App\Models\Box;
use App\Models\Department;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ArchiveRequest $requestModel;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);

        $department = Department::create(['name' => 'Отдел кадров']);

        $this->requestModel = ArchiveRequest::create([
            'applicant_lastname' => 'Иванов Иван Иванович',
            'department_id' => $department->id,
            'case_description' => 'Дело 12-3',
            'case_number' => null,
            'reason' => 'Для суда',
            'needed_until' => '2027-01-15',
            'status' => 'new',
        ]);
    }

    public function test_list_filters_by_status(): void
    {
        ArchiveRequest::create([
            'applicant_lastname' => 'Петрова М.С.', 'case_description' => 'Другое',
            'status' => 'closed',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/requests?status=new')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Requests/Index')
                ->has('items.data', 1)
                ->where('items.data.0.status', 'new'));
    }

    public function test_list_filters_by_date_range(): void
    {
        $this->requestModel->forceFill(['created_at' => now()->subDays(40)])->save();

        ArchiveRequest::create([
            'applicant_lastname' => 'Свежая Заявка', 'case_description' => 'x', 'status' => 'new',
        ]);

        $from = now()->subDays(3)->toDateString();

        $this->actingAs($this->admin)
            ->get('/admin/requests?date_from='.$from)
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 1));
    }

    public function test_card_shows_request(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/requests/{$this->requestModel->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Requests/Show')
                ->where('request.number', $this->requestModel->request_number)
                ->has('statuses'));
    }

    public function test_status_can_be_changed_with_comment(): void
    {
        $this->actingAs($this->admin)
            ->patch("/admin/requests/{$this->requestModel->id}/status", [
                'status' => 'ready',
                'admin_comment' => 'Дело найдено, готово к выдаче',
            ])
            ->assertRedirect();

        $this->requestModel->refresh();
        $this->assertSame('ready', $this->requestModel->status);
        $this->assertSame('Дело найдено, готово к выдаче', $this->requestModel->admin_comment);
    }

    public function test_status_change_is_written_to_activity_log(): void
    {
        $this->actingAs($this->admin)
            ->patch("/admin/requests/{$this->requestModel->id}/status", [
                'status' => 'in_progress',
                'admin_comment' => 'Взяли в работу',
            ])
            ->assertRedirect();

        $activity = \Spatie\Activitylog\Models\Activity::query()
            ->where('subject_type', \App\Models\ArchiveRequest::class)
            ->where('subject_id', $this->requestModel->id)
            ->where('event', 'updated')
            ->latest()
            ->firstOrFail();

        $this->assertSame('request', $activity->log_name);
        $this->assertSame('in_progress', $activity->attribute_changes['attributes']['status']);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->patch("/admin/requests/{$this->requestModel->id}/status", ['status' => 'whatever'])
            ->assertSessionHasErrors('status');
    }

    public function test_scan_pdf_is_uploaded_outside_public_and_downloadable(): void
    {
        $file = UploadedFile::fake()->create('scan.pdf', 120, 'application/pdf');

        $this->actingAs($this->admin)
            ->post("/admin/requests/{$this->requestModel->id}/scan", ['scan' => $file])
            ->assertRedirect();

        $this->requestModel->refresh();
        $this->assertNotNull($this->requestModel->approval_document_path);
        $this->assertStringStartsWith('requests/', $this->requestModel->approval_document_path);
        Storage::disk('local')->assertExists($this->requestModel->approval_document_path);

        $this->actingAs($this->admin)
            ->get("/admin/requests/{$this->requestModel->id}/scan")
            ->assertOk();
    }

    public function test_scan_rejects_non_pdf(): void
    {
        $file = UploadedFile::fake()->create('scan.txt', 10, 'text/plain');

        $this->actingAs($this->admin)
            ->post("/admin/requests/{$this->requestModel->id}/scan", ['scan' => $file])
            ->assertSessionHasErrors('scan');

        $this->assertNull($this->requestModel->fresh()->approval_document_path);
    }

    public function test_attach_case_sets_number_and_volume(): void
    {
        $this->seed(\Database\Seeders\StorageSeeder::class);

        $box = Box::create([
            'shelf_id' => Shelf::firstOrFail()->id, 'code' => 'A-1-01',
            'position' => 1, 'capacity_pages' => 1000, 'status' => 'in_use',
        ]);

        $case = ArchiveCase::create([
            'case_number' => '12-3', 'volume_no' => 2, 'employee_fio' => 'Иванов Иван Иванович',
            'box_id' => $box->id, 'archived_at' => '2020-01-01', 'retention_years' => 10,
            'pages_count' => 100, 'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->post("/admin/requests/{$this->requestModel->id}/case", ['case_id' => $case->id])
            ->assertRedirect();

        $this->requestModel->refresh();
        $this->assertSame('12-3', $this->requestModel->case_number);
        $this->assertSame(2, $this->requestModel->volume_no);
    }

    public function test_case_search_returns_matches(): void
    {
        $this->seed(\Database\Seeders\StorageSeeder::class);

        ArchiveCase::create([
            'case_number' => '77-9', 'volume_no' => 1, 'employee_fio' => 'Петрова Мария Сергеевна',
            'archived_at' => '2020-01-01', 'retention_years' => 5, 'pages_count' => 50, 'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/admin/cases/search?q=Петрова')
            ->assertOk();

        $this->assertCount(1, $response->json('items'));
        $this->assertSame('77-9', $response->json('items.0.number'));
    }

    public function test_blank_download_from_admin(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/requests/{$this->requestModel->id}/blank?format=pdf")
            ->assertOk();
    }

    public function test_new_requests_counter_is_shared(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('requests_new_count', 1));
    }
}
