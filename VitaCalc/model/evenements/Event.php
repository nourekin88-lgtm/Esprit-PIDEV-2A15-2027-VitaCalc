<?php
declare(strict_types=1);

namespace VitaCalc\Evenements;

use PDO;

/**
 * Modèle Evenement — CRUD complet via PDO/MySQL.
 *
 * Colonnes MySQL : id, titre, description, dateEvenement, heure, lieu,
 *                  categorie, capacite, prix, format, image, placesReservees
 *
 * Le modèle ajoute latitude/longitude à la volée (non stockés en BDD)
 * pour rester compatible avec le frontend cartographique Leaflet.
 */
class Event
{
    private PDO $db;

    /** Coordonnées approximatives des zones de Tunis. */
    private const DISTRICTS = [
        'Tunis'     => ['latitude' => 36.8065, 'longitude' => 10.1815],
        'Ariana'    => ['latitude' => 36.8625, 'longitude' => 10.1956],
        'La Soukra' => ['latitude' => 36.8842, 'longitude' => 10.2544],
        'La Marsa'  => ['latitude' => 36.8782, 'longitude' => 10.3247],
        'Ben Arous' => ['latitude' => 36.7536, 'longitude' => 10.2189],
        'En ligne'  => ['latitude' => null,    'longitude' => null],
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -------------------------------------------------------------------------
    // Helpers privés
    // -------------------------------------------------------------------------

    /**
     * Déduit la zone (district) depuis le champ lieu si format !== 'En ligne'.
     */
    private function inferDistrict(array $event): string
    {
        if (($event['format'] ?? '') === 'En ligne') {
            return 'En ligne';
        }
        $place = strtolower((string) ($event['lieu'] ?? ''));
        $map = [
            'ben arous' => 'Ben Arous',
            'la soukra' => 'La Soukra',
            'soukra'    => 'La Soukra',
            'ariana'    => 'Ariana',
            'la marsa'  => 'La Marsa',
        ];
        foreach ($map as $needle => $district) {
            if (str_contains($place, $needle)) {
                return $district;
            }
        }
        return 'Tunis';
    }

    /**
     * Pages de référence réelles (page principale de l'activité), utilisées quand
     * l'administrateur n'a renseigné aucune adresse officielle dans le formulaire.
     * Mot-clé cherché dans le titre (sans accents, en minuscules) => adresse.
     */
    /** Colonnes lues (avec moyenne et nombre d'avis, métier « Avis et notes »). */
    private const COLUMNS = 'id, titre, description, dateEvenement, heure, lieu,
        categorie, capacite, prix, format, image, lien, placesReservees,
        annule, motifAnnulation, dateAnnulation,
        (SELECT ROUND(AVG(note), 1) FROM Avis WHERE Avis.idEvenement = Evenement.id) AS noteMoyenne,
        (SELECT COUNT(*) FROM Avis WHERE Avis.idEvenement = Evenement.id) AS nbAvis';

    /** Durée supposée d'un événement (la base n'a pas d'heure de fin). */
    public const DUREE_HEURES = 3;

    /**
     * Métier avancé — statut automatique. Calculé à chaque lecture d'après l'annulation,
     * la date/heure et le taux de remplissage : [code, libellé].
     * Annulé › Terminé › En cours › Complet › Presque complet (≥ 80 %) › Ouvert.
     */
    public static function computeStatus(array $row): array
    {
        if (!empty($row['annule'])) {
            return ['annule', 'Annulé'];
        }
        $start = strtotime(substr((string) $row['date'], 0, 10) . ' ' . substr((string) ($row['heure'] ?? '00:00'), 0, 5));
        $now   = time();
        if ($start !== false) {
            if ($now >= $start + self::DUREE_HEURES * 3600) {
                return ['termine', 'Terminé'];
            }
            if ($now >= $start) {
                return ['en_cours', 'En cours'];
            }
        }
        $capacity = max(1, (int) $row['capacite']);
        $places   = (int) $row['placesReservees'];
        if ($places >= $capacity) {
            return ['complet', 'Complet'];
        }
        return $places / $capacity >= 0.8 ? ['presque_complet', 'Presque complet'] : ['ouvert', 'Ouvert'];
    }

    /** Annule (ou rétablit) un événement. */
    public function setCancelled(int $id, bool $cancel, string $reason = ''): ?array
    {
        $stmt = $this->db->prepare(
            'UPDATE Evenement SET annule = ?, motifAnnulation = ?, dateAnnulation = ? WHERE id = ?'
        );
        $stmt->execute([$cancel ? 1 : 0, $cancel ? mb_substr($reason, 0, 255) : null, $cancel ? date('Y-m-d H:i:s') : null, $id]);
        return $this->find($id);
    }

    private const ACTIVITY_LINKS = [
        'yoga'          => 'https://fr.wikipedia.org/wiki/Yoga',
        'meditation'    => 'https://fr.wikipedia.org/wiki/M%C3%A9ditation',
        'basket'        => 'https://fr.wikipedia.org/wiki/Basket-ball',
        'pilates'       => 'https://fr.wikipedia.org/wiki/Pilates',
        'etirement'     => 'https://fr.wikipedia.org/wiki/%C3%89tirement',
        'marche'        => 'https://www.who.int/fr/news-room/fact-sheets/detail/physical-activity',
        'cuisine'       => 'https://www.who.int/fr/news-room/fact-sheets/detail/healthy-diet',
        'nutrition'     => 'https://www.who.int/fr/news-room/fact-sheets/detail/healthy-diet',
    ];

    /** Adresse de la page principale de l'activité : lien saisi en administration, sinon page de référence. */
    private function activityLink(array $row): ?string
    {
        if (!empty($row['lien'])) {
            return $row['lien'];
        }
        $title = strtolower(strtr((string) ($row['titre'] ?? ''), [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'É' => 'e', 'È' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ô' => 'o', 'ç' => 'c',
        ]));
        foreach (self::ACTIVITY_LINKS as $keyword => $url) {
            if (str_contains($title, $keyword)) {
                return $url;
            }
        }
        return null;
    }

    /**
     * Ajoute zone, latitude et longitude à un tableau événement.
     * Normalise aussi les clés BDD → frontend (dateEvenement → date).
     */
    private function normalize(array $row): array
    {
        // Renommage dateEvenement → date pour le JS frontend
        if (isset($row['dateEvenement']) && !isset($row['date'])) {
            $row['date'] = $row['dateEvenement'];
            unset($row['dateEvenement']);
        }

        // Conversion types numériques
        $row['id']             = (int) $row['id'];
        $row['capacite']       = (int) $row['capacite'];
        $row['placesReservees'] = (int) $row['placesReservees'];
        $row['prix']           = (float) $row['prix'];
        $row['annule']         = !empty($row['annule']);
        $row['motifAnnulation'] = $row['motifAnnulation'] ?? null;
        $row['nbAvis']         = (int) ($row['nbAvis'] ?? 0);
        $row['noteMoyenne']    = $row['nbAvis'] > 0 ? (float) $row['noteMoyenne'] : null;

        $row['image'] = self::imagePath($row['image'] ?? '');
        $link = trim($row['lien'] ?? '');
        $row['lien'] = preg_match('#^https?://#i', $link) && filter_var($link, FILTER_VALIDATE_URL) ? $link : null;
        // Toujours renseigné quand l'activité est connue : sert aux pages publiques (le champ « lien » reste celui de l'admin).
        $row['lienActivite'] = $this->activityLink($row);

        [$row['statut'], $row['statutLabel']] = self::computeStatus($row);

        // Zone et coordonnées
        $zone = $this->inferDistrict($row);
        $row['zone']      = $zone;
        $row['latitude']  = self::DISTRICTS[$zone]['latitude']  ?? null;
        $row['longitude'] = self::DISTRICTS[$zone]['longitude'] ?? null;

        return $row;
    }

    // -------------------------------------------------------------------------
    // CRUD public
    // -------------------------------------------------------------------------

    /**
     * Retourne tous les événements, triés par date.
     */
    public static function imagePath(string $value): string
    {
        $value = preg_replace('#^Views/assets/img/events/#', 'assets/imges/evenements/', $value);
        if (preg_match('#\Aassets/imges/evenements/[a-zA-Z0-9-]+\.(?:jpg|png|webp|gif)\z#i', $value)
            && is_file(__DIR__ . '/../../' . $value)) {
            return $value;
        }
        return 'assets/imges/evenements/yoga-event.jpg';
    }

    public function dashboardOverview(): array
    {
        $counts = $this->db->query(
            "SELECT COUNT(*) AS total, COUNT(CASE WHEN dateEvenement >= CURDATE() THEN 1 END) AS upcoming,
                    (SELECT COUNT(*) FROM Inscription) AS registrations,
                    (SELECT COUNT(*) FROM ListeAttente WHERE statut = 'en_attente') AS waiting
             FROM Evenement"
        )->fetch();
        $nextEvents = $this->db->query(
            'SELECT id, titre, dateEvenement AS date, heure FROM Evenement
             WHERE dateEvenement >= CURDATE() ORDER BY dateEvenement, heure, id LIMIT 3'
        )->fetchAll();
        return ['counts' => array_map('intval', $counts), 'nextEvents' => $nextEvents];
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT ' . self::COLUMNS . '
             FROM Evenement
             ORDER BY dateEvenement ASC, heure ASC'
        );
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    /**
     * Retourne un événement par son identifiant ou null.
     */
    public function find(int|string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM Evenement
             WHERE id = ?'
        );
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row !== false ? $this->normalize($row) : null;
    }

