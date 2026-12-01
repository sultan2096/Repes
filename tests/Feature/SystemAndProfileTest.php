<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Non-régression du chantier espaces métier v2 :
 * pages super admin (paramètres, sauvegardes), suppression de compte
 * et déconnexion de sessions en formulaires autonomes, cloisonnement.
 */
class SystemAndProfileTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $roleCode): User
    {
        $definition = config('access.roles.'.$roleCode);
        $role = Role::firstOrCreate(['code' => $roleCode], ['label' => $definition['label'] ?? $roleCode]);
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

    public function test_super_admin_accede_aux_parametres(): void
    {
        $this->actingAs($this->user('super_admin'))
            ->get('/admin/parametres')
            ->assertOk()
            ->assertSee('PHP');
    }

    public function test_admin_repes_ne_peut_pas_acceder_aux_parametres(): void
    {
        $this->actingAs($this->user('admin_repes'))
            ->get('/admin/parametres')
            ->assertForbidden();
    }

    public function test_agent_ne_peut_pas_acceder_aux_sauvegardes(): void
    {
        $this->actingAs($this->user('agent'))
            ->get('/admin/sauvegardes')
            ->assertForbidden();
    }

    public function test_super_admin_cree_une_sauvegarde_reelle(): void
    {
        $user = $this->user('super_admin');
        $this->actingAs($user)->post('/admin/sauvegardes')->assertRedirect();

        $files = \Illuminate\Support\Facades\Storage::disk('local')->files('backups');
        $this->assertNotEmpty($files, 'Une sauvegarde doit avoir été générée');
        $content = gzdecode(\Illuminate\Support\Facades\Storage::disk('local')->get($files[0]));
        $this->assertStringContainsString('INSERT INTO', $content);
    }

    public function test_la_sauvegarde_est_telechargeable(): void
    {
        $user = $this->user('super_admin');
        $this->actingAs($user)->post('/admin/sauvegardes');
        $files = \Illuminate\Support\Facades\Storage::disk('local')->files('backups');
        $name = basename($files[0]);

        $this->actingAs($user)->get('/admin/sauvegardes/'.$name.'/telecharger')->assertOk();
    }

    public function test_telechargement_sauvegarde_interdit_aux_autres(): void
    {
        $admin = $this->user('super_admin');
        $this->actingAs($admin)->post('/admin/sauvegardes');
        $files = \Illuminate\Support\Facades\Storage::disk('local')->files('backups');
        $name = basename($files[0]);

        $this->actingAs($this->user('coordinateur'))
            ->get('/admin/sauvegardes/'.$name.'/telecharger')
            ->assertForbidden();
    }

    public function test_nom_fichier_sauvegarde_valide_contre_traversal(): void
    {
        $user = $this->user('super_admin');
        $this->actingAs($user)
            ->get('/admin/sauvegardes/..%2F..%2F.env/telecharger')
            ->assertNotFound();
    }

    public function test_suppression_compte_exige_le_mot_de_passe(): void
    {
        $user = $this->user('agent');
        $this->actingAs($user)->delete('/user/account', ['password' => 'mauvais-mot-de-passe'])
            ->assertSessionHasErrors('password');
        $this->assertNotNull($user->fresh(), 'Le compte ne doit pas être supprimé avec un mauvais mot de passe');
    }

    public function test_suppression_compte_fonctionne_avec_le_bon_mot_de_passe(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('Motdepasse-correct-123'),
            'two_factor_secret' => 'x',
            'two_factor_confirmed_at' => now(),
        ]);
        $role = Role::firstOrCreate(['code' => 'agent'], ['label' => 'Agent']);
        $user->role_id = $role->id;
        $user->save();

        $this->actingAs($user)->delete('/user/account', ['password' => 'Motdepasse-correct-123']);

        $this->assertNull(User::find($user->id), 'Le compte doit être supprimé');
    }

    public function test_deconnexion_sessions_exige_le_mot_de_passe(): void
    {
        $user = $this->user('agent');
        $this->actingAs($user)->delete('/user/other-browser-sessions', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
    }
}
