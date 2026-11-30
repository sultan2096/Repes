<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Permission;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get('/');
        foreach (['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy', 'Content-Security-Policy'] as $header) {
            $this->assertTrue($response->headers->has($header), "Missing header: $header");
        }
        $this->assertEquals('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringNotContainsString('unsafe-inline\'; script-src', $response->headers->get('Content-Security-Policy'));
    }

    public function test_csp_allows_self_scripts_only(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
    }

    public function test_csv_export_escapes_spreadsheet_formulas(): void
    {
        $role = Role::firstOrCreate(['code' => 'suivi_evaluation'], ['label' => 'se']);
        $perm = Permission::firstOrCreate(['code' => 'exports.manage'], ['label' => 'e', 'module' => 'M3']);
        $role->permissions()->sync([$perm->id]);
        $user = User::factory()->create(['role_id' => $role->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);

        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'Res']);
        $ptba = Ptba::create(['programme_id' => $programme->id, 'year' => 2026, 'status' => 'validated']);
        Activite::create([
            'ptba_id' => $ptba->id, 'resultat_id' => $resultat->id, 'title' => '=HYPERLINK("http://evil")',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'budget' => 100,
            'owner_id' => $user->id, 'status' => 'planned',
        ]);

        $response = $this->actingAs($user)->get('/import-export/activities/export');
        $content = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringNotContainsString(',=HYPERLINK', $content);
    }

    public function test_api_requests_are_throttled(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $lastStatus = null;
        for ($i = 0; $i < 65; $i++) {
            $lastStatus = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/programmes')->status();
        }
        $this->assertEquals(429, $lastStatus);
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/programmes')->assertUnauthorized();
    }

    public function test_surveillance_map_renders_with_report_markers_and_filter(): void
    {
        $role = Role::firstOrCreate(['code' => 'coordinateur'], ['label' => 'c']);
        $perm = Permission::firstOrCreate(['code' => 'surveillance.validate'], ['label' => 's', 'module' => 'M12']);
        $role->permissions()->sync([$perm->id]);
        $user = User::factory()->create(['role_id' => $role->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);

        \App\Models\SurveillanceReport::create([
            'type' => 'Pirogue suspecte', 'description' => 'Description suffisamment longue',
            'latitude' => 14.7, 'longitude' => -17.4, 'status' => 'pending', 'submitted_at' => now(),
        ]);

        config(['repes.surveillance_enabled' => true]);
        $response = $this->actingAs($user)->get('/surveillance/signalements');
        $response->assertOk();
        $response->assertSee('surveillance-map', false);
        $response->assertSee('Pirogue suspecte');

        $filtered = $this->actingAs($user)->get('/surveillance/signalements?status=validated');
        $filtered->assertOk();
        $filtered->assertDontSee('Pirogue suspecte');
    }
}
