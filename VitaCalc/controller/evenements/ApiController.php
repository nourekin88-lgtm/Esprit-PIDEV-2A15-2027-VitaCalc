<?php
declare(strict_types=1);

namespace VitaCalc\Evenements;

use DateTimeImmutable;
use DomainException;

class ApiController
{
    private Event $events;
    private Registration $registrations;
    private ListeAttente $waitlist;
    private Favorite $favorites;
    private Avis $avis;

    public function __construct()
    {
        $this->events        = new Event();
        $this->registrations = new Registration();
        $this->waitlist      = new ListeAttente();
        $this->favorites     = new Favorite();
        $this->avis          = new Avis();
    }

    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $resource = \input($_GET, 'resource');
        $method   = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $id       = \recordId();
        $body     = json_decode(file_get_contents('php://input') ?: '{}', true);
        $body     = is_array($body) ? $body : [];

        $readOnly = $method === 'GET';
        $adminOnly = match ($resource) {
            'events' => !$readOnly,
            'registrations' => $method !== 'POST',
            'waitlist' => !($readOnly && ($_GET['view'] ?? '') === 'counts')
                && !($method === 'POST' && ($body['action'] ?? '') !== 'promote'),
            // Billets : lecture / annulation pour tout visiteur connecté ; check-in réservé à l'administration.
            'billets' => $method === 'POST' && in_array($body['action'] ?? '', ['checkin', 'undo'], true),
            // Avis : la liste complète (sans événement ciblé) est réservée à l'administration.
            'avis' => $readOnly && !isset($_GET['event']),
            'upload' => true,
            default => false,
        };
        if ($adminOnly && !\isAdmin()) {
            $this->respond(['error' => 'Accès réservé à l’administration.'], 403);
        }
        if (!$readOnly && (!isset($_SESSION['nutrition_csrf'])
                || !hash_equals(\csrfToken(), \input($_SERVER, 'HTTP_X_CSRF_TOKEN')))) {
            $this->respond(['error' => 'Session expirée. Actualisez la page puis réessayez.'], 403);
        }
        if (!$adminOnly && $method === 'POST' && in_array($resource, ['registrations', 'waitlist'], true)
            && ($body['consent'] ?? false) !== true) {
            $this->respond(['error' => 'Veuillez confirmer votre accord dans le formulaire.'], 422);
        }

