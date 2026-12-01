-- WebSec teaching lab seed data. All names and contact details are fictional.
CREATE DATABASE IF NOT EXISTS hack_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hack_lab;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  password VARCHAR(120) NOT NULL COMMENT 'Plaintext only for this isolated teaching demo',
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(160) NOT NULL,
  role ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users (id,username,password,full_name,email,role) VALUES
(1,'student','student123','Nguyễn Minh An','an.nguyen@example.test','student'),
(2,'teacher','teach2026','Trần Thu Hà','ha.tran@example.test','teacher'),
(3,'admin','admin-demo','Lê Quốc Bảo','bao.le@example.test','admin');

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(60) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO products (sku,name,category,price,stock) VALUES
('BK-101','Lập trình PHP căn bản','Sách',185000,24),
('KB-204','Bàn phím cơ mẫu Demo 75%','Thiết bị',1290000,8),
('MS-330','Chuột không dây mẫu Demo','Thiết bị',459000,16),
('USB-016','USB 64GB mẫu Demo','Lưu trữ',219000,31),
('HD-510','Tai nghe học trực tuyến mẫu Demo','Âm thanh',790000,12);
