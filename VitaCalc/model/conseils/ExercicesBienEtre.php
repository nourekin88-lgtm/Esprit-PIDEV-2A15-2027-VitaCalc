<?php
declare(strict_types=1);

/**
 * Exercices guidés du module Conseils (respiration, hydratation, posture, sommeil, relaxation, humeur, bilan).
 * Lecture seule : ce fichier n'écrit rien dans la base et ne modifie aucun autre module.
 * Pour ajouter une technique de respiration, ajoutez simplement une entrée dans « techniques » ci-dessous
 * (phases : [libellé, secondes, type] avec le type « in » = inspirer, « out » = expirer, « hold » = retenir).
 */
final class ExercicesBienEtre
{
    /** Taille d'un verre : la même que dans le profil nutritionnel (verres de 25 cl). */
    public const VERRE_LITRES = 0.25;

    public static function configRespiration(): array
    {
        return [
            'techniques' => [
                'carree' => [
                    'label' => 'Respiration carrée',
                    'short' => '4 · 4 · 4 · 4',
                    'tagline' => 'Retrouver calme et concentration',
                    'phases' => [
                        ['Inspirez', 4, 'in'],
                        ['Retenez', 4, 'hold'],
                        ['Expirez', 4, 'out'],
                        ['Retenez', 4, 'hold'],
                    ],
                ],
                'coherence' => [
                    'label' => 'Cohérence cardiaque',
                    'short' => '4 · 6 — méthode 365',
                    'tagline' => '6 respirations par minute',
                    'phases' => [
                        ['Inspirez', 4, 'in'],
                        ['Expirez', 6, 'out'],
                    ],
                ],
            ],
            'durees' => [2, 5, 10],
            'technique' => 'carree',
            'minutes' => 5,
        ];
    }

    /**
     * Pause posture : étapes chronométrées [titre, consigne, secondes, mouvement du dessin].
     * Le mouvement correspond à une animation CSS du bonhomme (voir styleConseilsExercices.css, data-move).
     */
    public static function configPosture(): array
    {
        return [
            'etapes' => [
                ['Nuque à droite', 'Penchez doucement la tête vers l’épaule droite, épaules relâchées.', 20, 'nuque-d'],
                ['Nuque à gauche', 'Même mouvement de l’autre côté, sans forcer.', 20, 'nuque-g'],
                ['Rotation des épaules', 'Dessinez de grands cercles avec les épaules, d’avant en arrière.', 20, 'epaules'],
                ['Étirement des bras', 'Joignez les mains, levez les bras au-dessus de la tête et grandissez-vous.', 20, 'bras'],
                ['Rotation du buste', 'Bras en croix, tournez le buste doucement d’un côté puis de l’autre.', 20, 'buste'],
                ['Dos rond, dos droit', 'Arrondissez le dos en expirant, puis redressez-vous en inspirant.', 20, 'dos'],
            ],
            'rappel' => 45,
        ];
    }

    /** Libellés des exercices, repris par les suggestions du check-in humeur et du bilan. */
    public const EXERCICES = [
        'respiration' => 'Respiration guidée',
        'posture' => 'Pause posture',
        'relaxation' => 'Relaxation musculaire',
        'hydratation' => 'Défi hydratation',
        'sommeil' => 'Rythme de sommeil',
        'humeur' => 'Check-in humeur',
        'bilan' => 'Mon bilan du mois',
    ];

