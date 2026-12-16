<?php
declare(strict_types=1);

namespace VitaCalc\Evenements;

use PDO;
use PDOException;
use DomainException;
use Throwable;

/**
 * Modèle Inscription — CRUD complet via PDO/MySQL.
 *
 * Colonnes MySQL : id, dateInscription, idEvenement, prenom, nom, email, telephone
 */
class Registration
{
    /** Délai minimum (heures avant l'événement) pour qu'un participant annule lui-même. */
    public const CANCEL_DEADLINE_HOURS = 24;

    private const COLUMNS = 'id, dateInscription, idEvenement, prenom, nom, email, telephone, codeBillet, statutPresence, heureCheckin';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -------------------------------------------------------------------------
    // Helper privé
    // -------------------------------------------------------------------------

    /**
     * Normalise les clés BDD → clés frontend attendues par le JS.
     */
    private function normalize(array $row): array
    {
        return [
            'id'               => (int) $row['id'],
            'id_evenement'     => (int) $row['idEvenement'],
            'date_inscription' => $row['dateInscription'],
            'prenom'           => $row['prenom'],
            'nom'              => $row['nom'],
            'email'            => $row['email'],
            'telephone'        => $row['telephone'],
            'code_billet'      => $row['codeBillet'] !== null ? self::formatCode((string) $row['codeBillet']) : null,
            'presence'         => $row['statutPresence'] ?? 'inscrit',
            'heure_checkin'    => $row['heureCheckin'] ?? null,
        ];
    }

    // -------------------------------------------------------------------------
    // Billets (métier avancé : check-in par QR code)
    // -------------------------------------------------------------------------

    /** Code aléatoire non devinable : 12 caractères hexadécimaux (48 bits). */
    public static function newCode(): string
    {
        return strtoupper(bin2hex(random_bytes(6)));
    }

    /** « A1B2C3D4E5F6 » → « VC-A1B2-C3D4-E5F6 ». */
    public static function formatCode(string $code): string
    {
        return 'VC-' . implode('-', str_split(strtoupper($code), 4));
    }

