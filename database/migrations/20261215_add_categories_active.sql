-- Historical migration; superseded by 20261215_remove_categories_active.sql.
-- Do not run against the current schema.
ALTER TABLE categories ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER description;
