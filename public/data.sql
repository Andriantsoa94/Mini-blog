create table user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idType INTEGER NOT NULL,
    nom varchar(50) NOT NULL,
    pwd varchar(255) NOT NULL,
    FOREIGN KEY (idType) REFERENCES role(id)
);

create table role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle varchar(50) NOT NULL
);