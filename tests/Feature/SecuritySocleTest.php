<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SecuritySocleTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_failed_logins_lock_account_for_fifteen_minutes_and_audit_the_incident(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $user->refresh();
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->locked_until->greaterThan(now()->addMinutes(14)));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.account_locked', 'user_id' => $user->id]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_rejected_inactive', 'user_id' => $user->id]);
    }

    public function test_successful_login_is_audited(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_success', 'user_id' => $user->id]);
    }

    public function test_audit_log_is_insert_only(): void
    {
        $log = AuditLog::create(['action' => 'test.insert', 'created_at' => now()]);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'test.modified']);
    }

    public function test_rbac_role_permissions_and_additional_permissions(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $role = Role::where('code', 'agent')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertTrue($user->hasPermission('advancements.create'));
        $this->assertFalse($user->hasPermission('users.manage'));

        $user->extraPermissions()->attach(Permission::where('code', 'audit.view')->firstOrFail());
        $user->load('extraPermissions');
        $this->assertTrue($user->fresh()->hasPermission('audit.view'));
    }

    public function test_roles_requiring_two_factor_are_redirected_to_profile_until_configured(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $role = Role::where('code', 'coordinateur')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('profile.show', absolute: false));

        $user->forceFill(['two_factor_secret' => 'secret', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    }
}
