<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRestTest extends TestCase
{
    use RefreshDatabase;

    private function agent(): User
    {
        $this->seed(RolesPermissionsSeeder::class);

        return User::factory()->create(['role_id' => Role::where('code', 'agent')->value('id'), 'password' => bcrypt('password')]);
    }

    public function test_token_issuance_requires_valid_active_credentials(): void
    {
        $user = $this->agent();
        $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $response = $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password']);
        $response->assertOk()->assertJsonStructure(['token']);
    }

    public function test_api_requires_authentication_and_permissions(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $this->getJson('/api/activites')->assertUnauthorized();
        $agent = User::factory()->create(['role_id' => Role::where('code', 'agent')->value('id')]);
        \Laravel\Sanctum\Sanctum::actingAs($agent);
        $this->getJson('/api/activites')->assertOk();
        // un agent ne peut pas créer d'activité via permission activities.create absente de son rôle
        $this->postJson('/api/activites', [])->assertForbidden();
    }

    public function test_activity_crud_and_validation_flow_via_api(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $coord = User::factory()->create(['role_id' => Role::where('code', 'coordinateur')->value('id')]);
        $owner = User::factory()->create();
        \Laravel\Sanctum\Sanctum::actingAs($coord);

        $p = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-01-01']);
        $r = Resultat::create(['programme_id' => $p->id, 'code' => 'R', 'label' => 'R']);
        $t = Ptba::create(['programme_id' => $p->id, 'year' => 2026]);

        $created = $this->postJson('/api/activites', [
            'ptba_id' => $t->id, 'resultat_id' => $r->id, 'title' => 'API', 'start_date' => '2026-01-01',
            'end_date' => '2026-03-01', 'budget' => 1000, 'owner_id' => $owner->id,
        ]);
        $created->assertCreated();
        $id = $created->json('id');

        // PTBA verrouillé => création refusée
        $t->update(['status' => 'validated']);
        $this->postJson('/api/activites', [
            'ptba_id' => $t->id, 'resultat_id' => $r->id, 'title' => 'Bloquée', 'start_date' => '2026-01-01',
            'end_date' => '2026-03-01', 'budget' => 1000, 'owner_id' => $owner->id,
        ])->assertUnprocessable();

        $av = $this->postJson("/api/activites/$id/avancements", ['rate' => 100])->assertCreated();
        $this->patchJson('/api/avancements/'.$av->json('id').'/validate')->assertOk();
        $this->assertEquals('completed', Activite::find($id)->status);
    }

    public function test_dashboard_endpoint_returns_scoped_data(): void
    {
        $agent = $this->agent();
        \Laravel\Sanctum\Sanctum::actingAs($agent);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonStructure(['activities_total', 'global_rate']);
    }
}
