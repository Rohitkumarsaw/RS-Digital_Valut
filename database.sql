CREATE DATABASE IF NOT EXISTS digital_vault CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE digital_vault;

DROP TABLE IF EXISTS vault_items;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS admins;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    site_title VARCHAR(100) DEFAULT 'RS Digital Vault',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    slug VARCHAR(50) NOT NULL UNIQUE,
    accent_color VARCHAR(20) DEFAULT '#06b6d4'
) ENGINE=InnoDB;

CREATE TABLE vault_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    handle_or_url VARCHAR(255) NOT NULL,
    linked_account VARCHAR(150) DEFAULT NULL,
    account_status ENUM('Active', 'Locked', 'Migrated') DEFAULT 'Active',
    visibility ENUM('public', 'private') DEFAULT 'public',
    notes TEXT DEFAULT NULL,
    is_pinned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default Admin (Username: rohit | Password: password)
INSERT INTO admins (username, password_hash, site_title) VALUES
('rohit', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'RS Digital Vault');

-- Default Categories
INSERT INTO categories (name, slug, accent_color) VALUES
('YouTube', 'youtube', '#ef4444'),
('GitHub', 'github', '#a855f7'),
('Instagram', 'instagram', '#ec4899'),
('Website', 'website', '#06b6d4'),
('Other', 'other', '#10b981');

-- Sample Items for Testing
INSERT INTO vault_items (category_id, title, handle_or_url, linked_account, account_status, visibility, notes, is_pinned) VALUES
(2, 'My Portfolio PHP Version', 'https://github.com/Rohitkumarsaw/My-portfoli-php-version', 'rohitkumarofficial0614@gmail.com', 'Active', 'public', 'Main portfolio live repository', 1),
(1, 'CodeWithHarry', 'https://youtube.com/@CodeWithHarry', 'Main YouTube Account', 'Active', 'public', 'Programming & Web Dev channel', 1),
(3, 'All Automation', 'https://instagram.com/allautomation.in', 'Work IG Handle', 'Active', 'public', 'Client reference account', 0),
(4, 'InfinityFree Control Panel', 'https://dash.infinityfree.com', 'rohitkumarofficial0614@gmail.com', 'Active', 'private', 'Hosting dashboard (Private)', 1);
