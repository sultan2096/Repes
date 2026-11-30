<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_is_translated_in_french_and_english(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $admin = User::factory()->create(['role_id' => Role::where('code', 'super_admin')->value('id'), 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);

        $this->withSession(['locale' => 'fr'])->actingAs($admin)->get('/dashboard')->assertSee('Tableau de bord');
        $this->withSession(['locale' => 'en'])->actingAs($admin)->get('/dashboard')->assertSee('Dashboard');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->get('/lang/es')->assertNotFound();
    }
}
