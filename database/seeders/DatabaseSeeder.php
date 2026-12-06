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
            // firstOrCreate : le mot de passe initial n'est jamais reecrit au redemarrage —
            // en production, il se gere ensuite exclusivement depuis l'application.
            User::firstOrCreate(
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

        // Contenu editorial reel (pages, hero, galerie, reseaux sociaux) :
        // requis en production, ce ne sont PAS des donnees de demonstration.
        $this->productionContent();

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

        $programme = Programme::firstOrCreate(['title' => 'REPES 2026-2030'], ['description' => 'Programme de gouvernance transparente des pêches', 'start_date' => '2026-01-01', 'end_date' => '2030-12-31']);
        $resultat = Resultat::firstOrCreate(['programme_id' => $programme->id, 'code' => 'R1'], ['label' => 'Transparence de la gouvernance des pêches renforcée']);
        Indicateur::firstOrCreate(['resultat_id' => $resultat->id, 'label' => 'Mareyeurs et mareyeuses formés à la traçabilité'], ['unit' => 'personnes', 'target' => 120, 'actual' => 12]);
        $ptba = Ptba::firstOrCreate(['programme_id' => $programme->id, 'year' => 2026], ['status' => 'draft']);
        Activite::firstOrCreate(['ptba_id' => $ptba->id, 'title' => 'Cartographie des sites de débarquement artisanal'], [
            'resultat_id' => $resultat->id, 'description' => 'Identification et géolocalisation des principaux sites de débarquement de la pêche artisanale le long du littoral sénégalais.',
            'start_date' => '2026-01-15', 'end_date' => '2026-06-30', 'budget' => 1500000,
            'owner_id' => $agent->id, 'status' => 'in_progress',
        ]);
        Activite::firstOrCreate(['ptba_id' => $ptba->id, 'title' => 'Atelier de formation des comités de surveillance participative'], [
            'resultat_id' => $resultat->id, 'description' => 'Renforcement des capacités des comités locaux de surveillance des pêches dans les communautés côtières pilotes.',
            'start_date' => '2026-03-01', 'end_date' => '2026-09-30', 'budget' => 2200000,
            'owner_id' => $agent->id, 'status' => 'in_progress',
        ]);
        Activite::firstOrCreate(['ptba_id' => $ptba->id, 'title' => 'Étude sur la transparence des accords de pêche'], [
            'resultat_id' => $resultat->id, 'description' => 'Analyse de la publication des accords et licences de pêche et formulation de recommandations parlementaires.',
            'start_date' => '2026-04-01', 'end_date' => '2026-12-15', 'budget' => 1800000,
            'owner_id' => $agent->id, 'status' => 'planned',
        ]);

    }

    private function productionContent(): void
    {
        Page::firstOrCreate(['slug' => 'programme'], [
            'title_fr' => 'Le programme O5 Sénégal EJF 2026',
            'title_en' => 'The O5 Senegal EJF 2026 programme',
            'body_fr' => 'Le programme « O5 Sénégal EJF 2026 / GPS 2 » porte l\'ambition du REPES : faire de la transparence un levier concret de bonne gouvernance des pêches au Sénégal.

Leur mission est de réunir les parlementaires sénégalais autour de la protection de l\'environnement marin et de la pêche artisanale, première source de protéines et de revenus pour des centaines de milliers de Sénégalais. Avec comme vision, un secteur de la pêche gouverné en toute transparence, où les communautés côtières participent à la surveillance des ressources et où les décisions publiques sont éclairées, partagées et redevables.

Les objectifs du REPES sont de renforcer la surveillance participative des pêches, promouvoir l\'application effective des instruments de transparence, consolider la collaboration entre parlementaires, institutions, partenaires techniques et communautés de pêcheurs.

Le programme se déploie sur la période 2026-2030 selon trois axes d\'intervention : la gouvernance et la transparence, la surveillance participative, et le renforcement des capacités des acteurs.',
            'body_en' => 'The programme promotes transparency principles and strengthens participatory fisheries monitoring in Senegal. — content to be completed.',
            'is_published' => true,
        ]);
        Page::firstOrCreate(['slug' => 'repes'], [
            'title_fr' => 'Le réseau REPES', 'title_en' => 'The REPES network',
            'body_fr' => 'Le REPES réunit les parlementaires sénégalais engagés pour la protection de l\'environnement marin et la gouvernance transparente des pêches. Le réseau œuvre au sein de l\'Assemblée nationale et en lien direct avec les communautés côtières, les institutions et les partenaires techniques et financiers.',
            'body_en' => 'Presentation of the network — content to be completed by the communication officer.',
            'is_published' => true,
        ]);
        Page::firstOrCreate(['slug' => 'principes'], [
            'title_fr' => 'Les 10 principes', 'title_en' => 'The 10 principles',
            'body_fr' => 'Les 10 principes de transparence des pêches constituent le cadre d\'engagement du réseau. Leurs intitulés sont en cours de validation institutionnelle par les membres du REPES et seront publiés dès leur adoption officielle.',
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
            'duration' => 4500,
            'active' => true,
        ]);

        foreach ([
            ['assets/repes/hero/saint-louis-flotte.webp', 'La flotte de pêche de Saint-Louis du Sénégal', 'The fishing fleet of Saint-Louis, Senegal', 'Flotte de pêche artisanale — Saint-Louis', 'Small-scale fishing fleet — Saint-Louis', 2, 4500],
            ['assets/repes/hero/dakar-pirogues.webp', 'Pirogues de pêche colorées à Dakar', 'Colourful fishing boats in Dakar', 'Pirogues traditionnelles — Dakar', 'Traditional pirogues — Dakar', 3, 4500],
            ['assets/repes/hero/pirogues-africaines.webp', 'Pirogues de pêche artisanale en mer', 'Small-scale fishing boats at sea', 'Pêche artisanale — Atlantique ouest-africain', 'Small-scale fisheries — West African Atlantic', 4, 4500],
            ['assets/repes/ai-media/slide-1.webp', 'Vue aérienne d\'un village de pêcheurs et de ses centaines de pirogues colorées', 'Aerial view of a fishing village and its hundreds of colourful pirogues', 'Le littoral sénégalais et ses communautés de pêche artisanale', 'The Senegalese coast and its small-scale fishing communities', 5, 5000],
            ['assets/repes/ai-media/slide-2.webp', 'Pirogues de pêche artisanale dispersées sur l\'océan', 'Small-scale fishing pirogues scattered across the ocean', 'La pêche artisanale au large des côtes sénégalaises', 'Small-scale fisheries off the Senegalese coast', 6, 5000],
            ['assets/repes/ai-media/slide-3.webp', 'Pirogue tirant son filet au coucher du soleil', 'Pirogue hauling its net at sunset', 'Le travail des pêcheurs au coucher du soleil', 'Fishers at work at sunset', 7, 5000],
            ['assets/repes/ai-media/ambiance-large.mp4', 'Ambiance vidéo du littoral sénégalais', 'Senegalese coastal ambience video', 'Le Sénégal, terre de pêcheurs', 'Senegal, land of fishers', 0, 9000],
        ] as $slide) {
            \App\Models\HeroSlide::firstOrCreate(['image_path' => $slide[0]], [
                'alt_fr' => $slide[1], 'alt_en' => $slide[2],
                'caption_fr' => $slide[3], 'caption_en' => $slide[4],
                'position' => $slide[5], 'duration' => $slide[6], 'active' => true,
            ]);
        }

        // Galerie photographique publique — photographies authentiques du Sénégal (licences libres)
        foreach ([
            ['assets/repes/hero/pecheurs.webp', 'Pêcheurs sénégalais tirant un filet', 'Senegalese fishers pulling a net', 5],
            ['assets/repes/hero/saint-louis-flotte.webp', 'Flotte de pêche de Saint-Louis', 'Saint-Louis fishing fleet', 6],
            ['assets/repes/hero/dakar-pirogues.webp', 'Pirogues colorées de Dakar', 'Colourful pirogues of Dakar', 7],
            ['assets/repes/hero/pirogues-africaines.webp', 'Pêche artisanale en mer', 'Small-scale fisheries at sea', 8],
        ] as $g) {
            \App\Models\GalleryItem::firstOrCreate(['image_path' => $g[0]], [
                'title_fr' => $g[1], 'title_en' => $g[2], 'sort_order' => $g[3], 'is_published' => true,
            ]);
        }

        $this->call(ProductionProgrammeSeeder::class);
        $this->call(ActualitesSeeder::class);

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
