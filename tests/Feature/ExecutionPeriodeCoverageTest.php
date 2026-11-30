<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\Meeting;
use App\Models\MeetingAction;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\ExecutionService;
use App\Services\SearchService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutionPeriodeCoverageTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'Res']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026, 'status' => 'validated']);
        $owner = User::factory()->create();
        $activity = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'A1',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'budget' => 1000,
            'owner_id' => $owner->id, 'status' => 'in_progress',
        ]);

        return [$programme, $resultat, $ptba, $activity];
    }

    public function test_planned_rate_is_linear_between_start_and_end(): void
    {
        [, , , $activity] = $this->fixture();
        $service = app(ExecutionService::class);

        $this->assertEquals(0.0, $service->plannedRateAt($activity, CarbonImmutable::create(2025, 12, 31)));
        $this->assertEquals(100.0, $service->plannedRateAt($activity, CarbonImmutable::create(2027, 1, 1)));

        $mid = $service->plannedRateAt($activity, CarbonImmutable::create(2026, 7, 2));
        $this->assertGreaterThan(45, $mid);
        $this->assertLessThan(55, $mid);
    }

    public function test_realized_rate_uses_latest_validated_avancement_at_date(): void
    {
        [, , , $activity] = $this->fixture();
        $service = app(ExecutionService::class);

        Avancement::create(['activite_id' => $activity->id, 'author_id' => $activity->owner_id, 'rate' => 30, 'status' => 'validated', 'validated_at' => '2026-03-01 10:00:00']);
        Avancement::create(['activite_id' => $activity->id, 'author_id' => $activity->owner_id, 'rate' => 60, 'status' => 'validated', 'validated_at' => '2026-09-01 10:00:00']);
        Avancement::create(['activite_id' => $activity->id, 'author_id' => $activity->owner_id, 'rate' => 99, 'status' => 'pending']);

        $this->assertEquals(0.0, $service->realizedRateAt($activity, CarbonImmutable::create(2026, 2, 1)));
        $this->assertEquals(30.0, $service->realizedRateAt($activity, CarbonImmutable::create(2026, 5, 1)));
        $this->assertEquals(60.0, $service->realizedRateAt($activity, CarbonImmutable::create(2026, 12, 31)));
    }

    public function test_periods_breakdown_planned_vs_realized_per_semester(): void
    {
        [$programme, , , $activity] = $this->fixture();
        Avancement::create(['activite_id' => $activity->id, 'author_id' => $activity->owner_id, 'rate' => 40, 'status' => 'validated', 'validated_at' => '2026-06-15 10:00:00']);

        $periods = app(ExecutionService::class)->periods($programme, 2026);

        $this->assertCount(2, $periods);
        $this->assertEquals('S1 2026', $periods[0]['label']);
        $this->assertEquals(40.0, $periods[0]['realized']);
        $this->assertEquals(40.0, $periods[1]['realized']);
        $this->assertEquals(100.0, $periods[1]['planned']);
        $this->assertGreaterThan(40, $periods[0]['planned']);
    }

    public function test_by_resultat_aggregates_weighted_rates(): void
    {
        [, $resultat, , $activity] = $this->fixture();
        Avancement::create(['activite_id' => $activity->id, 'author_id' => $activity->owner_id, 'rate' => 50, 'status' => 'validated', 'validated_at' => '2026-06-01 10:00:00']);

        $rows = app(ExecutionService::class)->byResultat(collect([$activity]), CarbonImmutable::create(2026, 6, 30));

        $this->assertCount(1, $rows);
        $this->assertEquals($resultat->id, $rows[0]['resultat_id']);
        $this->assertEquals(50.0, $rows[0]['realized']);
    }

    public function test_ptba_page_displays_period_execution(): void
    {
        [$programme, , $ptba] = $this->fixture();
        $role = Role::firstOrCreate(['code' => 'coordinateur'], ['label' => 'c']);
        $perm = Permission::firstOrCreate(['code' => 'ptba.read'], ['label' => 'p', 'module' => 'M3']);
        $role->permissions()->sync([$perm->id]);
        $user = User::factory()->create(['role_id' => $role->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);

        $response = $this->actingAs($user)->get('/ptba/'.$ptba->id);
        $response->assertOk();
        $response->assertSee('S1 2026');
        $response->assertSee('S2 2026');
    }

    // --- couverture méthodes ---

    public function test_search_escapes_like_wildcards(): void
    {
        Post::create(['title_fr' => 'Taux 100% réel', 'body_fr' => 'x', 'status' => 'published', 'author_id' => User::factory()->create()->id]);
        Post::create(['title_fr' => 'Taux 1000 autre', 'body_fr' => 'x', 'status' => 'published', 'author_id' => User::factory()->create()->id]);

        $results = app(SearchService::class)->searchPublic('100%');
        $this->assertCount(1, $results['posts']);
    }

    public function test_search_empty_query_returns_empty(): void
    {
        $results = app(SearchService::class)->searchPublic('   ');
        $this->assertCount(0, $results['posts']);
        $this->assertCount(0, $results['documents']);
    }

    public function test_meeting_action_is_overdue_only_when_open_and_past(): void
    {
        $meeting = Meeting::create(['title' => 'R', 'type' => 't', 'starts_at' => now(), 'status' => 'done', 'organizer_id' => User::factory()->create()->id]);
        $open = MeetingAction::create(['meeting_id' => $meeting->id, 'title' => 'x', 'due_date' => now()->subDay(), 'status' => 'open']);
        $future = MeetingAction::create(['meeting_id' => $meeting->id, 'title' => 'y', 'due_date' => now()->addDay(), 'status' => 'open']);
        $done = MeetingAction::create(['meeting_id' => $meeting->id, 'title' => 'z', 'due_date' => now()->subDay(), 'status' => 'done']);

        $this->assertTrue($open->isOverdue());
        $this->assertFalse($future->isOverdue());
        $this->assertFalse($done->isOverdue());
    }

    public function test_dashboard_service_scopes_agent_to_own_activities(): void
    {
        [, , , $activity] = $this->fixture();
        $agent = User::factory()->create();
        $role = Role::firstOrCreate(['code' => 'agent'], ['label' => 'a']);
        $perm = Permission::firstOrCreate(['code' => 'activities.read'], ['label' => 'p', 'module' => 'M3']);
        $role->permissions()->sync([$perm->id]);
        $agent->update(['role_id' => $role->id]);

        $data = app(DashboardService::class)->data(null, $agent);
        $this->assertEquals(0, $data['activities_total']);

        $dataOwner = app(DashboardService::class)->data(null, $activity->owner);
        $this->assertEquals(1, $dataOwner['activities_total']);
    }

    public function test_user_permission_helpers(): void
    {
        $role = Role::firstOrCreate(['code' => 'coordinateur'], ['label' => 'c']);
        $perm = Permission::firstOrCreate(['code' => 'ptba.read'], ['label' => 'p', 'module' => 'M3']);
        $role->permissions()->sync([$perm->id]);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertTrue($user->hasRole('coordinateur'));
        $this->assertFalse($user->hasRole('agent'));
        $this->assertTrue($user->hasPermission('ptba.read'));
        $this->assertFalse($user->hasPermission('users.manage'));
        $this->assertFalse($user->isLocked());
    }

    public function test_activity_overdue_and_completion_helpers(): void
    {
        [, , , $activity] = $this->fixture();
        $this->assertFalse($activity->isOverdue());
        $this->assertFalse($activity->hasPendingAvancement());
        $this->assertEquals(0.0, $activity->currentRate());

        Avancement::create(['activite_id' => $activity->id, 'author_id' => $activity->owner_id, 'rate' => 25, 'status' => 'pending']);
        $this->assertTrue($activity->fresh()->hasPendingAvancement());

        $activity->update(['end_date' => now()->subDays(3)]);
        $this->assertTrue($activity->fresh()->isOverdue());
    }
}
