-- jttends — données initiales de PRODUCTION
-- À importer dans phpMyAdmin APRÈS schema_hostinger.sql.
-- Aucun compte, aucune table d'exemple : les restaurants s'ajoutent depuis /admin/restaurants.
-- Ne jamais importer seed.sql en production (comptes de test aux mots de passe connus).

SET NAMES utf8mb4;

INSERT INTO languages (code, label) VALUES
('fr','Français'), ('de','Allemand'), ('en','Anglais'), ('ar','Arabe'), ('es','Espagnol'),
('it','Italien'), ('tr','Turc'), ('pt','Portugais'), ('ru','Russe'), ('zh','Chinois'),
('als','Alsacien'), ('uk','Ukrainien');

-- Premier administrateur (sans accès SSH) :
-- 1. S'inscrire normalement sur le site avec son adresse.
-- 2. Exécuter dans phpMyAdmin (onglet SQL), en remplaçant l'adresse :
--
-- UPDATE users
--    SET role = 'admin', identity_status = 'verified', identity_verified_at = NOW(),
--        email_verified_at = COALESCE(email_verified_at, NOW())
--  WHERE email = 'ton-adresse@exemple.fr';
