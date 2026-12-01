<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Permission;
use App\Models\Ptba;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Non-régression des correctifs de sécurité phase 3 (A1-A5) :
 * création PTBA/activité réservées, cloisonnement partenaire,
 * consultation réunions parlementaire.
 */
class SecurityHardeningPhase3Test extends TestCase
{
    use RefreshDatabase;

    private array $users = [];

    private function user(string $roleCode): User
    {
        if (isset($this->users[$roleCode])) {
            return $this->users[$roleCode];
        }
        $definition = config('access.roles.'.$roleCode);
        $role = Role::firstOrCreate(['code' => $roleCode], ['label' => $definition['label']]);
        $codes = $definition['permissions'] === '*' ? array_column(config('access.permissions'), 'code') : $definition['permissions'];
        $permIds = [];
        foreach ($codes as $code) {
            $permIds[] = Permission::firstOrCreate(['code' => $code], ['label' => $code, 'module' => 'X'])->id;
        }
        $role->permissions()->sync($permIds);

        return $this->users[$roleCode] = User::factory()->create([
            'role_id' => $role->id,
            'two_factor_secret' => 'x',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function ptba(): Ptba
    {
        $programme = \App\Models\Programme::firstOrCreate(['title' => 'P'], ['start_date' => '2026-01-01', 'end_date' => '2030-12-31']);

        return Ptba::firstOrCreate(['programme_id' => $programme->id, 'year' => 2026], ['status' => 'draft']);
    }

    public function test_agent_ne_peut_pas_creer_de_ptba(): void
    {
        $programme = \App\Models\Programme::firstOrCreate(['title' => 'PX'], ['start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $count = Ptba::count();

        $response = $this->actingAs($this->user('agent'))->post('/ptba', ['programme_id' => $programme->id, 'year' => 2027]);

        $this->assertContains($response->status(), [403, 302]);
        if ($response->status() === 302) {
            $this->assertNotEquals(200, Ptba::count() - $count, 'un PTBA a été créé malgré le refus');
        }
        $this->assertEquals($count, Ptba::count(), 'A1: un agent a pu créer un PTBA');
    }

    public function test_agent_ne_peut_pas_creer_d_activite(): void
    {
        $ptba = $this->ptba();
        $resultat = \App\Models\Resultat::firstOrCreate(['programme_id' => $ptba->programme_id, 'code' => 'R1'], ['label' => 'R']);
        $count = Activite::count();

        $this->actingAs($this->user('agent'))->get('/activites/create')->assertForbidden();
        $this->actingAs($this->user('agent'))->post('/activites', [
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Fraude',
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 100, 'owner_id' => $this->user('agent')->id,
        ])->assertForbidden();

        $this->assertEquals($count, Activite::count(), 'A2: un agent a pu créer une activité');
    }

    public function test_coordinateur_peut_creer_ptba_et_activite(): void
    {
        $programme = \App\Models\Programme::firstOrCreate(['title' => 'PC'], ['start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $coord = $this->user('coordinateur');
        $agent = $this->user('agent');

        $response = $this->actingAs($coord)->post('/ptba', ['programme_id' => $programme->id, 'year' => 2028]);
        $this->assertDatabaseHas('ptba', ['programme_id' => $programme->id, 'year' => 2028]);

        $ptba = Ptba::where('year', 2028)->first();
        $resultat = \App\Models\Resultat::firstOrCreate(['programme_id' => $programme->id, 'code' => 'R1'], ['label' => 'R']);
        $this->actingAs($coord)->post('/activites', [
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Activité test',
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 100, 'owner_id' => $agent->id,
        ]);
        $this->assertDatabaseHas('activites', ['title' => 'Activité test']);
    }

    public function test_partenaire_n_a_pas_acces_a_l_annuaire(): void
    {
        $this->actingAs($this->user('partenaire'))->get('/partenaires-interne')->assertForbidden();
        $this->assertFalse($this->user('partenaire')->hasPermission('partners.read'), 'A4: le partenaire conserve partners.read');
    }

    public function test_partenaire_ne_peut_pas_soumettre_d_avancement(): void
    {
        $ptba = $this->ptba();
        $resultat = \App\Models\Resultat::firstOrCreate(['programme_id' => $ptba->programme_id, 'code' => 'R1'], ['label' => 'R']);
        $agent = $this->user('agent');
        $activite = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'T',
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 100,
            'owner_id' => $agent->id, 'status' => 'in_progress',
        ]);

        $this->actingAs($this->user('partenaire'))->post("/activites/{$activite->id}/avancements", ['rate' => 50])
            ->assertForbidden();
        $this->assertEquals(0, $activite->avancements()->count(), 'A3: un partenaire a soumis un avancement');
    }

    public function test_parlementaire_a_meetings_read_en_consultation_seule(): void
    {
        $parl = $this->user('parlementaire');
        $this->assertTrue($parl->hasPermission('meetings.read'), 'A5: meetings.read manquant');
        $this->assertFalse($parl->hasPermission('meetings.manage'), 'le parlementaire ne doit pas gérer les réunions');

        $this->actingAs($parl)->get('/meetings')->assertOk();
        $this->actingAs($parl)->get('/meetings/create')->assertForbidden();
    }

    public function test_permissions_synchronisees_en_base_apres_seeding(): void
    {
        $this->seed(\Database\Seeders\RolesPermissionsSeeder::class);
        $partenaire = Role::where('code', 'partenaire')->first();
        $this->assertFalse(
            $partenaire->permissions()->where('code', 'partners.read')->exists(),
            'la base conserve partners.read pour le partenaire après seeding'
        );
        $parlementaire = Role::where('code', 'parlementaire')->first();
        $this->assertTrue(
            $parlementaire->permissions()->where('code', 'meetings.read')->exists(),
            'la base n a pas meetings.read pour le parlementaire après seeding'
        );
    }
}
