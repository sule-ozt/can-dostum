-- ============================================================
-- Can Dostum - Pet Adoption Platform Database Schema
-- ============================================================

DROP DATABASE IF EXISTS can_dostum;
CREATE DATABASE can_dostum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE can_dostum;

-- -----------------------------------------------------------
-- Table: users
-- -----------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- Table: categories (animal type: dog, cat, bird, etc.)
-- -----------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- Table: cities
-- -----------------------------------------------------------
CREATE TABLE cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- Table: listings (adoption listings)
-- -----------------------------------------------------------
CREATE TABLE listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category_id INT NOT NULL,
    city_id INT NOT NULL,
    age_years INT DEFAULT NULL,
    gender ENUM('male','female','unknown') NOT NULL DEFAULT 'unknown',
    status ENUM('available','pending','adopted') NOT NULL DEFAULT 'available',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_listings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_listings_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_listings_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- Table: listing_images
-- -----------------------------------------------------------
CREATE TABLE listing_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_images_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- Table: favorites (users can bookmark listings)
-- -----------------------------------------------------------
CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    listing_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_listing (user_id, listing_id),
    CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_fav_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- Seed data: categories
-- -----------------------------------------------------------
INSERT INTO categories (name, icon) VALUES
    ('Köpek', 'fa-dog'),
    ('Kedi', 'fa-cat'),
    ('Kuş', 'fa-dove'),
    ('Kemirgen', 'fa-otter'),
    ('Balık', 'fa-fish'),
    ('Sürüngen', 'fa-frog'),
    ('Diğer', 'fa-paw');

-- -----------------------------------------------------------
-- Seed data: cities (Turkey)
-- -----------------------------------------------------------
INSERT INTO cities (name) VALUES
    ('İstanbul'), ('Ankara'), ('İzmir'), ('Bursa'), ('Antalya'),
    ('Adana'), ('Konya'), ('Gaziantep'), ('Mersin'), ('Diyarbakır'),
    ('Kayseri'), ('Eskişehir'), ('Samsun'), ('Trabzon'), ('Manisa'),
    ('Sakarya'), ('Balıkesir'), ('Aydın'), ('Denizli'), ('Muğla');

-- -----------------------------------------------------------
-- Test accounts and sample listings
-- ------------------------------------------------------------------
-- Test hesaplari ve ornek ilanlar setup.php betigi tarafindan olusturulur.
-- setup.php, parolalari PHP password_hash() ile guvenli sekilde hash'ler.
-- 
-- Kurulum adimlari:
--   1. Bu dosyayi (database.sql) phpMyAdmin'den ice aktarin.
--   2. Tarayicidan http://localhost/can-dostum/setup.php adresine gidin.
--   3. setup.php; admin@candostum.com ve user@candostum.com hesaplarini
--      ve ornek ilanlari otomatik olusturur.
-- ------------------------------------------------------------------

-- Bos kullanici tablosu (setup.php tarafindan doldurulur)
-- Bos listings tablosu (setup.php tarafindan doldurulur)
