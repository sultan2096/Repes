<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_deletion_is_logical_and_preserves_history(): void
    {
        $user = User::factory()->create();

        $user->forceFill(['active' => false])->save();
        $user->delete();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNotNull(User::withTrashed()->find($user->id));
        $this->assertFalse(User::withTrashed()->find($user->id)->active);
    }
}
