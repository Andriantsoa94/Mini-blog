CREATE DATABASE IF NOT EXISTS Evarotra;
USE Evarotra;

CREATE TABLE IF NOT EXISTS Ev_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255) NOT null
);

INSERT INTO Ev_products (name, price, image) VALUES
('Casque Bluetooth JBL Tune 510BT', 145000, 'images/1.jpg'),
('Souris Gamer Logitech G203', 85000, 'images/2.jpg'),
('Clavier Mécanique Redragon K552', 180000, 'images/3.jpg'),
('Power Bank Xiaomi 20000mAh', 120000, 'images/1.jpg'),
('Écouteurs Sans Fil Xiaomi Redmi Buds 3', 135000, 'images/2.jpg'),
('Support Téléphone Ajustable', 25000, 'images/3.jpg'),
('Chargeur Rapide USB-C 33W', 45000, 'images/1.jpg'),
('Carte Mémoire SanDisk 64GB', 60000, 'images/2.jpg'),
('Webcam HD 1080p', 155000, 'images/3.jpg'),
('Mini Haut-parleur Bluetooth', 95000, 'images/1.jpg');
