<?php

$all = [
    ['users.manage', 'Gérer les utilisateurs', 'M2'],
    ['roles.manage', 'Gérer les rôles', 'M2'],
    ['audit.view', 'Consulter le journal d’audit', 'M11'],
    ['system.settings', 'Administrer les paramètres techniques', 'M11'],
    ['backups.manage', 'Gérer les sauvegardes', 'M11'],
    ['programme.read', 'Consulter le programme', 'M3'],
    ['programme.manage', 'Gérer le programme', 'M3'],
    ['ptba.read', 'Consulter le PTBA', 'M3'],
    ['ptba.manage', 'Gérer le PTBA', 'M3'],
    ['ptba.validate', 'Valider le PTBA', 'M3'],
    ['activities.read', 'Consulter les activités', 'M3'],
    ['activities.create', 'Créer une activité', 'M3'],
    ['activities.update_own', 'Modifier ses activités', 'M3'],
    ['activities.update_all', 'Modifier toutes les activités', 'M3'],
    ['advancements.create', 'Saisir un avancement', 'M4'],
    ['advancements.validate', 'Valider un avancement', 'M4'],
    ['indicators.read', 'Consulter les indicateurs', 'M4'],
    ['indicators.manage', 'Gérer les indicateurs', 'M4'],
    ['dashboards.view', 'Consulter les tableaux de bord', 'M4'],
    ['reports.read', 'Consulter les rapports', 'M5'],
    ['reports.generate', 'Générer les rapports', 'M5'],
    ['documents.read', 'Consulter les documents autorisés', 'M6'],
    ['documents.deposit', 'Déposer un document', 'M6'],
    ['documents.manage', 'Gérer les documents', 'M6'],
    ['documents.internal', 'Consulter les documents internes', 'M6'],
    ['documents.parliamentary', 'Consulter les documents parlementaires', 'M6'],
    ['meetings.read', 'Consulter les réunions', 'M7'],
    ['meetings.manage', 'Gérer les réunions', 'M7'],
    ['partners.read', 'Consulter les partenaires', 'M7'],
    ['partners.manage', 'Gérer les partenaires', 'M7'],
    ['content.manage', 'Gérer les contenus publics', 'M8'],
    ['content.publish', 'Publier les contenus publics', 'M8'],
    ['parliamentary.access', 'Accéder à l’espace parlementaire', 'M9'],
    ['budget.read', 'Consulter le budget', 'M3'],
    ['budget.manage', 'Gérer le budget', 'M3'],
    ['imports.manage', 'Importer des données', 'M3'],
    ['exports.manage', 'Exporter des données', 'M3'],
    ['ai.use', 'Utiliser les fonctions IA', 'M13'],
    ['ai.validate', 'Valider les sorties IA', 'M13'],
    ['contributions.submit', 'Transmettre une contribution', 'M7'],
    ['contributions.review', 'Examiner les contributions', 'M7'],
    ['surveillance.submit', 'Soumettre un signalement', 'M12'],
    ['surveillance.validate', 'Valider un signalement', 'M12'],
];

$coordination = [
    'programme.read', 'programme.manage', 'ptba.read', 'ptba.manage', 'ptba.validate',
    'activities.read', 'activities.create', 'activities.update_all',
    'advancements.create', 'advancements.validate', 'indicators.read', 'dashboards.view',
    'reports.read', 'reports.generate',
    'documents.read', 'documents.deposit', 'documents.manage', 'documents.internal', 'documents.parliamentary',
    'meetings.read', 'meetings.manage', 'partners.read', 'partners.manage',
    'parliamentary.access', 'budget.read', 'exports.manage', 'ai.use', 'ai.validate',
    'contributions.review',
];

return [
    'permissions' => array_map(fn ($p) => ['code' => $p[0], 'label' => $p[1], 'module' => $p[2]], $all),

    'roles' => [
        'super_admin' => ['label' => 'Super administrateur', 'permissions' => '*'],
        'admin_repes' => ['label' => 'Administrateur REPES', 'permissions' => array_values(array_diff(
            array_column($all, 0),
            ['system.settings', 'backups.manage', 'surveillance.submit',
             'users.manage', 'roles.manage', 'audit.view', 'budget.manage']
        ))],
        'coordinateur' => ['label' => 'Coordonnateur du projet', 'permissions' => $coordination],
        'suivi_evaluation' => ['label' => 'Responsable suivi-évaluation', 'permissions' => [
            'programme.read', 'ptba.read', 'activities.read', 'indicators.read', 'indicators.manage', 'dashboards.view',
            'reports.read', 'reports.generate', 'documents.read', 'documents.deposit', 'documents.manage', 'documents.internal',
            'meetings.read', 'partners.read', 'parliamentary.access', 'exports.manage', 'imports.manage', 'ai.use', 'ai.validate',
        ]],
        'resp_admin_financier' => ['label' => 'Responsable administratif et financier', 'permissions' => [
            'programme.read', 'ptba.read', 'activities.read', 'budget.read', 'budget.manage',
            'documents.read', 'documents.deposit', 'documents.internal', 'exports.manage',
        ]],
        'resp_communication' => ['label' => 'Responsable communication', 'permissions' => [
            'content.manage', 'content.publish', 'documents.read', 'documents.deposit', 'documents.manage',
            'partners.read', 'exports.manage',
        ]],
        'agent' => ['label' => 'Agent de projet', 'permissions' => [
            'programme.read', 'ptba.read', 'activities.read', 'activities.update_own', 'advancements.create',
            'documents.read', 'documents.deposit', 'documents.internal', 'meetings.read',
        ]],
        'parlementaire' => ['label' => 'Parlementaire', 'permissions' => [
            'parliamentary.access', 'documents.read', 'documents.parliamentary', 'reports.read', 'meetings.read',
        ]],
        'partenaire' => ['label' => 'Partenaire technique', 'permissions' => [
            'documents.read', 'documents.deposit', 'reports.read', 'meetings.read', 'contributions.submit',
        ]],
    ],

    'two_factor_required_roles' => ['super_admin', 'admin_repes', 'coordinateur', 'parlementaire'],
];
