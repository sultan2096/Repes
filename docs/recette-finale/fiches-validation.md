# FICHES DE VALIDATION INSTITUTIONNELLE — REPES DIGITAL

**Recette finale — branche `preprod/repes-digital-candidat` — environnement http://localhost:8090**

Chaque fiche doit être signée par le responsable de l'espace concerné avant la mise en production.
Mot de passe commun des comptes de démonstration : `Demo-Repes-123!` — **à changer impérativement en production**.
Les 4 profils sensibles (super admin, admin REPES, coordinateur, parlementaire) exigent la 2FA — secret de démonstration `JBSWY3DPEHPK3PXP`.

---

## Fiche 1 — Super administrateur

**Compte : admin.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion 2FA | CONFORME | navigateur réel |
| Gestion des utilisateurs `/admin/users` | CONFORME | HTTP 200 |
| Journal d'audit `/admin/audit-logs` | CONFORME | HTTP 200 |
| Gestion des contenus | CONFORME | HTTP 200 |

À valider par l'institution : les interfaces paramètres système et sauvegardes relèvent d'un chantier distinct validé — le super administrateur ne dispose pas encore de ces écrans.

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 2 — Administrateur REPES

**Compte : admin.repes.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion 2FA | CONFORME | navigateur réel |
| Consultation PTBA, partenaires, réunions | CONFORME | HTTP 200 ×3 |
| Refus `/admin/users` (pouvoir retiré) | CONFORME | HTTP 403 |
| Refus `/admin/audit-logs` (pouvoir retiré) | CONFORME | HTTP 403 |

Séparation stricte super admin / admin REPES vérifiée : `users.manage`, `roles.manage`, `audit.view`, `budget.manage` retirés ; `budget.read` conservé.

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 3 — Coordonnateur du projet

**Compte : coordinateur.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion 2FA | CONFORME | navigateur réel |
| PTBA, activités, réunions | CONFORME | HTTP 200 ×3 |
| Refus `/admin/users` | CONFORME | HTTP 403 |
| Notification à la soumission d'un avancement | CONFORME | capture `t1-coordinateur-notifications.png` |
| Validation d'un avancement soumis par l'agent | CONFORME | statut `validated` en base |
| Examen des contributions partenaires | CONFORME | recette phase 3 (16/16) |

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 4 — Responsable suivi-évaluation

**Compte : suivi.evaluation.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion | CONFORME | navigateur réel |
| Gestion des indicateurs `/indicateurs` + création | CONFORME | HTTP 200 ×2 |
| Rapports `/reports` | CONFORME | HTTP 200 |
| Refus `/admin/users` | CONFORME | HTTP 403 |
| Visibilité des avancements validés | CONFORME | scénario T1 |

Point à valider : la consolidation automatique des indicateurs depuis les avancements validés reste à approfondir (anomalie restante documentée en phase 3).

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 5 — Responsable administratif et financier (RAF)

**Compte : resp.admin.financier.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion | CONFORME | navigateur réel |
| Budget `/budget` | CONFORME | HTTP 200 |
| Consultation PTBA | CONFORME | HTTP 200 |
| Refus `/admin/users` | CONFORME | HTTP 403 |
| Enregistrement d'une dépense réelle | CONFORME | persistée en base (scénario T2) |
| Validation tracée d'une dépense | CONFORME | statut `validated` en base |

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 6 — Responsable communication

**Compte : resp.communication.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion | CONFORME | navigateur réel |
| Gestion des contenus `/admin/contenus` | CONFORME | HTTP 200 |
| Refus `/admin/users` et `/admin/audit-logs` | CONFORME | HTTP 403 ×2 |
| Rédaction d'un brouillon | CONFORME | scénario T3 |
| Brouillon invisible du public | CONFORME | filtre `status='published'` vérifié |
| Publication visible immédiatement sur le portail | CONFORME | scénario T3 + capture |

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 7 — Agent de projet

**Compte : agent.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion | CONFORME | navigateur réel |
| Mes activités, documents, consultation PTBA | CONFORME | HTTP 200 ×3 |
| Refus `/budget` et `/admin/users` | CONFORME | HTTP 403 ×2 |
| Soumission d'un avancement avec taux et commentaire | CONFORME | persisté en base (scénario T1) |
| Pièces jointes aux avancements | CONFORME | recette phase 3 |
| Dashboard sans débordement mobile 390px | CONFORME (après correction) | mesure scrollWidth = 390 |

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 8 — Parlementaire

**Compte : parlementaire.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion 2FA | CONFORME | navigateur réel |
| Consultation des réunions `/meetings` | CONFORME | HTTP 200 |
| Espace parlementaire `/parlement` | CONFORME | HTTP 200 |
| Refus de création de réunion | CONFORME | HTTP 403 |
| Refus `/admin/users` et `/budget` | CONFORME | HTTP 403 ×2 |

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________

---

## Fiche 9 — Partenaire technique

**Compte : partenaire.demo@repes.local**

| Contrôle | Résultat | Preuve |
| --- | --- | --- |
| Connexion | CONFORME | navigateur réel |
| Module contributions `/contributions` | CONFORME | HTTP 200 |
| Refus de l'annuaire interne des partenaires | CONFORME | HTTP 403 — cloisonnement des coordonnées personnelles |
| Refus `/admin/users` et `/budget` | CONFORME | HTTP 403 ×2 |
| Refus de téléchargement d'un document interne | CONFORME | HTTP 403 |

Validation institutionnelle : ☐ conforme ☐ réserves — Nom / date / signature : ______________
