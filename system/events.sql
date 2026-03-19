-- SQL for events table for dynamic event calendar
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parish_id INT NOT NULL,
    title VARCHAR(128) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    status ENUM('active','cancelled') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parish_id) REFERENCES parishes(id)
);