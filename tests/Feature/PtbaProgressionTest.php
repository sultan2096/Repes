<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\Indicateur;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use App\Services\ProgressionService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PtbaProgressionTest extends TestCase
{
    use RefreshDatabase;

    private function fixtures(): array
    {
        $this->seed(RolesPermissionsSeeder::class);
        $programme = Programme::create(['title' => 'REPES', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'Accès amélioré']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026]);
        $owner = User::factory()->create(['role_id' => Role::where('code', 'agent')->value('id')]);
        $validator = User::factory()->create(['role_id' => Role::where('code', 'coordinateur')->value('id'), 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
        $activity = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Activité test',
            'start_date' => '2026-01-01', 'end_date' => now()->addMonth(), 'budget' => 1000,
            'owner_id' => $owner->id, 'status' => Activite::STATUS_IN_PROGRESS,
        ]);

        return compact('programme', 'resultat', 'ptba', 'owner', 'validator', 'activity');
    }

    public function test_validated_ptba_is_locked_until_change_request_is_approved(): void
    {
        extract($this->fixtures());
        $ptba->update(['status' => Ptba::STATUS_VALIDATED]);

        // Un agent n'a pas le droit de créer une activité (contrôle de permission, phase 3).
        $this->actingAs($owner)->post(route('activites.store'), [
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Nouvelle',
            'start_date' => '2026-01-01', 'end_date' => '2026-02-01', 'budget' => 100, 'owner_id' => $owner->id,
        ])->assertForbidden();
        // Même un profil autorisé est bloqué par le verrouillage du PTBA validé.
        $this->actingAs($validator)->post(route('activites.store'), [
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'Nouvelle',
            'start_date' => '2026-01-01', 'end_date' => '2026-02-01', 'budget' => 100, 'owner_id' => $owner->id,
        ])->assertStatus(422);

        $change = $ptba->changeRequests()->create(['requester_id' => $owner->id, 'reason' => 'Ajustement nécessaire']);
        $this->assertFalse($ptba->fresh()->canBeModified());
        $change->update(['status' => 'approved', 'reviewer_id' => $validator->id, 'reviewed_at' => now()]);
        $this->assertTrue($ptba->fresh()->canBeModified());
    }

    public function test_progression_requires_validation_and_completion_is_automatic_at_100_percent(): void
    {
        extract($this->fixtures());
        $service = app(ProgressionService::class);

        $progress = $service->submit($activity, $owner, 45, 'Mi-parcours');
        $this->assertEquals(Activite::STATUS_IN_VALIDATION, $activity->fresh()->status);
        $this->assertEquals(0, $activity->fresh()->currentRate());

        $this->expectException(\DomainException::class);
        try {
            $service->submit($activity, $owner, 50, 'Double');
        } finally {
            $service->validate($progress, $validator);
            $this->assertEquals(45.0, $activity->fresh()->currentRate());

            $second = $service->submit($activity, $owner, 100, null);
            $service->validate($second, $validator);
            $this->assertEquals(Activite::STATUS_COMPLETED, $activity->fresh()->status);
        }
    }

    public function test_rejection_requires_reason_and_restores_in_progress(): void
    {
        extract($this->fixtures());
        $service = app(ProgressionService::class);
        $progress = $service->submit($activity, $owner, 60, null);

        $this->expectException(\DomainException::class);
        try {
            $service->reject($progress, $validator, '');
        } finally {
            $progress->refresh();
        }
    }

    public function test_rejection_with_reason_updates_status_and_audit(): void
    {
        extract($this->fixtures());
        $service = app(ProgressionService::class);
        $progress = $service->submit($activity, $owner, 60, null);
        $service->reject($progress, $validator, 'Justificatifs manquants');

        $this->assertEquals(Avancement::STATUS_REJECTED, $progress->fresh()->status);
        $this->assertEquals(Activite::STATUS_IN_PROGRESS, $activity->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'advancement.rejected']);
    }

    public function test_overdue_activity_is_marked_late_but_completed_is_never_late(): void
    {
        extract($this->fixtures());
        $activity->update(['end_date' => now()->subDay(), 'status' => Activite::STATUS_IN_PROGRESS]);
        $this->artisan('repes:mark-overdue-activities')->assertSuccessful();
        $this->assertEquals(Activite::STATUS_LATE, $activity->fresh()->status);

        $activity->update(['status' => Activite::STATUS_COMPLETED]);
        $this->artisan('repes:mark-overdue-activities')->assertSuccessful();
        $this->assertEquals(Activite::STATUS_COMPLETED, $activity->fresh()->status);
    }

    public function test_indicator_and_result_execution_rates_are_business_weighted(): void
    {
        extract($this->fixtures());
        $indicator = Indicateur::create(['resultat_id' => $resultat->id, 'label' => 'Écoles', 'target' => 200, 'actual' => 50]);
        $this->assertEquals(25.0, $indicator->achievementRate());

        $second = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'A2',
            'start_date' => '2026-01-01', 'end_date' => now()->addMonth(), 'budget' => 3000,
            'owner_id' => $owner->id, 'status' => Activite::STATUS_IN_PROGRESS,
        ]);
        foreach ([[$activity, 100], [$second, 25]] as [$model, $rate]) {
            $model->avancements()->create(['author_id' => $owner->id, 'rate' => $rate, 'status' => 'validated', 'validated_by' => $validator->id, 'validated_at' => now()]);
        }
        // (100*1000 + 25*3000) / 4000 = 43.75
        $this->assertEquals(43.75, $resultat->fresh()->executionRate());
    }
}
