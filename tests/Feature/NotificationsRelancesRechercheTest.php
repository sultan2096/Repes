<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\Meeting;
use App\Models\MeetingAction;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Ptba;
use App\Models\Programme;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Services\ProgressionService;
use App\Services\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsRelancesRechercheTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $code, array $permissions): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['label' => $code]);
        $ids = collect($permissions)->map(fn ($p) => Permission::firstOrCreate(['code' => $p], ['label' => $p, 'module' => 'Mx'])->id);
        $role->permissions()->sync($ids);
        return User::factory()->create(['role_id' => $role->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
    }

    public function test_notification_is_sent_via_database_and_mail_channels(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->notify(new RepesAlertNotification('test', 'Message test'));
        Notification::assertSentTo($user, RepesAlertNotification::class, function ($n, $channels) {
            return in_array('mail', $channels) && in_array('database', $channels);
        });
    }

    public function test_author_is_notified_when_advancement_validated(): void
    {
        Notification::fake();
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = \App\Models\Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'R']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026, 'status' => 'validated']);
        $author = User::factory()->create();
        $activity = Activite::create(['ptba_id' => $ptba->id, 'title' => 'A', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'resultat_id' => $resultat->id, 'budget' => 100, 'owner_id' => $author->id, 'status' => 'in_progress']);
        $avancement = Avancement::create(['activite_id' => $activity->id, 'author_id' => $author->id, 'rate' => 50, 'status' => 'pending']);
        $validator = User::factory()->create();

        app(ProgressionService::class)->validate($avancement, $validator);

        Notification::assertSentTo($author, RepesAlertNotification::class, fn ($n) => $n->type === 'advancement_validated');
    }

    public function test_author_is_notified_when_advancement_rejected(): void
    {
        Notification::fake();
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = \App\Models\Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'R']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026, 'status' => 'validated']);
        $author = User::factory()->create();
        $activity = Activite::create(['ptba_id' => $ptba->id, 'title' => 'A', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'resultat_id' => $resultat->id, 'budget' => 100, 'owner_id' => $author->id, 'status' => 'in_progress']);
        $avancement = Avancement::create(['activite_id' => $activity->id, 'author_id' => $author->id, 'rate' => 50, 'status' => 'pending']);
        $validator = User::factory()->create();

        app(ProgressionService::class)->reject($avancement, $validator, 'Preuves insuffisantes');

        Notification::assertSentTo($author, RepesAlertNotification::class, fn ($n) => $n->type === 'advancement_rejected');
    }

    public function test_meeting_action_reminder_notifies_owner_and_escalates(): void
    {
        Notification::fake();
        $organizer = User::factory()->create();
        $owner = User::factory()->create();
        $meeting = Meeting::create(['title' => 'R', 'type' => 'comite', 'starts_at' => now(), 'status' => 'done', 'organizer_id' => $organizer->id]);
        MeetingAction::create(['meeting_id' => $meeting->id, 'title' => 'Rédiger la note', 'owner_id' => $owner->id, 'due_date' => now()->subDays(8), 'status' => 'open']);

        $this->artisan('repes:remind-actions')->assertSuccessful();

        Notification::assertSentTo($owner, RepesAlertNotification::class, fn ($n) => $n->type === 'action_reminder');
        Notification::assertSentTo($organizer, RepesAlertNotification::class, fn ($n) => $n->type === 'action_escalation');
    }

    public function test_completed_actions_are_not_reminded(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $meeting = Meeting::create(['title' => 'R', 'type' => 'comite', 'starts_at' => now(), 'status' => 'done', 'organizer_id' => User::factory()->create()->id]);
        MeetingAction::create(['meeting_id' => $meeting->id, 'title' => 'X', 'owner_id' => $owner->id, 'due_date' => now()->subDays(10), 'status' => 'done', 'completed_at' => now()]);

        $this->artisan('repes:remind-actions')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_owner_can_complete_own_action(): void
    {
        $owner = $this->userWithRole('agent', []);
        $meeting = Meeting::create(['title' => 'R', 'type' => 'comite', 'starts_at' => now(), 'status' => 'done', 'organizer_id' => User::factory()->create()->id]);
        $action = MeetingAction::create(['meeting_id' => $meeting->id, 'title' => 'X', 'owner_id' => $owner->id, 'due_date' => now()->addDays(2), 'status' => 'open']);

        $this->actingAs($owner)->patch('/meeting-actions/'.$action->id.'/complete')->assertRedirect();
        $this->assertEquals('done', $action->fresh()->status);
    }

    public function test_search_finds_posts_by_body_and_documents_by_title(): void
    {
        Post::create(['title_fr' => 'Actu', 'body_fr' => 'Contenu sur la pêche artisanale', 'status' => 'published', 'author_id' => User::factory()->create()->id]);
        Post::create(['title_fr' => 'Cache', 'body_fr' => 'pêche secrète', 'status' => 'draft', 'author_id' => User::factory()->create()->id]);

        $results = app(SearchService::class)->searchPublic('pêche');
        $this->assertCount(1, $results['posts']);
        $this->assertEquals('Actu', $results['posts']->first()->title_fr);
    }

    public function test_portal_search_endpoint_renders(): void
    {
        Post::create(['title_fr' => 'Rencontre', 'body_fr' => 'xyz', 'status' => 'published', 'author_id' => User::factory()->create()->id]);
        $this->get('/recherche?q=Rencontre')->assertOk()->assertSee('Rencontre');
    }

    public function test_meeting_action_can_be_created_by_manager(): void
    {
        $manager = $this->userWithRole('coordinateur', ['meetings.manage', 'meetings.read']);
        $meeting = Meeting::create(['title' => 'R', 'type' => 'comite', 'starts_at' => now(), 'status' => 'planned', 'organizer_id' => $manager->id]);

        $this->actingAs($manager)->post('/meetings/'.$meeting->id.'/actions', [
            'title' => 'Préparer le compte rendu', 'due_date' => now()->addWeek()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('meeting_actions', ['title' => 'Préparer le compte rendu', 'status' => 'open']);
    }

    public function test_meeting_participants_are_notified_on_creation(): void
    {
        Notification::fake();
        $manager = $this->userWithRole('coordinateur', ['meetings.manage', 'meetings.read']);
        $participant = User::factory()->create();

        $this->actingAs($manager)->post('/meetings', [
            'title' => 'Comité de pilotage', 'type' => 'copil', 'starts_at' => now()->addDays(3)->toDateTimeString(),
            'participants' => ['user:'.$participant->id],
        ]);

        Notification::assertSentTo($participant, RepesAlertNotification::class, fn ($n) => $n->type === 'meeting_invitation');
    }
}
