<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee('name="_token"', false);
    }

    public function test_valid_credentials_authenticate_and_redirect_to_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/admin/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'plain-text-secret']);

        $stored = $user->fresh()->getAuthPassword();
        $this->assertNotSame('plain-text-secret', $stored);
        $this->assertTrue(Hash::check('plain-text-secret', $stored));
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        foreach (range(1, 5) as $ignored) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_logout_is_not_available_via_get(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/logout')->assertStatus(405);
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_guests_are_redirected_from_every_admin_page(): void
    {
        $announcement = Announcement::factory()->create();
        $login = route('admin.login');

        $this->get('/admin')->assertRedirect($login);
        $this->get('/admin/announcements')->assertRedirect($login);
        $this->get('/admin/announcements/create')->assertRedirect($login);
        $this->get("/admin/announcements/{$announcement->id}/edit")->assertRedirect($login);
        $this->post('/admin/announcements', ['title' => 'x'])->assertRedirect($login);
        $this->put("/admin/announcements/{$announcement->id}", ['title' => 'x'])->assertRedirect($login);
        $this->delete("/admin/announcements/{$announcement->id}")->assertRedirect($login);
        $this->post('/admin/logout')->assertRedirect($login);

        $this->assertDatabaseCount('announcements', 1);
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'title' => $announcement->title]);
    }

    public function test_csrf_middleware_is_registered_on_web_routes(): void
    {
        // Laravel skips CSRF verification while running tests; the real 419 response is
        // verified against the running local server (see FINAL_AUDIT_REPORT.md).
        $this->assertContains(
            PreventRequestForgery::class,
            app(Kernel::class)->getMiddlewareGroups()['web']
        );
    }
}