    /**
     * Crée un événement et retourne l'enregistrement inséré.
     */
    public function create(array $data): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO Evenement
                (titre, description, dateEvenement, heure, lieu, categorie,
                 capacite, prix, format, image, lien, placesReservees)
             VALUES
                (:titre, :description, :dateEvenement, :heure, :lieu, :categorie,
                 :capacite, :prix, :format, :image, :lien, 0)'
        );
        $stmt->execute([
            ':titre'         => $data['titre'],
            ':description'   => $data['description'] ?? '',
            ':dateEvenement' => $data['date'],
            ':heure'         => $data['heure'],
            ':lieu'          => $data['lieu'],
            ':categorie'     => $data['categorie'],
            ':capacite'      => (int) $data['capacite'],
            ':prix'          => (float) ($data['prix'] ?? 0),
            ':format'        => $data['format'] ?? 'Présentiel',
            ':image'         => $data['image'] ?? 'assets/imges/evenements/yoga-event.jpg',
            ':lien'          => ($data['lien'] ?? '') !== '' ? $data['lien'] : null,
        ]);
        $newId = (int) $this->db->lastInsertId();
        return $this->find($newId);
    }

    /**
     * Met à jour un événement existant et retourne le résultat ou null si introuvable.
     */
    public function update(int|string $id, array $data): ?array
    {
        $existing = $this->find($id);
        if ($existing === null) {
            return null;
        }

        // On ne met à jour que les colonnes fournies, avec fallback sur l'existant
        $stmt = $this->db->prepare(
            'UPDATE Evenement
             SET titre          = :titre,
                 description    = :description,
                 dateEvenement  = :dateEvenement,
                 heure          = :heure,
                 lieu           = :lieu,
                 categorie      = :categorie,
                 capacite       = :capacite,
                 prix           = :prix,
                 format         = :format,
                 image          = :image,
                 lien           = :lien,
                 placesReservees = :placesReservees
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'              => (int) $id,
            ':titre'           => $data['titre']           ?? $existing['titre'],
            ':description'     => $data['description']     ?? $existing['description'],
            ':dateEvenement'   => $data['date']            ?? $existing['date'],
            ':heure'           => $data['heure']           ?? $existing['heure'],
            ':lieu'            => $data['lieu']            ?? $existing['lieu'],
            ':categorie'       => $data['categorie']       ?? $existing['categorie'],
            ':capacite'        => (int) ($data['capacite']       ?? $existing['capacite']),
            ':prix'            => (float) ($data['prix']          ?? $existing['prix']),
            ':format'          => $data['format']          ?? $existing['format'],
            ':image'           => $data['image']           ?? $existing['image'],
            ':lien'            => array_key_exists('lien', $data)
                                    ? (($data['lien'] ?? '') !== '' ? $data['lien'] : null)
                                    : ($existing['lien'] ?? null),
            ':placesReservees' => (int) ($data['placesReservees'] ?? $existing['placesReservees']),
        ]);

        return $this->find($id);
    }

    /**
     * Incrémente placesReservees de 1 de manière atomique.
     * Retourne false si l'événement est complet ou introuvable.
     */
    public function incrementPlaces(int|string $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE Evenement
             SET placesReservees = placesReservees + 1
             WHERE id = :id AND placesReservees < capacite'
        );
        $stmt->execute([':id' => (int) $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Supprime un événement et retourne true si la suppression a eu lieu.
     * Les inscriptions associées sont supprimées en cascade par la FK MySQL.
     */
    public function delete(int|string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM Evenement WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }
}
