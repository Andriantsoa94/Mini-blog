PRAGMA foreign_keys = ON;

create table role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle varchar(50) NOT NULL
);

-- Rôles : doivent correspondre à app/utils/Role.php
insert into role (id, libelle) values (1, 'admin'), (2, 'client');

create table user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idType INTEGER NOT NULL,
    nom varchar(50) NOT NULL UNIQUE,
    pwd varchar(255) NOT NULL,
    FOREIGN KEY (idType) REFERENCES role(id)
);

create table tentative_connexion (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom varchar(50) NOT NULL,
    ip varchar(45) NOT NULL,
    date_tentative INTEGER NOT NULL
);