    /**
     * Sommeil : calculateur de cycles (15 min pour s'endormir, cycles de 90 min, 5 cycles = 7 h 30 conseillés)
     * et coach de rythme (diagnostic, points forts, conseils ciblés, plan progressif).
     * Habitude : [intitulé de la case, titre du conseil, texte du conseil, exercice lié ou null].
     */
    public static function configSommeil(?int $age = null): array
    {
        $besoin = ReperesSante::sommeil($age);
        return [
            'latence' => 15, 'cycle' => 90, 'options' => [4, 5, 6],
            // Nombre de cycles de 90 min le plus proche de la cible de l'âge (5 pour un adulte, 6 pour un adolescent).
            'recommande' => max(4, min(6, (int) round($besoin['cible'] / 90))),
            'coach' => [
                'cible' => $besoin['cible'], 'mini' => $besoin['mini'], 'maxi' => $besoin['maxi'],
                'plage' => self::plageSommeil($besoin), 'public' => $besoin['libelle'], 'source' => $besoin['source'],
                'pas' => 30, 'jours' => 3,
                'exemple' => ['coucher' => '00:00', 'reveil' => '03:00', 'vise' => '07:00'],
                'reveilPrecoce' => [
                    'volontaire' => ['Un réveil à {h} écourte fortement la nuit',
                        'Si ce réveil est imposé (alarme, travail, études), la solution passe par un coucher plus tôt et un lever progressivement repoussé : le plan ci-dessous le fait par petites étapes, sans choc pour l’horloge interne.'],
                    'spontane' => ['Réveil spontané en pleine nuit, vers {h}',
                        'Se réveiller seul au milieu de la nuit sans pouvoir se rendormir est fréquent en période de stress ou avec des horaires irréguliers. Ne regardez pas l’heure, évitez les écrans, essayez la respiration guidée et gardez un lever fixe. Si cela dure plus de 3 semaines ou s’accompagne d’une grande fatigue en journée, parlez-en à un médecin.'],
                ],
                'habitudes' => [
                    'ecrans' => ['J’utilise un écran dans l’heure avant de dormir', 'Coupez les écrans 45 minutes avant',
                        'La lumière bleue retarde la mélatonine, l’hormone du sommeil. Activez le mode nuit, posez le téléphone hors du lit et remplacez-le par une lecture ou quelques étirements.', 'posture'],
                    'cafeine' => ['Je bois du café, du thé ou une boisson énergisante l’après-midi', 'Arrêtez la caféine après 14 h',
                        'La caféine reste active 6 à 8 heures. Passez à l’eau ou à une tisane dès le début d’après-midi.', 'hydratation'],
                    'repas' => ['Je dîne tard ou très copieusement', 'Dînez 2 à 3 heures avant le coucher',
                        'Un repas plus léger et plus tôt facilite l’endormissement. En cas de petite faim, une collation (yaourt, fruit) suffit.', null],
                    'sieste' => ['Je fais de longues siestes (plus de 30 minutes) dans l’après-midi', 'Limitez la sieste à 20 minutes',
                        'Une sieste courte, avant 15 h, recharge sans voler le sommeil de la nuit.', null],
                    'reveils' => ['Je me réveille la nuit et j’ai du mal à me rendormir', 'Ne luttez pas contre l’éveil nocturne',
                        'Évitez de regarder l’heure. Si l’éveil dure plus de 20 minutes, levez-vous, restez en lumière douce et faites une activité calme avant de retourner au lit.', 'respiration'],
                    'horaires' => ['Mes horaires de coucher et de lever changent beaucoup', 'Gardez un lever fixe, même le week-end',
                        'L’heure de lever est l’ancre de l’horloge interne : gardez-la à moins d’une heure d’écart tous les jours.', null],
                    'stress' => ['Mon esprit tourne le soir (stress, pensées, to-do)', 'Videz votre tête avant de vous coucher',
                        'Notez sur papier ce qui vous préoccupe et la première tâche de demain, puis faites 2 minutes de relaxation musculaire.', 'relaxation'],
                    'chambre' => ['Ma chambre est lumineuse, bruyante ou trop chaude', 'Aménagez une chambre propice au sommeil',
                        'Visez une pièce sombre, calme et fraîche (autour de 18 °C). Un masque ou des bouchons d’oreilles peuvent aider.', null],
                    'travail' => ['Je travaille ou j’étudie tard le soir', 'Fixez une heure d’arrêt du travail',
                        'Arrêtez les écrans de travail 1 heure avant le coucher et gardez les révisions les plus lourdes pour la journée.', null],
                ],
            ],
        ];
    }

