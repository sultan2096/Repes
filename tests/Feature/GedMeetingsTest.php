<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Meeting;
use App\Models\Minute;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class GedMeetingsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $this->seed(RolesPermissionsSeeder::class);
        return User::factory()->create(['role_id' => Role::where('code', $role)->value('id'), 'two_factor_secret' => 'secret', 'two_factor_confirmed_at' => now()]);
    }

    public function test_document_upload_download_versioning_and_rights_are_enforced(): void
    {
        Storage::fake();
        $agent = $this->user('agent');
        $parlementaire = User::factory()->create(['role_id' => Role::where('code', 'parlementaire')->value('id'), 'two_factor_secret' => 'secret', 'two_factor_confirmed_at' => now()]);

        $response = $this->actingAs($agent)->post(route('documents.store'), [
            'title' => 'Note interne', 'visibility' => 'internal', 'category' => 'Note',
            'file' => UploadedFile::fake()->create('note.pdf', 10, 'application/pdf'),
        ]);
        $response->assertRedirect();
        $document = Document::firstOrFail();
        Storage::assertExists($document->file_path);
        $this->assertEquals(1, $document->current_version);

        $this->actingAs($agent)->post(route('documents.versions.store', $document), [
            'file' => UploadedFile::fake()->create('note-v2.pdf', 10, 'application/pdf'),
        ]);
        $document->refresh();
        $this->assertEquals(2, $document->current_version);
        $this->assertDatabaseCount('document_versions', 2);

        $this->actingAs($parlementaire)->get(route('documents.download', $document))->assertForbidden();
        $this->actingAs($agent)->get(route('documents.download', $document))->assertOk();
    }

    public function test_parliamentary_document_is_visible_to_parliamentarian(): void
    {
        Storage::fake();
        $agent = $this->user('agent');
        $parlementaire = User::factory()->create(['role_id' => Role::where('code', 'parlementaire')->value('id'), 'two_factor_secret' => 'secret', 'two_factor_confirmed_at' => now()]);
        $document = Document::create([
            'title'=>'Rapport', 'visibility'=>'parliamentary', 'file_path'=>'x.pdf', 'original_name'=>'x.pdf', 'uploaded_by'=>$agent->id,
        ]);
        Storage::put('x.pdf', 'pdf');
        $this->actingAs($parlementaire)->get(route('documents.download', $document))->assertOk();
    }

    public function test_minutes_approval_freezes_content_and_is_audited(): void
    {
        $coordinator = $this->user('coordinateur');
        $meeting = Meeting::create(['title'=>'Comité', 'type'=>'comite', 'starts_at'=>now(), 'organizer_id'=>$coordinator->id]);

        $this->actingAs($coordinator)->post(route('meetings.minutes.save', $meeting), ['content'=>'Compte rendu initial suffisamment long.'])->assertRedirect();
        $minute = Minute::firstOrFail();
        $this->assertEquals('draft', $minute->status);

        $this->actingAs($coordinator)->patch(route('minutes.approve', $minute))->assertRedirect();
        $minute->refresh();
        $this->assertEquals('approved', $minute->status);
        $this->assertDatabaseHas('audit_logs', ['action'=>'minutes.approved']);

        $this->expectException(LogicException::class);
        $minute->update(['content' => 'Modification interdite']);
    }
}
