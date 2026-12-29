<?php
declare(strict_types=1);

/**
 * Exemples affichés aux visiteurs non inscrits (page d'accueil publique).
 * Chaque rubrique est lue séparément : si une base manque, des exemples de secours sont utilisés,
 * la page ne tombe donc jamais en erreur.
 */
final class Showcase
{
    private const PHOTOS = 'assets/imges/photos/';

    public static function all(): array
    {
        $regimes = self::safe(fn () => self::nutrition('regimes', 'regimes.webp'), self::fallbackRegimes());
        $objectifs = self::safe(fn () => self::nutrition('objectifs', 'objectifs.webp'), self::fallbackObjectifs());
        $recettes = self::recettes();
        $evenements = self::safe(fn () => self::evenements(), self::fallbackEvenements());
        $conseils = self::safe(fn () => self::conseils(), self::fallbackConseils());
        $produits = self::safe(fn () => self::produits(), self::fallbackProduits());
        $sport = self::safe(fn () => self::sport(), self::fallbackSport());

        return [
            'regimes' => $regimes,
            'objectifs' => $objectifs,
            'recettes' => $recettes['items'],
            'evenements' => $evenements,
            'conseils' => $conseils,
            'produits' => $produits,
            'sport' => $sport,
            'stats' => [
                'nutrition' => $regimes['total'] + $objectifs['total'],
                'recettes' => $recettes['total'],
                'evenements' => $evenements['total'],
                'conseils' => $conseils['total'],
                'produits' => $produits['total'],
                'sport' => $sport['total'],
            ],
        ];
    }

    private static function safe(callable $load, array $fallback): array
    {
        try {
            $data = $load();
            return $data['items'] === [] ? $fallback : $data;
        } catch (Throwable $error) {
            error_log('VitaCalc vitrine : ' . $error->getMessage());
            return $fallback;
        }
    }

    private static function nutrition(string $collection, string $image): array
    {
        $pdo = database();
        $repository = new NutritionRepository($pdo, $collection);
        // Même correspondance que les pages Régimes et Objectifs : fiche → objectif (prise, perte, muscle, maintien).
        $map = (new NutritionPlanRepository($pdo))->catalogueMap($collection);
        $keywords = [
            'prise' => ['prise', 'prendre', 'enrichi'],
            'perte' => ['perte', 'perdre'],
            'muscle' => ['muscl', 'renforcement'],
            'maintien' => ['maintien', 'maintenir', 'conserver'],
        ];
        $order = array_keys($keywords);
        $items = [];
        foreach (array_slice($repository->all(''), 0, 4) as $index => $row) {
            $goal = $map[$row['id']] ?? null;
            if ($goal === null) {
                $name = self::plain($row['nom']);
                foreach ($keywords as $key => $words) {
                    foreach ($words as $word) {
                        if (str_contains($name, $word)) {
                            $goal = $key;
                            break 2;
                        }
                    }
                }
            }
            // Une fiche non reconnue garde quand même un visuel propre (et différent des autres cartes).
            $visual = isset(NutritionPlan::GOALS[$goal ?? '']) ? $goal : ($order[$index] ?? null);
            $items[] = [
                'id' => (int) $row['id'],
                'titre' => $row['nom'],
                'texte' => $row['description'],
                'goal' => $goal,
                'goalLabel' => NutritionPlan::GOALS[$goal]['label'] ?? null,
                'icon' => NutritionPlan::GOALS[$goal]['icon'] ?? null,
                'image' => self::PHOTOS . ($visual !== null ? $visual . '.webp' : $image),
            ];
        }
        return ['items' => $items, 'total' => $repository->count()];
    }

