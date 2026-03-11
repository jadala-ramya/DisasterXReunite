CREATE DATABASE IF NOT EXISTS disasterxreunite;
USE disasterxreunite;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    email VARCHAR(100),
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Missing persons table
CREATE TABLE missing_persons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    age INT,
    gender ENUM('Male', 'Female', 'Other'),
    state VARCHAR(50),
    disaster_type VARCHAR(50),
    last_seen_location TEXT,
    photo VARCHAR(255),
    contact_number VARCHAR(15),
    reporter_name VARCHAR(100),
    reporter_email VARCHAR(100),
    status ENUM('missing', 'found', 'pending') DEFAULT 'missing',
    found_details TEXT,
    found_photo VARCHAR(255),
    verified_by INT,
    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (verified_by) REFERENCES users(id)
);

-- Disaster types
CREATE TABLE disaster_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE
);

INSERT INTO disaster_types (name) VALUES 
('Flood'), ('Earthquake'), ('Landslide'), ('Cyclone'), ('Tsunami'), ('Other');

-- Indian states
CREATE TABLE indian_states (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE
);

INSERT INTO indian_states (name) VALUES 
('Uttarakhand'), ('Himachal Pradesh'), ('Kerala'), ('Assam'), 
('Bihar'), ('Odisha'), ('West Bengal'), ('Tamil Nadu'), 
('Maharashtra'), ('Gujarat'), ('Other');

-- Insert default admin (password: admin123)
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$YourHashedPasswordHere', 'admin@disasterxreunite.com', 'admin');