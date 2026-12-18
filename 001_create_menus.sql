-- =====================================================================
-- 001_create_menus.sql  (Phase 2)
-- The dynamic menu. Each menu item can have a parent menu item in the
-- SAME table (parent_id -> menus.id), which is a self-referencing
-- relationship. Top-level items have parent_id = NULL.
--
-- How to use on a database that already exists:
--   phpMyAdmin -> lost_found_db -> Import -> choose this file -> Go.
-- (database/lost_found_db.sql already contains this table for new installs.)
-- =====================================================================

USE lost_found_db;

DROP TABLE IF EXISTS menus;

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
(1, 'Home',        'index.php',       NULL, 1, 'all'),
(2, 'Search',      'search.php',      NULL, 2, 'all'),
(3, 'Report Item', 'report.php',      NULL, 3, 'all'),
(4, 'My Items',    'my-items.php',    NULL, 4, 'member'),
(5, 'Admin',       'admin/index.php', NULL, 5, 'admin');

-- Sub-items of "Admin" (parent_id = 5)
INSERT INTO menus (id, title, url, parent_id, sort_order, visible_to) VALUES
(6, 'Dashboard', 'admin/index.php', 5, 1, 'admin'),
(7, 'Items',     'admin/items.php', 5, 2, 'admin'),
(8, 'Users',     'admin/users.php', 5, 3, 'admin'),
(9, 'Menu',      'admin/menus',     5, 4, 'admin');