    /** Produits du Mini Shop (boutique). */
    private static function produits(): array
    {
        $rows = database('mini_shop')->query('SELECT id_produit, nom, description, prix, quantite_stock FROM produit ORDER BY id_produit LIMIT 3')->fetchAll();
        $total = (int) database('mini_shop')->query('SELECT COUNT(*) FROM produit')->fetchColumn();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id_produit'],
                'titre' => $row['nom'],
                'texte' => (string) $row['description'],
                'prix' => (float) $row['prix'],
                'stock' => (int) $row['quantite_stock'],
                'image' => self::productImage((string) $row['nom']),
            ];
        }
        return ['items' => $items, 'total' => $total];
    }

    /** Illustration d'un produit du Mini Shop, choisie d'après son nom (assets/imges/shop/). */
    public static function productImage(string $name): string
    {
        // Photo réelle : déposez assets/imges/shop/produits/<nom-du-produit>.jpg (ou .webp, .png, .jpeg).
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', self::plain($name)), '-');
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $extension) {
            $real = 'assets/imges/shop/produits/' . $slug . '.' . $extension;
            if ($slug !== '' && is_file(__DIR__ . '/../' . $real)) {
                return $real;
            }
        }
        $name = self::plain($name);
        // L'ordre compte : les règles précises (vitamine C, oméga-3…) passent avant les règles générales.
        $rules = [
            'barre' => ['barre', 'snack', 'cookie', 'bar '],
            'shaker' => ['shaker', 'blender', 'mixeur'],
            'bcaa' => ['bcaa', 'acides amines'],
            'creatine' => ['creatine'],
            'isolate' => ['isolat'],
            'caseine' => ['casein'],
            'gainer' => ['gainer', 'mass gainer', 'prise de masse'],
            'whey' => ['whey'],
            'proteine' => ['prot', 'masse'],
            'omega3' => ['omega', 'huile de poisson', 'krill'],
            'magnesium' => ['magnesium'],
            'collagene' => ['collagene'],
            'zinc' => ['zinc'],
            'vitamine-c' => ['vitamine c', 'vitamin c', 'ascorb'],
            'vitamine-d' => ['vitamine d', 'vitamin d', 'cholecalciferol'],
            'vitamine-b' => ['vitamine b', 'vitamin b', 'cobalamine'],
            'vitamines' => ['vitamine', 'complement', 'capsule', 'gelule', 'mineraux'],
            'bouteille' => ['bouteille', 'gourde', 'hydrat', 'bidon'],
            'tapis' => ['tapis', 'yoga', 'pilates'],
            'halteres' => ['haltere', 'dumbbell', 'kettlebell', 'barre de musculation', 'disque'],
            'corde' => ['corde', 'saut'],
            'elastique' => ['elastique', 'bande', 'resistance'],
            'montre' => ['montre', 'bracelet', 'tracker', 'connecte', 'podometre'],
            'sac' => ['sac ', 'gym', 'serviette'],
        ];
        foreach ($rules as $image => $words) {
            foreach ($words as $word) {
                if (str_contains($name . ' ', $word)) {
                    return 'assets/imges/shop/' . $image . '.webp';
                }
            }
        }
        return 'assets/imges/shop/sac.webp';
    }

    /** Programmes du Suivi sportif (base yasmine_db). */
    private static function sport(): array
    {
        $db = database('yasmine_db');
        $rows = $db->query(
            'SELECT p.id, p.nom, p.objectif, p.niveau, p.duree_semaines, COUNT(e.id) AS nb_exercices,
                    COALESCE(SUM(e.duree_minutes), 0) AS minutes, COALESCE(SUM(e.calories), 0) AS calories
             FROM programme p LEFT JOIN exercice e ON e.id_programme = p.id
             GROUP BY p.id ORDER BY p.id DESC LIMIT 3'
        )->fetchAll();
        $total = (int) $db->query('SELECT COUNT(*) FROM programme')->fetchColumn();
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'titre' => $row['nom'],
                'texte' => (string) $row['objectif'],
                'niveau' => SuiviSportifController::NIVEAUX[$row['niveau']] ?? (string) $row['niveau'],
                'semaines' => (int) $row['duree_semaines'],
                'exercices' => (int) $row['nb_exercices'],
                'minutes' => (int) $row['minutes'],
                'calories' => (int) $row['calories'],
                'image' => self::sportImage((string) $row['nom'], (string) $row['objectif'], (string) $row['niveau']),
            ];
        }
        return ['items' => $items, 'total' => $total];
    }

    /** Visuel d'un programme sportif : mêmes photos que les objectifs nutritionnels (perte, muscle…). */
    public static function sportImage(string $name, string $goal = '', string $level = ''): string
    {
        $text = self::plain($name . ' ' . $goal);
        $photo = match (true) {
            str_contains($text, 'muscle'), str_contains($text, 'masse'), str_contains($text, 'force') => self::PHOTOS . 'muscle.webp',
            str_contains($text, 'perte'), str_contains($text, 'poids'), str_contains($text, 'calorie'), str_contains($text, 'cardio') => self::PHOTOS . 'perte.webp',
            str_contains($text, 'souplesse'), str_contains($text, 'etir'), str_contains($text, 'recup'), str_contains($text, 'yoga') => 'assets/imges/conseils/recuperation.webp',
            $level === 'debutant' => 'assets/imges/entrainement.webp',
            default => 'assets/imges/conseils/sport.webp',
        };
        return $photo;
    }

    private static function fallbackProduits(): array
    {
        return ['total' => 3, 'items' => [
            ['id' => 0, 'titre' => 'Whey Protein', 'texte' => 'Exemple de produit nutritionnel', 'prix' => 120.0, 'stock' => 15, 'image' => 'assets/imges/shop/whey.webp'],
            ['id' => 0, 'titre' => 'Shaker', 'texte' => 'Bouteille pour préparation', 'prix' => 25.0, 'stock' => 30, 'image' => 'assets/imges/shop/shaker.webp'],
            ['id' => 0, 'titre' => 'Barre protéinée', 'texte' => 'Snack protéiné', 'prix' => 8.5, 'stock' => 40, 'image' => 'assets/imges/shop/barre.webp'],
        ]];
    }

    private static function evenements(): array
    {
        $events = (new VitaCalc\Evenements\Event())->all();
        $today = date('Y-m-d');
        $upcoming = array_values(array_filter($events, static fn (array $event): bool => ($event['date'] ?? $event['dateEvenement'] ?? '') >= $today));
        $items = [];
        foreach (array_slice($upcoming ?: $events, 0, 3) as $event) {
            $date = (string) ($event['date'] ?? $event['dateEvenement'] ?? '');
            $items[] = [
                'id' => (int) $event['id'],
                'lien' => $event['lien'] ?? null,
                'titre' => $event['titre'],
                'texte' => $event['description'],
                'image' => $event['image'] ?: self::PHOTOS . 'profile.webp',
                'date' => $date,
                'lieu' => $event['lieu'],
                'prix' => (float) $event['prix'],
            ];
        }
        return ['items' => $items, 'total' => count($events)];
    }

    private static function conseils(): array
    {
        $rows = Conseil::listeAvecCategorie(null, 3);
        $images = ['hydratation', 'hygiene', 'mental', 'numerique', 'nutrition', 'posture', 'recuperation', 'sommeil', 'sport', 'stress'];
        $items = [];
        foreach ($rows as $row) {
            $slug = self::plain((string) $row['categorie']);
            $image = 'nutrition';
            foreach ($images as $candidate) {
                if (str_contains($slug, $candidate)) {
                    $image = $candidate;
                }
            }
            $items[] = [
                'titre' => $row['titre'],
                'texte' => '',
                'categorie' => $row['categorie'],
                'date' => $row['date_publication'],
                'image' => 'assets/imges/conseils/' . $image . '.webp',
            ];
        }
        return ['items' => $items, 'total' => Conseil::count()];
    }

    /** Recettes lues dans le catalogue fourni : aucune base n'est nécessaire. */
    private static function recettes(): array
    {
        $file = __DIR__ . '/../preparation-repas/data/catalogue.json';
        $moments = ['matin' => ['Petit-déjeuner', 'repas-matin.webp'], 'dejeuner' => ['Déjeuner', 'repas-midi.webp'], 'diner' => ['Dîner', 'repas-soir.webp']];
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($data) || !isset($data['recettes'])) {
            return ['items' => self::fallbackRecettes(), 'total' => 3];
        }
        $names = array_column($data['ingredients'] ?? [], 'nom', 'id');
        $items = [];
        $seen = [];
        foreach ($data['recettes'] as $recipe) {
            $moment = $recipe['moment'] ?? 'dejeuner';
            if (isset($seen[$moment]) || !isset($moments[$moment])) {
                continue;
            }
            $seen[$moment] = true;
            $list = [];
            foreach ($data['recette_ingredients'] ?? [] as $link) {
                if ((int) $link['idRecette'] === (int) $recipe['id'] && isset($names[$link['idIngredient']])) {
                    $list[] = $names[$link['idIngredient']];
                }
            }
            $local = !empty($recipe['image']) && is_file(__DIR__ . '/../preparation-repas/' . $recipe['image']);
            $items[] = [
                'id' => (int) $recipe['id'],
                'titre' => $recipe['nom'],
                'texte' => $recipe['description'],
                'image' => $local ? 'preparation-repas/' . $recipe['image'] : self::PHOTOS . $moments[$moment][1],
                'moment' => $moments[$moment][0],
                'duree' => (int) $recipe['tempsPreparation'],
                'portions' => (int) $recipe['nombrePortions'],
                'apercu' => array_slice($list, 0, 3),
                'plus' => max(0, count($list) - 3),
            ];
        }
        usort($items, static fn (array $a, array $b): int => array_search($a['moment'], array_column($moments, 0), true) <=> array_search($b['moment'], array_column($moments, 0), true));
        return ['items' => array_slice($items, 0, 3), 'total' => count($data['recettes'])];
    }

    private static function plain(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        return strtr($text, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ô' => 'o', 'î' => 'i', 'ç' => 'c', 'û' => 'u']);
    }

    private static function fallbackRegimes(): array
    {
        return ['total' => 4, 'items' => [
            ['titre' => 'Alimentation enrichie progressivement', 'texte' => 'Pour accompagner une prise de poids progressive, complétez des repas variés par une collation nourrissante.', 'goal' => 'prise', 'goalLabel' => 'Prendre du poids', 'icon' => 'trend-up', 'image' => self::PHOTOS . 'prise.webp'],
            ['titre' => 'Alimentation équilibrée pour une perte progressive', 'texte' => 'Construisez des repas réguliers autour de légumes, de protéines variées et de féculents complets.', 'image' => self::PHOTOS . 'perte.webp'],
            ['titre' => 'Alimentation variée pour le maintien du poids', 'texte' => 'Alternez légumes, fruits, féculents complets et sources de protéines au fil de la semaine.', 'image' => self::PHOTOS . 'maintien.webp'],
        ]];
    }

    private static function fallbackObjectifs(): array
    {
        return ['total' => 4, 'items' => [
            ['titre' => 'Prendre du poids', 'texte' => 'Enrichissez progressivement des repas variés et ajoutez une collation nourrissante selon votre appétit.', 'image' => self::PHOTOS . 'prise.webp'],
            ['titre' => 'Gagner du muscle', 'texte' => 'Associez un renforcement progressif et de la récupération à des sources de protéines réparties dans la journée.', 'image' => self::PHOTOS . 'muscle.webp'],
            ['titre' => 'Conserver son poids', 'texte' => 'Variez vos repas et adaptez les portions à votre faim et à votre niveau d’activité.', 'image' => self::PHOTOS . 'maintien.webp'],
        ]];
    }

    private static function fallbackSport(): array
    {
        return ['total' => 2, 'items' => [
            ['id' => 0, 'titre' => 'Prise de masse', 'texte' => 'Gagner du muscle', 'niveau' => 'Intermédiaire', 'semaines' => 12, 'exercices' => 0, 'minutes' => 0, 'calories' => 0, 'image' => self::PHOTOS . 'muscle.webp'],
            ['id' => 0, 'titre' => 'Perte de poids', 'texte' => 'Brûler des calories', 'niveau' => 'Débutant', 'semaines' => 8, 'exercices' => 0, 'minutes' => 0, 'calories' => 0, 'image' => self::PHOTOS . 'perte.webp'],
        ]];
    }

    private static function fallbackRecettes(): array
    {
        return [
            ['titre' => 'Overnight oats banane', 'texte' => 'Un petit-déjeuner prêt la veille.', 'image' => self::PHOTOS . 'repas-matin.webp', 'moment' => 'Petit-déjeuner', 'duree' => 10, 'portions' => 2, 'apercu' => ['Avoine', 'Banane', 'Lait'], 'plus' => 0],
            ['titre' => 'Bowl poulet & quinoa', 'texte' => 'Un bowl protéiné et équilibré.', 'image' => 'assets/visiteur/images/hero-bowl.jpg', 'moment' => 'Déjeuner', 'duree' => 35, 'portions' => 4, 'apercu' => ['Quinoa', 'Poulet', 'Brocoli'], 'plus' => 2],
            ['titre' => 'Soupe de lentilles', 'texte' => 'Un dîner léger et réconfortant.', 'image' => self::PHOTOS . 'repas-soir.webp', 'moment' => 'Dîner', 'duree' => 40, 'portions' => 5, 'apercu' => ['Lentilles', 'Carotte', 'Oignon'], 'plus' => 1],
        ];
    }

    private static function fallbackEvenements(): array
    {
        return ['total' => 9, 'items' => [
            ['titre' => 'Yoga au lever du soleil', 'texte' => 'Commencez la journée en douceur avec une séance accessible à tous.', 'image' => 'assets/imges/evenements/yoga-event.jpg', 'date' => date('Y-m-d', strtotime('+5 days')), 'lieu' => 'Jardin japonais, Tunis', 'prix' => 25.0],
            ['titre' => 'Atelier cuisine saine', 'texte' => 'Préparez des recettes simples et gourmandes avec notre nutritionniste.', 'image' => 'assets/imges/evenements/2bbc2038f39d3095.webp', 'date' => date('Y-m-d', strtotime('+12 days')), 'lieu' => 'La Maison Verte, La Marsa', 'prix' => 35.0],
            ['titre' => 'Marche & respiration', 'texte' => 'Une balade guidée en plein air pour bouger et se ressourcer.', 'image' => 'assets/imges/evenements/7172dd5ef340bf09.webp', 'date' => date('Y-m-d', strtotime('+16 days')), 'lieu' => 'Parc du Belvédère, Tunis', 'prix' => 0.0],
        ]];
    }

    private static function fallbackConseils(): array
    {
        return ['total' => 10, 'items' => [
            ['titre' => 'Bien s’hydrater au quotidien', 'texte' => '', 'categorie' => 'Hydratation', 'date' => date('Y-m-d'), 'image' => 'assets/imges/conseils/hydratation.webp'],
            ['titre' => 'Soigner son sommeil', 'texte' => '', 'categorie' => 'Sommeil', 'date' => date('Y-m-d'), 'image' => 'assets/imges/conseils/sommeil.webp'],
            ['titre' => 'Bouger un peu chaque jour', 'texte' => '', 'categorie' => 'Sport', 'date' => date('Y-m-d'), 'image' => 'assets/imges/conseils/sport.webp'],
        ]];
    }
}
