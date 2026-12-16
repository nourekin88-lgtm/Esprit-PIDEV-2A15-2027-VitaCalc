<?php
declare(strict_types=1);

namespace VitaCalc\Evenements;

final class EventsController extends \Controller
{
    public function index(): void
    {
        header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: https://tile.openstreetmap.org");
        header('Referrer-Policy: strict-origin-when-cross-origin');
        $this->render('evenements/events', [
            'title' => 'Événements', 'currentPage' => 'evenements', 'eventsPage' => 'list',
        ]);
    }

    public function detail(): void
    {
        header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: https://tile.openstreetmap.org");
        // OpenStreetMap refuse les tuiles sans Referer (même réglage que la liste des événements).
        header('Referrer-Policy: strict-origin-when-cross-origin');
        $id = \recordId();
        $event = $id === null ? null : (new Event())->find($id);
        if ($event === null) {
            $this->error(404, 'Événement introuvable', 'Retrouvez les activités dans la rubrique Événements.');
            return;
        }

        $reserved = $event['placesReservees'];
        $capacity = $event['capacite'];
        $remaining = max(0, $capacity - $reserved);
        $fillRate = (int) round($reserved / $capacity * 100);
        $isCancelled = $event['annule'];
        // Inscriptions closes : événement terminé, en cours ou annulé (statut automatique).
        $isPast = in_array($event['statut'], ['termine', 'en_cours', 'annule'], true);
        $isFull = $remaining === 0;
        [$status, $statusClass] = match ($event['statut']) {
            'annule' => ['Annulé', 'status-full'],
            'termine' => ['Terminé', 'status-past'],
            'en_cours' => ['En cours', 'status-almost'],
            'complet' => ['Complet', 'status-full'],
            'presque_complet' => ['Presque complet', 'status-almost'],
            default => ['Inscriptions ouvertes', 'status-open'],
        };

        // Avis et notes (métier simple) + billet de la personne connectée.
        $avisModel = new Avis();
        $client = siteClientId() !== null ? ['id' => siteClientId(), 'email' => (string) ($_SESSION['meal_user']['email'] ?? '')] : null;
        $avisList = $avisModel->forEvent($id, $client['id'] ?? null);
        $avisSummary = $avisModel->summary($id);
        [$canReview, $reviewReason] = $avisModel->canReview($event, $client);
        $myAvis = $client !== null ? $avisModel->mine($id, $client['id']) : null;
        $myTicket = null;
        if ($client !== null) {
            foreach ((new Registration())->forUser($client['id'], $client['email']) as $ticket) {
                if ($ticket['id_evenement'] === $id) {
                    $myTicket = $ticket;
                    break;
                }
            }
        }
        $isFavorite = (new Favorite())->isFavorite($id);
        $waitingCount = (new ListeAttente())->countWaiting($id);
        // Autres événements (même catégorie d'abord), pour continuer la navigation depuis la fiche.
        $related = array_values(array_filter((new Event())->all(), static fn (array $other): bool => $other['id'] !== $event['id']));
        usort($related, static fn (array $a, array $b): int => ($b['categorie'] === $event['categorie']) <=> ($a['categorie'] === $event['categorie']));
        $related = array_slice($related, 0, 3);
        $this->render('evenements/event-detail', [
            'title' => $event['titre'], 'currentPage' => 'evenements', 'eventsPage' => 'detail',
        ] + compact('event', 'reserved', 'capacity', 'remaining', 'fillRate', 'isPast',
            'isFull', 'status', 'statusClass', 'isFavorite', 'waitingCount', 'related', 'isCancelled',
            'avisList', 'avisSummary', 'canReview', 'reviewReason', 'myAvis', 'myTicket'));
    }

    /** Billet d'un participant : QR code, statut de présence, annulation. */
    public function ticket(): void
    {
        header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data:");
        $registration = (new Registration())->findByCode(\input($_GET, 'code'));
        if ($registration === null) {
            $this->error(404, 'Billet introuvable', 'Vérifiez le code ou retrouvez vos billets dans « Mes billets ».');
            return;
        }
        $event = (new Event())->find($registration['id_evenement']);
        if ($event === null) {
            $this->error(404, 'Événement introuvable', 'Cet événement n’existe plus.');
            return;
        }
        [$cancellable, $cancelReason, $deadline] = (new Registration())->cancellation($registration, $event);
        $this->render('evenements/ticket', [
            'title' => 'Mon billet', 'currentPage' => 'evenements', 'eventsPage' => 'ticket',
        ] + compact('registration', 'event', 'cancellable', 'cancelReason', 'deadline'));
    }

    /** Liste des billets de la personne connectée. */
    public function myTickets(): void
    {
        $client = $_SESSION['meal_user'] ?? [];
        $list = (new Registration())->forUser(siteClientId(), siteClientId() !== null ? (string) ($client['email'] ?? '') : '');
        $events = new Event();
        $tickets = [];
        foreach ($list as $registration) {
            $event = $events->find($registration['id_evenement']);
            if ($event !== null) {
                $tickets[] = ['registration' => $registration, 'event' => $event];
            }
        }
        $this->render('evenements/my-tickets', [
            'title' => 'Mes billets', 'currentPage' => 'evenements', 'eventsPage' => 'tickets',
        ] + compact('tickets'));
    }

    public function signup(): void
    {
        $this->render('evenements/signup', [
            'title' => 'Inscription à un événement', 'currentPage' => 'evenements', 'eventsPage' => 'signup',
        ]);
    }

    public function admin(): void
    {
        header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data:");
        $eventsView = \input($_GET, 'vue');
        if (!in_array($eventsView, ['dashboard', 'events', 'registrations', 'waitlist', 'checkin', 'avis'], true)) {
            $eventsView = 'dashboard';
        }
        $this->render('evenements/admin', [
            'title' => 'Gérer les événements', 'currentPage' => 'admin-evenements',
            'eventsPage' => 'admin', 'adminArea' => true, 'eventsView' => $eventsView,
        ]);
    }
}
