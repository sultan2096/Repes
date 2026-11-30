<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function invitation(bool $expired = false): array
    {
        $this->seed(RolesPermissionsSeeder::class);
        $admin = User::factory()->create();
        $role = Role::where('code', 'agent')->firstOrFail();
        [$invitation, $token] = Invitation::issue('invite@example.org', $role->id, $admin->id);

        if ($expired) {
            $invitation->forceFill(['expires_at' => now()->subMinute()])->save();
        }

        return [$invitation->fresh(), $token];
    }

    public function test_registration_requires_an_invitation_token(): void
    {
        $response = $this->post('/register', [
            'name' => 'Invité Test',
            'email' => 'invite@example.org',
            'password' => 'motdepasse-tres-long',
            'password_confirmation' => 'motdepasse-tres-long',
        ]);

        $response->assertSessionHasErrors('invitation_token');
        $this->assertGuest();
    }

    public function test_user_can_register_with_valid_invitation_and_inherits_role(): void
    {
        [$invitation, $token] = $this->invitation();

        $response = $this->post('/register', [
            'invitation_token' => $token,
            'name' => 'Invité Test',
            'email' => 'invite@example.org',
            'password' => 'motdepasse-tres-long',
            'password_confirmation' => 'motdepasse-tres-long',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'invite@example.org')->firstOrFail();
        $this->assertSame('agent', $user->role->code);
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_invitation_is_rejected(): void
    {
        [, $token] = $this->invitation(expired: true);

        $response = $this->post('/register', [
            'invitation_token' => $token,
            'name' => 'Invité Test',
            'email' => 'invite@example.org',
            'password' => 'motdepasse-tres-long',
            'password_confirmation' => 'motdepasse-tres-long',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_must_have_at_least_twelve_characters(): void
    {
        [, $token] = $this->invitation();

        $response = $this->post('/register', [
            'invitation_token' => $token,
            'name' => 'Invité Test',
            'email' => 'invite@example.org',
            'password' => 'court',
            'password_confirmation' => 'court',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