    /**
     * Relaxation musculaire progressive : chaque groupe est contracté puis relâché.
     * Groupe : [titre, consigne de contraction, consigne de relâchement, zone du dessin].
     */
    public static function configRelaxation(): array
    {
        return [
            'contracter' => 5,
            'relacher' => 10,
            'groupes' => [
                ['Mains', 'Serrez les poings fort, sans trembler.', 'Ouvrez les mains et laissez les doigts tomber.', 'mains'],
                ['Bras', 'Contractez les biceps, comme pour montrer vos muscles.', 'Laissez les bras lourds, le long du corps.', 'bras'],
                ['Épaules', 'Montez les épaules vers les oreilles.', 'Relâchez d’un coup, les épaules retombent.', 'epaules'],
                ['Visage', 'Plissez les yeux et serrez légèrement la mâchoire.', 'Détendez le front, les joues, la mâchoire.', 'visage'],
                ['Ventre', 'Rentrez le ventre en contractant les abdominaux.', 'Relâchez et laissez le ventre se gonfler.', 'ventre'],
                ['Cuisses', 'Serrez les cuisses et les fessiers.', 'Relâchez, les jambes deviennent lourdes.', 'cuisses'],
                ['Mollets', 'Tirez les orteils vers vous pour tendre les mollets.', 'Relâchez, les jambes sont molles.', 'mollets'],
                ['Pieds', 'Recroquevillez les orteils, comme pour attraper un crayon.', 'Étirez les orteils et détendez les pieds.', 'pieds'],
            ],
        ];
    }

    /** Les 5 niveaux d'humeur, du plus positif (5) au plus difficile (1). */
    public static function niveauxHumeur(): array
    {
        return [
            ['cle' => 'radieux', 'n' => 5, 'emoji' => '😄', 'titre' => 'Très bien', 'alias' => 'Radieux', 'couleur' => '#2f9e6b',
                'desc' => 'Joie intense, enthousiasme, gratitude, pleine forme.',
                'message' => 'Quelle belle énergie ! Profitez-en pour ancrer une bonne habitude.',
                'familles' => ['energique', 'calme', 'liens', 'esprit'], 'slugs' => ['hygiene-de-vie', 'sport'], 'exercice' => 'hydratation', 'soutien' => 0,
                'repli' => ['Gardez le rythme', 'Quand tout va bien, c’est le moment d’installer une habitude simple : un verre d’eau en plus, 10 minutes de marche.']],
            ['cle' => 'content', 'n' => 4, 'emoji' => '🙂', 'titre' => 'Bien', 'alias' => 'Content', 'couleur' => '#8fcf6b',
                'desc' => 'Calme, sérénité, satisfaction, optimisme.',
                'message' => 'Une journée plutôt positive. Continuez sur cette lancée.',
                'familles' => ['calme', 'energique', 'liens', 'esprit'], 'slugs' => ['nutrition', 'hygiene-de-vie'], 'exercice' => 'posture', 'soutien' => 0,
                'repli' => ['Entretenez votre forme', 'Une pause étirements et un repas équilibré suffisent souvent à prolonger un bon moment.']],
            ['cle' => 'neutre', 'n' => 3, 'emoji' => '😐', 'titre' => 'Neutre', 'alias' => 'Moyen', 'couleur' => '#f4c95d',
                'desc' => 'Humeur stable, routine, ni bien ni mal.',
                'message' => 'Ni haut ni bas : un petit geste peut faire pencher la journée du bon côté.',
                'familles' => ['esprit', 'liens', 'calme', 'energique', 'baisse', 'tension'], 'slugs' => ['sante-mentale', 'sport'], 'exercice' => 'relaxation', 'soutien' => 0,
                'repli' => ['Bougez un peu', 'Marchez quelques minutes dehors : le mouvement et la lumière aident à relancer l’humeur.']],
            ['cle' => 'morose', 'n' => 2, 'emoji' => '😕', 'titre' => 'Pas très bien', 'alias' => 'Morose', 'couleur' => '#f08a5d',
                'desc' => 'Fatigue, ennui, légère démotivation, irritabilité.',
                'message' => 'Ça arrive, et c’est normal. Allons-y doucement.',
                'familles' => ['baisse', 'tension', 'esprit', 'liens'], 'slugs' => ['sommeil', 'sante-mentale'], 'exercice' => 'respiration', 'soutien' => 1,
                'repli' => ['Allégez votre journée', 'Choisissez une seule chose importante à faire aujourd’hui, et accordez-vous une vraie pause.']],
            ['cle' => 'difficile', 'n' => 1, 'emoji' => '😢', 'titre' => 'Mal', 'alias' => 'Difficile', 'couleur' => '#d65a5a',
                'desc' => 'Tristesse, stress intense, anxiété, colère ou épuisement.',
                'message' => 'Merci d’avoir pris un moment pour vous. Une chose à la fois.',
                'familles' => ['tension', 'baisse', 'liens', 'esprit'], 'slugs' => ['gestion-du-stress', 'sante-mentale'], 'exercice' => 'respiration', 'soutien' => 2,
                'repli' => ['Posez-vous un instant', 'Respirez lentement, buvez un verre d’eau et, si possible, parlez à quelqu’un en qui vous avez confiance.']],
        ];
    }

