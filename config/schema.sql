-- Create Database
CREATE DATABASE IF NOT EXISTS studio89;
USE studio89;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100),
    role ENUM('user', 'admin', 'hr', 'editor') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Packages Table
CREATE TABLE packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    advance_amount DECIMAL(10,2) NOT NULL,
    features JSON,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Transactions Table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    package_id INT,
    amount DECIMAL(10,2),
    transaction_id VARCHAR(100),
    payment_method VARCHAR(50),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (package_id) REFERENCES packages(id)
);

-- Resume Data Table
CREATE TABLE resume_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    full_name VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(15),
    address TEXT,
    education JSON,
    experience JSON,
    skills JSON,
    objective TEXT,
    status ENUM('draft', 'submitted', 'approved', 'rejected') DEFAULT 'draft',
    hr_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Appointments Table
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    resume_id INT,
    appointment_date DATE,
    appointment_time TIME,
    room VARCHAR(50),
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (resume_id) REFERENCES resume_data(id)
);

-- Videos Table
CREATE TABLE videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    resume_id INT,
    appointment_id INT,
    video_path VARCHAR(255),
    drive_link VARCHAR(255),
    status ENUM('uploaded', 'processing', 'completed', 'delivered') DEFAULT 'uploaded',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (resume_id) REFERENCES resume_data(id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
);

-- Testimonials Table
CREATE TABLE testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    review_text TEXT NOT NULL,
    rating INT DEFAULT 5,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- CMS Content Table
CREATE TABLE cms_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section VARCHAR(50) NOT NULL,
    title VARCHAR(255),
    content TEXT,
    image_path VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Support Tickets Table
CREATE TABLE support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    subject VARCHAR(255),
    message TEXT,
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert Sample Data
INSERT INTO packages (name, description, price, advance_amount, features) VALUES 
('Basic', 'Essential video resume package', 2999.00, 1000.00, '["1 Video Resume", "HR Script Validation", "Basic Editing"]'),
('Professional', 'Advanced video resume package', 5999.00, 2000.00, '["2 Video Resumes", "HR Script Validation", "Professional Editing", "Multiple Outfits"]'),
('Premium', 'Complete video resume solution', 9999.00, 3500.00, '["3 Video Resumes", "HR Script Validation", "Premium Editing", "Multiple Outfits", "Career Counseling"]');

INSERT INTO testimonials (customer_name, review_text, rating) VALUES 
('John Smith', 'Studio89 helped me create an amazing video resume that got me multiple job offers!', 5),
('Sarah Johnson', 'The HR validated scripts were incredibly helpful. Professional service throughout.', 5),
('Mike Wilson', 'The video quality and editing exceeded my expectations. Highly recommended!', 5);

-- Add to your existing schema.sql

-- Support Tickets Table (if not exists)
CREATE TABLE IF NOT EXISTS support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    subject VARCHAR(255),
    message TEXT,
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- CMS Content Table (if not exists)
CREATE TABLE IF NOT EXISTS cms_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section VARCHAR(50) NOT NULL,
    title VARCHAR(255),
    content TEXT,
    image_path VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default CMS content
INSERT IGNORE INTO cms_content (section, title, content) VALUES 
('hero', 'Create Your Professional Video Resume', 'Stand out from the crowd with HR-validated scripts, professional video production, and career-boosting video resumes.'),
('about', 'About Studio89', 'Studio89 is a pioneering platform dedicated to revolutionizing the job application process through professional video resumes.'),
('mission', 'Our Mission', 'To democratize access to professional video resume creation.'),
('vision', 'Our Vision', 'To become the global standard for video resume creation.'),
('contact_phone', 'Phone', '+1 234 567 890'),
('contact_email', 'Email', 'info@studio89.com'),
('contact_address', 'Address', '123 Business Street, Suite 100\nCity, State 12345');

-- System Settings Table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'password', 'number', 'boolean') DEFAULT 'text',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type) VALUES 
('site_name', 'Studio89', 'text'),
('site_email', 'info@studio89.com', 'text'),
('site_phone', '+1 234 567 890', 'text'),
('ssl_store_id', 'your_store_id', 'text'),
('ssl_store_password', 'your_store_password', 'password'),
('timezone', 'Asia/Dhaka', 'text');