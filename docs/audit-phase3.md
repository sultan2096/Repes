# PHASE 3 — RAPPORT D'AUDIT FONCTIONNEL DES 9 ESPACES MÉTIER

Branche : `feat/audit-fonctionnel-espaces-metiers` — audit réalisé avant toute modification structurelle.
Périmètre examiné : 121 routes hors vendor, 15 contrôleurs, matrice `config/access.php` (41 permissions / 9 rôles), navigation, services métier, API.

---

## 1. ANOMALIES CRITIQUES — AUTORISATIONS (sécurité serveur)

| # | Espace | Fonctionnalité | État | Problème | Correction prévue |
|---|---|---|---|---|---|
| A1 | Tous (web) | Création de PTBA | **Défaillant** | La route web `POST /ptba` est dans le groupe `permission:ptba.read` et le contrôleur ne vérifie pas `ptba.manage`. **Un agent, un profil suivi-évaluation ou un RAF peut créer un PTBA** — l'API, elle, est correctement protégée (`ptba.manage`) : protection asymétrique. | Ajouter middleware `ptba.manage` côté web |
| A2 | Tous (web) | Création d'activité | **Défaillant** | `POST /activites` n'exige que `activities.read` ; `ActiviteController@store` ne vérifie pas `activities.create`. **Un agent peut créer des activités et les affecter à n'importe qui**, sans validation du coordinateur. | Ajouter contrôle `activities.create` (route + contrôleur) |
| A3 | Tous (web) | Soumission d'avancement | **Fragile** | `POST /activites/{id}/avancements` n'a aucun middleware de permission ; seule l'appartenance (`owner_id`) est vérifiée. Un compte sans `advancements.create` mais propriétaire passerait. | Ajouter middleware `advancements.create` |
| A4 | Partenaire | Annuaire des partenaires | **Défaillant (cloisonnement)** | Le rôle partenaire possède `partners.read` et `PartnerController@index` ne filtre rien : **un partenaire voit la liste complète des autres partenaires avec leurs contacts (emails, fonctions)** — violation directe de la consigne « un partenaire ne doit pas accéder aux informations confidentielles des autres partenaires ». | Retirer `partners.read` du rôle partenaire **ou** restreindre la vue (décision institutionnelle requise) |
| A5 | Parlementaire | Réunions et comptes rendus | **Défaillant** | `ParliamentController` ne charge les réunions que si l'utilisateur a `meetings.read` — **le rôle parlementaire ne l'a pas**, donc la section est toujours vide alors que le cahier des charges l'exige (« consultation des réunions et comptes rendus accessibles »). | Ajouter `meetings.read` au rôle parlementaire (justification : consultation seule) ou adapter le contrôleur |

## 2. FONCTIONNALITÉS MANQUANTES OU INCOMPLÈTES PAR ESPACE

| # | Espace | Fonctionnalité attendue | État | Problème | Correction prévue |
|---|---|---|---|---|---|
| B1 | Suivi-évaluation | Gestion des indicateurs (référence, cibles, collecte) | **Manquant** | La permission `indicators.manage` existe mais **aucune interface web** : ni route, ni CRUD — seulement un endpoint API `PATCH`. Le cœur de métier du profil est inutilisable depuis l'interface. | Créer le module web indicateurs |
| B2 | RAF | Justificatifs de dépenses | **Manquant** | Le modèle `Expense` n'a ni pièce jointe ni statut de validation. Aucun workflow engagement/décaissement, aucune validation financière enregistrée, pas de modification/annulation tracée. | Étendre le modèle + workflow justificatifs |
| B3 | RAF | Alertes de dépassement | Partiel | Alertes visuelles au dashboard mais pas de notification enregistrée lors d'un dépassement de seuil. | Notification automatique |
| B4 | Coordinateur | Notification de réception d'avancement | **Manquant** | `ProgressionService::submit` ne notifie personne : le coordinateur doit consulter spontanément son tableau. La validation/rejet, elle, notifie bien l'agent. | Notification aux validateurs à la soumission |
| B5 | Partenaire | Transmission de contributions | **Manquant** | Aucun mécanisme de contribution dédié ; seul le dépôt de document générique existe. Pas de consultation « mes contributions », pas de lien aux activités. | Module contributions (dépôt lié + consultation) |
| B6 | Communication | Workflow éditorial avec validation | Partiel | Publication directe draft/publish, aucune étape de validation institutionnelle — acceptable si le REPES ne l'exige pas (le cahier dit « si nécessaire »). Prévisualisation avant publication absente. | Prévisualisation ; workflow si validé |
| B7 | Communication | Gestion de la galerie | Partiel | Dépôt possible via admin/contenus mais pas de modification/suppression d'items existants (contrairement au hero qui a update/destroy). | Compléter le CRUD galerie + événements |
| B8 | Tous | Modification d'événements publics | **Manquant** | `storeEvent` existe, aucune route update/destroy pour les événements — impossible de corriger une date. | Compléter le CRUD événements |
| B9 | Agent | Ajout de photographies/justificatifs à l'avancement | **Manquant** | Le formulaire d'avancement n'accepte que taux + commentaire, aucune pièce jointe malgré le cahier des charges. | Pièces jointes d'avancement |
| B10 | Super admin | Surveillance des connexions, paramétrage, sauvegardes | Partiel | `system.settings` et `backups.manage` existent dans la matrice mais **aucune interface ne les implémente** — permissions mortes. Journal d'audit et gestion utilisateurs fonctionnels. | Implémenter ou documenter comme hors périmètre |
| B11 | Suivi-évaluation | Export Excel/PDF | Partiel | `exports.manage` + rapports PDF/Excel existent (testés) ; mais pas d'export des indicateurs eux-mêmes. | Export indicateurs |
| B12 | Tous | Historique des évaluations | Partiel | Les avancements sont horodatés et l'audit existe ; pas de vue « historique » consolidée. | Vue historique |

