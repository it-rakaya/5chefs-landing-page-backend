<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_preserves_four_roles_and_creates_no_accounts(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('permissions', 1);
        $this->assertDatabaseCount('role_has_permissions', 4);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_guest_is_redirected_to_the_staff_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public static function staffRoles(): array
    {
        return [['admin'], ['cms_staff'], ['order_management_staff'], ['kitchen_staff']];
    }

    #[DataProvider('staffRoles')]
    public function test_staff_role_can_open_the_panel(string $role): void
    {
        $this->seed();
        $user = User::factory()->create()->assignRole($role);

        $this->actingAs($user, 'web')->get('/admin')->assertOk();
    }

    public function test_filament_login_starts_a_web_session_for_permitted_staff(): void
    {
        $this->seed();
        $user = User::factory()->create()->assignRole('admin');
        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_user_without_staff_permission_is_forbidden_in_local(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->get('/admin')->assertForbidden();
    }
}
