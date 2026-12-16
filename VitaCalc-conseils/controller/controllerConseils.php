<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/conseils/CategorieConseil.php';
require_once __DIR__ . '/../model/conseils/Conseil.php';
require_once __DIR__ . '/../model/conseils/MoteurConseils.php';
require_once __DIR__ . '/../model/conseils/ExercicesBienEtre.php';

final class ConseilController extends Controller
{
    private const PRESENTATION = [
        'nutrition' => ['nutrition.webp', 'Une bonne alimentation est la clé d’une vie en bonne santé !'],
        'sport' => ['sport.webp', 'Le mouvement d’aujourd’hui construit la forme de demain !'],
        'sommeil' => ['sommeil.webp', 'Un bon sommeil recharge le corps et l’esprit !'],
        'hydratation' => ['hydratation.webp', 'Boire assez d’eau, c’est prendre soin de tout son corps !'],
        'gestion-du-stress' => ['stress.webp', 'Respirer, c’est déjà commencer à se détendre !'],
        'sante-mentale' => ['mental.webp', 'Prendre soin de son esprit est aussi important que de son corps !'],
        'posture-et-ergonomie' => ['posture.webp', 'Un dos bien installé, c’est une journée plus légère !'],
        'bien-etre-numerique' => ['numerique.webp', 'Les écrans sont des outils. À vous de décider du temps qu’ils prennent !'],
        'recuperation' => ['recuperation.webp', 'Se reposer fait partie de l’entraînement !'],
        'hygiene-de-vie' => ['hygiene.webp', 'Les petites habitudes d’aujourd’hui font la santé de demain !'],
    ];

    public function index(string $method): void
    {
        $currentPage = 'conseils';
        $title = 'Conseils bien-être';
        $conseilsPage = true;
        $selfUrl = route($currentPage);
        $profil = self::profilConnecte();
        $objectifProfil = MoteurConseils::objectifDepuisProfil($profil);
        if ($method === 'POST') {
            $action = input($_POST, 'action');
            if ($action === 'reinitialiser') {
                unset($_SESSION['conseils_questionnaire'], $_SESSION['conseils_erreur']);
                header('Location: ' . $selfUrl . '#personnaliser', true, 303);
                return;
            }
            if ($action === 'questionnaire') {
                $answers = MoteurConseils::validerReponses($_POST, $objectifProfil !== null);
                if ($answers === null) {
                    $_SESSION['conseils_erreur'] = true;
                    header('Location: ' . $selfUrl . '#personnaliser', true, 303);
                    return;
                }
                $_SESSION['conseils_questionnaire'] = $answers;
                unset($_SESSION['conseils_erreur']);
                header('Location: ' . $selfUrl . '#recommandations', true, 303);
                return;
            }
            redirect($currentPage);
        }

        $exercice = input($_GET, 'exercice');
        if ($exercice !== '') {
            $this->exercice($exercice);
            return;
        }

        $categories = self::categories();
        $q = trim(mb_substr(input($_GET, 'q'), 0, 60));
        $recherche = $q === '' ? null : ['q' => $q, 'resultats' => MoteurConseils::rechercher($q, $categories)];
        $questionnaire = $_SESSION['conseils_questionnaire'] ?? null;
        $cartes = MoteurConseils::recommander($questionnaire, $objectifProfil, array_keys($categories));
        $recommandes = array_keys($cartes);
        $contexte = self::contexteNutrition();
        $eau = ExercicesBienEtre::objectifEau($contexte['profil'], $contexte['activite']);
        $utilisateur = (string) (nutritionProfileId() ?? siteClientId() ?? 'anon');
        $exercices = [
            'respiration' => in_array('gestion-du-stress', $recommandes, true),
            'hydratation' => in_array('hydratation', $recommandes, true),
            'posture' => in_array('posture-et-ergonomie', $recommandes, true),
            'sommeil' => in_array('sommeil', $recommandes, true),
            'relaxation' => in_array('recuperation', $recommandes, true),
            'humeur' => in_array('sante-mentale', $recommandes, true),
        ];
        $categories = array_replace(array_fill_keys(array_merge($recommandes, array_keys($categories)), null), $categories);

        $conseilsPerso = [];
        foreach ($recommandes as $slug) {
            $cat = $categories[$slug];
            if ($cat['conseils'] !== []) {
                $conseilsPerso[] = [
                    'slug' => $slug, 'label' => $cat['label'], 'image' => $cat['image'], 'nb' => count($cat['conseils']),
                    'raisons' => $cartes[$slug]['raisons'],
                ] + $cat['conseils'][0];
            }
        }
        $resume = [];
        $objectif = $objectifProfil ?? $questionnaire['objectif'] ?? null;
        if ($objectif !== null && $objectif !== 'aucun') {
            $resume[] = MoteurConseils::OBJECTIFS[$objectif];
        }
        if ($questionnaire !== null) {
            $resume[] = 'Priorité · ' . MoteurConseils::ASPECTS[$questionnaire['aspect']];
            $resume[] = 'Sommeil · ' . MoteurConseils::NIVEAUX_SOMMEIL[$questionnaire['sommeil']];
            $resume[] = 'Stress · ' . MoteurConseils::NIVEAUX_STRESS[$questionnaire['stress']];
        }
        $resumeProfil = $profil === null ? [] : [
            $profil['age'] . ' ans', ProfileController::GENDERS[$profil['genre']] ?? $profil['genre'],
            rtrim(rtrim(number_format((float) $profil['poids'], 1, ',', ''), '0'), ',') . ' kg', $profil['taille'] . ' cm',
        ];
        $erreurFormulaire = isset($_SESSION['conseils_erreur']);
        unset($_SESSION['conseils_erreur']);
        $ouvrirFormulaire = $erreurFormulaire || input($_GET, 'modifier') === '1';

        $this->render('conseils/catalogue', compact('title', 'currentPage', 'conseilsPage', 'selfUrl', 'categories',
            'q', 'recherche', 'questionnaire', 'objectifProfil', 'recommandes', 'conseilsPerso', 'resume', 'resumeProfil',
            'ouvrirFormulaire', 'erreurFormulaire', 'eau', 'exercices', 'utilisateur'));
    }

