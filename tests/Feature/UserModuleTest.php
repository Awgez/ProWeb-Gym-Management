<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserModuleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'member', string $status = 'active', array $extra = []): User
    {
        static $i = 0;
        $i++;
        return User::create(array_merge([
            'name' => ucfirst($role) . " $i",
            'email' => "$role$i@gym.com",
            'password' => 'Password123',
            'role' => $role,
            'status' => $status,
        ], $extra));
    }

    public function test_register_creates_member_and_ignores_role_injection(): void
    {
        $res = $this->post('/register', [
            'name' => 'Budi', 'email' => 'budi@gym.com',
            'password' => 'Password123', 'password_confirmation' => 'Password123',
            'role' => 'admin', 'status' => 'inactive',
        ]);

        $res->assertRedirect(route('member.dashboard'));
        $u = User::where('email', 'budi@gym.com')->first();
        $this->assertSame('member', $u->role);
        $this->assertSame('active', $u->status);
        $this->assertAuthenticatedAs($u);
    }

    public function test_register_validation(): void
    {
        $this->user('member', 'active', ['email' => 'dup@gym.com']);
        $this->post('/register', [
            'name' => 'X', 'email' => 'dup@gym.com',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_redirects_by_role_and_blocks_inactive(): void
    {
        $admin = $this->user('admin');
        $this->post('/login', ['email' => $admin->email, 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));
        auth()->logout();

        $off = $this->user('member', 'inactive');
        $this->post('/login', ['email' => $off->email, 'password' => 'Password123'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_based_access(): void
    {
        $member = $this->user('member');
        $this->actingAs($member)->get('/users')->assertForbidden();

        $this->actingAs($this->user('admin'))->get('/users')->assertOk();
    }

    public function test_guest_redirected_from_protected_pages(): void
    {
        $this->get('/users')->assertRedirect(route('login'));
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_profile_update_with_photo_and_password_change(): void
    {
        Storage::fake('public');
        $m = $this->user('member');

        $this->actingAs($m)->put('/profile', [
            'name' => 'Nama Baru', 'email' => $m->email, 'phone' => '0812',
            'address' => 'Batam', 'photo' => UploadedFile::fake()->image('a.jpg'),
        ])->assertRedirect(route('profile.edit'));

        $m->refresh();
        $this->assertSame('Nama Baru', $m->name);
        Storage::disk('public')->assertExists($m->profile_photo_path);

        // password salah
        $this->put('/profile/password', [
            'current_password' => 'salah', 'password' => 'NewPassword1', 'password_confirmation' => 'NewPassword1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        // password benar
        $this->put('/profile/password', [
            'current_password' => 'Password123', 'password' => 'NewPassword1', 'password_confirmation' => 'NewPassword1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('NewPassword1', $m->fresh()->password));
    }

    public function test_profile_cannot_take_other_users_email_or_change_role(): void
    {
        $a = $this->user('member');
        $b = $this->user('member');
        $this->actingAs($a)->put('/profile', ['name' => 'A', 'email' => $b->email])
            ->assertSessionHasErrors('email');

        $this->put('/profile', ['name' => 'A', 'email' => $a->email, 'role' => 'admin']);
        $this->assertSame('member', $a->fresh()->role);
    }

    public function test_admin_crud_and_guards(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $this->post('/users', [
            'name' => 'Trainer Baru', 'email' => 't@gym.com', 'role' => 'trainer', 'status' => 'active',
            'password' => 'Password123', 'password_confirmation' => 'Password123',
        ])->assertRedirect(route('users.index'));
        $t = User::where('email', 't@gym.com')->first();
        $this->assertSame('trainer', $t->role);

        $this->get('/users?search=Trainer&role=trainer')->assertOk()->assertSee('Trainer Baru');
        $this->get("/users/{$t->id}")->assertOk();

        // ubah role + reset password
        $this->put("/users/{$t->id}", [
            'name' => 'Trainer Baru', 'email' => 't@gym.com', 'role' => 'member', 'status' => 'active',
            'password' => 'Reset12345', 'password_confirmation' => 'Reset12345',
        ]);
        $this->assertSame('member', $t->fresh()->role);
        $this->assertTrue(\Hash::check('Reset12345', $t->fresh()->password));

        // tidak bisa hapus yang masih aktif
        $this->delete("/users/{$t->id}")->assertSessionHas('error');
        $this->assertNotNull($t->fresh());

        // nonaktifkan lalu hapus
        $this->patch("/users/{$t->id}/toggle-status");
        $this->assertSame('inactive', $t->fresh()->status);
        $this->delete("/users/{$t->id}")->assertRedirect(route('users.index'));
        $this->assertSoftDeleted($t);

        // self-protection
        $this->patch("/users/{$admin->id}/toggle-status")->assertSessionHas('error');
        $this->delete("/users/{$admin->id}")->assertSessionHas('error');
        $this->put("/users/{$admin->id}", [
            'name' => 'A', 'email' => $admin->email, 'role' => 'member', 'status' => 'active',
        ])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_all_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Daftar sebagai member');
        $this->get('/register')->assertOk();

        $admin = $this->user('admin');
        $m = $this->user('member');
        $this->actingAs($admin);
        foreach (['/profile', '/users', '/users/create', "/users/{$m->id}", "/users/{$m->id}/edit", '/admin/dashboard'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($m);
        foreach (['/profile', '/member/dashboard'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_seeder_is_idempotent_and_non_destructive(): void
    {
        $existing = $this->user('admin', 'active', ['email' => 'admin@gym.com', 'password' => 'PasswordLama1']);
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::where('email', 'admin@gym.com')->count());
        $this->assertTrue(\Hash::check('PasswordLama1', $existing->fresh()->password));
        $this->assertDatabaseHas('users', ['email' => 'member@gym.com', 'role' => 'member']);
    }
}
