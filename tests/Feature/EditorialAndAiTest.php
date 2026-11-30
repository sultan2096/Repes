<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Post;
use App\Models\SocialLink;
use App\Models\User;
use App\Services\Ai\CorpusExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorialAndAiTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(array $overrides = []): Post
    {
        return Post::create(array_merge([
            'title_fr' => 'Article test',
            'body_fr' => str_repeat('Contenu de test. ', 10),
            'status' => 'published',
            'published_at' => now(),
            'author_id' => User::factory()->create()->id,
        ], $overrides));
    }

    public function test_published_post_accessible_by_readable_slug(): void
    {
        $post = $this->makePost(['title_fr' => 'Test Slug Article']);
        $this->assertSame('test-slug-article', $post->slug);
        $this->get(route('portal.post', $post))->assertOk()->assertSee('Test Slug Article');
    }

    public function test_draft_post_not_visible_publicly(): void
    {
        $post = $this->makePost(['title_fr' => 'Brouillon invisible', 'status' => 'draft', 'published_at' => null]);
        $this->get(route('portal.post', $post))->assertNotFound();
    }

    public function test_news_search_and_category_filter(): void
    {
        $this->makePost(['title_fr' => 'Communique peche', 'body_fr' => str_repeat('thons ', 20), 'category' => 'Communiqué']);
        $this->makePost(['title_fr' => 'Evenement divers', 'body_fr' => str_repeat('autre ', 20), 'category' => 'Événement']);
        $this->get(route('portal.posts', ['q' => 'thons']))->assertOk()->assertSee('Communique peche')->assertDontSee('Evenement divers');
        $this->get(route('portal.posts', ['category' => 'Événement']))->assertOk()->assertSee('Evenement divers');
    }

    public function test_public_download_refuses_internal_documents(): void
    {
        $internal = Document::create(['title' => 'Interne', 'category' => 'x', 'visibility' => 'internal', 'status' => 'published', 'file_path' => 'x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 100, 'uploaded_by' => User::factory()->create()->id]);
        $this->get(route('portal.publications.download', $internal))->assertNotFound();
    }

    public function test_unpublished_documents_not_downloadable(): void
    {
        $draft = Document::create(['title' => 'Non publie', 'category' => 'x', 'visibility' => 'public', 'status' => 'draft', 'file_path' => 'x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 100, 'uploaded_by' => User::factory()->create()->id]);
        $this->get(route('portal.publications.download', $draft))->assertNotFound();
    }

    public function test_ai_corpus_never_contains_internal_documents(): void
    {
        Document::create(['title' => 'SECRET INTERNE FINANCE', 'category' => 'finance', 'visibility' => 'internal', 'status' => 'published', 'file_path' => 'x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 100, 'uploaded_by' => User::factory()->create()->id]);
        Document::create(['title' => 'SECRET PARLEMENTAIRE', 'category' => 'x', 'visibility' => 'parliamentary', 'status' => 'published', 'file_path' => 'x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 100, 'uploaded_by' => User::factory()->create()->id]);
        Document::create(['title' => 'Publication publique du programme', 'category' => 'x', 'visibility' => 'public', 'status' => 'published', 'file_path' => 'x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 100, 'uploaded_by' => User::factory()->create()->id]);
        (new CorpusExporter())->export();
        $json = Storage::get('ai-corpus/corpus.json');
        $this->assertStringNotContainsString('SECRET INTERNE FINANCE', $json);
        $this->assertStringNotContainsString('SECRET PARLEMENTAIRE', $json);
        $this->assertStringContainsString('Publication publique', $json);
    }

    public function test_chat_endpoint_requires_valid_question(): void
    {
        $this->postJson(route('ai.chat'), [])->assertUnprocessable();
        $this->postJson(route('ai.chat'), ['question' => 'x'])->assertUnprocessable();
    }

    public function test_chat_endpoint_graceful_when_service_offline(): void
    {
        config(['repes_ai.service_url' => 'http://127.0.0.1:1']);
        $this->postJson(route('ai.chat'), ['question' => 'Qu est-ce que le REPES ?'])
            ->assertStatus(502)->assertJson(['error' => 'unavailable']);
    }

    public function test_chat_endpoint_is_rate_limited(): void
    {
        config(['repes_ai.service_url' => 'http://127.0.0.1:1']);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('ai.chat'), ['question' => 'question test numero ' . $i]);
        }
        $this->postJson(route('ai.chat'), ['question' => 'une de trop'])->assertStatus(429);
    }

    public function test_ai_status_endpoint_public(): void
    {
        $this->getJson(route('ai.status'))->assertOk()->assertJsonStructure(['available']);
    }

    public function test_chatbot_present_on_public_pages(): void
    {
        $this->get(route('portal.index'))->assertOk()->assertSee('repesChatbot', false);
    }

    public function test_active_social_links_in_footer(): void
    {
        SocialLink::create(['network' => 'facebook', 'url' => 'https://facebook.com/repes', 'position' => 1, 'active' => true]);
        $this->get(route('portal.index'))->assertOk()->assertSee('https://facebook.com/repes', false);
    }

    public function test_inactive_social_links_hidden(): void
    {
        SocialLink::create(['network' => 'tiktok', 'url' => 'https://tiktok.com/@hidden', 'position' => 1, 'active' => false]);
        $this->get(route('portal.index'))->assertOk()->assertDontSee('tiktok.com/@hidden');
    }

    public function test_ai_admin_page_requires_authentication(): void
    {
        $this->get(route('admin.ai.index'))->assertRedirect();
    }

    public function test_open_graph_metadata_on_posts(): void
    {
        $post = $this->makePost(['title_fr' => 'Article OG']);
        $this->get(route('portal.post', $post))->assertOk()->assertSee('og:title', false)->assertSee('twitter:card', false);
    }

    public function test_microphone_permission_allowed_for_voice_mode(): void
    {
        $response = $this->get(route('portal.index'));
        $this->assertStringContainsString('microphone=(self)', (string) $response->headers->get('Permissions-Policy'));
    }
}
