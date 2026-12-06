<?php

namespace Database\Seeders;

use App\Models\Activite;
use App\Models\Partner;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Structure réelle du programme O5 Sénégal EJF 2026 / GPS 2 et activités
 * réellement menées par le réseau (documentées par les actualités publiées).
 * Ce ne sont PAS des données de démonstration : ce seeding est requis en production.
 */
class ProductionProgrammeSeeder extends Seeder
{
    public function run(): void
    {
        $ownerId = User::orderBy('id')->value('id');

        $programme = Programme::firstOrCreate(['title' => 'O5 Sénégal EJF 2026 / GPS 2'], [
            'description' => 'Faire de la transparence un levier concret de bonne gouvernance des pêches au Sénégal.',
            'start_date' => '2026-01-01',
            'end_date' => '2030-12-31',
            'status' => 'active',
        ]);

        // Les trois axes d'intervention officiels du programme
        $axes = [
            ['R1', 'Gouvernance et transparence des pêches'],
            ['R2', 'Surveillance participative des pêches'],
            ['R3', 'Renforcement des capacités des acteurs'],
        ];
        $resultats = [];
        foreach ($axes as [$code, $label]) {
            $resultats[$code] = Resultat::firstOrCreate(
                ['programme_id' => $programme->id, 'code' => $code],
                ['label' => $label]
            );
        }

        // Partenaires réels du réseau, documentés par les activités 2025-2026
        $partenairesLogos = [
            'PNUD' => 'pnud.png',
            'ONUDI' => 'onudi.png',
            'IPAR' => 'ipar.png',
            'CRADESC' => 'cradesc.png',
            'UNICEF' => 'unicef.png',
            'CONAFE' => 'conafe.png',
            'ASI — Action Solidaire Internationale' => 'asi.png',
            'Natural Justice' => 'natural-justice.png',
            'PRCM' => 'prcm.png',
            'Enda Énergie' => 'enda-energie.png',
            'IIED' => 'iied.png',
            'Comic Relief' => 'comic-relief.png',
            'Terranga Lab' => 'terranga-lab.png',
            'Fondation Heinrich Böll' => 'heinrich-boll.svg',
            'Afrobarometer' => 'afrobarometer.svg',
            'Université Côte d’Azur' => 'univ-cotedazur.png',
        ];
        foreach ($partenairesLogos as $name => $logo) {
            Partner::updateOrCreate(['name' => $name], [
                'active' => true,
                'logo' => 'assets/repes/partenaires/' . $logo,
            ]);
        }

        if (! $ownerId) {
            return;
        }

        $ptba = Ptba::firstOrCreate(['programme_id' => $programme->id, 'year' => 2026], ['status' => 'draft']);

        // Activités réellement menées par le réseau — événements documentés dans les actualités.
        // [titre, date, code résultat]
        $activites = [
            ['Participation à la 3e Conférence des Nations unies sur l’Océan (UNOC 3), Nice', '2025-06-09', '2025-06-13', 'R1'],
            ['Journées de réflexion sur la loi relative au plastique (avec le PNUD)', '2025-06-17', '2025-06-17', 'R1'],
            ['Atelier sur les données probantes au service de l’action parlementaire (avec l’IPAR)', '2025-09-25', '2025-09-25', 'R3'],
            ['Atelier d’évaluation des politiques environnementales (Université Côte d’Azur)', '2025-12-17', '2025-12-17', 'R3'],
            ['Réception de la délégation de l’ONUDI — finance climat et zones d’énergie verte', '2026-01-26', '2026-01-26', 'R1'],
            ['Atelier d’appropriation du JETP (avec le CRADESC)', '2026-03-05', '2026-03-05', 'R3'],
            ['Réception des 77 enfants maires à l’Assemblée nationale (CONAFE/UNICEF)', '2026-03-25', '2026-03-25', 'R3'],
            ['Validation de l’étude sur les zones d’énergie verte (avec l’ONUDI)', '2026-04-15', '2026-04-15', 'R1'],
            ['Atelier sur le processus d’élaboration de la loi sur le climat', '2026-04-17', '2026-04-17', 'R1'],
            ['Lancement de la feuille de route nationale sur la protection sociale anticipative', '2026-05-30', '2026-05-30', 'R2'],
            ['Atelier de lecture du Code de l’environnement (avec Natural Justice)', '2026-07-08', '2026-07-08', 'R1'],
            ['Atelier régional sur le réseau de champions parlementaires des zones humides (PRCM)', '2026-08-05', '2026-08-07', 'R2'],
            ['Campagne de plaidoyer pour le financement des pratiques d’adaptation endogènes (avec ASI)', '2026-08-10', '2026-08-10', 'R2'],
            ['Atelier national de sensibilisation sur l’Accord BBNJ (haute mer)', '2026-09-16', '2026-09-16', 'R1'],
            ['Rencontre parlementaire « Nourrir les villes » et clôture de la Green Academy 2026', '2026-10-27', '2026-10-28', 'R2'],
            ['Dialogue de haut niveau DEFOCLIM sur l’adaptation menée localement', '2026-11-10', '2026-11-10', 'R2'],
        ];

        foreach ($activites as [$title, $start, $end, $code]) {
            Activite::firstOrCreate(['ptba_id' => $ptba->id, 'title' => $title], [
                'resultat_id' => $resultats[$code]->id,
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'completed',
                'budget' => 0,
                'owner_id' => $ownerId,
            ]);
        }
    }
}
