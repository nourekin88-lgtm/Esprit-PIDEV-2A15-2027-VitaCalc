<?php
declare(strict_types=1);

namespace VitaCalc\Evenements;

use DomainException;
use PDO;

/**
 * Métier simple — « Avis et notes ».
 * Un participant connecté note un événement (1 à 5 étoiles) et peut laisser un commentaire.
 * Règles : un seul avis par personne et par événement (un nouvel envoi le remplace),
 * réservé aux inscrits, une fois l'événement commencé, et jamais sur un événement annulé.
 */
class Avis
{
    public const MAX_COMMENT = 500;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    private function normalize(array $row, ?int $currentUser = null): array
    {
        return [
            'id'           => (int) $row['id'],
            'id_evenement' => (int) $row['idEvenement'],
            'auteur'       => $row['auteur'],
            'note'         => (int) $row['note'],
            'commentaire'  => $row['commentaire'],
            'date'         => $row['dateAvis'],
            'mien'         => $currentUser !== null && (int) $row['idUtilisateur'] === $currentUser,
            'titre'        => $row['titre'] ?? null,
        ];
    }

    /** Avis d'un événement, du plus récent au plus ancien. */
    public function forEvent(int $eventId, ?int $currentUser = null): array
    {
        $stmt = $this->db->prepare('SELECT * FROM Avis WHERE idEvenement = ? ORDER BY dateAvis DESC, id DESC');
        $stmt->execute([$eventId]);
        return array_map(fn (array $row): array => $this->normalize($row, $currentUser), $stmt->fetchAll());
    }

    /** Tous les avis avec le titre de l'événement (administration). */
    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT a.*, e.titre FROM Avis a JOIN Evenement e ON e.id = a.idEvenement ORDER BY a.dateAvis DESC, a.id DESC'
        );
        return array_map(fn (array $row): array => $this->normalize($row), $stmt->fetchAll());
    }

    /** Moyenne, nombre d'avis et répartition par note. */
    public function summary(int $eventId): array
    {
        $stmt = $this->db->prepare('SELECT note, COUNT(*) AS n FROM Avis WHERE idEvenement = ? GROUP BY note');
        $stmt->execute([$eventId]);
        $distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        foreach ($stmt->fetchAll() as $row) {
            $distribution[(int) $row['note']] = (int) $row['n'];
        }
        $total = array_sum($distribution);
        $sum   = 0;
        foreach ($distribution as $note => $n) {
            $sum += $note * $n;
        }
        return [
            'moyenne'     => $total > 0 ? round($sum / $total, 1) : null,
            'total'       => $total,
            'repartition' => $distribution,
        ];
    }

    /**
     * Cette personne peut-elle donner son avis ? [autorisé, raison].
     * $user : ['id' => int, 'email' => string] pour un client connecté, null sinon.
     */
    public function canReview(array $event, ?array $user): array
    {
        if ($user === null) {
            return [false, 'Seuls les participants connectés peuvent donner leur avis.'];
        }
        if (!empty($event['annule'])) {
            return [false, 'Cet événement a été annulé : les avis sont fermés.'];
        }
        if (in_array($event['statut'], ['ouvert', 'presque_complet', 'complet'], true)) {
            return [false, 'Les avis ouvrent dès le début de l’événement.'];
        }
        $registered = $this->db->prepare(
            'SELECT COUNT(*) FROM Inscription
             WHERE idEvenement = :e AND ((idUtilisateur IS NOT NULL AND idUtilisateur = :u) OR (:m <> \'\' AND LOWER(email) = LOWER(:m2)))'
        );
        $registered->execute([':e' => $event['id'], ':u' => $user['id'], ':m' => $user['email'], ':m2' => $user['email']]);
        if ((int) $registered->fetchColumn() === 0) {
            return [false, 'Seules les personnes inscrites à cet événement peuvent donner leur avis.'];
        }
        return [true, ''];
    }

    public function mine(int $eventId, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Avis WHERE idEvenement = ? AND idUtilisateur = ?');
        $stmt->execute([$eventId, $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $this->normalize($row, $userId) : null;
    }

    /** Crée ou remplace l'avis de l'utilisateur pour cet événement. */
    public function save(int $eventId, int $userId, string $author, int $note, string $comment): array
    {
        if ($note < 1 || $note > 5) {
            throw new DomainException('La note doit être comprise entre 1 et 5 étoiles.');
        }
        $comment = trim(preg_replace('/\s+/u', ' ', $comment) ?? '');
        if (mb_strlen($comment) > self::MAX_COMMENT) {
            throw new DomainException('Le commentaire ne peut pas dépasser ' . self::MAX_COMMENT . ' caractères.');
        }
        $this->db->prepare(
            'INSERT INTO Avis (idEvenement, idUtilisateur, auteur, note, commentaire)
             VALUES (:e, :u, :a, :n, :c)
             ON DUPLICATE KEY UPDATE auteur = VALUES(auteur), note = VALUES(note), commentaire = VALUES(commentaire), dateAvis = NOW()'
        )->execute([':e' => $eventId, ':u' => $userId, ':a' => $author, ':n' => $note, ':c' => $comment]);
        return $this->mine($eventId, $userId);
    }

    /** Supprime un avis : le sien (utilisateur) ou n'importe lequel (administrateur, $userId = null). */
    public function delete(int $id, ?int $userId): bool
    {
        if ($userId === null) {
            $stmt = $this->db->prepare('DELETE FROM Avis WHERE id = ?');
            $stmt->execute([$id]);
        } else {
            $stmt = $this->db->prepare('DELETE FROM Avis WHERE id = ? AND idUtilisateur = ?');
            $stmt->execute([$id, $userId]);
        }
        return $stmt->rowCount() > 0;
    }
}
