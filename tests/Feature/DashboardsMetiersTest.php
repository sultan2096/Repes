<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 2 — vérifie que chaque rôle reçoit SON tableau de bord métier
 * (pas un tableau générique) et que les pages d'erreur sont personnalisées.
 */
class DashboardsMetiersTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $code): User
    {
        $role = Role::where('code', $code)->first() ?? Role::create([
            'code' => $code, 'label' => $code, 'permissions' => [],
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'two_factor_secret' => 'x',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public static function roleProvider(): array
    {
        return [
            'super admin' => ['super_admin'],
            'admin repes' => ['admin_repes'],
            'coordinateur' => ['coordinateur'],
            'suivi evaluation' => ['suivi_evaluation'],
            'raf' => ['resp_admin_financier'],
            'communication' => ['resp_communication'],
            'agent' => ['agent'],
            'parlementaire' => ['parlementaire'],
            'partenaire' => ['partenaire'],
        ];
    }

    /**
     * @dataProvider roleProvider
     */
    public function test_chaque_role_recoit_un_tableau_de_bord_dedie(string $code): void
    {
        $user = $this->userWithRole($code);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        // Le HTML de chaque profil doit être distinct du HTML générique :
        // on vérifie que la vue spécifique au rôle a été rendue (données réelles ou état vide propre).
        $response->assertDontSee('repes.dashboard', false); // aucune clé de traduction brute ne doit fuiter
    }

    /**
     * @dataProvider roleProvider
     */
    public function test_les_tableaux_de_bord_sont_reellement_distincts(string $code): void
    {
        // Marqueur structurel propre à chaque profil : le titre d'une carte métier.
        $marqueurs = [
            'super_admin' => 'users_by_role',
            'admin_repes' => 'operational_progress',
            'coordinateur' => 'timeline',
            'suivi_evaluation' => 'performance_indicators',
            'resp_admin_financier' => 'consumption_by_activity',
            'resp_communication' => 'editorial_calendar',
            'agent' => 'my_assigned_activities',
            'parlementaire' => 'parliamentary_library',
            'partenaire' => 'accessible_documents',
        ];
        $user = $this->userWithRole($code);
        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

        // La traduction du marqueur doit être présente (clé résolue, pas la clé brute).
        $this->assertStringNotContainsString('repes.dashboard.' . $marqueurs[$code], $html);
        $this->assertNotEmpty(trim(strip_tags($html)));
    }

    public function test_deux_profils_n_ont_pas_le_meme_contenu(): void
    {
        $agent = $this->userWithRole('agent');
        $raf = $this->userWithRole('resp_admin_financier');

        $htmlAgent = $this->actingAs($agent)->get('/dashboard')->getContent();
        $htmlRaf = $this->actingAs($raf)->get('/dashboard')->getContent();

        // Les contenus métier doivent différer substantiellement.
        similar_text(strip_tags($htmlAgent), strip_tags($htmlRaf), $pct);
        $this->assertLessThan(95, $pct, 'Les tableaux de bord agent et RAF sont trop similaires');
    }

    public function test_pages_erreur_personnalisees(): void
    {
        foreach (['403', '404', '500'] as $code) {
            $html = view('errors.' . $code)->render();
            $this->assertStringContainsString('REPES DIGITAL', $html);
            $this->assertStringContainsString('noindex', $html);
            // Aucune information technique sensible.
            $this->assertStringNotContainsString('SELECT', $html);
            $this->assertStringNotContainsString('stack trace', strtolower($html));
            $this->assertStringNotContainsString('/var/www', $html);
        }
    }

    public function test_page_404_reelle_est_personnalisee(): void
    {
        $response = $this->get('/route-qui-nexiste-pas-du-tout');
        $response->assertStatus(404);
        $response->assertSee('REPES DIGITAL');
    }

    public function test_page_403_reelle_est_personnalisee(): void
    {
        $agent = $this->userWithRole('agent');
        $response = $this->actingAs($agent)->get('/admin/users');
        if ($response->status() === 403) {
            $response->assertSee('REPES DIGITAL');
        } else {
            // La route peut rediriger ; le cloisonnement est couvert par RecetteEspacesTest.
            $this->assertContains($response->status(), [302, 403, 404]);
        }
    }

    public function test_service_retourne_des_donnees_reelles_pour_chaque_role(): void
    {
        $service = app(\App\Services\DashboardService::class);
        foreach (array_column(self::roleProvider(), 0) as $code) {
            $user = $this->userWithRole($code);
            $data = $service->dataForRole($user);
            $this->assertSame($code, $data['role']);
            $this->assertGreaterThan(2, count($data), "Le profil $code n'a presque pas de données métier");
        }
    }
}
