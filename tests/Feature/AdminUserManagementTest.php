<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesPermissionsSeeder::class);

        return User::factory()->create([
            'role_id' => Role::where('code', 'super_admin')->value('id'),
            'two_factor_secret' => 'configured',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_admin_can_invite_a_user_and_invitation_expires_after_72_hours(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $role = Role::where('code', 'parlementaire')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'email' => 'depute@example.org',
            'role_id' => $role->id,
        ]);

        $response->assertRedirect(route('admin.users.index', absolute: false));
        $invitation = Invitation::where('email', 'depute@example.org')->firstOrFail();
        $this->assertTrue($invitation->expires_at->between(now()->addHours(71), now()->addHours(73)));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.invited', 'object_id' => (string) $invitation->id]);
        Notification::assertSentOnDemand(UserInvitationNotification::class);
    }

    public function test_user_without_permission_cannot_access_user_administration(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $agent = User::factory()->create(['role_id' => Role::where('code', 'agent')->value('id')]);

        $this->actingAs($agent)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_can_reset_two_factor_and_action_is_audited(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create([
            'two_factor_secret' => 'secret',
            'two_factor_recovery_codes' => 'codes',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($admin)->patch(route('admin.users.reset-2fa', $user))->assertRedirect();
        $user->refresh();

        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.two_factor_reset_by_admin', 'object_id' => (string) $user->id]);
    }
}