    /** Exercices guidés (respiration, hydratation, posture, sommeil, relaxation, humeur) et bilan mensuel. */
    private function exercice(string $exercice): void
    {
        $currentPage = 'conseils';
        $conseilsPage = true;
        $contexte = self::contexteNutrition();
        // Identifiant qui sert uniquement à ranger les suivis (eau, humeur, sommeil…) dans le navigateur de la personne.
        $utilisateur = (string) (nutritionProfileId() ?? siteClientId() ?? 'anon');

        if ($exercice === 'respiration') {
            $title = 'Respiration guidée';
            $config = ExercicesBienEtre::configRespiration();
            $nutritionJoin = ExercicesBienEtre::suggestionNutrition($contexte['profil'], $contexte['objectif']);
            $plan = $nutritionJoin['collation'] !== null;
            $this->render('conseils/exercice-respiration', compact('title', 'currentPage', 'conseilsPage', 'config', 'nutritionJoin', 'plan', 'utilisateur'));
            return;
        }
        if ($exercice === 'posture') {
            $title = 'Pause posture';
            $config = ExercicesBienEtre::configPosture();
            $this->render('conseils/exercice-posture', compact('title', 'currentPage', 'conseilsPage', 'config', 'utilisateur'));
            return;
        }
        if ($exercice === 'sommeil') {
            $title = 'Rythme de sommeil';
            $config = ExercicesBienEtre::configSommeil();
            $config['urls'] = self::urlsExercices();
            $config['exercices'] = ExercicesBienEtre::EXERCICES;
            $this->render('conseils/exercice-sommeil', compact('title', 'currentPage', 'conseilsPage', 'config', 'utilisateur'));
            return;
        }
        if ($exercice === 'relaxation') {
            $title = 'Relaxation musculaire';
            $config = ExercicesBienEtre::configRelaxation();
            $this->render('conseils/exercice-relaxation', compact('title', 'currentPage', 'conseilsPage', 'config', 'utilisateur'));
            return;
        }
        if ($exercice === 'humeur') {
            $title = 'Check-in humeur';
            $config = ExercicesBienEtre::configHumeur(self::categories());
            $config['urls'] = self::urlsExercices();
            $this->render('conseils/exercice-humeur', compact('title', 'currentPage', 'conseilsPage', 'config', 'utilisateur'));
            return;
        }
        if ($exercice === 'bilan') {
            $title = 'Mon bilan du mois';
            $eau = ExercicesBienEtre::objectifEau($contexte['profil'], $contexte['activite']);
            $config = ExercicesBienEtre::configBilan($eau, self::categories());
            $config['urls'] = self::urlsExercices();
            $this->render('conseils/exercice-bilan', compact('title', 'currentPage', 'conseilsPage', 'config', 'utilisateur'));
            return;
        }
        if ($exercice === 'hydratation') {
            $title = 'Défi hydratation';
            $eau = ExercicesBienEtre::objectifEau($contexte['profil'], $contexte['activite']);
            $perso = $eau['personnalise'];
            $this->render('conseils/exercice-hydratation', compact('title', 'currentPage', 'conseilsPage', 'eau', 'perso', 'utilisateur'));
            return;
        }
        $this->notFound();
    }

