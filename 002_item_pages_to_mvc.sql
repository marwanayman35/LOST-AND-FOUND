-- =====================================================================
-- 002_item_pages_to_mvc.sql  (Phase 2)
-- The item pages moved to MVC and got new addresses, so the menu links change:
--   index.php    -> /            (home)
--   search.php   -> search
--   report.php   -> items/create
--   my-items.php -> my-items
--
-- How to use on a database that already exists:
--   phpMyAdmin -> lost_found_db -> Import -> choose this file -> Go.
-- =====================================================================

USE lost_found_db;

UPDATE menus SET url = '/'            WHERE url = 'index.php';
UPDATE menus SET url = 'search'       WHERE url = 'search.php';
UPDATE menus SET url = 'items/create' WHERE url = 'report.php';
UPDATE menus SET url = 'my-items'     WHERE url = 'my-items.php';
