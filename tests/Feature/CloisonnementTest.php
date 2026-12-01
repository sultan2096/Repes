<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cloisonnement des neuf espaces : matrice rôles × routes sensibles.
 * Pour chaque route protégée, un rôle sans la permission requise doit
 * recevoir un 403 ; un rôle qui la possède ne doit jamais recevoir de 403.
 */
class CloisonnementTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: array<int, string>}> */
    public static function matrice(): array
    {
        return [
            'ptba' => ['/ptba', ['ptba.read']],
            'activites' => ['/activites', ['activities.read']],
            'indicateurs' => ['/indicateurs', ['indicators.read']],
            'reports' => ['/reports', ['reports.read']],
            'reunions' => ['/meetings', ['meetings.read']],
            'documents' => ['/documents', ['documents.read']],
            'contributions' => ['/contributions', ['contributions.submit', 'contributions.review']],
            'parlement' => ['/parlement', ['parliamentary.access']],
            'budget' => ['/budget', ['budget.read']],
            'partenaires interne' => ['/partenaires-interne', ['partners.read']],
            'admin utilisateurs' => ['/admin/users', ['users.manage']],
            'admin audit' => ['/admin/audit-logs', ['audit.view']],
            'admin parametres' => ['/admin/parametres', ['system.settings']],
            'admin sauvegardes' => ['/admin/sauvegardes', ['backups.manage']],
            'admin contenus' => ['/admin/contenus', ['content.manage']],
        ];
    }

    public function test_matrice_complete_des_neuf_roles(): void
    {
        $routes = self::matrice();
        $rolesConfig = config('access.roles');
        $this->assertCount(9, $rolesConfig, 'La matrice doit couvrir exactement neuf rôles');

        $allPermissions = collect(config('access.permissions'))->pluck('code')->all();
        $failures = [];
        $checks = 0;

        foreach ($rolesConfig as $roleCode => $definition) {
            $role = Role::firstOrCreate(['code' => $roleCode], ['label' => $definition['label'] ?? $roleCode]);
            $granted = $definition['permissions'] === '*' ? $allPermissions : $definition['permissions'];
            $permIds = [];
            foreach ($granted as $code) {
                $permIds[] = Permission::firstOrCreate(['code' => $code], ['label' => $code, 'module' => 'X'])->id;
            }
            $role->permissions()->sync($permIds);

            $user = User::factory()->create([
                'role_id' => $role->id,
                'two_factor_secret' => 'x',
                'two_factor_confirmed_at' => now(),
            ]);

            foreach ($routes as $label => [$uri, $needed]) {
                $checks++;
                $hasAccess = count(array_intersect($needed, $granted)) > 0;
                $response = $this->actingAs($user)->get($uri);
                $status = $response->status();

                if (! $hasAccess && $status !== 403 && $status !== 404) {
                    $failures[] = "{$roleCode} sans [".implode(',', $needed)."] accède à {$uri} (HTTP {$status})";
                }
                if ($hasAccess && $status === 403) {
                    $failures[] = "{$roleCode} avec [".implode(',', $needed)."] reçoit un 403 injustifié sur {$uri}";
                }
            }
        }

        $this->assertSame(135, $checks, 'La matrice doit exécuter 135 contrôles (9 rôles × 15 routes)');
        $this->assertSame([], $failures, "Violations de cloisonnement :\n".implode("\n", $failures));
    }

    public function test_invite_redirige_vers_login(): void
    {
        foreach (array_keys(self::matrice()) as $label) {
            $uri = self::matrice()[$label][0];
            $response = $this->get($uri);
            $this->assertTrue(
                $response->isRedirect(),
                "Un invité ne doit jamais recevoir de contenu sur {$uri} (reçu HTTP {$response->status()})"
            );
        }
    }
}
