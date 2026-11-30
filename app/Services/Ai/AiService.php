<?php

namespace App\Services\Ai;

use App\Models\AiRequest;
use App\Models\Document;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Repes;
use DomainException;

class AiService
{
    public function provider(): AiProvider
    {
        return match (strtolower((string) config('repes.ai.provider'))) {
            'anthropic' => new AnthropicProvider,
            'openai' => new OpenAiProvider,
            default => new NullProvider,
        };
    }

    public function propose(User $user, string $feature, string $prompt, ?string $summary = null): AiRequest
    {
        $featureMap = ['summary'=>'ai.summaries','assistant'=>'ai.assistant','report'=>'ai.report_writing','translation'=>'ai.translation'];
        abort_unless($user->hasPermission('ai.use'), 403);
        if (! Repes::enabled($featureMap[$feature] ?? '')) {
            throw new DomainException('Cette fonction IA n’est pas activée dans l’offre courante.');
        }

        $context = ['documents' => $this->allowedSources($user)->map(fn ($d) => ['id'=>$d->id,'title'=>$d->title,'category'=>$d->category])->values()->all()];
        $output = $this->provider()->complete($prompt, $context);

        $request = AiRequest::create([
            'user_id'=>$user->id, 'feature'=>$feature, 'provider'=>config('repes.ai.provider'), 'model'=>config('repes.ai.model'),
            'status'=>'proposed', 'input_hash'=>hash('sha256',$prompt), 'input_summary'=>str()->limit($summary ?? $prompt, 450),
            'output_text'=>$output, 'sources'=>$context['documents'],
        ]);
        AuditLogger::record('ai.proposed', $request, ['feature'=>$feature,'provider'=>$request->provider], $user->id);

        return $request;
    }

    public function validateProposal(AiRequest $request, User $validator): AiRequest
    {
        abort_unless($validator->hasPermission('ai.validate'), 403);
        if ($request->status !== 'proposed') throw new DomainException('Cette proposition IA a déjà été traitée.');
        $request->update(['status'=>'validated','validated_by'=>$validator->id,'validated_at'=>now()]);
        AuditLogger::record('ai.validated', $request, ['feature'=>$request->feature], $validator->id);
        return $request;
    }

    public function rejectProposal(AiRequest $request, User $validator): AiRequest
    {
        abort_unless($validator->hasPermission('ai.validate'), 403);
        if ($request->status !== 'proposed') throw new DomainException('Cette proposition IA a déjà été traitée.');
        $request->update(['status'=>'rejected','validated_by'=>$validator->id,'validated_at'=>now()]);
        AuditLogger::record('ai.rejected', $request, ['feature'=>$request->feature], $validator->id);
        return $request;
    }

    private function allowedSources(User $user)
    {
        return Document::where('status','published')->get()->filter(fn ($document) => $document->canBeReadBy($user))->values();
    }
}
