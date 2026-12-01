<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Expense;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use App\Services\BudgetService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Module RAF : enregistrement, justificatif, validation, annulation, consommation. */
class BudgetWorkflowTest extends TestCase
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
        $owner = User::factory()->create(['role_id' => Role::where('code', 'agent')->value('id')]);
        $activity = Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => 'A', 'owner_id' => $owner->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-06-01', 'budget' => 1000, 'status' => 'in_progress',
        ]);

        return [$programme, $resultat, $activity];
    }

    public function test_workflow_complet_depense_justificatif_validation_annulation(): void
    {
        Storage::fake('local');
        [, , $activity] = $this->fixture();
        $raf = $this->make('resp_admin_financier');
        $receipt = UploadedFile::fake()->create('justificatif.pdf', 100, 'application/pdf');

        // 1. Enregistrement avec justificatif → statut "en attente", non comptabilisé
        $this->actingAs($raf)->post(route('budget.expenses.store'), [
            'activite_id' => $activity->id, 'label' => 'Carburant', 'amount' => 400, 'spent_at' => '2026-03-01',
            'receipt' => $receipt,
        ])->assertRedirect();
        $expense = Expense::where('label', 'Carburant')->firstOrFail();
        $this->assertEquals(Expense::STATUS_RECORDED, $expense->status);
        $this->assertNotNull($expense->receipt_path);
        Storage::disk('local')->assertExists($expense->receipt_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.recorded']);
        // La dépense en attente ne compte pas encore dans la consommation
        $this->assertEquals(0.0, app(BudgetService::class)->summary($activity)['consumed']);

        // 2. Validation → comptabilisée, validateur et date tracés, notification
        $this->actingAs($raf)->patch(route('budget.expenses.validate', $expense))->assertRedirect();
        $expense->refresh();
        $this->assertEquals(Expense::STATUS_VALIDATED, $expense->status);
        $this->assertEquals($raf->id, $expense->validated_by);
        $this->assertEquals(400.0, app(BudgetService::class)->summary($activity)['consumed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.validated']);
        $this->assertEquals(1, $raf->notifications()->where('data->type', 'expense_validated')->count());

        // 3. Téléchargement du justificatif (autorisé budget.read)
        $this->actingAs($raf)->get(route('budget.expenses.receipt', $expense))->assertOk();

        // 4. Seconde dépense → annulation avec motif obligatoire
        $this->actingAs($raf)->post(route('budget.expenses.store'), [
            'activite_id' => $activity->id, 'label' => 'Erreur de saisie', 'amount' => 100, 'spent_at' => '2026-03-02',
        ])->assertRedirect();
        $e2 = Expense::where('label', 'Erreur de saisie')->firstOrFail();
        $this->actingAs($raf)->patch(route('budget.expenses.cancel', $e2), ['cancel_reason' => ''])->assertSessionHasErrors('cancel_reason');
        $this->assertEquals(Expense::STATUS_RECORDED, $e2->fresh()->status);
        $this->actingAs($raf)->patch(route('budget.expenses.cancel', $e2), ['cancel_reason' => 'Doublon de saisie'])->assertRedirect();
        $this->assertEquals(Expense::STATUS_CANCELLED, $e2->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.cancelled']);
        // Une dépense validée ne peut plus être annulée
        $this->actingAs($raf)->patch(route('budget.expenses.cancel', $expense), ['cancel_reason' => 'Trop tard'])->assertSessionHasErrors('expense');
        $this->assertEquals(Expense::STATUS_VALIDATED, $expense->fresh()->status);
    }

    public function test_permissions_budget(): void
    {
        [, , $activity] = $this->fixture();
        $agent = $this->make('agent');
        $coord = $this->make('coordinateur');

        $this->actingAs($agent)->get('/budget')->assertForbidden();
        // Le coordinateur lit le budget (budget.read) mais ne gère pas (pas budget.manage)
        $this->actingAs($coord)->get('/budget')->assertOk();
        $this->actingAs($coord)->post(route('budget.expenses.store'), [
            'activite_id' => $activity->id, 'label' => 'X', 'amount' => 10, 'spent_at' => '2026-03-01',
        ])->assertForbidden();
        $this->actingAs($agent)->post(route('budget.expenses.store'), [
            'activite_id' => $activity->id, 'label' => 'X', 'amount' => 10, 'spent_at' => '2026-03-01',
        ])->assertForbidden();
    }
}