        try {
            if ($resource === 'events') {
                $this->handleEvents($method, $id, $body);
            } elseif ($resource === 'registrations') {
                $this->handleRegistrations($method, $id, $body);
            } elseif ($resource === 'favorites') {
                $this->handleFavorites($method, $id, $body);
            } elseif ($resource === 'waitlist') {
                $this->handleWaitlist($method, $id, $body);
            } elseif ($resource === 'billets') {
                $this->handleTickets($method, $body);
            } elseif ($resource === 'avis') {
                $this->handleAvis($method, $id, $body);
            } elseif ($resource === 'stats' && $readOnly) {
                $count = Database::getInstance()->query('SELECT COUNT(*) FROM Inscription')->fetchColumn();
                $this->respond(['registrationCount' => (int) $count]);
            } elseif ($resource === 'upload') {
                (new UploadController())->handle();
            } else {
                $this->respond(['error' => 'Ressource inconnue.'], 404);
            }
        } catch (DomainException $e) {
            $this->respond(['error' => $e->getMessage()], 409);
        }
    }

    // -------------------------------------------------------------------------
    // Événements
    // -------------------------------------------------------------------------

    private function handleEvents(string $method, ?int $id, array $body): void
    {
        if ($method === 'GET') {
            if ($id !== null) {
                $event = $this->events->find($id);
                $event
                    ? $this->respond($event)
                    : $this->respond(['error' => 'Événement introuvable.'], 404);
            }
            $this->respond($this->events->all());
        }

        if ($method === 'POST' && in_array($body['action'] ?? '', ['cancel', 'restore'], true)) {
            if ($id === null || !$this->events->find($id)) {
                $this->respond(['error' => 'Événement introuvable.'], 404);
            }
            if ($body['action'] === 'cancel') {
                $reason = trim((string) ($body['motif'] ?? ''));
                if ($reason === '') {
                    $this->respond(['error' => 'Indiquez le motif de l’annulation : il sera communiqué aux inscrits.'], 422);
                }
                $event = $this->events->setCancelled($id, true, $reason);
                // Inscrits à prévenir (aucun envoi automatique : l'admin dispose de la liste).
                $event['inscrits'] = array_map(
                    static fn (array $r): array => ['nom' => $r['prenom'] . ' ' . $r['nom'], 'email' => $r['email']],
                    $this->registrations->forEvent($id)
                );
            } else {
                $event = $this->events->setCancelled($id, false);
            }
            $this->respond($event);
        }

        if ($method === 'POST') {
            $data  = $this->validateEvent($body);
            $event = $this->events->create($data);
            $this->respond($event, 201);
        }

        if ($method === 'PUT') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            $data    = $this->validateEvent($body);
            $updated = $this->events->update($id, $data);
            if ($updated) {
                // Capacité augmentée : les personnes en attente prennent les places libérées.
                $promoted = $this->waitlist->fillFreePlaces($id);
                if ($promoted) {
                    $updated = $this->events->find($id);
                    $updated['promues'] = count($promoted);
                }
            }
            $updated
                ? $this->respond($updated)
                : $this->respond(['error' => 'Événement introuvable.'], 404);
        }

        if ($method === 'DELETE') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            $this->events->delete($id)
                ? $this->respond(['ok' => true])
                : $this->respond(['error' => 'Événement introuvable.'], 404);
        }

        $this->respond(['error' => 'Méthode non autorisée.'], 405);
    }

    // -------------------------------------------------------------------------
    // Inscriptions
    // -------------------------------------------------------------------------

    private function handleRegistrations(string $method, ?int $id, array $body): void
    {
        if ($method === 'GET') {
            if ($id !== null) {
                $reg = $this->registrations->find($id);
                $reg
                    ? $this->respond($reg)
                    : $this->respond(['error' => 'Inscription introuvable.'], 404);
            }
            $this->respond($this->registrations->all());
        }

        if ($method === 'POST') {
            $this->validateRegistration($body);

            $event = $this->events->find((int) $body['id_evenement']);
            if (!$event) {
                $this->respond(['error' => 'Événement introuvable.'], 404);
            }

            if (!empty($event['annule'])) {
                $this->respond(['error' => 'Cet événement a été annulé : les inscriptions sont fermées.'], 409);
            }
            if (in_array($event['statut'], ['en_cours', 'termine'], true)) {
                $this->respond(['error' => 'Les inscriptions sont closes : l’événement a commencé ou est terminé.'], 409);
            }

            // Vérification capacité avant insertion
            if ((int) $event['placesReservees'] >= (int) $event['capacite']) {
                $this->respond(['error' => 'Cet événement est complet. Vous pouvez rejoindre la liste d’attente.', 'waitlist_available' => true], 409);
            }

            $reg = $this->registrations->create([
                'id_evenement' => $event['id'],
                'prenom'       => trim((string) $body['prenom']),
                'nom'          => trim((string) $body['nom']),
                'email'        => trim((string) $body['email']),
                'telephone'    => trim((string) $body['telephone']),
                'id_utilisateur' => siteClientId(),
            ]);

            $this->respond($reg, 201);
        }

        if ($method === 'PUT') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            $this->validateRegistration($body, partial: true);
            $updated = $this->registrations->update($id, $body);
            $updated
                ? $this->respond($updated)
                : $this->respond(['error' => 'Inscription introuvable.'], 404);
        }

        if ($method === 'DELETE') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            $reg = $this->registrations->find($id);
            if (!$reg || !$this->registrations->delete($id)) {
                $this->respond(['error' => 'Inscription introuvable.'], 404);
            }
            // Une place se libère : la première personne en attente est inscrite.
            $this->registrations->logCancellation($reg, 'admin');
            $promoted = $this->waitlist->fillFreePlaces((int) $reg['id_evenement']);
            $this->respond(['ok' => true, 'promoted' => $promoted]);
        }

        $this->respond(['error' => 'Méthode non autorisée.'], 405);
    }

    // -------------------------------------------------------------------------
    // Favoris (métier simple)
    // -------------------------------------------------------------------------

    private function handleFavorites(string $method, ?int $id, array $body): void
    {
        if ($method === 'GET') {
            $this->respond($this->favoritesPayload());
        }

        if ($method === 'POST') {
            $eventId = (int) ($body['id_evenement'] ?? 0);
            if ($eventId < 1 || !$this->events->find($eventId)) {
                $this->respond(['error' => 'Événement introuvable.'], 404);
            }
            $this->favorites->add($eventId);
            $this->respond($this->favoritesPayload(), 201);
        }

        if ($method === 'DELETE') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            $this->favorites->remove($id);
            $this->respond($this->favoritesPayload());
        }

        $this->respond(['error' => 'Méthode non autorisée.'], 405);
    }

    private function favoritesPayload(): array
    {
        return ['ids' => $this->favorites->ids(), 'counts' => $this->favorites->counts()];
    }

    // -------------------------------------------------------------------------
    // Liste d'attente (métier avancé)
    // -------------------------------------------------------------------------

    private function handleWaitlist(string $method, ?int $id, array $body): void
    {
        if ($method === 'GET') {
            // Vue publique : seulement le nombre de personnes en attente par événement.
            if (($_GET['view'] ?? '') === 'counts') {
                $this->respond(['counts' => $this->waitlist->counts()]);
            }
            $eventId = isset($_GET['event']) && $_GET['event'] !== '' ? (int) $_GET['event'] : null;
            $this->respond($this->waitlist->all($eventId));
        }

        if ($method === 'POST') {
            // Action administrateur : promouvoir une personne en attente.
            if (($body['action'] ?? '') === 'promote') {
                $waitId = (int) ($body['id'] ?? 0);
                $entry  = $this->waitlist->find($waitId);
                if (!$entry) {
                    $this->respond(['error' => 'Demande introuvable.'], 404);
                }
                if ($entry['statut'] !== ListeAttente::EN_ATTENTE) {
                    $this->respond(['error' => 'Cette personne a déjà été inscrite.'], 409);
                }
                $reg = $this->waitlist->promote($waitId);
                if ($reg === null) {
                    $this->respond(['error' => 'Aucune place disponible : libérez une place ou augmentez la capacité.'], 409);
                }
                $this->respond(['ok' => true, 'registration' => $reg]);
            }

            // Inscription sur la liste d'attente.
            $this->validateRegistration($body);
            $event = $this->events->find((int) $body['id_evenement']);
            if (!$event) {
                $this->respond(['error' => 'Événement introuvable.'], 404);
            }
            if (!empty($event['annule'])) {
                $this->respond(['error' => 'Cet événement a été annulé.'], 409);
            }
            if ($event['statut'] === 'en_cours') {
                $this->respond(['error' => 'L’événement est en cours : la liste d’attente est close.'], 409);
            }
            if (new DateTimeImmutable($event['date']) < new DateTimeImmutable('today')) {
                $this->respond(['error' => 'Cet événement est terminé.'], 409);
            }
            if ((int) $event['placesReservees'] < (int) $event['capacite']) {
                $this->respond(['error' => 'Il reste des places : inscrivez-vous directement.'], 409);
            }
            $email = trim((string) $body['email']);
            if ($this->waitlist->emailAlreadyUsed((int) $event['id'], $email)) {
                $this->respond(['error' => 'Cette adresse e-mail est déjà inscrite ou en liste d’attente pour cet événement.'], 409);
            }

            $entry = $this->waitlist->join([
                'id_evenement' => $event['id'],
                'prenom'       => $body['prenom'],
                'nom'          => $body['nom'],
                'email'        => $email,
                'telephone'    => $body['telephone'],
                'id_utilisateur' => siteClientId(),
            ]);
            $this->respond($entry, 201);
        }

        if ($method === 'DELETE') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            $this->waitlist->delete($id)
                ? $this->respond(['ok' => true])
                : $this->respond(['error' => 'Demande introuvable.'], 404);
        }

        $this->respond(['error' => 'Méthode non autorisée.'], 405);
    }

    // -------------------------------------------------------------------------
    // Billets : QR code, check-in, annulation par le participant (métier avancé)
    // -------------------------------------------------------------------------

    /** Billet + état de l'événement + possibilité d'annuler, sous forme de tableau JSON. */
    private function ticketPayload(array $registration): array
    {
        $event = $this->events->find($registration['id_evenement']) ?? [];
        [$allowed, $reason, $limit] = $event
            ? $this->registrations->cancellation($registration, $event)
            : [false, 'Événement supprimé.', null];
        return [
            'registration' => $registration,
            'event'        => $event ? array_intersect_key($event, array_flip([
                'id', 'titre', 'date', 'heure', 'lieu', 'image', 'statut', 'statutLabel', 'annule', 'motifAnnulation',
            ])) : null,
            'cancellable'  => $allowed,
            'reason'       => $reason,
            'deadline'     => $limit,
        ];
    }

    private function handleTickets(string $method, array $body): void
    {
        if ($method === 'GET') {
            if (($_GET['view'] ?? '') === 'mine') {
                $client = $_SESSION['meal_user'] ?? [];
                $list   = $this->registrations->forUser(siteClientId(), siteClientId() !== null ? (string) ($client['email'] ?? '') : '');
                $this->respond(array_map(fn (array $r): array => $this->ticketPayload($r), $list));
            }
            $registration = $this->registrations->findByCode(\input($_GET, 'code'));
            $registration
                ? $this->respond($this->ticketPayload($registration))
                : $this->respond(['error' => 'Billet invalide : ce code n’existe pas.'], 404);
        }

        if ($method === 'POST') {
            switch ($body['action'] ?? '') {
                case 'cancel':
                    $promoted = $this->registrations->cancelByParticipant((string) ($body['code'] ?? ''));
                    $this->respond(['ok' => true, 'promoted' => count($promoted)]);
                case 'checkin':
                    $registration = $this->registrations->checkIn((string) ($body['code'] ?? ''));
                    $this->respond($this->ticketPayload($registration));
                case 'undo':
                    $registration = $this->registrations->undoCheckIn((int) ($body['id'] ?? 0));
                    $registration
                        ? $this->respond($this->ticketPayload($registration))
                        : $this->respond(['error' => 'Inscription introuvable.'], 404);
            }
        }

        $this->respond(['error' => 'Méthode non autorisée.'], 405);
    }

    // -------------------------------------------------------------------------
    // Avis et notes (métier simple)
    // -------------------------------------------------------------------------

    /** Client connecté : ['id' => int, 'email' => string, 'auteur' => string] ou null (administrateur, visiteur). */
    private function currentClient(): ?array
    {
        $id = siteClientId();
        if ($id === null) {
            return null;
        }
        $client = $_SESSION['meal_user'];
        $last   = trim((string) ($client['nom'] ?? ''));
        return [
            'id'     => $id,
            'email'  => (string) ($client['email'] ?? ''),
            'auteur' => trim((string) ($client['prenom'] ?? '') . ' ' . ($last !== '' ? mb_substr($last, 0, 1) . '.' : '')),
        ];
    }

    private function handleAvis(string $method, ?int $id, array $body): void
    {
        $client = $this->currentClient();

        if ($method === 'GET') {
            if (!isset($_GET['event'])) {
                $this->respond($this->avis->all());   // administration
            }
            $eventId = (int) $_GET['event'];
            $this->respond([
                'summary' => $this->avis->summary($eventId),
                'avis'    => $this->avis->forEvent($eventId, $client['id'] ?? null),
            ]);
        }

        if ($method === 'POST') {
            $event = $this->events->find((int) ($body['id_evenement'] ?? 0));
            if (!$event) {
                $this->respond(['error' => 'Événement introuvable.'], 404);
            }
            [$allowed, $reason] = $this->avis->canReview($event, $client);
            if (!$allowed) {
                $this->respond(['error' => $reason], 403);
            }
            $saved = $this->avis->save(
                $event['id'], $client['id'], $client['auteur'] !== '' ? $client['auteur'] : 'Participant',
                (int) ($body['note'] ?? 0), (string) ($body['commentaire'] ?? '')
            );
            $this->respond(['avis' => $saved, 'summary' => $this->avis->summary($event['id'])], 201);
        }

        if ($method === 'DELETE') {
            if ($id === null) $this->respond(['error' => 'Identifiant manquant.'], 400);
            // Administrateur : tout avis ; client : uniquement le sien.
            $deleted = isAdmin() ? $this->avis->delete($id, null)
                : ($client !== null && $this->avis->delete($id, $client['id']));
            $deleted
                ? $this->respond(['ok' => true])
                : $this->respond(['error' => 'Avis introuvable.'], 404);
        }

        $this->respond(['error' => 'Méthode non autorisée.'], 405);
    }

    // -------------------------------------------------------------------------
    // Validation
    // -------------------------------------------------------------------------

    private function validateEvent(array $body): array
    {
        foreach (['titre', 'date', 'heure', 'lieu', 'categorie'] as $key) {
            if (trim((string) ($body[$key] ?? '')) === '') {
                $this->respond(['error' => 'Champ obligatoire manquant : ' . $key], 422);
            }
        }

        $capacite = filter_var($body['capacite'] ?? null, FILTER_VALIDATE_INT);
        if ($capacite === false || $capacite < 1) {
            $this->respond(['error' => 'La capacité doit être un entier supérieur à zéro.'], 422);
        }

        $format       = (string) ($body['format'] ?? 'Présentiel');
        $allowedZones = ['Tunis', 'Ariana', 'La Soukra', 'La Marsa', 'Ben Arous'];
        $zone         = $format === 'En ligne' ? 'En ligne' : (string) ($body['zone'] ?? 'Tunis');
        if ($format !== 'En ligne' && !in_array($zone, $allowedZones, true)) {
            $zone = 'Tunis';
        }

        $lien = trim((string) ($body['lien'] ?? ''));
        if ($lien !== '' && (!preg_match('#^https?://#i', $lien) || !filter_var($lien, FILTER_VALIDATE_URL))) {
            $this->respond(['error' => 'Le lien doit être une adresse web valide (https://…).'], 422);
        }

        return [
            'titre'       => trim((string) $body['titre']),
            'description' => trim((string) ($body['description'] ?? '')),
            'date'        => (string) $body['date'],
            'heure'       => (string) $body['heure'],
            'lieu'        => trim((string) $body['lieu']),
            'zone'        => $zone,
            'categorie'   => (string) $body['categorie'],
            'capacite'    => $capacite,
            'prix'        => max(0.0, (float) ($body['prix'] ?? 0)),
            'format'      => $format,
            'image'       => Event::imagePath(\input($body, 'image')),
            'lien'        => $lien,
        ];
    }

    private function validateRegistration(array $body, bool $partial = false): void
    {
        if (!$partial) {
            foreach (['prenom', 'nom', 'email', 'telephone', 'id_evenement'] as $key) {
                if (trim((string) ($body[$key] ?? '')) === '') {
                    $this->respond(['error' => 'Champ obligatoire manquant : ' . $key], 422);
                }
            }

            // Prénom et nom : lettres uniquement (accents compris), min 2 caractères
            foreach (['prenom', 'nom'] as $key) {
                $val = trim((string) ($body[$key] ?? ''));
                if (!preg_match('/^[\p{L}\'\- ]{2,80}$/u', $val)) {
                    $this->respond(['error' => ucfirst($key) . ' invalide : lettres uniquement, 2 caractères minimum.'], 422);
                }
            }

            // Téléphone : chiffres uniquement, optionnellement + en début, 8-15 chiffres
            $tel = trim((string) ($body['telephone'] ?? ''));
            if (!preg_match('/^\+?[0-9]{8,15}$/', str_replace(' ', '', $tel))) {
                $this->respond(['error' => 'Numéro de téléphone invalide : chiffres uniquement (8 à 15 chiffres).'], 422);
            }
        }
        if (isset($body['email']) && (!is_string($body['email']) || strlen($body['email']) > 190
                || !filter_var(trim($body['email']), FILTER_VALIDATE_EMAIL))) {
            $this->respond(['error' => 'Adresse e-mail invalide.'], 422);
        }
    }

    // -------------------------------------------------------------------------
    // Helper réponse
    // -------------------------------------------------------------------------

    private function respond(array $data, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
