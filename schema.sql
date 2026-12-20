CREATE Database IF NOT exists dolphin_crm;
USE dolphin_crm;

-- Users
CREATE TABLE users (
id INT AUTO_INCREMENT PRIMARY KEY, 
firstname VARCHAR(100),
lastname VARCHAR(100),
email VARCHAR(100),
password VARCHAR(100),
Role VARCHAR(100),
created_at DATETIME
);

-- Contacts
CREATE TABLE contacts (
id INT AUTO_INCREMENT PRIMARY KEY, 
title VARCHAR(100),
firstname VARCHAR(100),
lastname VARCHAR(100),
email VARCHAR(255),
telephone VARCHAR(100),
company VARCHAR(100),
type ENUM('Sales Lead', 'Support') NOT NULL,
assigned_to INT,
created_by INT,
created_at DATETIME,
updated_at DATETIME,
FOREIGN KEY (assigned_to) REFERENCES users(id),
FOREIGN KEY (created_by) REFERENCES users(id)

);

-- Notes
CREATE TABLE notes (
id INT AUTO_INCREMENT PRIMARY KEY, 
contact_id INT,
comment TEXT,
created_by INT,
created_at DATETIME,
FOREIGN KEY (contact_id) REFERENCES contacts(id),
FOREIGN KEY (created_by) REFERENCES users(id)
);

INSERT INTO users (firstname, lastname, email, password, Role, created_at)
VALUES ('John', 'Doe', 'admin@project2.com', '$2y$10$wlebXi2x9z0E3NgAf/4z0.YrzI8YN19UEHv3dk5aYGV272aAJpTXy', 'Admin', NOW());
