<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Contribution;
use App\Models\Permission;
use App\Models\Ptba;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContributionsModuleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $roleCode): User
    {
        $definition = config('access.roles.'.$roleCode);
        $role = Role::firstOrCreate(['code' => $roleCode], ['label' => $definition['label']]);
        $codes = $definition['permissions'] === '*' ? array_column(config('access.permissions'), 'code') : $definition['permissions'];
        $permIds = [];
        foreach ($codes as $code) {
            $permIds[] = Permission::firstOrCreate(['code' => $code], ['label' => $code, 'module' => 'X'])->id;
        }
        $role->permissions()->sync($permIds);

        return User::factory()->create([
            'role_id' => $role->id,
            'two_factor_secret' => 'x',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_circuit_complet_soumission_examen_rejet_motive(): void
    {
        Storage::fake();
        Notification::fake();
        $partenaire = $this->user('partenaire');
        $coordinateur = $this->user('coordinateur');
        $agent = $this->user('agent');
        $programme = \App\Models\Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = \App\Models\Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'R']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026]);
        $activite = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'A', 'owner_id' => $agent->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'status' => 'in_progress',
        ]);

        // 1. Le partenaire transmet une contribution avec pièce jointe.
        $response = $this->actingAs($partenaire)->post(route('contributions.store'), [
            'title' => 'Note technique sur la pêche artisanale',
            'content' => 'Observations de terrain détaillées.',
            'activite_id' => $activite->id,
            'attachment' => UploadedFile::fake()->create('note.pdf', 100, 'application/pdf'),
        ]);
        $response->assertRedirect(route('contributions.index'));

        $contribution = Contribution::where('title', 'Note technique sur la pêche artisanale')->firstOrFail();
        $this->assertSame(Contribution::STATUS_SUBMITTED, $contribution->status);
        $this->assertNotNull($contribution->attachment_path);
        // Notification du coordinateur.
        Notification::assertSentTo($coordinateur, RepesAlertNotification::class,
            fn ($n) => $n->type === 'contribution');

        // 2. Le partenaire la voit dans sa liste ; le coordinateur aussi.
        $this->actingAs($partenaire)->get(route('contributions.index'))->assertOk()->assertSee('Note technique sur la pêche artisanale');
        $this->actingAs($coordinateur)->get(route('contributions.index'))->assertOk()->assertSee('Note technique sur la pêche artisanale');

        // 3. Téléchargement de la pièce jointe par le partenaire et le coordinateur.
        $this->actingAs($partenaire)->get(route('contributions.attachment', $contribution))->assertOk();
        $this->actingAs($coordinateur)->get(route('contributions.attachment', $contribution))->assertOk();

        // 4. Rejet sans motif refusé.
        $this->actingAs($coordinateur)->post(route('contributions.review', $contribution), [
            'status' => 'rejected', 'review_notes' => '',
        ])->assertSessionHasErrors('review_notes');
        $this->assertSame(Contribution::STATUS_SUBMITTED, $contribution->fresh()->status);

        // 5. Rejet avec motif : statut tracé, partenaire notifié.
        $this->actingAs($coordinateur)->post(route('contributions.review', $contribution), [
            'status' => 'rejected', 'review_notes' => 'Hors périmètre du programme.',
        ]);
        $contribution->refresh();
        $this->assertSame(Contribution::STATUS_REJECTED, $contribution->status);
        $this->assertSame($coordinateur->id, $contribution->reviewer_id);
        $this->assertNotNull($contribution->reviewed_at);
        Notification::assertSentTo($partenaire, RepesAlertNotification::class,
            fn ($n) => $n->type === 'contribution');

        // 6. Intégration d'une autre contribution.
        $autre = Contribution::create([
            'user_id' => $partenaire->id, 'title' => 'Données de captures', 'content' => 'x',
            'status' => Contribution::STATUS_SUBMITTED,
        ]);
        $this->actingAs($coordinateur)->post(route('contributions.review', $autre), [
            'status' => 'integrated', 'review_notes' => null,
        ]);
        $this->assertSame(Contribution::STATUS_INTEGRATED, $autre->fresh()->status);
    }

    public function test_cloisonnement_des_contributions(): void
    {
        $partenaire = $this->user('partenaire');
        $autrePartenaire = $this->user('partenaire');
        $agent = $this->user('agent');

        $contribution = Contribution::create([
            'user_id' => $partenaire->id, 'title' => 'Contribution privée', 'content' => 'x',
        ]);

        // Un autre partenaire ne voit ni la contribution ni la liste des autres.
        $this->actingAs($autrePartenaire)->get(route('contributions.show', $contribution))->assertForbidden();
        $this->actingAs($autrePartenaire)->get(route('contributions.index'))
            ->assertOk()->assertDontSee('Contribution privée');

        // Un agent n'a aucun accès au module.
        $this->actingAs($agent)->get(route('contributions.index'))->assertForbidden();
        $this->actingAs($agent)->post(route('contributions.store'), [
            'title' => 'x', 'content' => 'y',
        ])->assertForbidden();

        // Le partenaire ne peut pas examiner.
        $this->actingAs($partenaire)->post(route('contributions.review', $contribution), [
            'status' => 'integrated',
        ])->assertForbidden();

        // Le parlementaire n'a pas accès.
        $this->actingAs($this->user('parlementaire'))->get(route('contributions.index'))->assertForbidden();
    }
}
