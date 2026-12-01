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

/**
 * Circuit Coordinateur → Agent → Coordinateur : notifications
 * d'affectation et de soumission réellement enregistrées en base.
 */
class WorkflowNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('code', $role)->value('id'),
            'two_factor_secret' => 'x',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_circuit_complet_affectation_soumission_validation(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $coord = $this->make('coordinateur');
        $agent = $this->make('agent');
        $autreAgent = $this->make('agent');
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'R']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026]);

        // 1. Le coordinateur crée et affecte une activité → l'agent est notifié
        $this->actingAs($coord)->post(route('activites.store'), [
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Cartographie',
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 1000, 'owner_id' => $agent->id,
        ])->assertRedirect();
        $activity = Activite::where('title', 'Cartographie')->firstOrFail();
        $this->assertEquals(1, $agent->notifications()->where('data->type', 'activity_assigned')->count());
        $this->assertEquals(0, $autreAgent->notifications()->count(), 'un agent non concerné a été notifié');

        // 2. Réaffectation → le nouvel agent est notifié
        $this->actingAs($coord)->put(route('activites.update', $activity), [
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Cartographie',
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 1000, 'owner_id' => $autreAgent->id,
        ])->assertRedirect();
        $this->assertEquals(1, $autreAgent->notifications()->where('data->type', 'activity_assigned')->count());

        // 3. L'agent soumet un avancement → le coordinateur est notifié
        $this->actingAs($autreAgent)->post(route('avancements.store', $activity), ['rate' => 40, 'comment' => 'Terrain'])
            ->assertRedirect();
        $this->assertDatabaseHas('avancements', ['activite_id' => $activity->id, 'rate' => 40, 'status' => 'pending']);
        $this->assertEquals(1, $coord->notifications()->where('data->type', 'advancement_submitted')->count());
        $this->assertEquals(0, $autreAgent->notifications()->where('data->type', 'advancement_submitted')->count(), "l'auteur ne doit pas se notifier");

        // 4. Le coordinateur valide → l'agent est notifié, le statut change réellement
        $avancement = $activity->avancements()->first();
        $this->actingAs($coord)->patch(route('avancements.validate', $avancement))->assertRedirect();
        $this->assertDatabaseHas('avancements', ['id' => $avancement->id, 'status' => 'validated']);
        $this->assertEquals(1, $autreAgent->notifications()->where('data->type', 'advancement_validated')->count());
    }
}
