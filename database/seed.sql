insert into category (id, nom)
values (1, 'Audio'),
       (2, 'Informatique'),
       (3, 'Téléphonie'),
       (4, 'Accessoires');

-- Comptes de démonstration
-- admin / admin1234   alice / alice1234   bob / bob12345   carol / carol1234 (non vérifiée)

insert into user (id, idType, nom, pwd)
values (1, 1, 'admin', '$2y$10$n7ZB/JEZg7R8.LCDfnIHwOZ4lP5uBYOUVMcEz42K.qeo4pk6o49iq'),
       (2, 2, 'alice', '$2y$10$4Kx/asPizon79OsJRtxVtuhsC8afVTP/RJ6CfDqr/CYJ.XRHu01lm'),
       (3, 2, 'bob',   '$2y$10$yPjSPS.Elxt6u6wVLcljY.79FI6KXldwLNyimgqiKYiVh.pgvMpEG');

insert into Ev_products (name, price, image, idCategory, stock)
values ('Casque Bluetooth JBL Tune 510BT', 145000, 'images/1.jpg', 1, 12),
       ('Souris Gamer Logitech G203', 85000, 'images/2.jpg', 2, 3),
       ('Clavier Mécanique Redragon K552', 180000, 'images/3.jpg', 2, 25),
       ('Power Bank Xiaomi 20000mAh', 120000, 'images/1.jpg', 3, 0),
       ('Écouteurs Sans Fil Xiaomi Redmi Buds 3', 135000, 'images/2.jpg', 1, 8),
       ('Support Téléphone Ajustable', 25000, 'images/3.jpg', 4, 5),
       ('Chargeur Rapide USB-C 33W', 45000, 'images/1.jpg', 3, 40),
       ('Carte Mémoire SanDisk 64GB', 60000, 'images/2.jpg', 2, 2),
       ('Webcam HD 1080p', 155000, 'images/3.jpg', 2, 15),
       ('Mini Haut-parleur Bluetooth', 95000, 'images/1.jpg', 1, 30);

insert into Ev_products (name, price, image, idUser, idCategory, stock)
values ('Tablette Samsung Galaxy Tab A8', 650000, 'images/1.jpg', 2, 3, 10),
       ('Housse de protection tablette', 30000, 'images/2.jpg', 2, 4, 4),
       ('Disque SSD Kingston 480GB', 210000, 'images/3.jpg', 3, 2, 9);

-- Une commande validée d'alice (prix unitaires copiés, total = 2 x 210000 + 45000)
insert into "Order" (id, idUser, status, total, created_at)
values (1, 2, 'validated', 465000, strftime('%s', 'now'));

insert into OrderLine (idOrder, idProduct, quantity, unit_price)
values (1, 13, 2, 210000),
       (1, 7, 1, 45000);

insert into order_status_history (idOrder, ancien_statut, nouveau_statut, user_id, cree_le)
values (1, 'draft', 'validated', 2, strftime('%s', 'now'));

-- Une commande de l'admin validée il y a 10 jours : sert à la démonstration de l'alerte « commande en retard ».
-- (Volontairement pas à bob ni à alice : tests/verifier-corbeille.php compte leurs commandes.)
insert into "Order" (id, idUser, status, total, created_at)
values (2, 1, 'validated', 85000, strftime('%s', 'now', '-10 days'));

insert into OrderLine (idOrder, idProduct, quantity, unit_price)
values (2, 2, 1, 85000);

insert into order_status_history (idOrder, ancien_statut, nouveau_statut, user_id, cree_le)
values (2, 'draft', 'validated', 1, strftime('%s', 'now', '-10 days'));

-- Comptes de démonstration : adresses considérées comme vérifiées
update user set email_verified_at = strftime('%s', 'now') where id in (1, 2, 3);

-- carol / carol1234 : adresse non vérifiée (démonstration de l'accès limité et du renvoi du lien)
insert into user (id, idType, nom, email, pwd, cree_le)
values (4, 2, 'carol', 'carol@evarotra.test', '$2y$10$GwZnhZxrAbbEBymroeIP7.v0x8NJpQY24bZFEZNvN2fZOcfHbQACC', strftime('%s', 'now'));

-- Adresses e-mail de démonstration (domaine .test, réservé)
update user set email = 'admin@evarotra.test' where id = 1;
update user set email = 'alice@evarotra.test' where id = 2;
update user set email = 'bob@evarotra.test' where id = 3;
