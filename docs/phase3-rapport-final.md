# Phase 3 — Rapport final : spécialisation des 9 espaces métier

Branche : `feat/audit-fonctionnel-espaces-metiers` (non fusionnée, non déployée)
Tests : **185 tests Laravel / 821 assertions — zéro échec** + **16/16 vérifications navigateur réelles**

## 1. Corrections de sécurité (commit c9e8118)

| # | Faille | Correction | Test |
|---|---|---|---|
| A1 | Création PTBA sans `ptba.manage` | Contrôle serveur ajouté au contrôleur web | `agent ne peut pas creer de ptba` |
| A2 | Création activités sans `activities.create` | Idem + affectation encadrée | `agent ne peut pas creer d activite` |
| A3 | Avancement sans `advancements.create` | Permission exigée | `partenaire ne peut pas soumettre d avancement` |
| A4 | Partenaire voyait l'annuaire complet avec contacts personnels | `partners.read` retiré au rôle partenaire ; accès 403 vérifié en navigateur | `partenaire n a pas acces a l annuaire` |
| A5 | Parlementaire sans `meetings.read` | Permission ajoutée en consultation seule (aucune permission de gestion) | `parlementaire a meetings read en consultation seule` |

Bug latent éliminé : `DomainException` n'était gérée nulle part (500 au lieu de 422).

## 2. Séparation admin REPES / super admin (commit 9deb0ed)

Retirées à `admin_repes` (décision utilisateur) : `users.manage`, `roles.manage`, `audit.view`, `budget.manage`.
Conservé : `budget.read` pour les rapports de supervision + 34 permissions opérationnelles.
Matrice de cloisonnement alignée : `admin/users` désormais réservé au super administrateur.

## 3. Modules métier construits

### Indicateurs — suivi-évaluation (commit ecbe863)
CRUD web complet (jusque-là permission morte) : références, cibles, réalisations par période. Menu mobile complété ; confirmations de suppression compatibles CSP (`data-confirm`, zéro handler inline).

### RAF — workflow financier (commit 46fa2b7)
- Dépenses : statuts `recorded → validated / cancelled`, justificatif fichier, motif d'annulation obligatoire, validation tracée (`validated_by/at`).
- Consommation budgétaire calculée sur les dépenses **validées** uniquement ; alerte 90 % maintenue.
- Téléchargement de justificatif cloisonné. Tests 27 assertions.

### Agent — pièces jointes d'avancement (commit 46fa2b7)
Photos/justificatifs à la soumission, téléchargement cloisonné (auteur + validateurs).

### Contributions partenaires (commit 9c5fc0c)
- Module complet : soumission avec pièce jointe, statuts (transmise/en examen/intégrée/rejetée), examen tracé par la coordination, **rejet exigeant un motif**.
- Notifications : coordinateur à la soumission, partenaire à la décision.
- Cloisonnement : un partenaire ne voit que ses propres contributions (testé).
- Nouvelles permissions `contributions.submit` / `contributions.review`.

### Communication (commit 7df4f26)
- Événements : édition + suppression (avant : création seule).
- Galerie : édition titres/ordre/publication + suppression avec nettoyage du fichier.
- **Prévisualisation** des articles avec le gabarit public réel, y compris les brouillons.
- Bug latent corrigé : `AuditLogger` référencé dans le mauvais namespace (`App\Services` au lieu de `App\Support`).

### Workflow de notifications (commit c9e8118)
Agent notifié à l'affectation, coordinateur notifié à la soumission d'avancement — la chaîne communique dans les deux sens.

## 4. Recette navigateur — 16/16 (tests/browser/phase3_modules.py)

Parcours réels en navigateur Chrome : partenaire (connexion, soumission d'une contribution réelle persistée en base, annuaire refusé 403), RAF (budget), communication (création réelle d'un événement puis édition, galerie, prévisualisation), agent (champ fichier d'avancement). Captures dans `docs/captures/phase3-*.png`.

## 5. Anomalies restantes — en toute transparence

1. **Super admin** : `system.settings` et `backups.manage` restent des permissions sans interface — chantier distinct validé, non commencé.
2. **Module indicateurs** : le CRUD existe ; la consolidation automatique depuis les avancements validés et les exports spécifiques restent à approfondir (le module rapports existant couvre partiellement).
3. **RAF** : pas de pièce comptable multi-fichiers ni d'export comptable dédié au-delà des exports existants.
4. **Partenaire** : l'annuaire public institutionnel (infos officiellement publiques) n'a pas été créé — le cloisonnement strict a été préféré, conformément à votre décision.
5. **Tests navigateur 2FA** : les 4 profils à 2FA obligatoire (super admin, admin REPES, coordinateur, parlementaire) sont couverts par la suite automatisée (permissions + recette matrice), mais le parcours navigateur manuel nécessite le secret TOTP `JBSWY3DPEHPK3PXP`.
6. **Incident infra survenu pendant la phase** : Docker Desktop s'est arrêté ; un autre projet (`snges`) a pris le port 8080. REPES tourne désormais sur **http://localhost:8090** (`HTTP_PORT=8090`). Point d'attention : après `docker cp`, purger `storage/framework/views` et `bootstrap/cache` dans le conteneur (le cache local référence des paquets de dev absents du conteneur).

## 6. Commits de la branche

1. `bc94897` Audit fonctionnel initial (docs/audit-phase3.md)
2. `c9e8118` Sécurité : permissions web renforcées + notifications workflow
3. `ecbe863` Module indicateurs + menu mobile + confirmations CSP
4. `46fa2b7` Module RAF complet + pièces jointes avancements
5. `9deb0ed` Séparation stricte admin REPES / super admin
6. `9c5fc0c` Module contributions partenaires
7. `7df4f26` Module communication complet
8. `6083964` Recette navigateur (16/16)
