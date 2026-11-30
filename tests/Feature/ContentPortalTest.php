<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentPortalTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $role = Role::firstOrCreate(['code' => 'resp_communication'], ['label' => 'Communication']);
        $perm = \App\Models\Permission::firstOrCreate(['code' => 'content.manage'], ['label' => 'x', 'module' => 'M8']);
        $role->permissions()->sync([$perm->id]);
        return User::factory()->create(['role_id' => $role->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
    }

    public function test_published_post_is_visible_on_portal_but_draft_is_not(): void
    {
        $author = User::factory()->create();
        Post::create(['title_fr' => 'Publie', 'body_fr' => 'Texte', 'status' => 'published', 'published_at' => now(), 'author_id' => $author->id]);
        Post::create(['title_fr' => 'BrouillonSecret', 'body_fr' => 'Texte', 'status' => 'draft', 'author_id' => $author->id]);

        $response = $this->get('/actualites');
        $response->assertOk();
        $response->assertSee('Publie');
        $response->assertDontSee('BrouillonSecret');
    }

    public function test_draft_post_detail_returns_404(): void
    {
        $post = Post::create(['title_fr' => 'X', 'body_fr' => 'Y', 'status' => 'draft', 'author_id' => User::factory()->create()->id]);
        $this->get('/actualites/'.$post->id)->assertNotFound();
    }

    public function test_editor_can_publish_news_without_code(): void
    {
        $editor = $this->editor();
        $response = $this->actingAs($editor)->post('/admin/contenus/posts', [
            'title_fr' => 'Nouvelle', 'body_fr' => 'Corps du texte', 'action' => 'publish',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('posts', ['title_fr' => 'Nouvelle', 'status' => 'published']);
    }

    public function test_pages_repes_and_principes_are_served(): void
    {
        Page::create(['slug' => 'repes', 'title_fr' => 'Le réseau', 'body_fr' => 'Presentation', 'is_published' => true]);
        Page::create(['slug' => 'principes', 'title_fr' => 'Principes', 'body_fr' => 'P1', 'is_published' => true]);

        $this->get('/pages/repes')->assertOk()->assertSee('Le réseau');
        $this->get('/pages/principes')->assertOk()->assertSee('Principes');
        $this->get('/pages/inconnue')->assertNotFound();
    }

    public function test_editor_can_edit_page_content(): void
    {
        $page = Page::create(['slug' => 'repes', 'title_fr' => 'Le réseau', 'body_fr' => 'Ancien', 'is_published' => false]);
        $this->actingAs($this->editor())->patch('/admin/contenus/pages/'.$page->id, [
            'title_fr' => 'Le réseau REPES', 'body_fr' => 'Nouveau contenu', 'is_published' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('pages', ['slug' => 'repes', 'body_fr' => 'Nouveau contenu', 'is_published' => true]);
    }

    public function test_agenda_shows_only_published_future_events(): void
    {
        Event::create(['title_fr' => 'Forum', 'starts_at' => now()->addDays(5), 'is_published' => true]);
        Event::create(['title_fr' => 'SecretEvent', 'starts_at' => now()->addDays(5), 'is_published' => false]);
        $response = $this->get('/agenda');
        $response->assertSee('Forum');
        $response->assertDontSee('SecretEvent');
    }

    public function test_contact_form_stores_message(): void
    {
        $this->post('/contact', [
            'name' => 'Visiteur', 'email' => 'v@example.org', 'subject' => 'Question', 'message' => 'Bonjour',
        ])->assertRedirect();
        $this->assertDatabaseHas('contact_messages', ['email' => 'v@example.org', 'subject' => 'Question']);
    }

    public function test_agent_cannot_manage_content(): void
    {
        $agentRole = Role::firstOrCreate(['code' => 'agent'], ['label' => 'Agent']);
        $agent = User::factory()->create(['role_id' => $agentRole->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
        $this->actingAs($agent)->get('/admin/contenus')->assertForbidden();
    }

    public function test_editor_sees_contact_messages_and_marks_read(): void
    {
        $message = ContactMessage::create(['name' => 'A', 'email' => 'a@b.c', 'subject' => 'S', 'message' => 'M']);
        $this->actingAs($this->editor())->patch('/admin/contenus/messages/'.$message->id.'/read')->assertRedirect();
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_home_page_lists_programme_sections(): void
    {
        $this->get('/')->assertOk()->assertSee('Portail public REPES');
    }
}
