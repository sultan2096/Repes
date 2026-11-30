<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Services\BudgetService;
use Database\Seeders\RolesPermissionsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BudgetNotificationsParliamentTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $this->seed(RolesPermissionsSeeder::class);

        return User::factory()->create(['role_id' => Role::where('code', $role)->value('id'), 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
    }

    private function activity(User $owner, float $budget = 1000, $end = null): Activite
    {
        $p = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-01-01']);
        $r = Resultat::create(['programme_id' => $p->id, 'code' => 'R1', 'label' => 'R']);
        $t = Ptba::create(['programme_id' => $p->id, 'year' => 2026]);

        return Activite::create(['ptba_id' => $t->id, 'resultat_id' => $r->id, 'title' => 'A', 'start_date' => '2026-01-01', 'end_date' => $end ?? now()->addMonth(), 'budget' => $budget, 'owner_id' => $owner->id, 'status' => 'in_progress']);
    }

    public function test_budget_alert_is_sent_to_financial_managers_at_90_percent(): void
    {
        $finance = $this->user('resp_admin_financier');
        $activity = $this->activity($finance);
        Notification::fake();

        app(BudgetService::class)->recordExpense($finance, ['activite_id' => $activity->id, 'label' => 'a', 'amount' => 500, 'spent_at' => now()]);
        Notification::assertNothingSent();
        app(BudgetService::class)->recordExpense($finance, ['activite_id' => $activity->id, 'label' => 'b', 'amount' => 450, 'spent_at' => now()]);
        Notification::assertSentTo($finance, RepesAlertNotification::class);
    }

    public function test_negative_expense_is_refused(): void
    {
        $finance = $this->user('resp_admin_financier');
        $activity = $this->activity($finance);
        $this->expectException(DomainException::class);
        app(BudgetService::class)->recordExpense($finance, ['activite_id' => $activity->id, 'label' => 'x', 'amount' => -5, 'spent_at' => now()]);
    }

    public function test_deadline_command_notifies_owner(): void
    {
        $agent = $this->user('agent');
        $this->activity($agent, 100, now()->addDays(2));
        $this->artisan('repes:notify-deadlines')->assertSuccessful();
        $this->assertEquals(1, $agent->notifications()->count());
    }

    public function test_parliament_space_requires_permission_and_offer(): void
    {
        $parl = $this->user('parlementaire');
        $agent = User::factory()->create(['role_id' => Role::where('code', 'agent')->value('id')]);
        $this->actingAs($parl)->get(route('parliament.index'))->assertOk();
        $this->actingAs($agent)->get(route('parliament.index'))->assertForbidden();
        config()->set('repes.offer', 'essential');
        $this->actingAs($parl)->get(route('parliament.index'))->assertNotFound();
    }
}
