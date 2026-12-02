-- =====================================================================
-- REPES DIGITAL — Nettoyage des données de démonstration pour production
-- =====================================================================
-- IMPORTANT : exécuter impérativement APRES une sauvegarde complète.
--   php artisan repes:backup
--
-- Ce script supprime UNIQUEMENT les données de démonstration et de
-- recette identifiées lors de l'audit du 2026-12-02. Il préserve :
--   - les rôles et permissions (référentiels nécessaires)
--   - les comptes utilisateurs réels créés par les administrateurs
--   - les contenus institutionnels validés (pages, hero slides)
--   - les référentiels métiers (programme, activités structurantes)
--
-- Détail des suppressions justifiées ligne par ligne ci-dessous.
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- 1. Comptes de démonstration (9 profils *.demo@repes.local)
--    Justification : comptes fictifs créés pour la recette, mots de
--    passe connus publiquement — risque de sécurité en production.
--    L'administrateur réel devra créer les comptes des équipes.
-- ---------------------------------------------------------------------
DELETE FROM users WHERE email LIKE '%.demo@repes.local';

-- test2fa@repes.local : compte technique de recette 2FA.
DELETE FROM users WHERE email = 'test2fa@repes.local';

-- admin@example.org : compte initial générique du seeding, remplacé
-- par le compte administrateur institutionnel créé au déploiement.
-- DECOMMENTER UNIQUEMENT après création du vrai compte administrateur :
-- DELETE FROM users WHERE email = 'admin@example.org';

-- ---------------------------------------------------------------------
-- 2. Artefacts de recette métier
--    Justification : libellés horodatés « recette » créés par les tests
--    automatisés/navigateur — ne correspondent à aucune activité réelle.
-- ---------------------------------------------------------------------
DELETE FROM expenses WHERE label LIKE '%recette%' OR label LIKE '%verification label%';
DELETE FROM contributions WHERE title LIKE '%recette%';
DELETE FROM avancements WHERE COALESCE(comment, '') LIKE '%recette%';
DELETE FROM indicateurs WHERE COALESCE(label, '') LIKE '%TEST-CRUD%';

-- ---------------------------------------------------------------------
-- 3. Notifications de test générées pendant la recette
-- ---------------------------------------------------------------------
TRUNCATE notifications;

-- ---------------------------------------------------------------------
-- 4. Données techniques régénérables (ne font pas partie des sauvegardes
--    mais peuvent persister dans une base clonée)
-- ---------------------------------------------------------------------
TRUNCATE sessions;
TRUNCATE password_reset_tokens;
TRUNCATE personal_access_tokens;

-- ---------------------------------------------------------------------
-- CE QUI EST VOLONTAIREMENT CONSERVÉ
-- ---------------------------------------------------------------------
-- roles, permissions, permission_role : référentiels de sécurité
-- hero_slides : contenus institutionnels validés en recette
-- pages / posts publiés validés par la revue éditoriale
-- programs, activities structurantes du PTBA si validées par la coordination
-- audit_logs : traçabilité — conservation recommandée même en pré-production
-- contact_messages : messages réels éventuels reçus pendant la recette publique

COMMIT;

-- Vérification post-nettoyage attendue :
--   SELECT count(*) FROM users;  -- uniquement les comptes réels
--   SELECT count(*) FROM expenses WHERE label LIKE '%recette%';  -- 0
