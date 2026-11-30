<?php

namespace Tests\Feature;

use App\Models\AiRequest;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiService;
use Database\Seeders\RolesPermissionsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private function coordinator(): User
    {
        $this->seed(RolesPermissionsSeeder::class);
        return User::factory()->create(['role_id'=>Role::where('code','coordinateur')->value('id'),'two_factor_secret'=>'secret','two_factor_confirmed_at'=>now()]);
    }

    public function test_ai_request_is_proposed_with_sources_hash_and_requires_human_validation(): void
    {
        config()->set('repes.ai.provider', 'openai');
        config()->set('repes.ai.api_key', 'test-key');
        config()->set('repes.ai.model', 'test-model');
        Http::fake([
            'https://api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Réponse avec sources [1].']],
                ],
            ]),
        ]);
        $user = $this->coordinator();
        Document::create(['title'=>'Note interne','visibility'=>'internal','file_path'=>'x','original_name'=>'x','status'=>'published']);

        $request = app(AiService::class)->propose($user, 'assistant', 'Question complète sensible ?');

        $this->assertEquals('proposed', $request->status);
        $this->assertEquals(hash('sha256','Question complète sensible ?'), $request->input_hash);
        $this->assertStringNotContainsString('Question complète sensible', $request->input_hash);
        $this->assertCount(1, $request->sources);
        Http::assertSent(fn ($http) => str_contains($http->url(), '/v1/chat/completions') && $http['model'] === 'test-model');

        app(AiService::class)->validateProposal($request, $user);
        $this->assertEquals('validated', $request->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action'=>'ai.validated']);
    }

    public function test_disabled_feature_and_unconfigured_provider_are_rejected(): void
    {
        config()->set('repes.offer', 'essential');
        $user = $this->coordinator();
        $this->expectException(DomainException::class);
        app(AiService::class)->propose($user, 'assistant', 'Question');
    }

    public function test_anthropic_adapter_uses_provider_configuration(): void
    {
        config()->set('repes.ai.provider', 'anthropic');
        config()->set('repes.ai.api_key', 'key');
        config()->set('repes.ai.base_url', 'https://anthropic.test');
        Http::fake(['https://anthropic.test/*' => Http::response(['content'=>[['text'=>'Résumé proposé']]])]);
        $user = $this->coordinator();

        $request = app(AiService::class)->propose($user, 'summary', 'Résumer ce point');

        $this->assertEquals('Résumé proposé', $request->output_text);
        Http::assertSent(fn ($http) => $http->url() === 'https://anthropic.test/v1/messages' && $http->hasHeader('x-api-key', 'key'));
    }
}