## 3. POINTS CONFORMES (vérifiés dans le code)

- Validation/rejet d'avancement : permission `advancements.validate` vérifiée côté serveur, motif de rejet obligatoire (`min:3`), notification de l'agent dans les deux cas, traçabilité audit complète ✔
- Verrouillage du PTBA validé : `canBeModified()` bloque création/modification/suppression d'activités, workflow de demande de changement avec approbation ✔
- Documents : cloisonnement par visibilité appliqué dans `index` ET au téléchargement (`canBeReadBy`) ✔
- API : **toutes** les routes sensibles correctement protégées par permissions (contrairement au web) ✔
- Réunions : gestion réservée à `meetings.manage`, complétion d'action possible par le propriétaire ✔
- Notifications : déclenchées sur avancements, réunions, budget, échéances, invitations ✔
- Budget : enregistrement de dépense réservé à `budget.manage`, audité ✔
- Navigation : filtrée côté serveur par permission (pas de simple masquage JS) ✔
- 9 dashboards distincts avec requêtes spécialisées ✔

## 4. SPÉCIALISATION INSUFFISANTE CONSTATÉE (structurel)

| # | Constat |
|---|---|
| C1 | **admin_repes possède 38 des 41 permissions** (tout sauf `system.settings`, `backups.manage`, `surveillance.submit`) — dont `users.manage`, `audit.view`, `roles.manage`, `budget.manage`, `advancements.validate`. Le cahier demande explicitement de ne pas lui attribuer automatiquement toutes les permissions du super administrateur. **Décision institutionnelle requise** avant tout retrait. |
| C2 | **suivi_evaluation a `ai.validate` et des permissions documentaires larges** mais rien pour son cœur de métier (B1) — profil déséquilibré. |
| C3 | Les **pages métier (PTBA, activités, documents, réunions) sont identiques pour tous les rôles** qui y ont accès : même liste complète, mêmes filtres. Seuls les dashboards sont spécialisés. Le cahier demande des outils propres par profil (ex. l'agent ne devrait voir en priorité que ses activités). |
| C4 | **partenaire et parlementaire n'ont pas de véritable espace dédié** au-delà de leur dashboard : ils utilisent les mêmes pages génériques (documents, rapports) filtrées, sans outils propres (contributions, profil institutionnel, recherche documentaire). |
| C5 | Le coordinateur n'a pas d'**affectation dédiée** : l'assignation d'une activité à un agent se fait par un simple champ `owner_id` dans le formulaire, sans notification à l'agent concerné (vérifié : aucune notification à l'assignation). |

## 5. SYNTHÈSE CHIFFRÉE

- **5 anomalies d'autorisation/cloisonnement** (A1-A5), dont 2 critiques confirmées par lecture directe du code (A1, A2)
- **12 fonctionnalités manquantes ou incomplètes** (B1-B12)
- **5 écarts structurels de spécialisation** (C1-C5)
- 10 domaines conformes vérifiés

## 6. DÉCISIONS INSTITUTIONNELLES REQUISES AVANT CORRECTION

1. **A4** — retirer `partners.read` au rôle partenaire (recommandé) ou créer une vue annuaire public ?
2. **A5** — accorder `meetings.read` au parlementaire en lecture seule (recommandé, conforme au cahier) ?
3. **C1** — restreindre les permissions d'admin_repes ? Proposition : retirer `users.manage`, `roles.manage`, `audit.view`, `budget.manage` — ou les conserver si l'institution le justifie.
4. **B6** — le workflow éditorial exige-t-il une validation avant publication, ou la publication directe par le responsable communication est-elle le processus officiel ?
5. **B10** — les interfaces `system.settings` et `backups.manage` sont-elles souhaitées dans cette phase ou hors périmètre ?
