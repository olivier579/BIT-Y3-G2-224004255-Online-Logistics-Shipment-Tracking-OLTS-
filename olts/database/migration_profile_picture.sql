-- Run this ONCE in phpMyAdmin (olts_db > SQL tab) if your database already exists.
-- A fresh import of the new schema.sql already contains this column.
USE olts_db;
ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(80) NULL AFTER role;
