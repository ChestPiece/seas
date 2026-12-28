<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function login(User $user, array $with = [])
    {
        return $this->post('/login', $with + ['email' => $user->email, 'password' => 'password', 'role' => $user->role->value]);
    }

    public function test_each_role_lands_on_its_own_dashboard_and_is_refused_elsewhere(): void
    {
        foreach (['admin', 'teacher', 'student'] as $role) {
            $user = $this->userWithRole($role);
            $this->login($user)->assertRedirect("/$role/dashboard");
            $this->get("/$role/dashboard")->assertOk();
            foreach (array_diff(['admin', 'teacher', 'student'], [$role]) as $other) {
                $this->get("/$other/dashboard")->assertForbidden();
            }
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_wrong_role_and_wrong_password_are_rejected(): void
    {
        $user = $this->userWithRole('student');
        $this->login($user, ['role' => 'admin'])->assertSessionHasErrors('email');
        $this->login($user, ['password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_is_rejected_and_an_open_session_ends(): void
    {
        $user = $this->userWithRole('student');
        $this->actingAs($user)->get('/student/dashboard')->assertOk();
        $user->update(['status' => 'inactive']);
        $this->get('/student/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sixth_bad_attempt_is_throttled(): void
    {
        $user = $this->userWithRole('admin');
        for ($i = 0; $i < 5; $i++) {
            $this->login($user, ['password' => 'nope']);
        }
        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->login($user)->assertRedirect('/admin/dashboard');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        foreach (['admin', 'teacher', 'student'] as $role) {
            $this->get("/$role/dashboard")->assertRedirect('/login');
        }
        $this->get('/login')->assertOk()->assertSee('Forgot password?');
    }

    public function test_passwords_are_bcrypt_hashes(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'a@seas.test', 'password' => 'secret-pass', 'role' => 'admin']);
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }
}
