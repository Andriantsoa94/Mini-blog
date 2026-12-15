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
    email  varchar(200) NULL,
    email_verified_at INTEGER NULL,
    pending_email varchar(200) NULL,
    pwd    varchar(255) NOT NULL,
    cree_le INTEGER     NULL,
    deleted_at INTEGER  NULL,
    FOREIGN KEY (idType) REFERENCES role (id)
);

CREATE INDEX IF NOT EXISTS idx_user_cree_le ON user (cree_le);

-- Une adresse e-mail par compte actif (sans tenir compte de la casse) ; les comptes sans e-mail ou supprimés sont ignorés.
CREATE UNIQUE INDEX IF NOT EXISTS idx_user_email_unique ON user (lower(email))
    WHERE email IS NOT NULL AND deleted_at IS NULL;

create table tentative_connexion
(
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nom            varchar(50) NOT NULL,
    ip             varchar(50) NOT NULL,
    date_tentative INTEGER     NOT NULL
);

create table category
(
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom varchar(50) NOT NULL UNIQUE,
    deleted_at INTEGER NULL
);

create table Ev_products
(
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    name   varchar(255)   NOT NULL,
    price  DECIMAL(10, 2) NOT NULL CHECK (price > 0),
    image  varchar(255)   NOT NULL,
    idUser INTEGER        NULL,
    idCategory INTEGER    NULL,
    cree_le    INTEGER    NULL,
    deleted_at INTEGER    NULL,
    FOREIGN KEY (idUser) REFERENCES user (id),
    FOREIGN KEY (idCategory) REFERENCES category (id)
);

create table "Order"
(
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    idUser     INTEGER        NOT NULL,
    status     varchar(20)    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    total      DECIMAL(10, 2) NOT NULL DEFAULT 0,
    created_at INTEGER        NOT NULL,
    deleted_at INTEGER        NULL,
    FOREIGN KEY (idUser) REFERENCES user (id) ON DELETE RESTRICT
);

CREATE TABLE commandes (
                           id       INTEGER PRIMARY KEY AUTOINCREMENT,
                           client   TEXT NOT NULL,
                           montant  INTEGER NOT NULL,       -- en Ariary
                           statut   TEXT NOT NULL DEFAULT 'en_attente',
                           date_cmd TEXT NOT NULL           -- 'AAAA-MM-JJ'
);

create table OrderLine
(
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    idOrder    INTEGER        NOT NULL,
    idProduct  INTEGER        NULL,
    quantity   INTEGER        NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price > 0),
    FOREIGN KEY (idOrder) REFERENCES "Order" (id) ON DELETE CASCADE,
    FOREIGN KEY (idProduct) REFERENCES Ev_products (id) ON DELETE SET NULL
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

CREATE TABLE IF NOT EXISTS journal
(
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NULL,
    user_nom   VARCHAR(200) NULL,
    action     VARCHAR(30)  NOT NULL,
    cible_type VARCHAR(20)  NOT NULL,
    cible_id   INTEGER      NULL,
    cible_nom  VARCHAR(255) NULL,
    cree_le    INTEGER      NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_journal_cree_le ON journal (cree_le);

CREATE TABLE IF NOT EXISTS email_verification
(
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    token_hash TEXT    NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    used_at    INTEGER NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user (id)
);

CREATE INDEX IF NOT EXISTS idx_email_verification_user ON email_verification (user_id);

CREATE TABLE IF NOT EXISTS password_reset
(
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    token_hash TEXT    NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    used_at    INTEGER NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user (id)
);

CREATE INDEX IF NOT EXISTS idx_password_reset_user ON password_reset (user_id);

-- Historique des statuts de commande : qui a changé le statut, de quoi vers quoi, et quand
CREATE TABLE IF NOT EXISTS order_status_history
(
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    idOrder        INTEGER     NOT NULL,
    ancien_statut  VARCHAR(20) NULL,
    nouveau_statut VARCHAR(20) NOT NULL,
    user_id        INTEGER     NULL,
    cree_le        INTEGER     NOT NULL,
    FOREIGN KEY (idOrder) REFERENCES "Order" (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_order_status_history_order ON order_status_history (idOrder);

CREATE TABLE IF NOT EXISTS reset_demande
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    email   TEXT    NOT NULL,
    ip      TEXT    NOT NULL,
    cree_le INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_reset_demande_email ON reset_demande (email, cree_le);

CREATE TABLE IF NOT EXISTS UserPreference
(
    user_id       INTEGER    PRIMARY KEY,
    langue        VARCHAR(2) NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER    NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    modifie_le    INTEGER    NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
);