    /**
     * Check-in d'humeur : 5 niveaux, 6 familles d'émotions (34 mots-clés) et, pour chaque émotion,
     * les catégories de conseils à puiser, l'exercice à proposer et une astuce.
     * Les conseils viennent des vraies catégories de la base (aucune table ni attribut en plus).
     * Émotion : [libellé, famille, catégories de conseils, exercice, astuce].
     * @param array<string, array{label: string, conseils: array}> $categories catégories du module (clé = slug)
     */
    public static function configHumeur(array $categories): array
    {
        $familles = [
            'energique' => ['Positives et énergiques', '⚡'],
            'calme' => ['Positives et calmes', '🍃'],
            'tension' => ['Stress et tension', '⛈️'],
            'baisse' => ['Baisse d’énergie', '🌙'],
            'liens' => ['Relations', '🤝'],
            'esprit' => ['Esprit et concentration', '💭'],
        ];
        $e = [
            'motive' => ['Motivé', 'energique', ['sport', 'hygiene-de-vie'], 'hydratation', 'Profitez de cet élan : fixez-vous un petit objectif concret pour aujourd’hui.'],
            'inspire' => ['Inspiré', 'energique', ['hygiene-de-vie', 'sante-mentale'], 'posture', 'Notez votre idée tout de suite, puis faites une pause étirements pour garder l’énergie.'],
            'excite' => ['Excité', 'energique', ['sport', 'gestion-du-stress'], 'respiration', 'Canalisez l’énergie : quelques respirations lentes avant de vous lancer.'],
            'fier' => ['Fier', 'energique', ['sante-mentale'], 'bilan', 'Célébrez-le : notez ce que vous avez réussi, cela renforce la confiance.'],
            'reconnaissant' => ['Reconnaissant', 'energique', ['sante-mentale', 'sommeil'], 'sommeil', 'Pensez à trois choses positives de la journée : le soir, cela favorise l’endormissement.'],
            'amoureux' => ['Amoureux', 'energique', ['sante-mentale', 'hygiene-de-vie'], 'relaxation', 'Partagez ce moment : les liens affectifs sont un pilier du bien-être.'],
            'apaise' => ['Apaisé', 'calme', ['sante-mentale', 'sommeil'], 'sommeil', 'Gardez cet état : une routine du soir régulière le prolonge.'],
            'detendu' => ['Détendu', 'calme', ['recuperation', 'sport'], 'relaxation', 'Notez ce qui vous a détendu pour le refaire quand la tension remontera.'],
            'serein' => ['Serein', 'calme', ['sante-mentale', 'hygiene-de-vie'], 'respiration', 'Quelques respirations lentes ancrent cette sérénité dans la durée.'],
            'soulage' => ['Soulagé', 'calme', ['gestion-du-stress', 'recuperation'], 'relaxation', 'Le stress retombe : buvez un verre d’eau, soufflez et récupérez.'],
            'confiant' => ['Confiant', 'calme', ['sport', 'sante-mentale'], 'posture', 'Appuyez-vous sur cette confiance pour avancer sur une tâche que vous repoussiez.'],
            'anxieux' => ['Anxieux', 'tension', ['gestion-du-stress', 'sante-mentale'], 'respiration', 'Respirez en allongeant l’expiration (4 secondes pour inspirer, 6 pour expirer) pendant 2 minutes.'],
            'stresse' => ['Stressé', 'tension', ['gestion-du-stress', 'recuperation'], 'respiration', 'Faites une vraie pause de 5 minutes, loin des écrans, avant de reprendre.'],
            'depasse' => ['Dépassé', 'tension', ['gestion-du-stress', 'hygiene-de-vie'], 'respiration', 'Écrivez tout ce qui vous préoccupe, choisissez UNE priorité et laissez le reste pour plus tard.'],
            'frustre' => ['Frustré', 'tension', ['sport', 'gestion-du-stress'], 'relaxation', 'Évacuez par le corps : marche rapide, ou contractez puis relâchez les poings.'],
            'nerveux' => ['Nerveux', 'tension', ['gestion-du-stress', 'nutrition'], 'respiration', 'Réduisez la caféine aujourd’hui et buvez de l’eau.'],
            'colere' => ['En colère', 'tension', ['gestion-du-stress', 'sante-mentale'], 'respiration', 'Éloignez-vous quelques minutes avant de réagir et expirez lentement.'],
            'fatigue' => ['Fatigué', 'baisse', ['sommeil', 'recuperation'], 'sommeil', 'Une sieste de 20 minutes ou une nuit plus tôt font plus qu’un café de plus.'],
            'epuise' => ['Épuisé', 'baisse', ['recuperation', 'sommeil'], 'relaxation', 'Allégez votre programme aujourd’hui : le repos fait partie du travail.'],
            'triste' => ['Triste', 'baisse', ['sante-mentale', 'sport'], 'respiration', 'Laissez-vous ressentir sans vous juger ; une courte marche à la lumière du jour aide.'],
            'seul' => ['Seul', 'baisse', ['sante-mentale', 'bien-etre-numerique'], 'respiration', 'Envoyez un message à une personne de confiance : un petit contact compte.'],
            'decourage' => ['Découragé', 'baisse', ['sante-mentale', 'hygiene-de-vie'], 'posture', 'Divisez l’objectif en une toute petite étape faisable aujourd’hui.'],
            'vide' => ['Vidé', 'baisse', ['recuperation', 'nutrition'], 'hydratation', 'Buvez un verre d’eau, mangez quelque chose de simple et faites une pause sans écran.'],
            'entoure' => ['Entouré', 'liens', ['sante-mentale'], 'posture', 'Savourez ce moment : le soutien social protège le moral.'],
            'soutenu' => ['Soutenu', 'liens', ['sante-mentale'], 'hydratation', 'Dites merci à la personne qui vous soutient : cela renforce le lien.'],
            'isole' => ['Isolé', 'liens', ['sante-mentale', 'bien-etre-numerique'], 'respiration', 'Planifiez un petit moment avec quelqu’un cette semaine, même un appel de 10 minutes.'],
            'incompris' => ['Incompris', 'liens', ['sante-mentale'], 'respiration', 'Essayez de formuler en une phrase ce que vous aimeriez que l’autre comprenne.'],
            'jaloux' => ['Jaloux', 'liens', ['sante-mentale', 'bien-etre-numerique'], 'respiration', 'Comparer sur les réseaux amplifie ce sentiment : faites une pause d’écran.'],
            'concentre' => ['Concentré', 'esprit', ['hygiene-de-vie', 'posture-et-ergonomie'], 'posture', 'Pensez aux micro-pauses : 2 minutes d’étirements toutes les 45 minutes.'],
            'curieux' => ['Curieux', 'esprit', ['hygiene-de-vie'], 'hydratation', 'Apprenez une petite chose nouvelle aujourd’hui, sans objectif de performance.'],
            'creatif' => ['Créatif', 'esprit', ['sante-mentale', 'hygiene-de-vie'], 'posture', 'Protégez ce moment : coupez les notifications le temps de créer.'],
            'distrait' => ['Distrait', 'esprit', ['bien-etre-numerique', 'sommeil'], 'sommeil', 'Coupez les notifications 30 minutes et faites une seule tâche à la fois.'],
            'confus' => ['Confus', 'esprit', ['gestion-du-stress', 'sommeil'], 'respiration', 'Posez vos pensées sur papier, puis respirez calmement avant de trancher.'],
            'bloque' => ['Bloqué', 'esprit', ['gestion-du-stress', 'posture-et-ergonomie'], 'posture', 'Levez-vous et marchez 5 minutes : le mouvement débloque souvent les idées.'],
        ];

        $listeFamilles = [];
        foreach ($familles as $cle => [$label, $icone]) {
            $mots = [];
            foreach ($e as $k => $m) {
                if ($m[1] === $cle) {
                    $mots[] = ['cle' => $k, 'label' => $m[0]];
                }
            }
            $listeFamilles[$cle] = ['label' => $label, 'icone' => $icone, 'emotions' => $mots];
        }

        $emotions = [];
        $slugs = [];
        foreach ($e as $k => [$label, $famille, $cats, $exo, $astuce]) {
            $emotions[$k] = ['label' => $label, 'famille' => $famille, 'slugs' => $cats, 'exercice' => $exo, 'astuce' => $astuce];
            $slugs = array_merge($slugs, $cats);
        }
        $niveaux = self::niveauxHumeur();
        foreach ($niveaux as $n) {
            $slugs = array_merge($slugs, $n['slugs']);
        }
        $conseils = [];
        foreach (array_unique($slugs) as $slug) {
            foreach (array_slice($categories[$slug]['conseils'] ?? [], 0, 8) as $c) {
                $conseils[$slug][] = ['titre' => $c['titre'], 'contenu' => $c['contenu'], 'categorie' => $categories[$slug]['label']];
            }
        }
        return ['niveaux' => $niveaux, 'familles' => $listeFamilles, 'emotions' => $emotions, 'conseils' => $conseils,
            'exercices' => self::EXERCICES, 'maxEmotions' => 5];
    }

