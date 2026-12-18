-- =====================================================================
-- lost_found_db.sql
-- Creates the database, the 7 tables and some test data
-- for the Campus Lost & Found system.
-- How to use: phpMyAdmin -> Import -> choose this file -> Go.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS lost_found_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lost_found_db;

-- Remove old tables first (items first, because it points to the other tables)
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;


-- ---------------------------------------------------------------------
-- users: everyone who can log in (students and admins)
-- is_active = 1 means the account works, 0 means it is blocked
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    student_id    VARCHAR(30)  NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(30)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('student','admin') NOT NULL DEFAULT 'student',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ---------------------------------------------------------------------
-- categories: the kind of item (Phones, Keys, Wallets ...)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ---------------------------------------------------------------------
-- locations: places on campus where items are lost or found
-- ---------------------------------------------------------------------
CREATE TABLE locations (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ---------------------------------------------------------------------
-- items: every lost or found report
-- status: pending (waiting for admin) -> verified (visible to everyone)
--         or rejected (hidden) -> resolved (returned to the owner)
-- When a user is deleted, their items are deleted too (ON DELETE CASCADE)
-- ---------------------------------------------------------------------
CREATE TABLE items (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    type             ENUM('lost','found') NOT NULL,
    title            VARCHAR(150) NOT NULL,
    description      TEXT NOT NULL,
    category_id      INT NOT NULL,
    location_id      INT NOT NULL,
    location_details VARCHAR(255) NULL,
    item_date        DATE NOT NULL,
    image_path       VARCHAR(255) NULL,
    status           ENUM('pending','verified','rejected','resolved') NOT NULL DEFAULT 'pending',
    admin_note       VARCHAR(255) NULL,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================================
-- Test data
-- =====================================================================

-- Categories (ids 1 to 9, in this order)
INSERT INTO categories (id, name) VALUES
(1, 'Electronics'),
(2, 'Phones'),
(3, 'ID & Cards'),
(4, 'Keys'),
(5, 'Wallets & Bags'),
(6, 'Books & Notes'),
(7, 'Clothing'),
(8, 'Accessories'),
(9, 'Other');

-- Locations (ids 1 to 11, in this order)
INSERT INTO locations (id, name) VALUES
(1, 'Main Library'),
(2, 'Cafeteria'),
(3, 'Lecture Hall A'),
(4, 'Lecture Hall B'),
(5, 'Computer Lab'),
(6, 'Sports Field'),
(7, 'Parking Lot'),
(8, 'Main Gate'),
(9, 'Prayer Room'),
(10, 'Student Union'),
(11, 'Other');

-- Test accounts
-- admin@campus.edu   / admin123
-- student@campus.edu / student123
-- sara@campus.edu    / student123
INSERT INTO users (id, full_name, student_id, email, phone, password_hash, role) VALUES
(1, 'System Admin', NULL, 'admin@campus.edu', NULL, '$2y$10$6g8UtRmgxYffd6W/XegWjuZ1m69HaWXJLm0/A7x/emVhRy1hoMvCy', 'admin'),
(2, 'Test Student', '2026001', 'student@campus.edu', '01000000000', '$2y$10$ULLhfjg5Sv4wqEHDuEHoCOVPb.ugF9PbqfEZSrg3JEJt17xc0g9WS', 'student'),
(3, 'Sara Ahmed', '2026002', 'sara@campus.edu', '01100000000', '$2y$10$vLi50upCGFOSjQQjp.tkmOLOhIZrv.2/FmwiXZIr1qeBe/5N.XQ6a', 'student');

-- Sample items, all reported by the test student (user 2).
-- 6 verified items (visible to everyone) and 1 pending item (for the admin to check).
-- created_at is set to the same day as item_date, so "newest first" is easy to see.
INSERT INTO items (user_id, type, title, description, category_id, location_id, location_details, item_date, image_path, status, created_at) VALUES
(2, 'lost',  'Black Samsung Galaxy phone',
    'Black Samsung Galaxy A54 in a clear case. The lock screen shows a photo of a cat. Lost while studying.',
    2, 1, '2nd floor, study tables near the window', DATE_SUB(CURDATE(), INTERVAL 3 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 3 DAY)),

(2, 'found', 'Blue student ID card',
    'Found a blue university ID card. The name starts with "Ahmed". Contact me and tell me the full name to get it back.',
    3, 2, 'On a table near the entrance', DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 1 DAY)),

(2, 'lost',  'Car keys with a red keychain',
    'Two Toyota car keys and one small house key on a red leather keychain.',
    4, 7, 'Near the back row, close to the gate', DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 5 DAY)),

