<?php
declare(strict_types=1);

class CategorieConseil
{
    public function __construct(
        public ?int $id = null,
        public string $nom = '',
        public ?string $description = null
    ) {}

    /** @return CategorieConseil[] */
    public static function all(): array
    {
        $rows = database('vitacalc_conseils')
            ->query('SELECT id, nom, description FROM categorie_conseil ORDER BY id')
            ->fetchAll();
        return array_map(fn($r) => new self((int) $r['id'], $r['nom'], $r['description']), $rows);
    }

    public static function find(int $id): ?self
    {
        $st = database('vitacalc_conseils')->prepare('SELECT id, nom, description FROM categorie_conseil WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? new self((int) $r['id'], $r['nom'], $r['description']) : null;
    }

        // C : Create
    public function ajouter(): void
    {
        $db = database('vitacalc_conseils');
        $db->prepare('INSERT INTO categorie_conseil (nom, description) VALUES (?, ?)')
           ->execute([$this->nom, $this->description]);
        $this->id = (int) $db->lastInsertId();
    }

    // U : Update
    public function modifier(): void
    {
        database('vitacalc_conseils')
            ->prepare('UPDATE categorie_conseil SET nom = ?, description = ? WHERE id = ?')
            ->execute([$this->nom, $this->description, $this->id]);
    }

    /** Ajoute ou modifie selon que la catégorie a déjà un id. */
    public function save(): void
    {
        $this->id === null ? $this->ajouter() : $this->modifier();
    }

    // R : Read
    public static function lister(): array { return self::all(); }
    public static function consulter(int $id): ?self { return self::find($id); }

    // D : Delete
    public static function supprimer(int $id): void { self::delete($id); }

    /** Refusé par la base si la catégorie contient encore des conseils (ON DELETE RESTRICT). */
    public static function delete(int $id): void
    {
        database('vitacalc_conseils')->prepare('DELETE FROM categorie_conseil WHERE id = ?')->execute([$id]);
    }

    public static function count(): int
    {
        return (int) database('vitacalc_conseils')->query('SELECT COUNT(*) FROM categorie_conseil')->fetchColumn();
    }

    public static function nombreConseils(int $id): int
    {
        $st = database('vitacalc_conseils')->prepare('SELECT COUNT(*) FROM conseil WHERE id_categorie = ?');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    /** Catégories avec le nombre de conseils qu'elles contiennent. */
    public static function avecNombre(): array
    {
        return database('vitacalc_conseils')->query(
            'SELECT k.id, k.nom, k.description, COUNT(c.id) AS nb
             FROM categorie_conseil k LEFT JOIN conseil c ON c.id_categorie = k.id
             GROUP BY k.id, k.nom, k.description ORDER BY k.id'
        )->fetchAll();
    }
}
