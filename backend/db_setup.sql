CREATE DATABASE IF NOT EXISTS excel_downloader;
USE excel_downloader;

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
    `key` VARCHAR(255) PRIMARY KEY,
    `value` TEXT NOT NULL
);

-- Default settings
INSERT INTO settings (`key`, `value`) VALUES 
('default_download_path', 'c:/xampp/htdocs/month_file_generated/downloads')
ON DUPLICATE KEY UPDATE `key`=`key`;

-- Imported Data table (The Person/Row info)
CREATE TABLE IF NOT EXISTS imported_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id VARCHAR(50) NOT NULL,
    name VARCHAR(255) NOT NULL,
    status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
    zip_path TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Imported Files table (One row can have many files)
CREATE TABLE IF NOT EXISTS imported_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    row_id INT NOT NULL,
    label VARCHAR(255) NOT NULL,
    url TEXT NOT NULL,
    status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (row_id) REFERENCES imported_data(id) ON DELETE CASCADE
);

-- Download Logs table (For historical tracking)
CREATE TABLE IF NOT EXISTS download_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    row_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    folder_path TEXT NOT NULL,
    status ENUM('success', 'failed') NOT NULL,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (row_id) REFERENCES imported_data(id) ON DELETE CASCADE
);
