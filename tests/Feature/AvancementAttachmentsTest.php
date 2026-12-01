<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\AvancementAttachment;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pièces jointes des avancements : dépôt, téléchargement autorisé, cloisonnement. */
class AvancementAttachmentsTest extends TestCase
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
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026]);
        $agent = $this->make('agent');
        $activity = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'A', 'owner_id' => $agent->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 1000, 'status' => 'in_progress',
        ]);

        return [$agent, $activity];
    }

    public function test_depot_et_telechargement_des_pieces_jointes(): void
    {
        Storage::fake('local');
        [$agent, $activity] = $this->fixture();

        $this->actingAs($agent)->post(route('avancements.store', $activity), [
            'rate' => 60,
            'attachments' => [
                UploadedFile::fake()->image('photo.png'),
                UploadedFile::fake()->create('justificatif.pdf', 50, 'application/pdf'),
            ],
        ])->assertRedirect();

        $avancement = Avancement::firstOrFail();
        $this->assertEquals(2, $avancement->attachments()->count());
        $this->assertDatabaseHas('avancements', ['id' => $avancement->id, 'status' => 'pending']);
        foreach ($avancement->attachments as $att) {
            Storage::disk('local')->assertExists($att->path);
        }

        // L'agent (auteur) et le coordinateur (validateur) peuvent télécharger
        $att = $avancement->attachments()->first();
        $this->actingAs($agent)->get(route('avancements.attachments.download', [$avancement, $att]))->assertOk();
        $coord = $this->make('coordinateur');
        $this->actingAs($coord)->get(route('avancements.attachments.download', [$avancement, $att]))->assertOk();
    }

    public function test_cloisonnement_telechargement_pieces_jointes(): void
    {
        Storage::fake('local');
        [$agent, $activity] = $this->fixture();
        $autreAgent = $this->make('agent');
        $partenaire = $this->make('partenaire');

        $this->actingAs($agent)->post(route('avancements.store', $activity), [
            'rate' => 30, 'attachments' => [UploadedFile::fake()->image('photo.png')],
        ])->assertRedirect();
        $avancement = Avancement::firstOrFail();
        $att = $avancement->attachments()->first();

        // Un autre agent ne peut pas télécharger les pièces d'un collègue
        $this->actingAs($autreAgent)->get(route('avancements.attachments.download', [$avancement, $att]))->assertForbidden();
        // Un partenaire non plus
        $this->actingAs($partenaire)->get(route('avancements.attachments.download', [$avancement, $att]))->assertForbidden();
        // Une pièce jointe d'un autre avancement ne peut pas être substituée
        $avancement2 = Avancement::create(['activite_id' => $activity->id, 'author_id' => $agent->id, 'rate' => 10, 'status' => 'pending']);
        $this->actingAs($agent)->get(route('avancements.attachments.download', [$avancement2, $att]))->assertForbidden();
    }
}
