<?php

namespace Database\Seeders;

use App\Models\Activite;
use App\Models\Indicateur;
use App\Models\Page;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesPermissionsSeeder::class);

        $email = env('REPES_ADMIN_EMAIL');
        $password = env('REPES_ADMIN_PASSWORD');

        if ($email && $password) {
            User::updateOrCreate(
                ['email' => mb_strtolower($email)],
                [
                    'name' => env('REPES_ADMIN_NAME', 'Administrateur REPES'),
                    'password' => Hash::make($password),
                    'role_id' => Role::where('code', 'super_admin')->value('id'),
                    'active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        if (app()->environment(['local', 'testing']) || env('REPES_SEED_DEMO', false)) {
            $this->demoData();
        }
    }

    private function demoData(): void
    {
        $adminRole = Role::where('code', 'super_admin')->value('id');
        $agentRole = Role::where('code', 'agent')->value('id');
        $admin = User::firstOrCreate(['email' => 'admin.demo@repes.local'], [
            'name' => 'Admin Démo', 'password' => Hash::make('Demo-Repes-123!'), 'role_id' => $adminRole,
            'active' => true, 'email_verified_at' => now(),
        ]);
        $agent = User::firstOrCreate(['email' => 'agent.demo@repes.local'], [
            'name' => 'Agent Démo', 'password' => Hash::make('Demo-Repes-123!'), 'role_id' => $agentRole,
            'active' => true, 'email_verified_at' => now(),
        ]);

        foreach ([
            'coordinateur' => 'Coordonnateur Démo',
            'suivi_evaluation' => 'Suivi-Évaluation Démo',
            'resp_admin_financier' => 'RAF Démo',
            'resp_communication' => 'Communication Démo',
            'parlementaire' => 'Parlementaire Démo',
            'partenaire' => 'Partenaire Démo',
        ] as $code => $name) {
            User::firstOrCreate(['email' => str_replace('_', '.', $code).'.demo@repes.local'], [
                'name' => $name, 'password' => Hash::make('Demo-Repes-123!'),
                'role_id' => Role::where('code', $code)->value('id'),
                'active' => true, 'email_verified_at' => now(),
            ]);
        }

        $programme = Programme::firstOrCreate(['title' => 'REPES 2026-2030'], ['description' => 'Programme de renforcement de l’éducation', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::firstOrCreate(['programme_id' => $programme->id, 'code' => 'R1'], ['label' => 'Accès équitable amélioré']);
        Indicateur::firstOrCreate(['resultat_id' => $resultat->id, 'label' => 'Écoles rénovées'], ['unit' => 'écoles', 'target' => 120, 'actual' => 12]);
        $ptba = Ptba::firstOrCreate(['programme_id' => $programme->id, 'year' => 2026], ['status' => 'draft']);
        Activite::firstOrCreate(['ptba_id' => $ptba->id, 'title' => 'Diagnostiquer les écoles pilotes'], [
            'resultat_id' => $resultat->id, 'description' => 'Collecte des besoins prioritaires',
            'start_date' => '2026-01-15', 'end_date' => '2026-06-30', 'budget' => 1500000,
            'owner_id' => $agent->id, 'status' => 'in_progress',
        ]);

        Page::firstOrCreate(['slug' => 'programme'], [
            'title_fr' => 'Le programme O5 Sénégal EJF 2026',
            'title_en' => 'The O5 Senegal EJF 2026 programme',
            'body_fr' => 'Le programme « O5 Sénégal EJF 2026 / GPS 2 » promeut les principes de transparence et renforce la surveillance participative des pêches au Sénégal. — contenu à compléter par le responsable communication.',
            'body_en' => 'The programme promotes transparency principles and strengthens participatory fisheries monitoring in Senegal. — content to be completed.',
            'is_published' => true,
        ]);
        Page::firstOrCreate(['slug' => 'repes'], [
            'title_fr' => 'Le réseau REPES', 'title_en' => 'The REPES network',
            'body_fr' => 'Présentation du réseau — contenu à compléter par le responsable communication.',
            'body_en' => 'Presentation of the network — content to be completed by the communication officer.',
            'is_published' => true,
        ]);
        Page::firstOrCreate(['slug' => 'principes'], [
            'title_fr' => 'Les 10 principes', 'title_en' => 'The 10 principles',
            'body_fr' => 'Les 10 principes — contenu à compléter par le responsable communication.',
            'body_en' => 'The 10 principles — content to be completed by the communication officer.',
            'is_published' => true,
        ]);

        // Charte : 10 principes provisoires, editables dans le back-office contenus (EF-16)
        foreach (range(1, 10) as $pos) {
            \App\Models\Principle::firstOrCreate(['position' => $pos], [
                'title_fr' => 'Principe ' . $pos . ' — intitulé provisoire à éditer',
                'title_en' => 'Principle ' . $pos . ' — provisional title to edit',
                'is_provisional' => true,
            ]);
        }
    }
}
