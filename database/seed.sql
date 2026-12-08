-- Comptes de démonstration
-- admin / admin1234   alice / alice1234   bob / bob12345

insert into user (id, idType, nom, pwd)
values (1, 1, 'admin', '$2y$10$n7ZB/JEZg7R8.LCDfnIHwOZ4lP5uBYOUVMcEz42K.qeo4pk6o49iq'),
       (2, 2, 'alice', '$2y$10$4Kx/asPizon79OsJRtxVtuhsC8afVTP/RJ6CfDqr/CYJ.XRHu01lm'),
       (3, 2, 'bob',   '$2y$10$yPjSPS.Elxt6u6wVLcljY.79FI6KXldwLNyimgqiKYiVh.pgvMpEG');

insert into Ev_products (name, price, image)
values ('Casque Bluetooth JBL Tune 510BT', 145000, 'images/1.jpg'),
       ('Souris Gamer Logitech G203', 85000, 'images/2.jpg'),
       ('Clavier Mécanique Redragon K552', 180000, 'images/3.jpg'),
       ('Power Bank Xiaomi 20000mAh', 120000, 'images/1.jpg'),
       ('Écouteurs Sans Fil Xiaomi Redmi Buds 3', 135000, 'images/2.jpg'),
       ('Support Téléphone Ajustable', 25000, 'images/3.jpg'),
       ('Chargeur Rapide USB-C 33W', 45000, 'images/1.jpg'),
       ('Carte Mémoire SanDisk 64GB', 60000, 'images/2.jpg'),
       ('Webcam HD 1080p', 155000, 'images/3.jpg'),
       ('Mini Haut-parleur Bluetooth', 95000, 'images/1.jpg');

insert into Ev_products (name, price, image, idUser)
values ('Tablette Samsung Galaxy Tab A8', 650000, 'images/1.jpg', 2),
       ('Housse de protection tablette', 30000, 'images/2.jpg', 2),
       ('Disque SSD Kingston 480GB', 210000, 'images/3.jpg', 3);
