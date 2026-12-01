-- jttends — données de test (développement uniquement)
-- Comptes :
--   admin@jttends.local   / Admin-jttends-2026   (admin)
--   samira@jttends.local  / Membre-jttends-2026  (membre vérifiée, hôte)
--   leo@jttends.local     / Membre-jttends-2026  (membre vérifié, hôte)
--   karim@jttends.local   / Membre-jttends-2026  (membre vérifié, candidat)
--   ines@jttends.local    / Membre-jttends-2026  (membre, e-mail confirmé, identité non vérifiée)
-- Les prénoms et les restaurants sont des exemples inventés : à remplacer par les vrais partenaires.
-- En production, changer immédiatement le mot de passe admin (ou utiliser php bin/create_admin.php).

SET NAMES utf8mb4;

INSERT INTO languages (code, label) VALUES
('fr','Français'), ('de','Allemand'), ('en','Anglais'), ('ar','Arabe'), ('es','Espagnol'),
('it','Italien'), ('tr','Turc'), ('pt','Portugais'), ('ru','Russe'), ('zh','Chinois'),
('als','Alsacien'), ('uk','Ukrainien');

INSERT INTO users (id, email, password_hash, role, first_name, birth_date, city, bio,
    identity_status, identity_verified_at, email_verified_at, host_points, hosted_count, attended_count) VALUES
(1, 'admin@jttends.local', '$2y$12$qnh3crUcuT/sZc7La.5.bO3agSDJgK7QIlgf/RUYfW7L1SuG0ODG2', 'admin', 'Alaa',
    '1995-03-12', 'Mulhouse', 'Administrateur de jttends.', 'verified', NOW(), NOW(), 0, 0, 0),
(2, 'samira@jttends.local', '$2y$12$vd5cdxeCAtOJ3zeKWJNbI.frON1HcSUmtyzn6w4dPkkSax6.RDbZG', 'member', 'Samira',
    '1993-06-02', 'Mulhouse', 'Je travaille à Mulhouse depuis un an et j''aime découvrir de nouvelles tables.', 'verified', NOW(), NOW(), 10, 1, 2),
(3, 'leo@jttends.local', '$2y$12$vd5cdxeCAtOJ3zeKWJNbI.frON1HcSUmtyzn6w4dPkkSax6.RDbZG', 'member', 'Léo',
    '1990-11-20', 'Mulhouse', 'Amateur de brasseries et de longues discussions.', 'verified', NOW(), NOW(), 50, 5, 3),
(4, 'karim@jttends.local', '$2y$12$vd5cdxeCAtOJ3zeKWJNbI.frON1HcSUmtyzn6w4dPkkSax6.RDbZG', 'member', 'Karim',
    '1997-01-15', 'Mulhouse', 'Je commence l''allemand et je cherche des occasions de le parler.', 'verified', NOW(), NOW(), 0, 0, 1),
(5, 'ines@jttends.local', '$2y$12$vd5cdxeCAtOJ3zeKWJNbI.frON1HcSUmtyzn6w4dPkkSax6.RDbZG', 'member', 'Inès',
    '1991-09-08', 'Mulhouse', NULL, 'unverified', NULL, NOW(), 0, 0, 0);

INSERT INTO user_languages (user_id, language_code, kind, level) VALUES
(2,'fr','spoken','native'), (2,'en','spoken','fluent'), (2,'de','learning','beginner'),
(3,'fr','spoken','native'), (3,'de','spoken','fluent'), (3,'als','spoken','intermediate'),
(4,'fr','spoken','fluent'), (4,'ar','spoken','native'), (4,'de','learning','beginner'),
(5,'fr','spoken','native'), (5,'en','spoken','fluent');

INSERT INTO restaurants (id, name, address, postal_code, city, is_partner, partner_offer, status, created_by) VALUES
(1, 'Le Petit Comptoir', '12 rue du Sauvage', '68100', 'Mulhouse', 1, 'Un café offert à l''hôte', 'approved', 1),
(2, 'La Brasserie du Coin', '3 place de la Réunion', '68100', 'Mulhouse', 0, NULL, 'approved', 1),
(3, 'Chez Anouk', '28 rue de la Moselle', '68100', 'Mulhouse', 0, NULL, 'approved', 1),
(4, 'Winstub de la Cour', '7 rue des Franciscains', '68100', 'Mulhouse', 0, NULL, 'approved', 1),
(5, 'Le Jardin des Saveurs', '45 avenue de Colmar', '68200', 'Mulhouse', 0, NULL, 'pending', 3);

INSERT INTO shared_tables (id, host_id, restaurant_id, starts_at, total_seats, open_seats, intention,
    min_age, max_age, required_language, description, reservation_confirmed, status) VALUES
(1, 2, 1, TIMESTAMP(DATE(DATE_ADD(NOW(), INTERVAL 3 DAY)), '19:30:00'), 4, 3, 'language_exchange',
    NULL, NULL, NULL, 'J''aimerais pratiquer mon allemand autour d''une tarte flambée.', 1, 'open'),
(2, 3, 2, TIMESTAMP(DATE(DATE_ADD(NOW(), INTERVAL 4 DAY)), '12:15:00'), 3, 2, 'eat',
    NULL, NULL, NULL, 'Déjeuner tranquille, chacun commande ce qu''il veut.', 1, 'open'),
(3, 3, 4, TIMESTAMP(DATE(DATE_ADD(NOW(), INTERVAL 6 DAY)), '20:00:00'), 6, 5, 'eat',
    25, 45, 'fr', 'Une soirée winstub pour rencontrer du monde. On parle français.', 1, 'open');

INSERT INTO table_languages (table_id, language_code) VALUES (1,'de'), (1,'fr');

-- Karim est déjà accepté à la table de Samira
INSERT INTO applications (table_id, applicant_id, message, status, decided_at) VALUES
(1, 4, 'Bonjour Samira ! Je commence l''allemand et ta tarte flambée me tente beaucoup.', 'accepted', NOW());

INSERT INTO attendance (table_id, user_id) VALUES (1, 2), (1, 4), (2, 3), (3, 3);

INSERT INTO table_messages (table_id, sender_id, content) VALUES
(1, 2, 'Bienvenue à la table ! Je serai à l''angle près de la fenêtre.'),
(1, 4, 'Super, j''arrive un peu en avance pour pratiquer mon allemand.');