(2, 'found', 'Brown leather wallet',
    'Brown leather wallet found under a seat after the morning lecture. It has some cards inside. Describe it to claim it.',
    5, 3, 'Row 6, under the seat', DATE_SUB(CURDATE(), INTERVAL 2 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 2 DAY)),

(2, 'lost',  'Calculus notebook with a green cover',
    'Green A4 notebook with all my calculus notes for this term. My name is written on the first page.',
    6, 5, 'Lab 3, next to PC number 12', DATE_SUB(CURDATE(), INTERVAL 7 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 7 DAY)),

(2, 'found', 'White wireless earbuds case',
    'White wireless earbuds in their charging case. Found on the bench next to the football field.',
    1, 6, 'Bench next to the football field', DATE_SUB(CURDATE(), INTERVAL 10 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 10 DAY)),

(2, 'lost',  'Grey hoodie with university logo',
    'Grey hoodie, size L, with the university logo on the front. I left it on a chair during the club meeting.',
    7, 10, 'Meeting room on the ground floor', DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL, 'pending', DATE_SUB(NOW(), INTERVAL 4 DAY));

-- Two found items reported by the second student (user 3).
-- They show the automatic matching: each one matches a lost item above
-- (same category, dates less than 7 days apart).
INSERT INTO items (user_id, type, title, description, category_id, location_id, location_details, item_date, image_path, status, created_at) VALUES
(3, 'found', 'Samsung phone in a clear case',
    'Found a black Samsung phone in a clear case on a study table. Describe the lock screen photo to get it back.',
    2, 1, '2nd floor, near the window', DATE_SUB(CURDATE(), INTERVAL 2 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 2 DAY)),

(3, 'found', 'Toyota car keys',
    'Found car keys on a red keychain near the main gate. I gave them to the security office.',
    4, 8, 'Security office at the main gate', DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL, 'verified', DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ---------------------------------------------------------------------
-- menus: the dynamic navbar (Phase 2). parent_id points to another row
-- of the SAME table (self reference); NULL means a top-level item.
-- ---------------------------------------------------------------------
-- visible_to: who sees the item
--   all    = everyone
--   guest  = only visitors who are not logged in
--   member = every logged-in user (students and admins)
--   admin  = only admins
-- Deleting a menu item also deletes its sub-items (ON DELETE CASCADE).
CREATE TABLE menus (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(60)  NOT NULL,
    url         VARCHAR(255) NULL,
    parent_id   INT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    visible_to  ENUM('all','guest','member','admin') NOT NULL DEFAULT 'all',
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_menus_parent FOREIGN KEY (parent_id) REFERENCES menus(id) ON DELETE CASCADE,
    INDEX idx_menus_parent (parent_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Top-level items (ids 1 to 5)
INSERT INTO menus (id, title, url, parent_id, sort_order, visible_to) VALUES
(1, 'Home',        '/',       NULL, 1, 'all'),
(2, 'Search',      'search',      NULL, 2, 'all'),
(3, 'Report Item', 'items/create',      NULL, 3, 'all'),
(4, 'My Items',    'my-items',    NULL, 4, 'member'),
(5, 'Admin',       'admin/dashboard', NULL, 5, 'admin');

-- Sub-items of "Admin" (parent_id = 5)
INSERT INTO menus (id, title, url, parent_id, sort_order, visible_to) VALUES
(6, 'Dashboard', 'admin/dashboard', 5, 1, 'admin'),
(7, 'Items',     'admin/items', 5, 2, 'admin'),
(8, 'Users',     'admin/users', 5, 3, 'admin'),
(9, 'Menu',      'admin/menus',     5, 4, 'admin'),
(10, 'Categories',   'admin/categories', 5, 5, 'admin'),
(11, 'Locations',    'admin/locations',  5, 6, 'admin'),
(12, 'Activity log', 'admin/activity',   5, 7, 'admin');

-- ---------------------------------------------------------------------
-- notifications and audit_log (Phase 2): written by the Observer listeners
-- ---------------------------------------------------------------------
-- One message for one user. When the item is deleted the message stays (item_id becomes NULL).
CREATE TABLE notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    item_id     INT NULL,
    message     VARCHAR(255) NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL,
    INDEX idx_notifications_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One line per action. subject_type + subject_id say what the action was about
-- (no foreign key, so the history stays when the item or user is deleted).
CREATE TABLE audit_log (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    actor_id      INT NULL,
    action        VARCHAR(40)  NOT NULL,
    subject_type  VARCHAR(20)  NOT NULL,
    subject_id    INT NOT NULL,
    description   VARCHAR(255) NOT NULL,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
