<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SurveillanceReport;
use App\Models\User;
use App\Services\SurveillanceService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SurveillanceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesPermissionsSeeder::class);
        return User::factory()->create(['role_id'=>Role::where('code','admin_repes')->value('id'),'two_factor_secret'=>'secret','two_factor_confirmed_at'=>now()]);
    }

    public function test_feature_flag_controls_access(): void
    {
        config()->set('repes.surveillance_enabled', false);
        $this->get(route('surveillance.create'))->assertNotFound();
    }

    public function test_report_submission_gps_photo_and_contact_are_controlled(): void
    {
        config()->set('repes.surveillance_enabled', true);
        Storage::fake();
        $response = $this->postJson(route('surveillance.store'), [
            'type'=>'Infrastructure', 'description'=>'Point d’eau non fonctionnel',
            'latitude'=>14.7, 'longitude'=>-17.4, 'contact'=>'771234567',
            'photo'=>UploadedFile::fake()->image('constat.jpg'),
        ]);
        $response->assertCreated();
        $report = SurveillanceReport::firstOrFail();
        $this->assertEquals('pending', $report->status);
        $this->assertEquals(14.7, (float) $report->latitude);
        $this->assertNotNull($report->photo_path);
        $this->assertEquals(hash('sha256','771234567'), $report->contact_hash);
        Storage::assertExists($report->photo_path);
    }

    public function test_validation_requires_moderation_and_anonymizes_personal_data(): void
    {
        config()->set('repes.surveillance_enabled', true);
        $admin = $this->admin();
        $submitter = User::factory()->create();
        $report = SurveillanceReport::create(['user_id'=>$submitter->id,'type'=>'École','description'=>'Toiture endommagée','contact_hash'=>hash('sha256','x'),'submitted_at'=>now(),'status'=>'pending']);

        app(SurveillanceService::class)->validateReport($report, $admin, 'Vérifié sur place');
        $report->refresh();
        $this->assertEquals('validated', $report->status);
        $this->assertTrue($report->anonymized);
        $this->assertNull($report->user_id);
        $this->assertNull($report->contact_hash);
        $this->assertDatabaseHas('audit_logs', ['action'=>'surveillance.validated']);
    }
}
