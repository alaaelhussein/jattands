-- jttends — schéma de base (MySQL 8 / MariaDB 10.4+)
-- Sur Hostinger : la base existe déjà, supprimer les deux lignes CREATE DATABASE / USE avant l'import phpMyAdmin.

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS jttends CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jttends;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS rate_limits, reminders_sent, admin_logs, notifications, identity_verifications,
    reports, blocks, table_messages, attendance, applications, table_languages, shared_tables,
    restaurants, user_languages, languages, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member','admin') NOT NULL DEFAULT 'member',
    status ENUM('active','suspended','banned') NOT NULL DEFAULT 'active',
    first_name VARCHAR(50) NOT NULL,
    birth_date DATE NOT NULL,                       -- l'âge se calcule, on ne le stocke pas
    city VARCHAR(80) NOT NULL DEFAULT 'Mulhouse',
    bio VARCHAR(500) NULL,
    photo_path VARCHAR(255) NULL,
    origin_label VARCHAR(80) NULL,                  -- facultatif, saisi librement, jamais filtré
    origin_consent_at DATETIME NULL,                -- consentement explicite à l'affichage de l'origine
    identity_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
    identity_verified_at DATETIME NULL,
    email_verified_at DATETIME NULL,
    email_token_hash CHAR(64) NULL,
    email_token_expires_at DATETIME NULL,
    host_points INT NOT NULL DEFAULT 0,
    hosted_count INT NOT NULL DEFAULT 0,
    attended_count INT NOT NULL DEFAULT 0,
    late_cancel_count INT NOT NULL DEFAULT 0,
    no_show_count INT NOT NULL DEFAULT 0,
    warned_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_identity (identity_status),
    KEY idx_users_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE languages (
    code VARCHAR(5) PRIMARY KEY,
    label VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_languages (
    user_id INT UNSIGNED NOT NULL,
    language_code VARCHAR(5) NOT NULL,
    kind ENUM('spoken','learning') NOT NULL,
    level ENUM('native','fluent','intermediate','beginner') NOT NULL DEFAULT 'beginner',
    PRIMARY KEY (user_id, language_code, kind),
    KEY idx_user_languages_lang (language_code, kind),
    CONSTRAINT fk_ul_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ul_lang FOREIGN KEY (language_code) REFERENCES languages(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE restaurants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    address VARCHAR(190) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    city VARCHAR(80) NOT NULL DEFAULT 'Mulhouse',
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    phone VARCHAR(30) NULL,
    website VARCHAR(190) NULL,
    is_partner TINYINT(1) NOT NULL DEFAULT 0,
    partner_offer VARCHAR(255) NULL,
    status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_restaurants_status (status, city),
    CONSTRAINT fk_restaurants_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "table" est un mot réservé SQL
CREATE TABLE shared_tables (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    host_id INT UNSIGNED NOT NULL,
    restaurant_id INT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    total_seats TINYINT UNSIGNED NOT NULL,          -- hôte compris
    open_seats TINYINT UNSIGNED NOT NULL,           -- places à pourvoir au départ
    intention ENUM('eat','language_exchange','meet','dating') NOT NULL DEFAULT 'eat',  -- MVP : eat, language_exchange
    min_age TINYINT UNSIGNED NULL,
    max_age TINYINT UNSIGNED NULL,
    required_language VARCHAR(5) NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    reservation_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('open','full','closed','cancelled','completed') NOT NULL DEFAULT 'open',
    cancelled_at DATETIME NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_tables_search (status, starts_at, restaurant_id),
    KEY idx_tables_host (host_id, status),
    CONSTRAINT fk_tables_host FOREIGN KEY (host_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tables_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    CONSTRAINT fk_tables_language FOREIGN KEY (required_language) REFERENCES languages(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Langues proposées à l'échange
CREATE TABLE table_languages (
    table_id INT UNSIGNED NOT NULL,
    language_code VARCHAR(5) NOT NULL,
    PRIMARY KEY (table_id, language_code),
    CONSTRAINT fk_tl_table FOREIGN KEY (table_id) REFERENCES shared_tables(id) ON DELETE CASCADE,
    CONSTRAINT fk_tl_lang FOREIGN KEY (language_code) REFERENCES languages(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_id INT UNSIGNED NOT NULL,
    applicant_id INT UNSIGNED NOT NULL,
    message VARCHAR(500) NOT NULL,
    status ENUM('pending','accepted','refused','withdrawn','removed') NOT NULL DEFAULT 'pending',
    penalty_free TINYINT(1) NOT NULL DEFAULT 0,      -- 1 après une modification de la table : retrait sans pénalité
    decided_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_applications (table_id, applicant_id),
    KEY idx_applications_table (table_id, status),
    KEY idx_applications_applicant (applicant_id, status),
    CONSTRAINT fk_app_table FOREIGN KEY (table_id) REFERENCES shared_tables(id) ON DELETE CASCADE,
    CONSTRAINT fk_app_user FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance (
    table_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    host_confirmed ENUM('unknown','present','absent') NOT NULL DEFAULT 'unknown',
    self_confirmed ENUM('unknown','present','absent') NOT NULL DEFAULT 'unknown',
    PRIMARY KEY (table_id, user_id),
    CONSTRAINT fk_att_table FOREIGN KEY (table_id) REFERENCES shared_tables(id) ON DELETE CASCADE,
    CONSTRAINT fk_att_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE table_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    content VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_table (table_id, id),
    CONSTRAINT fk_msg_table FOREIGN KEY (table_id) REFERENCES shared_tables(id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_user FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blocks (
    blocker_id INT UNSIGNED NOT NULL,
    blocked_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (blocker_id, blocked_id),
    KEY idx_blocks_blocked (blocked_id),
    CONSTRAINT fk_blocks_blocker FOREIGN KEY (blocker_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_blocks_blocked FOREIGN KEY (blocked_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NULL,                  -- NULL = signalement automatique (seuil de fiabilité)
    reported_user_id INT UNSIGNED NULL,
    table_id INT UNSIGNED NULL,
    message_id INT UNSIGNED NULL,
    reason ENUM('harassment','inappropriate_behavior','fake_profile','no_show','unsafe','spam','other') NOT NULL,
    details VARCHAR(1000) NOT NULL DEFAULT '',
    status ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
    handled_by INT UNSIGNED NULL,
    resolution_note VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    KEY idx_reports_status (status, created_at),
    KEY idx_reports_user (reported_user_id),
    CONSTRAINT fk_rep_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_rep_user FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_rep_table FOREIGN KEY (table_id) REFERENCES shared_tables(id) ON DELETE SET NULL,
    CONSTRAINT fk_rep_message FOREIGN KEY (message_id) REFERENCES table_messages(id) ON DELETE SET NULL,
    CONSTRAINT fk_rep_admin FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE identity_verifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    document_path VARCHAR(255) NULL,                -- fichiers supprimés après relecture
    selfie_path VARCHAR(255) NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    rejection_reason VARCHAR(255) NULL,
    files_deleted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_identity_status (status, created_at),
    CONSTRAINT fk_idv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_idv_admin FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(40) NOT NULL,
    payload JSON NOT NULL,
    read_at DATETIME NULL,
    emailed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user (user_id, read_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(60) NOT NULL,
    target_type VARCHAR(40) NOT NULL,
    target_id INT UNSIGNED NULL,
    details VARCHAR(1000) NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admin_logs_created (created_at),
    CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rappels 24 h / 2 h : chaque rappel n'est envoyé qu'une seule fois
CREATE TABLE reminders_sent (
    table_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    kind ENUM('24h','2h') NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (table_id, user_id, kind),
    CONSTRAINT fk_rem_table FOREIGN KEY (table_id) REFERENCES shared_tables(id) ON DELETE CASCADE,
    CONSTRAINT fk_rem_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Limitation des tentatives (connexion par IP et par e-mail, inscription, signalements…)
CREATE TABLE rate_limits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(30) NOT NULL,
    key_hash CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rate_limits (action, key_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