    /** Données du bilan mensuel : objectif d'eau, cible de sommeil et libellés des niveaux d'humeur. */
    public static function configBilan(array $eau, array $categories, ?int $age = null): array
    {
        $humeur = self::configHumeur($categories);
        $besoin = ReperesSante::sommeil($age);
        return [
            'objectifEau' => (int) $eau['verres'], 'verreMl' => 250, 'personnalise' => (bool) $eau['personnalise'],
            'sommeil' => ['cible' => $besoin['cible'], 'mini' => $besoin['mini'], 'maxi' => $besoin['maxi'], 'latence' => 15,
                'plage' => self::plageSommeil($besoin)],
            'niveaux' => array_map(static fn (array $n): array => [
                'n' => $n['n'], 'emoji' => $n['emoji'], 'titre' => $n['titre'], 'alias' => $n['alias'], 'couleur' => $n['couleur'],
            ], $humeur['niveaux']),
            'emotions' => array_map(static fn (array $m): string => $m['label'], $humeur['emotions']),
            'exercices' => ['respiration', 'posture', 'relaxation'],
            'labels' => self::EXERCICES,
            'cibleSeances' => 12,
        ];
    }

    /** « 7 à 9 h », « 8 à 10 h »… */
    private static function plageSommeil(array $besoin): string
    {
        return intdiv($besoin['mini'], 60) . ' à ' . intdiv($besoin['maxi'], 60) . ' h';
    }

