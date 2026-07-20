-- Run in phpMyAdmin after importing smart_tourism_local.sql
-- Fixes the existing admin account approval status.
-- For test users with password Password123!, run: php artisan db:seed --class=UserSeeder

USE `smart_tourism_local`;

UPDATE `users`
SET
    `approval_status` = 'approved',
    `approved_at` = NOW(),
    `email_verified_at` = COALESCE(`email_verified_at`, NOW())
WHERE `email` = 'admin@ceyloncompass.com';
