-- Site Template — the whole database, in one file. There are no migrations: edit this file, then
-- `php bin/console db:install --fresh` (drops every table). The first request on an empty database builds it too.
-- Portable placeholders (MySQL / SQLite): {ID} {TEXT} {INT} {NOW} {ENGINE}. Foreign keys are INT UNSIGNED to match {ID}.
CREATE TABLE settings (k VARCHAR(100) NOT NULL PRIMARY KEY, v {TEXT} NULL){ENGINE};

CREATE TABLE sections (id {ID}, type VARCHAR(40) NOT NULL, title VARCHAR(200) NOT NULL DEFAULT '',
    data {TEXT} NULL, position {INT} NOT NULL DEFAULT 0, enabled {INT} NOT NULL DEFAULT 1){ENGINE};

CREATE TABLE categories (id {ID}, name VARCHAR(150) NOT NULL, position {INT} NOT NULL DEFAULT 0){ENGINE};

CREATE TABLE items (id {ID}, category_id INT UNSIGNED NULL, title VARCHAR(200) NOT NULL,
    description {TEXT} NULL, price DECIMAL(10,2) NULL, image VARCHAR(255) NULL, link VARCHAR(255) NULL,
    featured {INT} NOT NULL DEFAULT 0, active {INT} NOT NULL DEFAULT 1, position {INT} NOT NULL DEFAULT 0,
    brand VARCHAR(120) NULL, sku VARCHAR(60) NULL, availability VARCHAR(20) NOT NULL DEFAULT 'in_stock', specs {TEXT} NULL,
    created_at TIMESTAMP NULL {NOW},
    FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL){ENGINE};
CREATE INDEX idx_items_category ON items (category_id);

CREATE TABLE inquiries (id {ID}, kind VARCHAR(20) NOT NULL DEFAULT 'message', item_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL, phone VARCHAR(50) NULL, email VARCHAR(150) NULL, message {TEXT} NULL,
    date_wanted VARCHAR(20) NULL, time_wanted VARCHAR(10) NULL, quantity {INT} NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new', ip_hash VARCHAR(64) NULL,
    created_at TIMESTAMP NULL {NOW},
    FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE SET NULL){ENGINE};
CREATE INDEX idx_inquiries_item ON inquiries (item_id);
