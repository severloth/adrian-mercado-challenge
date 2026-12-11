-- Runs only the first time the MySQL volume is created (docker-entrypoint-initdb.d).
-- The tests use their own database so "RefreshDatabase" never wipes the development data.
CREATE DATABASE IF NOT EXISTS auctions_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON auctions_testing.* TO 'auctions'@'%';
FLUSH PRIVILEGES;
