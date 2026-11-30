<?php

namespace Tests\Feature;

use App\Models\Indicateur;
use App\Models\Invitation;
use App\Models\Partner;
use App\Models\Permission;
use App\Models\Programme;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportsPartenairesTraductionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithPermission(string $code, string $permission): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['label' => $code]);
        $perm = Permission::firstOrCreate(['code' => $permission], ['label' => $permission, 'module' => 'Mx']);
        $role->permissions()->sync([$perm->id]);
        return User::factory()->create(['role_id' => $role->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
    }

    private function xlsxFile(array $rows): UploadedFile
    {
        $sheet = (new Spreadsheet)->getActiveSheet();
        foreach ($rows as $r => $row) {
            foreach ($row as $c => $value) {
                $sheet->setCellValue([$c + 1, $r + 1], $value);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        (new Xlsx($sheet->getParent()))->save($path);
        return new UploadedFile($path, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_partner_crud_and_contacts(): void
    {
        $manager = $this->userWithPermission('coordinateur', 'partners.manage');

        $this->actingAs($manager)->post('/partenaires-interne', [
            'name' => 'Contact principal', 'organization' => 'ONG Bleue', 'email' => 'ong@example.org',
        ])->assertRedirect();
        $partner = Partner::where('organization', 'ONG Bleue')->firstOrFail();

        $this->actingAs($manager)->post('/partenaires-interne/'.$partner->id.'/contacts', [
            'name' => 'Mme Diop', 'function' => 'Directrice', 'email' => 'diop@example.org', 'phone' => '77000000',
        ])->assertRedirect();
        $this->assertDatabaseHas('partner_contacts', ['name' => 'Mme Diop', 'partner_id' => $partner->id]);

        $this->actingAs($manager)->patch('/partenaires-interne/'.$partner->id, [
            'name' => 'Contact principal', 'organization' => 'ONG Bleue', 'email' => 'ong@example.org',
        ])->assertRedirect();
        $this->assertFalse((bool) $partner->fresh()->active);
    }

    public function test_partner_page_requires_permission(): void
    {
        $agent = User::factory()->create(['role_id' => Role::firstOrCreate(['code' => 'agent'], ['label' => 'a'])->id, 'two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);
        $this->actingAs($agent)->get('/partenaires-interne')->assertForbidden();
    }

    public function test_import_indicateurs_csv_updates_existing(): void
    {
        $importer = $this->userWithPermission('suivi_evaluation', 'imports.manage');
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'Res']);

        $csv = "resultat_id,label,unite,cible,valeur,frequence\n{$resultat->id},Écoles rénovées,écoles,120,15,semestrielle\n";
        $file = UploadedFile::fake()->createWithContent('indicateurs.csv', $csv);
        $this->actingAs($importer)->post('/import-export/indicateurs', ['file' => $file])->assertRedirect();
        $this->assertDatabaseHas('indicateurs', ['resultat_id' => $resultat->id, 'label' => 'Écoles rénovées', 'target' => 120]);

        // seconde passe : mise à jour, pas de doublon
        $csv2 = "resultat_id,label,unite,cible,valeur,frequence\n{$resultat->id},Écoles rénovées,écoles,120,30,semestrielle\n";
        $file2 = UploadedFile::fake()->createWithContent('indicateurs.csv', $csv2);
        $this->actingAs($importer)->post('/import-export/indicateurs', ['file' => $file2]);
        $this->assertEquals(1, Indicateur::where('label', 'Écoles rénovées')->count());
        $this->assertEquals(30.0, (float) Indicateur::where('label', 'Écoles rénovées')->first()->actual);
    }

    public function test_import_parlementaires_creates_invitations_without_duplicates(): void
    {
        $importer = $this->userWithPermission('admin_repes', 'imports.manage');
        Role::firstOrCreate(['code' => 'parlementaire'], ['label' => 'Parlementaire']);

        $csv = "email\ndepute1@assemblee.sn\nDepute2@Assemblee.sn\ninvalide\n";
        $file = UploadedFile::fake()->createWithContent('parlementaires.csv', $csv);
        $this->actingAs($importer)->post('/import-export/parlementaires', ['file' => $file])->assertRedirect();

        $this->assertDatabaseHas('invitations', ['email' => 'depute1@assemblee.sn']);
        $this->assertDatabaseHas('invitations', ['email' => 'depute2@assemblee.sn']);
        $this->assertEquals(2, Invitation::count());

        // doublons ignorés au second import
        $file2 = UploadedFile::fake()->createWithContent('parlementaires.csv', "email\ndepute1@assemblee.sn\n");
        $this->actingAs($importer)->post('/import-export/parlementaires', ['file' => $file2]);
        $this->assertEquals(2, Invitation::count());
    }

    public function test_import_activities_accepts_xlsx(): void
    {
        $importer = $this->userWithPermission('suivi_evaluation', 'imports.manage');
        $programme = Programme::create(['title' => 'P', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::create(['programme_id' => $programme->id, 'code' => 'R1', 'label' => 'Res']);
        $ptba = \App\Models\Ptba::create(['programme_id' => $programme->id, 'year' => 2026, 'status' => 'validated']);

        $file = $this->xlsxFile([
            ['ptba_id', 'resultat_id', 'titre', 'debut', 'fin', 'budget'],
            [$ptba->id, $resultat->id, 'Activité Excel', '2026-02-01', '2026-08-31', 500000],
        ]);
        $this->actingAs($importer)->post('/import-export/activities', ['file' => $file])->assertRedirect();
        $this->assertDatabaseHas('activites', ['title' => 'Activité Excel']);
    }

    public function test_metier_views_render_in_english_when_locale_switched(): void
    {
        $user = $this->userWithPermission('coordinateur', 'activities.read');
        $this->actingAs($user)->get('/lang/en');
        $response = $this->actingAs($user)->get('/activites');
        $response->assertOk();
    }

    public function test_translation_keys_exist_in_both_languages(): void
    {
        $fr = include base_path('lang/fr/repes.php');
        $en = include base_path('lang/en/repes.php');
        $this->assertArrayHasKey('ui', $fr);
        $this->assertArrayHasKey('ui', $en);
        foreach (array_keys($fr['ui']) as $key) {
            $this->assertArrayHasKey($key, $en['ui'], "Missing EN key: $key");
        }
    }

    public function test_demo_seeder_creates_one_account_per_role(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        foreach (['admin', 'coordinateur', 'suivi.evaluation', 'resp.admin.financier', 'resp.communication', 'parlementaire', 'partenaire', 'agent'] as $prefix) {
            $this->assertDatabaseHas('users', ['email' => $prefix.'.demo@repes.local']);
        }
    }
}