    /** Accepte « VC-A1B2-C3D4-E5F6 », « a1b2c3d4e5f6 », etc. Retourne null si le format est invalide. */
    public static function cleanCode(string $input): ?string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
        if (str_starts_with($code, 'VC')) {
            $code = substr($code, 2);
        }
        return preg_match('/^[0-9A-F]{12}$/', $code) ? $code : null;
    }

    public function findByCode(string $input): ?array
    {
        $code = self::cleanCode($input);
        if ($code === null) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM Inscription WHERE codeBillet = ?');
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row !== false ? $this->normalize($row) : null;
    }

    /** Billets d'un utilisateur connecté (lien de compte, ou même e-mail), du plus récent au plus ancien. */
    public function forUser(?int $userId, string $email = ''): array
    {
        if ($userId === null && $email === '') {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM Inscription
             WHERE (idUtilisateur IS NOT NULL AND idUtilisateur = :u) OR (:m <> \'\' AND LOWER(email) = LOWER(:m2))
             ORDER BY id DESC'
        );
        $stmt->execute([':u' => $userId ?? 0, ':m' => $email, ':m2' => $email]);
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    /** Début de l'événement (timestamp) ou null. */
    private function eventStart(array $event): ?int
    {
        $ts = strtotime($event['date'] . ' ' . substr((string) $event['heure'], 0, 5));
        return $ts === false ? null : $ts;
    }

    /**
     * Le participant peut-il annuler lui-même ? [autorisé, raison, date limite (Y-m-d H:i)].
     * Règles : événement non annulé, pas encore commencé, participant pas déjà présent,
     * et au moins CANCEL_DEADLINE_HOURS heures avant le début.
     */
    public function cancellation(array $registration, array $event): array
    {
        $start = $this->eventStart($event);
        $limit = $start !== null ? date('Y-m-d H:i', $start - self::CANCEL_DEADLINE_HOURS * 3600) : null;
        if (!empty($event['annule'])) {
            return [false, 'Cet événement a été annulé par l’organisateur : aucune action nécessaire.', $limit];
        }
        if ($registration['presence'] === 'present') {
            return [false, 'Vous avez déjà été enregistré(e) à l’entrée.', $limit];
        }
        if ($start === null || time() >= $start) {
            return [false, 'L’événement a déjà commencé.', $limit];
        }
        if ($start - time() < self::CANCEL_DEADLINE_HOURS * 3600) {
            return [false, 'Annulation impossible à moins de ' . self::CANCEL_DEADLINE_HOURS . ' h de l’événement.', $limit];
        }
        return [true, '', $limit];
    }

    /** Historique des annulations (participant ou administrateur). */
    public function logCancellation(array $registration, string $origin): void
    {
        $this->db->prepare(
            'INSERT INTO Annulation (idEvenement, prenom, nom, email, codeBillet, origine) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $registration['id_evenement'], $registration['prenom'], $registration['nom'], $registration['email'],
            self::cleanCode((string) $registration['code_billet']), $origin,
        ]);
    }

    /**
     * Annulation par le participant : applique les règles, libère la place puis
     * inscrit automatiquement les premières personnes de la liste d'attente.
     * Retourne les personnes promues. DomainException si l'annulation est refusée.
     */
    public function cancelByParticipant(string $code): array
    {
        $registration = $this->findByCode($code);
        if ($registration === null) {
            throw new DomainException('Billet introuvable.');
        }
        $event = (new Event())->find($registration['id_evenement']);
        if ($event === null) {
            throw new DomainException('Événement introuvable.');
        }
        [$allowed, $reason] = $this->cancellation($registration, $event);
        if (!$allowed) {
            throw new DomainException($reason);
        }
        $this->logCancellation($registration, 'participant');
        $this->delete($registration['id']);
        return (new ListeAttente())->fillFreePlaces((int) $registration['id_evenement']);
    }

    /**
     * Check-in à l'entrée : valide le billet et passe le participant à « présent ».
     * Contrôles : billet connu, événement non annulé, bon jour, billet pas déjà utilisé.
     */
    public function checkIn(string $code): array
    {
        $registration = $this->findByCode($code);
        if ($registration === null) {
            throw new DomainException('Billet invalide : ce code n’existe pas.');
        }
        $event = (new Event())->find($registration['id_evenement']);
        if ($event === null || !empty($event['annule'])) {
            throw new DomainException('Événement annulé : ce billet n’est plus valable.');
        }
        if ($event['date'] !== date('Y-m-d')) {
            throw new DomainException('Check-in possible uniquement le jour de l’événement (' . date('d/m/Y', strtotime($event['date'])) . ').');
        }
        if ($registration['presence'] === 'present') {
            throw new DomainException('Billet déjà utilisé : ' . $registration['prenom'] . ' ' . $registration['nom']
                . ' est entré(e) à ' . date('H:i', strtotime((string) $registration['heure_checkin'])) . '.');
        }
        $stmt = $this->db->prepare(
            "UPDATE Inscription SET statutPresence = 'present', heureCheckin = NOW() WHERE id = ? AND statutPresence <> 'present'"
        );
        $stmt->execute([$registration['id']]);
        if ($stmt->rowCount() === 0) {
            throw new DomainException('Billet déjà utilisé.');
        }
        return $this->find($registration['id']);
    }

    /** Annule un check-in saisi par erreur. */
    public function undoCheckIn(int $id): ?array
    {
        $this->db->prepare("UPDATE Inscription SET statutPresence = 'inscrit', heureCheckin = NULL WHERE id = ?")->execute([$id]);
        return $this->find($id);
    }

    // -------------------------------------------------------------------------
    // CRUD public
    // -------------------------------------------------------------------------

    /**
     * Retourne toutes les inscriptions, triées par date décroissante.
     */
    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT ' . self::COLUMNS . '
             FROM Inscription
             ORDER BY dateInscription DESC, id DESC'
        );
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    /**
     * Retourne les inscriptions d'un événement précis.
     */
    public function forEvent(int|string $eventId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM Inscription
             WHERE idEvenement = ?
             ORDER BY dateInscription DESC'
        );
        $stmt->execute([(int) $eventId]);
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    /**
     * Retourne une inscription par son identifiant ou null.
     */
    public function find(int|string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM Inscription
             WHERE id = ?'
        );
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row !== false ? $this->normalize($row) : null;
    }

    /**
     * Crée une inscription et incrémente placesReservees atomiquement.
     * L'ApiController vérifie la capacité en amont ; on fait ici l'UPDATE + INSERT.
     */
    public function create(array $data): array
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            // Incrémente la place de manière atomique
            $upd = $this->db->prepare(
                'UPDATE Evenement
                 SET placesReservees = placesReservees + 1
                 WHERE id = :id AND placesReservees < capacite AND dateEvenement >= CURDATE() AND annule = 0'
            );
            $upd->execute([':id' => (int) $data['id_evenement']]);

            if ($upd->rowCount() === 0) {
                throw new DomainException('Cet événement est complet, annulé ou indisponible.');
            }

            $duplicate = $this->db->prepare('SELECT id FROM Inscription WHERE idEvenement = ? AND email = ?');
            $duplicate->execute([(int) $data['id_evenement'], trim((string) $data['email'])]);
            if ($duplicate->fetchColumn() !== false) {
                throw new DomainException('Cette adresse e-mail est déjà inscrite à cet événement.');
            }

            $stmt = $this->db->prepare(
                'INSERT INTO Inscription (dateInscription, idEvenement, prenom, nom, email, telephone, idUtilisateur, codeBillet)
                 VALUES (CURDATE(), :idEvenement, :prenom, :nom, :email, :telephone, :utilisateur, :billet)'
            );
            $stmt->execute([
                ':idEvenement' => (int) $data['id_evenement'],
                ':prenom'      => trim((string) $data['prenom']),
                ':nom'         => trim((string) $data['nom']),
                ':email'       => trim((string) $data['email']),
                ':telephone'   => trim((string) $data['telephone']),
                ':utilisateur' => isset($data['id_utilisateur']) ? (int) $data['id_utilisateur'] : null,
                ':billet'      => self::newCode(),
            ]);

            $newId = (int) $this->db->lastInsertId();
            $registration = $this->find($newId);
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $registration;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Met à jour les coordonnées d'une inscription (prenom, nom, email, telephone).
     * Retourne l'enregistrement mis à jour ou null si introuvable.
     */
    public function update(int|string $id, array $data): ?array
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return null;
        }

        $stmt = $this->db->prepare(
            'UPDATE Inscription
             SET prenom    = :prenom,
                 nom       = :nom,
                 email     = :email,
                 telephone = :telephone
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'        => (int) $id,
            ':prenom'    => $data['prenom']    ?? $existing['prenom'],
            ':nom'       => $data['nom']       ?? $existing['nom'],
            ':email'     => $data['email']     ?? $existing['email'],
            ':telephone' => $data['telephone'] ?? $existing['telephone'],
        ]);

        return $this->find($id);
    }

    /**
     * Supprime une inscription et décrémente placesReservees de l'événement lié.
     * Retourne true si supprimée.
     */
    public function delete(int|string $id): bool
    {
        $registration = $this->find($id);
        if ($registration === null) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM Inscription WHERE id = ?');
        $stmt->execute([(int) $id]);

        if ($stmt->rowCount() > 0) {
            // Décrémente la place libérée
            $this->db->prepare(
                'UPDATE Evenement
                 SET placesReservees = GREATEST(0, placesReservees - 1)
                 WHERE id = ?'
            )->execute([(int) $registration['id_evenement']]);
            return true;
        }
        return false;
    }

    /**
     * Supprime toutes les inscriptions d'un événement.
     * (Utile si la suppression cascade MySQL est désactivée.)
     */
    public function deleteForEvent(int|string $eventId): void
    {
        $this->db->prepare('DELETE FROM Inscription WHERE idEvenement = ?')
                 ->execute([(int) $eventId]);
    }
}
