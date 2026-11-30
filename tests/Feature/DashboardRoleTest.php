<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $this->seed(RolesPermissionsSeeder::class);

        return User::factory()->create(['role_id' => Role::where('code', $role)->value('id'), 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
    }

    private function activity(User $owner, string $title = 'A'): Activite
    {
        $p = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-01-01']);
        $r = Resultat::create(['programme_id' => $p->id, 'code' => 'R', 'label' => 'R']);
        $t = Ptba::create(['programme_id' => $p->id, 'year' => 2026]);

        return Activite::create(['ptba_id' => $t->id, 'resultat_id' => $r->id, 'title' => $title, 'start_date' => '2026-01-01', 'end_date' => now()->addMonth(), 'budget' => 1000, 'owner_id' => $owner->id, 'status' => 'in_progress']);
    }

    public function test_agent_dashboard_is_scoped_to_own_activities(): void
    {
        $agent = $this->user('agent');
        $other = User::factory()->create();
        $this->activity($agent, 'Mienne');
        $this->activity($other, 'Pas mienne');

        $data = app(DashboardService::class)->data(user: $agent);
        $this->assertEquals(1, $data['activities_total']);

        $coord = $this->user('coordinateur');
        $this->assertEquals(2, app(DashboardService::class)->data(user: $coord)['activities_total']);
    }

    public function test_role_view_detection(): void
    {
        $service = app(DashboardService::class);
        $this->assertEquals('coordination', $service->roleView($this->user('coordinateur')));
        $this->assertEquals('finance', $service->roleView($this->user('resp_admin_financier')));
        $this->assertEquals('parliament', $service->roleView($this->user('parlementaire')));
        $this->assertEquals('agent', $service->roleView($this->user('agent')));
    }

    public function test_dashboard_page_renders_charts_for_coordination(): void
    {
        $coord = $this->user('coordinateur');
        $this->activity($coord);
        $this->actingAs($coord)->get('/dashboard')->assertOk()->assertSee('Activités par statut');
    }
}
