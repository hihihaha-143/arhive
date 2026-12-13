<?php

namespace Tests\Feature;

use App\Models\ArchiveRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ScaffoldTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attributes = []): User
    {
        return User::create([
            ...$attributes,
            'name' => 'Администратор',
            'login' => $attributes['login'] ?? 'admin',
            'password' => 'secret123',
            'is_admin' => $attributes['is_admin'] ?? true,
            'is_active' => $attributes['is_active'] ?? true,
        ]);
    }

    private function validForm(array $overrides = []): array
    {
        return [
            'applicant_lastname' => 'Иванова Мария Петровна',
            'case_description' => 'Дело 12-3',
            'needed_until' => now()->addDays(10)->toDateString(),
            'reason' => 'Для суда',
            'website' => '',
            ...$overrides,
        ];
    }

    public function test_guest_sees_login_page_with_public_entry(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->has('departments')
                ->has('employees')
                ->has('defaults.needed_until'));
    }

    public function test_guest_is_redirected_from_admin_area(): void
    {
        $this->get('/admin')->assertRedirect('/');
        $this->get('/admin/cases')->assertRedirect('/');
    }

    public function test_admin_can_login_and_open_dashboard(): void
    {
        $this->admin();

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'secret123',
        ])->assertRedirect('/admin');

        $this->assertAuthenticated();
        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('auth_logs', ['event' => 'success', 'login' => 'admin']);
    }

    public function test_failed_login_is_logged(): void
    {
        $this->admin();

        $this->post('/login', ['login' => 'admin', 'password' => 'неверный']);

        $this->assertGuest();
        $this->assertDatabaseHas('auth_logs', ['event' => 'failed', 'login' => 'admin']);
    }

    public function test_remember_me_issues_recaller_cookie(): void
    {
        $this->admin();

        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'secret123',
            'remember' => true,
        ]);

        $response->assertRedirect('/admin');
        $response->assertCookie(auth()->guard('web')->getRecallerName());
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('login', 'admin')->value('remember_token'));
    }

    public function test_login_without_remember_me_has_no_recaller_cookie(): void
    {
        $this->admin();

        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'secret123',
            'remember' => false,
        ]);

        $response->assertRedirect('/admin');
        $response->assertCookieMissing(auth()->guard('web')->getRecallerName());
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->admin(['is_active' => false]);

        $this->post('/login', ['login' => 'admin', 'password' => 'secret123']);

        $this->assertGuest();
    }

    public function test_public_request_is_created_without_login(): void
    {
        $department = Department::create(['name' => 'Отдел кадров']);

        $response = $this->post('/requests', $this->validForm(['department_id' => $department->id]));

        $request = ArchiveRequest::firstOrFail();

        $response->assertRedirect(route('requests.status', ['token' => $request->public_token]));
        $this->assertSame('new', $request->status);
        $this->assertSame($department->id, $request->department_id);
        $this->assertMatchesRegularExpression('/^З-\d{4}-0001$/', $request->request_number);
    }

    public function test_request_numbers_increment(): void
    {
        $this->post('/requests', $this->validForm());
        $this->post('/requests', $this->validForm());

        $this->assertSame(
            ['З-'.now()->year.'-0001', 'З-'.now()->year.'-0002'],
            ArchiveRequest::orderBy('id')->pluck('request_number')->all(),
        );
    }

    public function test_validation_rejects_empty_request(): void
    {
        $this->post('/requests', ['applicant_lastname' => '', 'case_description' => ''])
            ->assertSessionHasErrors(['applicant_lastname', 'case_description']);

        $this->assertDatabaseCount('archive_requests', 0);
    }

    public function test_honeypot_silently_drops_request(): void
    {
        $this->post('/requests', $this->validForm(['website' => 'http://spam']))
            ->assertRedirect('/');

        $this->assertDatabaseCount('archive_requests', 0);
    }

    public function test_status_page_is_available_by_token_only(): void
    {
        $this->post('/requests', $this->validForm());
        $request = ArchiveRequest::firstOrFail();

        $this->get(route('requests.status', ['token' => $request->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/RequestStatus')
                ->where('request.number', $request->request_number));

        $this->get('/r/11111111-1111-4111-8111-111111111111')->assertNotFound();
    }

    public function test_non_admin_cannot_open_admin_area(): void
    {
        $this->admin(['login' => 'helper', 'is_admin' => false]);

        $this->actingAs(User::where('login', 'helper')->firstOrFail())
            ->get('/admin')
            ->assertForbidden();
    }
}
