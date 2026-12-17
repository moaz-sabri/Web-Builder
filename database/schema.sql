-- Site Template — the whole database, in one file. There are no migrations: edit this file, then
-- `php bin/console db:install --fresh` (drops every table). The first request on an empty database builds it too.
-- Portable placeholders (MySQL / SQLite): {ID} {TEXT} {INT} {NOW} {ENGINE}. Foreign keys are INT UNSIGNED to match {ID}.
CREATE TABLE settings (k VARCHAR(100) NOT NULL PRIMARY KEY, v {TEXT} NULL){ENGINE};

CREATE TABLE pages (id {ID}, slug VARCHAR(120) NOT NULL UNIQUE, title VARCHAR(200) NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'draft', is_home {INT} NOT NULL DEFAULT 0, in_nav {INT} NOT NULL DEFAULT 0,
    position {INT} NOT NULL DEFAULT 0, seo_title VARCHAR(200) NULL, seo_description VARCHAR(300) NULL){ENGINE};

CREATE TABLE blocks (id {ID}, page_id INT UNSIGNED NOT NULL, type VARCHAR(40) NOT NULL,
    width VARCHAR(10) NOT NULL DEFAULT 'full', data {TEXT} NULL, position {INT} NOT NULL DEFAULT 0,
    visible {INT} NOT NULL DEFAULT 1,
    FOREIGN KEY (page_id) REFERENCES pages (id) ON DELETE CASCADE){ENGINE};
CREATE INDEX idx_blocks_page ON blocks (page_id);

CREATE TABLE forms (id {ID}, name VARCHAR(100) NOT NULL, submit_label VARCHAR(60) NOT NULL, fields {TEXT} NULL){ENGINE};

CREATE TABLE form_entries (id {ID}, form_id INT UNSIGNED NOT NULL, data {TEXT} NULL, status VARCHAR(10) NOT NULL DEFAULT 'new',
    ip_hash VARCHAR(64) NULL, created_at TIMESTAMP NULL {NOW},
    FOREIGN KEY (form_id) REFERENCES forms (id) ON DELETE CASCADE){ENGINE};
CREATE INDEX idx_form_entries_form ON form_entries (form_id);

CREATE TABLE users (id {ID}, username VARCHAR(60) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL){ENGINE};

CREATE TABLE categories (id {ID}, name VARCHAR(150) NOT NULL, position {INT} NOT NULL DEFAULT 0){ENGINE};

CREATE TABLE items (id {ID}, category_id INT UNSIGNED NULL, title VARCHAR(200) NOT NULL,
    description {TEXT} NULL, price DECIMAL(10,2) NULL, image VARCHAR(255) NULL, link VARCHAR(255) NULL,
    featured {INT} NOT NULL DEFAULT 0, active {INT} NOT NULL DEFAULT 1, position {INT} NOT NULL DEFAULT 0,
    brand VARCHAR(120) NULL, sku VARCHAR(60) NULL, availability VARCHAR(20) NOT NULL DEFAULT 'in_stock', specs {TEXT} NULL,
    orderable {INT} NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL {NOW},
    FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL){ENGINE};
CREATE INDEX idx_items_category ON items (category_id);

CREATE TABLE inquiries (id {ID}, kind VARCHAR(20) NOT NULL DEFAULT 'message', item_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL, phone VARCHAR(50) NULL, email VARCHAR(150) NULL, message {TEXT} NULL,
    date_wanted VARCHAR(20) NULL, time_wanted VARCHAR(10) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',
    code VARCHAR(32) NULL, subject VARCHAR(200) NULL, note VARCHAR(500) NULL, ip_hash VARCHAR(64) NULL,
    created_at TIMESTAMP NULL {NOW},
    FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE SET NULL){ENGINE};
CREATE INDEX idx_inquiries_item ON inquiries (item_id);
CREATE UNIQUE INDEX idx_inquiries_code ON inquiries (code);
