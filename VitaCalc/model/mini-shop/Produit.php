<?php
class Produit
{
    /** Catégories de la boutique : clé => [libellé, icône, texte d'accroche]. */
    public const CATEGORIES = [
        'proteines' => ['Protéines', 'egg', 'Pour récupérer et construire du muscle'],
        'complements' => ['Compléments alimentaires', 'leaf', 'Vitamines, minéraux et bien-être au quotidien'],
        'equipements' => ['Équipements de sport', 'dumbbell', 'Tout le matériel pour s’entraîner'],
    ];

    private PDO $db;

    /** Catégorie d'un produit d'après son nom (anciens produits sans catégorie). */
    public static function categoryFor(string $name): string
    {
        $text = strtolower(strtr($name, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'É' => 'e', 'ç' => 'c', 'ï' => 'i', 'î' => 'i', 'ô' => 'o']));
        foreach ([
            'proteines' => ['whey', 'isolat', 'casein', 'gainer', 'prot', 'barre'],
            'complements' => ['vitamine', 'omega', 'magnesium', 'zinc', 'collagene', 'creatine', 'bcaa', 'complement', 'capsule'],
        ] as $category => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    return $category;
                }
            }
        }
        return 'equipements';
    }

    public function __construct(PDO $db) { $this->db = $db; }

    public function getAll(): array
    {
        return $this->db->query("SELECT * FROM produit ORDER BY id_produit DESC")->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $q = $this->db->prepare("SELECT * FROM produit WHERE id_produit = ?");
        $q->execute([$id]);
        $row = $q->fetch();
        return $row ?: null;
    }

    public function create(string $nom, string $description, float $prix, int $stock, string $categorie = ''): bool
    {
        $q = $this->db->prepare("INSERT INTO produit(nom, description, prix, quantite_stock, categorie) VALUES(?,?,?,?,?)");
        return $q->execute([$nom, $description, $prix, $stock, isset(self::CATEGORIES[$categorie]) ? $categorie : self::categoryFor($nom)]);
    }

    public function update(int $id, string $nom, string $description, float $prix, int $stock, string $categorie = ''): bool
    {
        $q = $this->db->prepare("UPDATE produit SET nom=?, description=?, prix=?, quantite_stock=?, categorie=? WHERE id_produit=?");
        return $q->execute([$nom, $description, $prix, $stock, isset(self::CATEGORIES[$categorie]) ? $categorie : self::categoryFor($nom), $id]);
    }

    public function delete(int $id): bool
    {
        $q = $this->db->prepare("DELETE FROM produit WHERE id_produit=?");
        $q->execute([$id]);
        return $q->rowCount() > 0;
    }

    public function validate(string $nom, string $prix, string $stock): array
    {
        $errors = [];
        if (trim($nom) === '') $errors[] = "Le nom du produit est obligatoire.";
        if (!is_numeric($prix) || (float)$prix < 0) $errors[] = "Le prix doit être un nombre positif ou nul.";
        if (filter_var($stock, FILTER_VALIDATE_INT) === false || (int)$stock < 0) $errors[] = "Le stock doit être un entier positif ou nul.";
        return $errors;
    }
}