    /**
     * Objectif d'eau du jour, en verres de 25 cl, d'après les repères de l'EFSA (ReperesSante::eau) :
     * genre et âge du profil Nutrition (lecture seule). Aucune marge chiffrée pour l'activité : les sportifs adaptent selon la sueur.
     * Sans profil : repère adulte en fourchette, sans marge d'activité.
     */
    public static function objectifEau(?array $profil, ?string $activite): array
    {
        $genre = $profil['genre'] ?? null;
        $age = isset($profil['age']) ? (int) $profil['age'] : null;
        $repere = ReperesSante::eau($profil === null ? null : (string) $genre, $age, $profil === null ? null : $activite);
        return ['verres' => $repere['verres'], 'personnalise' => $profil !== null, 'litres' => $repere['litres'],
            'total' => $repere['total'], 'sportif' => $repere['sportif'], 'precis' => $repere['precis'], 'source' => $repere['source']];
    }

    /**
     * Suggestion affichée après la respiration : la collation de l'objectif nutritionnel choisi dans le module Nutrition.
     * @return array{objectif: ?string, collation: ?array}
     */
    public static function suggestionNutrition(?array $profil, string $objectif): array
    {
        $plan = NutritionPlan::GOALS[$objectif] ?? null;
        if ($plan === null || $profil === null || (int) $profil['age'] < 18) {
            return ['objectif' => null, 'collation' => null];
        }
        return ['objectif' => $plan['label'], 'collation' => $plan['meals']['collation'] ?? null];
    }
}
