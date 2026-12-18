-- =====================================================================
-- 003_admin_notifications_audit.sql  (Phase 2)
-- 1. notifications: messages for students (e.g. "Your report was verified").
-- 2. audit_log: who did what (verify, reject, delete, block ...).
--    Both are written by the Observer pattern listeners (app/Listeners/).
-- 3. The admin pages moved to MVC, so the admin menu links change,
--    and three new admin pages get menu items.
--
-- How to use on a database that already exists:
--   phpMyAdmin -> lost_found_db -> Import -> choose this file -> Go.
-- =====================================================================

USE lost_found_db;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS audit_log;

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

-- New admin addresses
UPDATE menus SET url = 'admin/dashboard' WHERE url = 'admin/index.php';
UPDATE menus SET url = 'admin/items'     WHERE url = 'admin/items.php';
UPDATE menus SET url = 'admin/users'     WHERE url = 'admin/users.php';

-- New admin pages, under "Admin" (id 5)
DELETE FROM menus WHERE url IN ('admin/categories', 'admin/locations', 'admin/activity');
INSERT INTO menus (title, url, parent_id, sort_order, visible_to) VALUES
('Categories',   'admin/categories', 5, 5, 'admin'),
('Locations',    'admin/locations',  5, 6, 'admin'),
('Activity log', 'admin/activity',   5, 7, 'admin');
