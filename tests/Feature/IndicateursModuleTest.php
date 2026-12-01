<?php

namespace Tests\Feature;

use App\Models\Indicateur;
use App\Models\Programme;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Module indicateurs : CRUD réel, permissions, calcul des taux. */
class IndicateursModuleTest extends TestCase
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

    private function fixture(): array
    {
        $this->seed(RolesPermissionsSeeder::class);
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'R']);

        return [$programme, $resultat];
    }

    public function test_suivi_evaluation_gere_les_indicateurs(): void
    {
        [$programme, $resultat] = $this->fixture();
        $se = $this->make('suivi_evaluation');

        // Création
        $this->actingAs($se)->post(route('indicateurs.store'), [
            'resultat_id' => $resultat->id, 'label' => 'Mareyeurs formés', 'unit' => 'personnes',
            'baseline' => 0, 'target' => 120, 'actual' => 30, 'frequency' => 'trimestrielle',
        ])->assertRedirect();
        $ind = Indicateur::where('label', 'Mareyeurs formés')->firstOrFail();
        $this->assertEquals(120.0, (float) $ind->target);
        $this->assertEquals(25.0, $ind->achievementRate());

        // Modification de la réalisation → le taux change réellement
        $this->actingAs($se)->put(route('indicateurs.update', $ind), [
            'resultat_id' => $resultat->id, 'label' => 'Mareyeurs formés', 'unit' => 'personnes',
            'baseline' => 0, 'target' => 120, 'actual' => 96, 'frequency' => 'trimestrielle',
        ])->assertRedirect();
        $this->assertEquals(80.0, $ind->fresh()->achievementRate());

        // Liste consultable, formulaire accessible
        $this->actingAs($se)->get(route('indicateurs.index'))->assertOk()->assertSee('Mareyeurs formés');
        $this->actingAs($se)->get(route('indicateurs.edit', $ind))->assertOk();

        // Suppression tracée (soft delete)
        $this->actingAs($se)->delete(route('indicateurs.destroy', $ind))->assertRedirect();
        $this->assertSoftDeleted('indicateurs', ['id' => $ind->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'indicator.deleted']);
    }

    public function test_permissions_indicateurs(): void
    {
        [, $resultat] = $this->fixture();
        $agent = $this->make('agent');
        $raf = $this->make('resp_admin_financier');

        // L'agent et le RAF n'ont pas indicators.read → accès refusé
        $this->actingAs($agent)->get(route('indicateurs.index'))->assertForbidden();
        $this->actingAs($raf)->get(route('indicateurs.index'))->assertForbidden();

        // Le coordinateur lit (indicators.read) mais ne gère pas (pas indicators.manage)
        $coord = $this->make('coordinateur');
        $this->actingAs($coord)->get(route('indicateurs.index'))->assertOk();
        $this->actingAs($coord)->get(route('indicateurs.create'))->assertForbidden();

        // Le suivi-évaluation gère, mais la validation métier reste tracée
        $se = $this->make('suivi_evaluation');
        $this->actingAs($se)->get(route('indicateurs.create'))->assertOk();
        $this->actingAs($se)->post(route('indicateurs.store'), [
            'resultat_id' => $resultat->id, 'label' => 'X', 'target' => 10,
        ])->assertRedirect();
        $ind = Indicateur::where('label', 'X')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['action' => 'indicator.created']);
        $this->assertEquals(0.0, (float) $ind->actual ?? 0.0);
    }
}
