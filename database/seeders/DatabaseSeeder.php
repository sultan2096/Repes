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

        User::firstOrCreate(['email' => 'admin.repes.demo@repes.local'], [
            'name' => 'Admin REPES Démo', 'password' => Hash::make('Demo-Repes-123!'),
            'role_id' => Role::where('code', 'admin_repes')->value('id'),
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

        // Comptes de démonstration à 2FA obligatoire : secret de démonstration fixe et documenté
        // (base32 « JBSWY3DPEHPK3PXP ») afin qu'une installation neuve reproduise les tests de recette.
        // Réservé aux comptes démo — jamais utilisé pour de vrais comptes.
        $demoTotp = 'JBSWY3DPEHPK3PXP';
        User::whereIn('email', [
            'admin.demo@repes.local', 'admin.repes.demo@repes.local',
            'coordinateur.demo@repes.local', 'parlementaire.demo@repes.local',
        ])->whereNull('two_factor_confirmed_at')->get()->each(function (User $u) use ($demoTotp) {
            $u->forceFill([
                'two_factor_secret' => encrypt($demoTotp),
                'two_factor_confirmed_at' => now(),
                'two_factor_recovery_codes' => encrypt(json_encode(['demo-recovery-1', 'demo-recovery-2'])),
            ])->save();
        });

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

        // Diapositive du bandeau d'accueil : photo des pecheurs fournie par le client
        \App\Models\HeroSlide::firstOrCreate(['image_path' => 'assets/repes/hero/pecheurs.webp'], [
            'alt_fr' => 'Pêcheurs sénégalais tirant un filet sur la plage, pirogues en arrière-plan',
            'alt_en' => 'Senegalese fishers pulling a net on the beach, pirogues in the background',
            'caption_fr' => 'Communautés de pêche artisanale — Sénégal',
            'caption_en' => 'Small-scale fishing communities — Senegal',
            'position' => 1,
            'duration' => 6000,
            'active' => true,
        ]);

        foreach ([
            ['assets/repes/hero/saint-louis-flotte.jpg', 'La flotte de pêche de Saint-Louis du Sénégal', 'The fishing fleet of Saint-Louis, Senegal', 'Flotte de pêche artisanale — Saint-Louis', 'Small-scale fishing fleet — Saint-Louis', 2],
            ['assets/repes/hero/dakar-pirogues.jpg', 'Pirogues de pêche colorées à Dakar', 'Colourful fishing boats in Dakar', 'Pirogues traditionnelles — Dakar', 'Traditional pirogues — Dakar', 3],
            ['assets/repes/hero/pirogues-africaines.jpg', 'Pirogues de pêche artisanale en mer', 'Small-scale fishing boats at sea', 'Pêche artisanale — Atlantique ouest-africain', 'Small-scale fisheries — West African Atlantic', 4],
        ] as $slide) {
            \App\Models\HeroSlide::firstOrCreate(['image_path' => $slide[0]], [
                'alt_fr' => $slide[1], 'alt_en' => $slide[2],
                'caption_fr' => $slide[3], 'caption_en' => $slide[4],
                'position' => $slide[5], 'duration' => 6000, 'active' => true,
            ]);
        }

        // Réseaux sociaux officiels du REPES — modifiables depuis le back-office
        $socialLinks = [
            ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/in/repes-sn-659908452', 'position' => 1],
            ['network' => 'facebook', 'url' => 'https://www.facebook.com/share/1ABZPn344g/?mibextid=wwXIfr', 'position' => 2],
            ['network' => 'instagram', 'url' => 'https://www.instagram.com/repes_sn', 'position' => 3],
            ['network' => 'tiktok', 'url' => 'https://www.tiktok.com/@repes78', 'position' => 4],
            ['network' => 'x', 'url' => 'https://x.com/repes', 'position' => 5],
        ];
        foreach ($socialLinks as $link) {
            \App\Models\SocialLink::updateOrCreate(['network' => $link['network']], $link + ['active' => true]);
        }
    }
}
