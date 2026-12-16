<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/suivi-sportif/Programme.php';
require_once __DIR__ . '/../model/suivi-sportif/Exercice.php';
require_once __DIR__ . '/../model/suivi-sportif/SportSchema.php';
require_once __DIR__ . '/../model/suivi-sportif/SportCatalogue.php';
require_once __DIR__ . '/../model/suivi-sportif/Visuel.php';
require_once __DIR__ . '/../model/suivi-sportif/Planificateur.php';

final class SuiviSportifController extends Controller
{
    public const NIVEAUX = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];
    public const TYPES = [
        'cardio' => 'Cardio', 'hiit' => 'HIIT (intervalles)', 'musculation' => 'Musculation', 'gainage' => 'Gainage et abdos',
        'pilates' => 'Pilates', 'yoga' => 'Yoga', 'mobilite' => 'Mobilité et échauffement', 'equilibre' => 'Équilibre', 'etirement' => 'Étirement',
    ];
    private const FORMATS = [
        'nom' => ['Nom', 'text', 3, 100],
        'objectif' => ['Objectif', 'text', 5, 255],
        'niveau' => ['Niveau', 'select', 0, 0],
        'duree_semaines' => ['Durée (semaines)', 'number', 1, 52],
        'type' => ['Type', 'select', 0, 0],
        'duree_minutes' => ['Durée (minutes)', 'number', 1, 300],
        'calories' => ['Calories', 'number', 0, 3000],
        'series' => ['Séries', 'number', 1, 20],
        'repetitions' => ['Répétitions', 'number', 1, 100],
        'id_programme' => ['Programme', 'select', 0, 0],
        'zone' => ['Zone travaillée', 'select', 0, 0],
        'muscle' => ['Muscles ciblés', 'text', 0, 120],
        'equipement' => ['Matériel', 'select', 0, 0],
        'unite' => ['L’effort se mesure en', 'select', 0, 0],
        'objectifs' => ['Objectifs concernés', 'checks', 0, 0],
        'impact_fort' => ['Exercice avec sauts ou impacts (à éviter si genoux sensibles)', 'bool', 0, 0],
        'visuel' => ['Illustration animée', 'select-opt', 0, 0],
        'description' => ['Description', 'textarea', 0, 1000],
        'etapes' => ['Étapes (une par ligne)', 'textarea', 0, 1500],
        'conseil' => ['Conseil du coach', 'text', 0, 255],
        'video_url' => ['Lien de la vidéo (YouTube)', 'url', 0, 255],
    ];

    /** Connexion à la base du module, avec mise à jour automatique des colonnes et du catalogue. */
    private function db(): PDO
    {
        $db = database('yasmine_db');
        SportSchema::ready($db);
        return $db;
    }

    public function catalogue(): void
    {
        $db = $this->db();
        $programmes = (new Programme($db))->allWithStats();
        $tous = (new Exercice($db))->library([]);
        $nbExercices = count($tous);
        $poses = [];
        foreach ($tous as $ligne) {
            $poses[(int) $ligne['id_programme']][] = ExerciceVisuel::cle($ligne['visuel'] ?? null, (string) $ligne['type']);
        }
        // « Exercices du jour » : sélection stable pendant la journée, différente d'un jour à l'autre.
        usort($tous, static fn (array $a, array $b): int => crc32($a['nom'] . date('Y-m-d')) <=> crc32($b['nom'] . date('Y-m-d')));
        $apercu = array_slice($tous, 0, 4);
        // Couverture de chaque programme : une pose tirée de ses propres exercices et une couleur propre.
        $couvertures = [];
        foreach ($programmes as $programme) {
            $liste = $poses[(int) $programme['id']] ?? ['squat'];
            $couvertures[(int) $programme['id']] = ExerciceVisuel::couverture($liste[((int) $programme['id'] * 3) % count($liste)], (int) $programme['id']);
        }
        $this->sport('catalogue', 'Suivi sportif', 'suivi-sportif', false, compact('programmes', 'apercu', 'nbExercices', 'couvertures'));
    }

    public function programme(): void
    {
        $db = $this->db();
        $id = recordId();
        $programme = $id === null ? false : (new Programme($db))->find($id);
        if (!$programme) {
            $this->notFound();
            return;
        }
        $exercices = (new Exercice($db))->byProgramme($id);
        $this->sport('programme', $programme['nom'], 'suivi-sportif', false, compact('programme', 'exercices'));
    }

    public function bibliotheque(): void
    {
        $filtres = [
            'q' => trim(mb_substr(input($_GET, 'q'), 0, 60)),
            'type' => array_key_exists(input($_GET, 'type'), self::TYPES) ? input($_GET, 'type') : '',
            'niveau' => array_key_exists(input($_GET, 'niveau'), self::NIVEAUX) ? input($_GET, 'niveau') : '',
            'equipement' => array_key_exists(input($_GET, 'equipement'), SportSchema::EQUIPEMENTS) ? input($_GET, 'equipement') : '',
            'objectif' => array_key_exists(input($_GET, 'objectif'), SportSchema::OBJECTIFS) ? input($_GET, 'objectif') : '',
        ];
        $exercices = (new Exercice($this->db()))->library($filtres);
        $this->sport('bibliotheque', 'Bibliothèque d’exercices', 'suivi-sportif-exercices', false, compact('exercices', 'filtres'));
    }

    public function exercice(): void
    {
        $db = $this->db();
        $id = recordId();
        $modele = new Exercice($db);
        $exercice = $id === null ? false : $modele->findWithProgramme($id);
        if (!$exercice) {
            $this->notFound();
            return;
        }
        $video = Exercice::videoIntegree($exercice['video_url'] ?? null);
        if ($video !== null) {
            // La page autorise uniquement l'intégration d'une vidéo YouTube (mode sans cookies).
            header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; frame-src https://www.youtube-nocookie.com");
        }
        $autres = $modele->autresDuProgramme((int) $exercice['id_programme'], (int) $exercice['id']);
        $this->sport('exercice', $exercice['nom'], 'suivi-sportif-exercices', false, compact('exercice', 'autres', 'video'));
    }

    public function monProgramme(): void
    {
        $besoins = Planificateur::besoins($_GET);
        $genere = array_key_exists('objectif', $_GET);
        $plan = $genere ? Planificateur::generer((new Exercice($this->db()))->all(), $besoins) : null;
        $this->sport('mon-programme', 'Mon programme personnalisé', 'suivi-sportif-mon-programme', false, compact('besoins', 'genere', 'plan'));
    }

    public function liste(bool $exercices): void
    {
        $db = $this->db();
        $recherche = trim(mb_substr(input($_GET, 'q'), 0, 100));
        $items = $exercices ? (new Exercice($db))->allWithProgramme($recherche) : (new Programme($db))->allWithStats();
        $page = self::adminPage($exercices);
        $this->sport('admin-liste', $exercices ? 'Exercices sportifs' : 'Programmes sportifs', $page, true,
            compact('items', 'exercices', 'recherche', 'page'));
    }

    public function formulaire(bool $exercices, bool $editing, string $method): void
    {
        $db = $this->db();
        $programmes = new Programme($db);
        $model = $exercices ? new Exercice($db) : $programmes;
        $id = $editing ? recordId() : null;
        $page = self::adminPage($exercices);
        $item = $editing ? ($id === null ? false : $model->find($id))
            : ($exercices ? ['calories' => '0', 'series' => '3', 'repetitions' => '12', 'duree_minutes' => '4', 'niveau' => 'debutant',
                'zone' => 'tout', 'equipement' => 'aucun', 'unite' => 'reps', 'objectifs' => 'perte,maintien', 'impact_fort' => '0'] : []);
        if ($item === false) {
            $this->notFound(true);
            return;
        }

        $keys = $exercices ? ['nom', 'type', 'id_programme', 'niveau', 'zone', 'muscle', 'equipement', 'duree_minutes', 'series', 'repetitions',
                'unite', 'calories', 'objectifs', 'impact_fort', 'visuel', 'description', 'etapes', 'conseil', 'video_url']
            : ['nom', 'objectif', 'niveau', 'duree_semaines'];
        $fields = [];
        foreach ($keys as $key) {
            $fields[$key] = self::FORMATS[$key];
        }
        $options = $exercices ? [
            'type' => self::TYPES, 'id_programme' => array_column($programmes->all(), 'nom', 'id'), 'niveau' => self::NIVEAUX,
            'zone' => SportSchema::ZONES, 'equipement' => SportSchema::EQUIPEMENTS, 'unite' => SportSchema::UNITES,
            'objectifs' => SportSchema::OBJECTIFS, 'visuel' => ExerciceVisuel::NOMS,
        ] : ['niveau' => self::NIVEAUX];
        $errors = [];
        if ($method === 'POST') {
            foreach ($fields as $key => [$label, $type, $min, $max]) {
                if ($type === 'checks') {
                    $recus = array_filter((array) ($_POST[$key] ?? []), 'is_string');
                    $choisis = array_values(array_intersect(array_keys($options[$key]), $recus));
                    $item[$key] = implode(',', $choisis);
                    if ($choisis === []) {
                        $errors[$key] = 'Choisissez au moins un objectif.';
                    }
                    continue;
                }
                if ($type === 'bool') {
                    $item[$key] = input($_POST, $key) === '1' ? '1' : '0';
                    continue;
                }
                $value = str_replace("\r\n", "\n", trim(input($_POST, $key)));
                $item[$key] = $value;
                if ($type === 'select' && !array_key_exists($value, $options[$key])) {
                    $errors[$key] = 'Choisissez une option dans la liste.';
                } elseif ($type === 'select-opt' && $value !== '' && !array_key_exists($value, $options[$key])) {
                    $errors[$key] = 'Choisissez une option dans la liste.';
                } elseif ($type === 'number' && (!ctype_digit($value) || $value < $min || $value > $max)) {
                    $errors[$key] = "Saisissez un entier entre $min et $max.";
                } elseif ($type === 'url' && $value !== '' && !self::urlValide($value)) {
                    $errors[$key] = 'Saisissez une adresse complète commençant par https://.';
                } elseif (in_array($type, ['text', 'textarea'], true) && (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) < $min || mb_strlen($value) > $max)) {
                    $errors[$key] = $min > 0 ? "Saisissez un texte entre $min et $max caractères." : "Saisissez au plus $max caractères.";
                }
            }
            if ($errors === []) {
                $doublon = $model instanceof Exercice ? $model->nomExistsInProgramme($item['nom'], (int) $item['id_programme'], $id ?? 0)
                    : $model->nomExists($item['nom'], $id ?? 0);
                if ($doublon) {
                    $errors['nom'] = 'Ce nom est déjà utilisé.';
                } else {
                    try {
                        $editing ? $model->update($id, $item) : $model->create($item);
                        flash($editing ? 'Modifications enregistrées.' : 'Ajout enregistré.');
                        redirect($page);
                    } catch (PDOException $error) {
                        if ((int) ($error->errorInfo[1] ?? 0) !== 1452) {
                            throw $error;
                        }
                        $errors['id_programme'] = 'Ce programme n’est plus disponible.';
                    }
                }
            }
            http_response_code(422);
        }

        $title = ($editing ? 'Modifier ' : 'Ajouter ') . ($exercices ? 'un exercice' : 'un programme');
        $action = route($page . ($editing ? '-modifier' : '-ajouter'), $editing ? ['id' => $id] : []);
        $this->sport('admin-form', $title, $page, true, compact('fields', 'item', 'options', 'errors', 'action', 'page'));
    }

    public function supprimer(bool $exercices): void
    {
        $id = filter_var(input($_POST, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db = $this->db();
        $model = $exercices ? new Exercice($db) : new Programme($db);
        if ($id === false || !$model->find($id)) {
            $this->notFound(true);
            return;
        }
        try {
            $model->delete($id);
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1451) {
                throw $error;
            }
            $this->error(409, 'Ce programme contient des exercices', 'Déplacez ou supprimez ses exercices avant de supprimer le programme.', true);
            return;
        }
        flash($exercices ? 'Exercice supprimé.' : 'Programme supprimé.');
        redirect(self::adminPage($exercices));
    }

    private static function urlValide(string $url): bool
    {
        $parties = filter_var($url, FILTER_VALIDATE_URL) !== false ? parse_url($url) : false;
        return $parties !== false && in_array($parties['scheme'] ?? '', ['http', 'https'], true) && strlen($url) <= 255;
    }

    private static function adminPage(bool $exercices): string
    {
        return $exercices ? 'admin-sport-exercices' : 'admin-sport-programmes';
    }

    private function sport(string $view, string $title, string $currentPage, bool $adminArea, array $data): void
    {
        $this->render('suivi-sportif/' . $view, compact('title', 'currentPage', 'adminArea') + ['moduleDesign' => true, 'sportPage' => true] + $data);
    }
}
