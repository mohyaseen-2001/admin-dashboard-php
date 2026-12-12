CREATE DATABASE IF NOT EXISTS masterpiece_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE masterpiece_admin;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin','super_admin') NOT NULL DEFAULT 'user',
  status ENUM('active','banned') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at TIMESTAMP NULL,
  INDEX idx_users_role_status (role,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  kind ENUM('product','service') NOT NULL DEFAULT 'product',
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_products_status (status),
  INDEX idx_products_category (category_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  file_name VARCHAR(190) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_image_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(120) NOT NULL,
  request_type VARCHAR(160) NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('Pending','Processing','Completed') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_requests_status_date (status,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(180) NOT NULL,
  details VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_activity_date (created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name,description) VALUES
('Art','Original art and creative pieces'),('Home decor','Objects and decoration for the home'),('Workshops','Creative services and workshops');

INSERT IGNORE INTO products (category_id,title,kind,description,price,status) VALUES
(1,'Hand-painted canvas','product','A sample artwork for the marketplace demo.',85.00,'active'),
(2,'Ceramic desk vase','product','Handmade ceramic vase in a warm neutral glaze.',32.50,'active'),
(3,'Beginner painting session','service','A two-hour guided painting session.',45.00,'active'),
(1,'Custom portrait commission','service','A custom portrait created from a reference photo.',120.00,'inactive');

INSERT INTO requests (customer_name,request_type,amount,status,created_at) VALUES
('Maya Ali','Hand-painted canvas',85.00,'Completed',NOW() - INTERVAL 1 DAY),
('Omar Saleh','Beginner painting session',45.00,'Pending',NOW() - INTERVAL 4 HOUR),
('Lina Haddad','Ceramic desk vase',32.50,'Processing',NOW() - INTERVAL 2 HOUR),
('Rana Nasser','Custom portrait commission',120.00,'Pending',NOW() - INTERVAL 30 MINUTE);

-- No admin password is stored in this SQL file. Run setup-admin.php once to
-- create your first super_admin account with a password_hash() password.
