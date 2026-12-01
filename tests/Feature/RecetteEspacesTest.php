<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\Document;
use App\Models\Permission;
use App\Models\Ptba;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Recette métier des 9 espaces : cloisonnement par rôle, droits CRUD,
 * parcours transverses soumission/validation/rejet.
 */
class RecetteEspacesTest extends TestCase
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

    /** Matrice de cloisonnement : [uri, rôles autorisés] — tout autre rôle doit être refusé. */
    public static function matrix(): array
    {
        return [
            ['ptba', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'resp_admin_financier', 'agent']],
            ['activites', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'resp_admin_financier', 'agent']],
            ['budget', ['super_admin', 'admin_repes', 'coordinateur', 'resp_admin_financier']],
            ['documents', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'resp_admin_financier', 'resp_communication', 'agent', 'parlementaire', 'partenaire']],
            ['meetings', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'agent', 'parlementaire', 'partenaire']],
            ['parlement', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'parlementaire']],
            ['partenaires-interne', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'resp_communication']],
            ['reports', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation', 'parlementaire', 'partenaire']],
            ['import-export', ['super_admin', 'admin_repes', 'suivi_evaluation']],
            ['admin/users', ['super_admin']],
            ['admin/contenus', ['super_admin', 'admin_repes', 'resp_communication']],
            ['ai', ['super_admin', 'admin_repes', 'coordinateur', 'suivi_evaluation']],
        ];
    }

    public function test_matrice_cloisonnement_acces_direct_par_url(): void
    {
        $roles = array_keys(config('access.roles'));
        $failures = [];
        foreach (static::matrix() as [$uri, $allowed]) {
            foreach ($roles as $roleCode) {
                $response = $this->actingAs($this->user($roleCode))->get('/'.$uri);
                $status = $response->status();
                $shouldPass = in_array($roleCode, $allowed, true);
                if ($shouldPass && $status !== 200) {
                    $failures[] = "$roleCode devrait accéder à /$uri (reçu $status)";
                }
                if (! $shouldPass && $status === 200) {
                    $failures[] = "$roleCode NE devrait PAS accéder à /$uri (reçu 200)";
                }
            }
        }
        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_visiteur_non_connecte_est_redirige_vers_login(): void
    {
        foreach (['ptba', 'activites', 'budget', 'documents', 'meetings', 'admin/users', 'dashboard'] as $uri) {
            $this->get('/'.$uri)->assertRedirect();
        }
    }

    /* ---------- Parcours transverse : avancement agent → validation/rejet coordinateur ---------- */

    private function activityFor(User $owner): Activite
    {
        $programme = \App\Models\Programme::firstOrCreate(['title' => 'P'], ['start_date' => now(), 'end_date' => now()->addYears(4), 'status' => 'active']);
        $resultat = \App\Models\Resultat::firstOrCreate(['code' => 'R1'], ['programme_id' => $programme->id, 'label' => 'R1']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026, 'status' => 'draft', 'created_by' => $owner->id]);
        return Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Activité test', 'owner_id' => $owner->id,
            'start_date' => now(), 'end_date' => now()->addMonths(2), 'status' => 'in_progress',
        ]);
    }

    public function test_agent_soumet_avancement_coordinateur_valide(): void
    {
        $agent = $this->user('agent');
        $coordinateur = $this->user('coordinateur');
        $activite = $this->activityFor($agent);

        $this->actingAs($agent)->post(route('avancements.store', $activite), [
            'rate' => 40, 'comment' => 'Avancement de test',
        ])->assertRedirect();
        $avancement = Avancement::first();
        $this->assertNotNull($avancement);
        $this->assertSame('pending', $avancement->status);

        // L'agent NE PEUT PAS valider lui-même
        $this->actingAs($agent)->patch(route('avancements.validate', $avancement))->assertForbidden();

        // Le coordinateur valide
        $this->actingAs($coordinateur)->patch(route('avancements.validate', $avancement))->assertRedirect();
        $this->assertSame('validated', $avancement->fresh()->status);
        // La progression est portée par l'avancement validé (40 %) ; l'activité reste en cours (<100 %)
        $this->assertSame(40.0, (float) $avancement->fresh()->rate);
        $this->assertSame('in_progress', $activite->fresh()->status);
    }

    public function test_rejet_avancement_exige_un_motif(): void
    {
        $agent = $this->user('agent');
        $coordinateur = $this->user('coordinateur');
        $activite = $this->activityFor($agent);
        $this->actingAs($agent)->post(route('avancements.store', $activite), ['rate' => 30, 'comment' => 'x']);
        $avancement = Avancement::first();

        // Rejet sans motif → erreur de validation
        $this->actingAs($coordinateur)->patch(route('avancements.reject', $avancement))
            ->assertSessionHasErrors();
        $this->assertSame('pending', $avancement->fresh()->status);

        // Rejet avec motif → statut rejeté
        $this->actingAs($coordinateur)->patch(route('avancements.reject', $avancement), ['rejection_reason' => 'Preuves insuffisantes'])
            ->assertRedirect();
        $this->assertSame('rejected', $avancement->fresh()->status);
    }

    public function test_agent_ne_peut_pas_saisir_avancement_sur_activite_dun_autre(): void
    {
        $agent = $this->user('agent');
        $autre = User::factory()->create(['role_id' => $agent->role_id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
        $activite = $this->activityFor($autre);
        $this->actingAs($agent)->post(route('avancements.store', $activite), ['rate' => 10, 'comment' => 'intrusion'])
            ->assertForbidden();
    }

    /* ---------- PTBA : validation et verrouillage ---------- */

    public function test_ptba_valide_est_verrouille(): void
    {
        $agent = $this->user('agent');
        $coordinateur = $this->user('coordinateur');
        $activite = $this->activityFor($agent);
        $ptba = $activite->ptba;

        // Seul le coordinateur (ptba.validate) peut valider — pas l'agent
        $this->actingAs($agent)->patch(route('ptba.validate', $ptba))->assertForbidden();
        $this->actingAs($coordinateur)->patch(route('ptba.validate', $ptba))->assertRedirect();
        $this->assertSame('validated', $ptba->fresh()->status);

        // Après validation : impossible de modifier l'activité
        $this->actingAs($coordinateur)->patch(route('activites.update', $activite), [
            'title' => 'Modif interdite', 'start_date' => now()->toDateString(), 'end_date' => now()->addMonth()->toDateString(),
        ])->assertStatus(422);
    }

    /* ---------- Documents : cloisonnement des visibilités ---------- */

    public function test_cloisonnement_documents_par_visibilite(): void
    {
        $partenaire = $this->user('partenaire');
        $parlementaire = $this->user('parlementaire');
        $agent = $this->user('agent');
        $uploader = $this->user('coordinateur');

        foreach ([['public', 'pub.pdf'], ['internal', 'int.pdf'], ['parliamentary', 'parl.pdf']] as [$vis, $file]) {
            Storage::disk('local')->put('docs/'.$file, 'contenu');
            Document::create([
                'title' => 'Doc '.$vis, 'category' => 'x', 'visibility' => $vis, 'status' => 'published',
                'file_path' => 'docs/'.$file, 'original_name' => $file, 'mime_type' => 'application/pdf',
                'size' => 7, 'uploaded_by' => $uploader->id,
            ]);
        }
        $internal = Document::where('visibility', 'internal')->first();
        $parl = Document::where('visibility', 'parliamentary')->first();
        $public = Document::where('visibility', 'public')->first();

        // Partenaire : public OK, internal INTERDIT, parliamentary INTERDIT
        $this->actingAs($partenaire)->get(route('documents.download', $public))->assertOk();
        $this->actingAs($partenaire)->get(route('documents.download', $internal))->assertForbidden();
        $this->actingAs($partenaire)->get(route('documents.download', $parl))->assertForbidden();

        // Parlementaire : parliamentary OK, internal INTERDIT
        $this->actingAs($parlementaire)->get(route('documents.download', $parl))->assertOk();
        $this->actingAs($parlementaire)->get(route('documents.download', $internal))->assertForbidden();

        // Agent : internal OK (documents.internal dans son rôle), parliamentary INTERDIT
        $this->actingAs($agent)->get(route('documents.download', $internal))->assertOk();
        $this->actingAs($agent)->get(route('documents.download', $parl))->assertForbidden();
    }

    /* ---------- Réunions : gestion réservée ---------- */

    public function test_gestion_reunions_reservee_aux_managers(): void
    {
        $agent = $this->user('agent');
        $coordinateur = $this->user('coordinateur');

        $this->actingAs($agent)->get(route('meetings.create'))->assertForbidden();
        $this->actingAs($coordinateur)->get(route('meetings.create'))->assertOk();
        $this->actingAs($this->user('partenaire'))->get(route('meetings.create'))->assertForbidden();
    }

    /* ---------- Budget : réservé aux profils financiers ---------- */

    public function test_budget_refuse_aux_profils_non_financiers(): void
    {
        foreach (['agent', 'parlementaire', 'partenaire', 'resp_communication'] as $roleCode) {
            $response = $this->actingAs($this->user($roleCode))->get(route('budget.index'));
            $this->assertNotSame(200, $response->status(), "$roleCode ne devrait pas voir le budget");
        }
        $this->actingAs($this->user('resp_admin_financier'))->get(route('budget.index'))->assertOk();
        $this->actingAs($this->user('coordinateur'))->get(route('budget.index'))->assertOk();
    }

    /* ---------- Administration ---------- */

    public function test_administration_utilisateurs_reservee(): void
    {
        foreach (['agent', 'parlementaire', 'partenaire', 'resp_communication', 'coordinateur', 'suivi_evaluation', 'resp_admin_financier'] as $roleCode) {
            $this->actingAs($this->user($roleCode))->get(route('admin.users.index'))->assertForbidden();
        }
        $this->actingAs($this->user('super_admin'))->get(route('admin.users.index'))->assertOk();
        // Phase 3 : users.manage est reserve au super administrateur.
        $this->actingAs($this->user('admin_repes'))->get(route('admin.users.index'))->assertForbidden();
    }

    /* ---------- Contenus : réservé à la communication et admins ---------- */

    public function test_gestion_contenus_reservee(): void
    {
        foreach (['agent', 'parlementaire', 'partenaire', 'coordinateur', 'suivi_evaluation', 'resp_admin_financier'] as $roleCode) {
            $this->actingAs($this->user($roleCode))->get(route('admin.content.index'))->assertForbidden();
        }
        $this->actingAs($this->user('resp_communication'))->get(route('admin.content.index'))->assertOk();
    }

    /* ---------- Non-régression portail public ---------- */

    public function test_portail_public_non_regression(): void
    {
        foreach (['/', '/actualites', '/publications', '/agenda', '/galerie', '/partenaires', '/contact', '/recherche'] as $uri) {
            $response = $this->get($uri);
            $this->assertSame(200, $response->status(), "$uri devrait répondre 200");
        }
    }
}
