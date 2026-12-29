CREATE DATABASE realestate CHARACTER SET utf8mb4;
USE realestate;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY, first_name VARCHAR(40) NOT NULL, last_name VARCHAR(40) NOT NULL,
 sex ENUM('Male','Female') NOT NULL, username VARCHAR(30) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
 phone VARCHAR(20) NOT NULL, email VARCHAR(100) NOT NULL UNIQUE, picture VARCHAR(120) NOT NULL DEFAULT '',
 user_type ENUM('Admin','Agent','Customer') NOT NULL, status ENUM('Active','Not Active') NOT NULL,
 failed_attempts INT NOT NULL DEFAULT 0, locked_until DATETIME NULL, reset_requested TINYINT NOT NULL DEFAULT 0);
CREATE TABLE categories(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE);
CREATE TABLE properties(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, category_id INT NOT NULL,
 title VARCHAR(100) NOT NULL, price DECIMAL(12,2) NOT NULL, location VARCHAR(100) NOT NULL,
 bedrooms INT NOT NULL, bathrooms INT NOT NULL, description TEXT NOT NULL, image VARCHAR(120) NOT NULL DEFAULT '',
 status ENUM('Available','Sold','Rented') NOT NULL DEFAULT 'Available',
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(category_id) REFERENCES categories(id));
CREATE TABLE messages(id INT AUTO_INCREMENT PRIMARY KEY, property_id INT NULL, user_id INT NULL, name VARCHAR(80) NOT NULL,
 email VARCHAR(100) NOT NULL, phone VARCHAR(20) NOT NULL, message TEXT NOT NULL,
 FOREIGN KEY(property_id) REFERENCES properties(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL);
CREATE TABLE pages(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(60) NOT NULL, content TEXT NOT NULL);
CREATE TABLE settings(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(40) NOT NULL UNIQUE, value TEXT NOT NULL);

INSERT INTO users(first_name,last_name,sex,username,password,phone,email,user_type,status)
VALUES('System','Admin','Male','admin','$2y$10$BdiyjfNuFvBhnLjLeCU7neWKGezN/2S6QixujWNeUaScfDbLR6HBO','+252610000000','admin@example.com','Admin','Active');
INSERT INTO categories(name) VALUES('Villa'),('Family house'),('Apartment');
INSERT INTO properties(user_id,category_id,title,price,location,bedrooms,bathrooms,description,image) VALUES
(1,1,'Courtyard villa with stone driveway',185000,'Hodan, Mogadishu',4,3,'Lawn, covered porch and a two-car garage.','uploads/houses/12.jpg'),
(1,2,'Yellow corner house with veranda',132000,'Waberi, Mogadishu',3,2,'Wide veranda and a shaded garden pavilion.','uploads/houses/31.jpg'),
(1,1,'Two-storey tiled villa',210000,'Abdiaziz, Mogadishu',5,4,'Gated courtyard with tiled roofs.','uploads/houses/7.jpg'),
(1,2,'Stone-front family home',98000,'Howlwadag, Mogadishu',3,2,'Low-maintenance front garden and garage.','uploads/houses/1.jpg'),
(1,1,'Brick residence with large forecourt',240000,'Hamar Weyne, Mogadishu',5,3,'Lit entrance and generous parking.','uploads/houses/15.jpg'),
(1,2,'Single-level home with open yard',115000,'Karan, Mogadishu',4,2,'Quiet setting with room to extend.','uploads/houses/8.jpg');
INSERT INTO pages(title,content) VALUES('About','Hoyga Estates helps families in Mogadishu find, buy and rent good homes.'),
('Contact','Phone: +252 61 000 0000\nEmail: info@example.com');
INSERT INTO settings(name,value) VALUES('site_name','Hoyga Estates'),('headline','Find a home your family will be glad to return to'),
('intro','Houses and villas across Mogadishu, listed by approved agents.'),('footer','Hoyga Estates, CA23s PHP and MySQL coursework');
