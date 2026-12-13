<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use App\Models\Box;
use App\Models\CaseLoan;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Box $box;

    private ArchiveCase $case;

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

        $this->case = $this->makeCase('12-3', 1);
    }

    private function makeCase(string $number, int $volume = 1, array $attributes = []): ArchiveCase
    {
        return ArchiveCase::create([
            'case_number' => $number,
            'volume_no' => $volume,
            'employee_fio' => 'Иванов Иван Иванович',
            'box_id' => $this->box->id,
            'archived_at' => '2024-01-01',
            'retention_years' => 10,
            'pages_count' => 100,
            'status' => $attributes['status'] ?? 'active',
        ]);
    }

    private function issue(array $overrides = []): void
    {
        $this->actingAs($this->admin)->post('/admin/loans/issue', [
            'case_id' => $this->case->id,
            'issued_to' => 'Петрова Мария Сергеевна',
            'issued_department' => 'Отдел кадров',
            'issued_at' => now()->toDateString(),
            'due_at' => now()->addDays(14)->toDateString(),
            ...$overrides,
        ]);
    }

    public function test_volume_can_be_issued(): void
    {
        $this->issue();

        $loan = CaseLoan::firstOrFail();
        $this->assertSame($this->case->id, $loan->case_id);
        $this->assertNull($loan->returned_at);
        $this->assertSame('issued', $this->case->fresh()->status);
    }

    public function test_second_issue_of_same_volume_is_blocked(): void
    {
        $this->issue();

        $this->actingAs($this->admin)
            ->post('/admin/loans/issue', [
                'case_id' => $this->case->id,
                'issued_to' => 'Другой человек',
                'issued_at' => now()->toDateString(),
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, CaseLoan::count());
    }

    public function test_set_is_issued_with_separate_records(): void
    {
        $v2 = $this->makeCase('12-3', 2);

        $this->issue(['with_volumes' => true]);

        $this->assertSame(2, CaseLoan::count());
        $this->assertSame('issued', $v2->fresh()->status);
    }

    public function test_return_closes_loan_and_restores_status(): void
    {
        $this->issue();
        $loan = CaseLoan::firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/loans/{$loan->id}/return", ['returned_at' => now()->toDateString()])
            ->assertRedirect();

        $this->assertNotNull($loan->fresh()->returned_at);
        $this->assertSame('active', $this->case->fresh()->status);
    }

    public function test_second_return_is_rejected(): void
    {
        $this->issue();
        $loan = CaseLoan::firstOrFail();

        $this->actingAs($this->admin)->post("/admin/loans/{$loan->id}/return", ['returned_at' => now()->toDateString()]);
        $this->actingAs($this->admin)
            ->post("/admin/loans/{$loan->id}/return", ['returned_at' => now()->toDateString()])
            ->assertSessionHas('error');
    }

    public function test_overdue_days_are_counted(): void
    {
        $this->issue(['due_at' => now()->subDays(10)->toDateString(), 'issued_at' => now()->subDays(20)->toDateString()]);

        $loan = CaseLoan::firstOrFail();
        $this->assertSame(10, $loan->days_overdue);

        $this->actingAs($this->admin)
            ->get('/admin/loans?state=overdue')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Loans/Index')
                ->has('loans.data', 1)
                ->where('loans.data.0.days_overdue', 10)
                ->where('stats.overdue', 1));
    }

    public function test_journal_filters_by_state_and_period(): void
    {
        $this->issue();

        $this->actingAs($this->admin)
            ->get('/admin/loans?state=open')
            ->assertInertia(fn (Assert $page) => $page->has('loans.data', 1));

        $this->actingAs($this->admin)
            ->get('/admin/loans?state=closed')
            ->assertInertia(fn (Assert $page) => $page->has('loans.data', 0));

        $this->actingAs($this->admin)
            ->get('/admin/loans?date_from='.now()->addDay()->toDateString())
            ->assertInertia(fn (Assert $page) => $page->has('loans.data', 0));
    }

    public function test_dashboard_counts_match_journal(): void
    {
        $this->issue(['due_at' => now()->subDay()->toDateString(), 'issued_at' => now()->subDays(5)->toDateString()]);

        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.issued_now', 1)
                ->where('stats.overdue_returns', 1));

        $this->actingAs($this->admin)
            ->get('/admin/loans?state=open')
            ->assertInertia(fn (Assert $page) => $page->where('stats.open', 1));
    }

    public function test_journal_export_is_excel(): void
    {
        $this->issue();

        $response = $this->actingAs($this->admin)->get('/admin/loans/export?state=open');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('Content-Type'));
    }

    public function test_issued_volume_blocks_destruction_act(): void
    {
        $this->case->update(['archived_at' => '2010-01-01', 'retention_years' => 5]);
        $this->case->refresh();

        $this->issue();

        $this->actingAs($this->admin)
            ->post('/admin/destruction/acts', ['case_numbers' => ['12-3'], 'year' => now()->year])
            ->assertSessionHas('error');

        $this->assertSame(0, \App\Models\DestructionAct::count());
    }

    public function test_return_suggests_closing_request(): void
    {
        $request = ArchiveRequest::create([
            'applicant_lastname' => 'Заявитель', 'case_description' => 'Дело 12-3', 'status' => 'issued',
        ]);

        $this->issue(['request_id' => $request->id]);
        $loan = CaseLoan::firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/loans/{$loan->id}/return", ['returned_at' => now()->toDateString()])
            ->assertSessionHas('success', fn (string $text): bool => str_contains($text, 'закрыть'));
    }
}