    /** Adresse de chaque exercice (clé => URL), pour les suggestions du check-in humeur et du bilan. */
    private static function urlsExercices(): array
    {
        $urls = [];
        foreach (array_keys(ExercicesBienEtre::EXERCICES) as $cle) {
            $urls[$cle] = route('conseils', ['exercice' => $cle]);
        }
        return $urls;
    }

    /** Profil nutritionnel de l'utilisateur connecté, lu sans rien modifier (profil null s'il n'en a pas encore). */
    private static function contexteNutrition(): array
    {
        static $contexte = null;
        if ($contexte !== null) {
            return $contexte;
        }
        $contexte = ['profil' => null, 'objectif' => '', 'activite' => NutritionPlan::DEFAULT_ACTIVITY];
        $id = nutritionProfileId();
        if ($id !== null) {
            $pdo = database();
            $profil = (new ProfileRepository($pdo))->find($id);
            if ($profil !== null) {
                $choix = (new NutritionPlanRepository($pdo))->choice($id);
                $contexte = ['profil' => $profil, 'objectif' => (string) ($choix['objectif'] ?? ''),
                    'activite' => $choix['activite'] ?? NutritionPlan::DEFAULT_ACTIVITY];
            }
        }
        return $contexte;
    }

    private static function profilConnecte(): ?array
    {
        $contexte = self::contexteNutrition();
        $profil = $contexte['profil'];
        if ($profil !== null) {
            // La prise de poids et la prise de muscle ciblent toutes deux les catégories liées à la prise de masse.
            $profil['objectif_physique'] = match ($contexte['objectif']) {
                'prise', 'muscle' => 'prise-de-masse',
                'perte' => 'perte-de-poids',
                'maintien' => 'maintien',
                default => '',
            };
        }
        return $profil;
    }

    private static function categories(): array
    {
        $categories = [];
        $parId = [];
        foreach (CategorieConseil::all() as $cat) {
            $cle = str_replace(' ', '-', MoteurConseils::normaliser($cat->nom));
            [$image, $message] = self::PRESENTATION[$cle] ?? [null, null];
            if ($cle === '' || isset($categories[$cle])) {
                $cle = 'categorie--' . $cat->id;
            }
            $parId[$cat->id] = $cle;
            $categories[$cle] = ['label' => $cat->nom, 'description' => $cat->description,
                'image' => $image, 'message' => $message, 'conseils' => []];
        }
        foreach (Conseil::all() as $conseil) {
            $cle = $parId[$conseil->idCategorie] ?? null;
            if ($cle !== null) {
                $categories[$cle]['conseils'][] = ['titre' => $conseil->titre, 'contenu' => $conseil->contenu];
            }
        }
        return $categories;
    }
}
