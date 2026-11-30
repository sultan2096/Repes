<?php

namespace Tests\Feature;

use App\Models\Programme;
use App\Models\Rapport;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class ReportGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_generation_creates_pdf_excel_and_immutable_metadata(): void
    {
        Storage::fake();
        $this->seed(RolesPermissionsSeeder::class);
        $programme = Programme::create(['title' => 'REPES', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $user = User::factory()->create(['role_id' => Role::where('code', 'suivi_evaluation')->value('id')]);

        $report = app(ReportService::class)->generate($programme, 'semester', '2026-01-01', '2026-06-30', $user);

        $this->assertInstanceOf(Rapport::class, $report);
        Storage::assertExists($report->file_pdf);
        Storage::assertExists($report->file_excel);
        Storage::assertExists($report->file_word);
        $this->assertStringStartsWith('PK', Storage::get($report->file_word));
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.generated', 'user_id' => $user->id]);

        $this->expectException(LogicException::class);
        $report->update(['title' => 'Modification interdite']);
    }
}
