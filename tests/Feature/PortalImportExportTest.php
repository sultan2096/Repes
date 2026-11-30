<?php

namespace Tests\Feature;

use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PortalImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_is_feature_flagged_and_bilingual(): void
    {
        config()->set('repes.offer','complete');
        $this->get('/')->assertOk()->assertSee('Portail public REPES');
        $this->get('/lang/en')->assertRedirect();
        $this->withSession(['locale'=>'en'])->get('/')->assertSee('REPES public portal');
        config()->set('repes.offer','none');
        $this->get('/')->assertNotFound();
    }

    public function test_activity_export_and_import_are_permission_controlled(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $user=User::factory()->create(['role_id'=>Role::where('code','suivi_evaluation')->value('id'),'two_factor_secret'=>'x','two_factor_confirmed_at'=>now()]);
        $programme=Programme::create(['title'=>'P','start_date'=>'2026-01-01','end_date'=>'2030-01-01']);
        $resultat=Resultat::create(['programme_id'=>$programme->id,'code'=>'R','label'=>'R']);
        $ptba=Ptba::create(['programme_id'=>$programme->id,'year'=>2026]);

        $this->actingAs($user)->get(route('import-export.activities.export'))->assertOk();
        $csv="ptba_id,resultat_id,titre,debut,fin,budget\n{$ptba->id},{$resultat->id},Import test,2026-01-01,2026-02-01,500\n";
        $file=UploadedFile::fake()->createWithContent('import.csv',$csv);
        $this->actingAs($user)->post(route('import-export.activities.import'),['file'=>$file])->assertRedirect();
        $this->assertDatabaseHas('activites',['title'=>'Import test','status'=>'planned']);
        $this->assertDatabaseHas('audit_logs',['action'=>'import.activities']);
    }
}
