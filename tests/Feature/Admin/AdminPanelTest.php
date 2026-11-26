<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\EmailVerificationCodes\Pages\ListEmailVerificationCodes;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Widgets\LatestRegistrations;
use App\Filament\Widgets\RegistrationStats;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_app_users_cannot_enter_the_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_sees_the_dashboard_and_pages(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin());

        $this->get('/admin')->assertOk();
        Livewire::test(RegistrationStats::class)->assertSee('Usuarios registrados');
        Livewire::test(LatestRegistrations::class)->assertSee($user->email);
        $this->get('/admin/users')->assertOk();
        $this->get("/admin/users/{$user->id}")->assertOk()->assertSee($user->email);
        $this->get('/admin/email-verification-codes')->assertOk();
    }

    public function test_user_list_shows_app_users_but_not_admins(): void
    {
        $admin = $this->admin();
        $appUsers = User::factory()->count(2)->create();
        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords($appUsers)
            ->assertCanNotSeeTableRecords([$admin]);
    }

    public function test_admin_can_revoke_sessions(): void
    {
        $user = User::factory()->create();
        $user->createToken('iPhone');
        $this->actingAs($this->admin());

        Livewire::test(ViewUser::class, ['record' => $user->getRouteKey()])
            ->callAction('revokeSessions');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_verification_list_shows_the_step(): void
    {
        EmailVerificationCode::create([
            'email' => 'nuevo@example.com',
            'code_hash' => 'x',
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);
        $this->actingAs($this->admin());

        Livewire::test(ListEmailVerificationCodes::class)
            ->assertSee('nuevo@example.com')
            ->assertSee('Esperando código');
    }
}
