PRAGMA foreign_keys = ON;

create table role
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle varchar(50) NOT NULL
);

insert into role (id, libelle)
values (1, 'admin'),
       (2, 'client');

create table user
(
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    idType INTEGER      NOT NULL,
    nom    varchar(200) NOT NULL,
    pwd    varchar(255) NOT NULL,
    cree_le INTEGER     NULL DEFAULT (strftime('%s', 'now')),
    FOREIGN KEY (idType) REFERENCES role (id)
);

CREATE INDEX IF NOT EXISTS idx_user_cree_le ON user (cree_le);

create table tentative_connexion
(
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nom            varchar(50) NOT NULL,
    ip             varchar(50) NOT NULL,
    date_tentative INTEGER     NOT NULL
);

create table Ev_products
(
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    name   varchar(255)   NOT NULL,
    price  DECIMAL(10, 2) NOT NULL CHECK (price > 0),
    image  varchar(255)   NOT NULL,
    idUser INTEGER        NULL,
    supprime_le INTEGER   NULL,
    cree_le INTEGER       NULL DEFAULT (strftime('%s', 'now')),
    FOREIGN KEY (idUser) REFERENCES user (id)
);

CREATE INDEX IF NOT EXISTS idx_products_cree_le ON Ev_products (cree_le);

CREATE TABLE IF NOT EXISTS auth_tokens
(
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    token_hash TEXT    NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    revoked_at INTEGER NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_auth_tokens_hash ON auth_tokens (token_hash);
CREATE INDEX IF NOT EXISTS idx_auth_tokens_expires ON auth_tokens (expires_at);
