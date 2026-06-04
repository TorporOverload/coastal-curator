USE coastal_curator;

-- Admins
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Mediums
CREATE TABLE mediums (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Artworks
CREATE TABLE artworks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_number VARCHAR(20) NOT NULL UNIQUE,
    artist_name VARCHAR(255) NOT NULL,
    artist_email VARCHAR(255) NOT NULL,
    title VARCHAR(255) NOT NULL,
    medium_id INT NOT NULL,
    year_created YEAR NULL,
    dimensions VARCHAR(100) NULL,
    inspiration TEXT NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    status ENUM('pending','approved','archived','rejected') NOT NULL DEFAULT 'pending',
    featured TINYINT(1) NOT NULL DEFAULT 0,
    featured_order INT NOT NULL DEFAULT 0,
    curator_notes TEXT NULL,
    rejection_reason TEXT NULL,
    reviewed_at DATETIME NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medium_id) REFERENCES mediums(id)
);

-- Seed default mediums
INSERT INTO mediums (name) VALUES
    ('Oil on Canvas'),
    ('Photography'),
    ('Watercolour'),
    ('Sketch / Drawing'),
    ('Sculpture'),
    ('Mixed Media'),
    ('Digital Art'),
    ('Acrylic'),
    ('Lino Print'),
    ('Charcoal');

-- Contact messages
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    topic VARCHAR(50) NOT NULL DEFAULT 'general',
    message TEXT NOT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Newsletter subscribers
CREATE TABLE newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Seed admin account
-- Password is: qwerty123
INSERT INTO admins (email, password_hash) VALUES
    ('admin@coastalcurator.mv',
     '$2y$10$peZ0rZ.ZgYrmE//5.24z7OUnOnBPUsN1LRPFJ4Hgg3Jq2XxQyNxYO');

