-- Run once in phpMyAdmin on Hostinger if cover column is missing
-- (API also auto-adds this column when possible)
ALTER TABLE chapters ADD COLUMN cover_image_url TEXT NULL;
