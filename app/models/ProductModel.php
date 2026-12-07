<?php

namespace app\models;

use Flight;
use PDO;

class ProductModel
{
    private $db;

    /** Tris autorisés : clé dans l'URL => colonne SQL. */
    public const TRIS = ['recent' => 'p.id', 'nom' => 'p.name', 'prix' => 'p.price'];

    /**
     * Colonnes listées explicitement (jamais SELECT *) : une colonne ajoutée plus
     * tard dans la table ne se retrouve pas exposée sans qu'on l'ait décidé.
     * Produit + nom du vendeur en UNE requête (jointure) : pas une requête
     * supplémentaire par produit pour aller chercher son vendeur (problème N+1).
     */
    private const SELECT = "SELECT p.id, p.name, p.price, p.image, p.idUser, COALESCE(u.nom, 'E-Varotra') AS vendeur
        FROM Ev_products p
        LEFT JOIN user u ON u.id = p.idUser";

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Une page de produits + le nombre total : on ne charge jamais toute la table.
     * Le tri est fait par la base AVANT la pagination : il porte sur tous les produits.
     * @return array{items: array<int,array<string,mixed>>, total: int}
     */
    public function rechercher(array $criteres, int $parPage): array
    {
        // Liste blanche : la colonne ne vient jamais directement de l'URL
        $colonne = self::TRIS[$criteres['tri'] ?? 'recent'] ?? 'p.id';
        $sens = ($criteres['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, (int)($criteres['page'] ?? 1));

        [$where, $params] = self::conditions($criteres);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM Ev_products p $where");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            self::SELECT . " $where ORDER BY $colonne $sens, p.id $sens LIMIT :limite OFFSET :decalage"
        );
        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    /** Clause WHERE commune au comptage et à la page : le total reste cohérent. */
    private static function conditions(array $criteres): array
    {
        $where = [];
        $params = [];

        $q = trim((string)($criteres['q'] ?? ''));
        if ($q !== '') {
            // % et _ tapés par l'utilisateur sont cherchés tels quels
            $where[] = "p.name LIKE :q ESCAPE '!'";
            $params[':q'] = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        if (($criteres['prix_min'] ?? null) !== null) {
            $where[] = 'p.price >= :prix_min';
            $params[':prix_min'] = $criteres['prix_min'];
        }
        if (($criteres['prix_max'] ?? null) !== null) {
            $where[] = 'p.price <= :prix_max';
            $params[':prix_max'] = $criteres['prix_max'];
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    /** Tous les produits avec leur vendeur (gestion par l'administrateur). */
    public function getAll(): array
    {
        return $this->db->query(self::SELECT . " ORDER BY p.name")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUser($idUser)
    {
        $stmt = $this->db->prepare("SELECT id, name, price, image, idUser FROM Ev_products WHERE idUser = :idUser ORDER BY name");
        $stmt->bindValue(':idUser', (int)$idUser, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduct($id)
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE p.id = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product;
    }

    /**
     * Autres produits du même vendeur : une seule requête pour tout le bloc.
     * (idUser NULL = produits de la boutique)
     */
    public function autresDuVendeur(array $product, int $limite = 4): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . " WHERE p.id <> :id AND p.idUser IS :idUser ORDER BY p.id DESC LIMIT :limite"
        );
        $stmt->bindValue(':id', (int)$product['id'], PDO::PARAM_INT);
        $stmt->bindValue(':idUser', $product['idUser'], $product['idUser'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($name, $price, $image, $idUser)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO Ev_products (name, price, image, idUser) VALUES (:name, :price, :image, :idUser)"
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':idUser', (int)$idUser, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function update($id, $name, $price, $image)
    {
        $stmt = $this->db->prepare(
            "UPDATE Ev_products SET name = :name, price = :price, image = :image WHERE id = :id"
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM Ev_products WHERE id = :id");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
