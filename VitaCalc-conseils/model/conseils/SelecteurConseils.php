<?php
declare(strict_types=1);

/**
 * Choisit les conseils à montrer à une personne, et dit pourquoi (service, aucune table ni colonne).
 *
 *  1. Filtres stricts : date de publication à venir, âge, objectif, activité, garde-fous de sécurité, conseils écartés.
 *  2. Score : catégorie recommandée + objectif + activité + âge + conditions (journal > questionnaire) + priorité.
 *     Chaque point gagné produit une raison lisible ; un conseil sans aucune raison n'est jamais « personnalisé ».
 *  3. Diversité : au plus 2 conseils par catégorie, malus si un conseil répond au même besoin qu'un conseil déjà choisi.
 *  4. Rotation : un conseil vu les semaines précédentes perd des points ; à égalité, l'ordre change chaque semaine
 *     selon la personne (aucun tirage au hasard : le même profil voit la même sélection pendant la semaine).
 */
final class SelecteurConseils
{
    public const MAX = 6;
    private const MAX_PAR_CATEGORIE = 2;
    private const SEUIL_PERSONNALISE = 3.0;

    private const POINTS = [
        'objectif' => 3.0, 'activite' => 2.0, 'age' => 3.0,
        'journal' => 4.0, 'questionnaire' => 3.0,
        'vu' => -2.5, 'repetition' => -1.5,
    ];

    private const RAISON_ACTIVITE = [
        'faible' => 'Adapté à une activité physique faible',
        'moderee' => 'Adapté à une activité physique modérée',
        'active' => 'Adapté à une activité physique soutenue',
    ];

    /**
     * @param array $categories slug => ['label','image', 'conseils' => [['id','titre','contenu','date'], ...]]
     * @param array $scoresCategories slug => ['score' => int, 'raisons' => string[]] (MoteurConseils::recommander)
     * @return array ['conseils' => cartes, 'notice' => ?string]
     */
    public static function selectionner(array $categories, array $scoresCategories, ContexteBienEtre $ctx, ?string $aujourdhui = null): array
    {
        $aujourdhui ??= date('Y-m-d');
        $candidats = [];
        foreach ($categories as $slug => $cat) {
            foreach ($cat['conseils'] as $c) {
                $fiche = DeductionCiblage::pour($c['titre'], $c['contenu']);
                if (!self::admissible($c, $fiche, $ctx, $aujourdhui)) {
                    continue;
                }
                $carte = self::noter($c, $fiche, $slug, $cat, $scoresCategories[$slug] ?? null, $ctx, $aujourdhui);
                if ($carte !== null) {
                    $candidats[] = $carte;
                }
            }
        }
        return ['conseils' => self::diversifier($candidats, $ctx), 'notice' => self::notice($ctx)];
    }

    /** Filtres stricts : un conseil qui ne peut pas convenir n'est jamais proposé. */
    public static function admissible(array $c, array $fiche, ContexteBienEtre $ctx, string $aujourdhui): bool
    {
        if (($c['date'] ?? '') > $aujourdhui || in_array($c['id'], $ctx->ecartes, true)) {
            return false;
        }
        if ($ctx->age !== null && isset($fiche['age']) && ($ctx->age < $fiche['age'][0] || $ctx->age > $fiche['age'][1])) {
            return false;
        }
        if ($ctx->objectif !== null && isset($fiche['o']) && !in_array($ctx->objectif, $fiche['o'], true)) {
            return false;
        }
        if ($ctx->activite !== null && isset($fiche['act']) && !in_array($ctx->activite, $fiche['act'], true)) {
            return false;
        }
        // Garde-fous : rien sur l'énergie ou le poids avant 18 ans (ou âge inconnu) ; pas de perte de poids si l'IMC est bas.
        if (!empty($fiche['cal']) && ($ctx->age === null || $ctx->age < 18)) {
            return false;
        }
        // Pas de conseil de perte de poids si l'IMC est bas, ni avant 18 ans.
        if (isset($fiche['o']) && $fiche['o'] === ['perte'] && (($ctx->imc !== null && $ctx->imc < 18.5) || ($ctx->age !== null && $ctx->age < 18))) {
            return false;
        }
        return true;
    }

    private static function noter(array $c, array $fiche, string $slug, array $cat, ?array $scoreCat, ContexteBienEtre $ctx, string $aujourdhui): ?array
    {
        $score = 0.0;
        $perso = 0.0;
        $raisons = [];
        $besoins = [];

        if ($ctx->objectif !== null && isset($fiche['o'])) {
            $perso += self::POINTS['objectif'];
            $raisons[] = 'Objectif : ' . mb_strtolower(ContexteBienEtre::OBJECTIFS[$ctx->objectif], 'UTF-8');
            $besoins[] = 'objectif';
        }
        if ($ctx->activite !== null && isset($fiche['act'])) {
            $perso += self::POINTS['activite'];
            $raisons[] = self::RAISON_ACTIVITE[$ctx->activite];
        }
        if ($ctx->age !== null && isset($fiche['age'])) {
            $perso += self::POINTS['age'];
            $raisons[] = 'Adapté à votre âge';
        }
        $conditions = 0;
        foreach ($fiche['c'] ?? [] as $cond) {
            if (!isset($ctx->conditions[$cond]) || $conditions >= 3) {
                continue;
            }
            $info = $ctx->conditions[$cond];
            $perso += self::POINTS[$info['source']];
            // Le journal passe avant le questionnaire dans les raisons affichées.
            if ($info['source'] === 'journal') {
                array_unshift($raisons, $info['raison']);
            } else {
                $raisons[] = $info['raison'];
            }
            $besoins[] = $cond;
            $conditions++;
        }

        // Un conseil prévu pour une situation précise (ex. « boire peu ») n'est pas proposé sur la seule foi de sa
        // catégorie : il faut qu'au moins une de ses conditions, ou l'objectif ou l'activité, corresponde.
        if ($perso === 0.0 && ($scoreCat === null || isset($fiche['c']))) {
            return null;   // aucune raison valable de proposer ce conseil à cette personne
        }
        if ($scoreCat !== null) {
            $score += min(8, $scoreCat['score']) * 0.5;
            foreach ($scoreCat['raisons'] as $r) {
                // « Utile pour votre objectif » répète la raison « Objectif : … » déjà donnée.
                if (!(in_array('objectif', $besoins, true) && str_starts_with($r, 'Utile pour votre objectif'))) {
                    $raisons[] = $r;
                }
            }
        }

        $score += $perso + ($fiche['p'] ?? 2) * 0.5;
        if (isset($c['date']) && $c['date'] >= date('Y-m-d', strtotime($aujourdhui . ' -45 days'))) {
            $score += 0.3;
        }
        if (in_array($c['id'], $ctx->vus, true)) {
            $score += self::POINTS['vu'];
        }

        [$texte, $action] = self::decouper($c['contenu']);
        return [
            'id' => $c['id'], 'titre' => $c['titre'], 'texte' => $texte, 'action' => $action,
            'repere' => isset($fiche['r']) ? ReperesSante::phrase($fiche['r'], $ctx) : null,
            'slug' => $slug, 'label' => $cat['label'], 'image' => $cat['image'] ?? null,
            'raisons' => array_slice(array_values(array_unique($raisons)), 0, 3),
            'type' => $perso >= self::SEUIL_PERSONNALISE ? 'personnalise' : 'general',
            'origine' => $fiche['origine'] ?? 'referentiel',
            'besoins' => $besoins, 'score' => round($score, 2),
            'ordre' => crc32($ctx->graine . '|' . date('o-W', strtotime($aujourdhui)) . '|' . $c['id']),
        ];
    }

    /** Sélection gloutonne : meilleur score d'abord, en limitant les doublons de catégorie et de besoin. */
    private static function diversifier(array $candidats, ContexteBienEtre $ctx): array
    {
        $choisis = [];
        $parCategorie = [];
        $besoinsCouverts = [];

        // 1re passe : chaque signal confirmé par le journal (le plus fiable) obtient au moins un conseil, s'il en existe.
        $signaux = array_keys(array_filter($ctx->conditions, static fn (array $c): bool => $c['source'] === 'journal'));
        foreach (array_slice($signaux, 0, 3) as $signal) {
            if (in_array($signal, $besoinsCouverts, true)) {
                continue;
            }
            $meilleur = null;
            foreach ($candidats as $i => $c) {
                if (in_array($signal, $c['besoins'], true) && ($parCategorie[$c['slug']] ?? 0) < self::MAX_PAR_CATEGORIE
                    && ($meilleur === null || [$c['score'], -$c['ordre']] > [$candidats[$meilleur]['score'], -$candidats[$meilleur]['ordre']])) {
                    $meilleur = $i;
                }
            }
            if ($meilleur !== null) {
                $c = $candidats[$meilleur];
                unset($candidats[$meilleur]);
                $choisis[] = $c;
                $parCategorie[$c['slug']] = ($parCategorie[$c['slug']] ?? 0) + 1;
                $besoinsCouverts = array_merge($besoinsCouverts, $c['besoins']);
            }
        }

        // 2e passe : on complète par score, en limitant les doublons de catégorie et de besoin.
        while (count($choisis) < self::MAX && $candidats !== []) {
            $meilleur = null;
            $meilleurScore = -INF;
            foreach ($candidats as $i => $c) {
                if (($parCategorie[$c['slug']] ?? 0) >= self::MAX_PAR_CATEGORIE) {
                    continue;
                }
                $s = $c['score'];
                $nouveaux = array_diff($c['besoins'], $besoinsCouverts);
                if ($c['besoins'] !== [] && $nouveaux === []) {
                    $s += self::POINTS['repetition'];
                }
                if ($s > $meilleurScore || ($s === $meilleurScore && $c['ordre'] < $candidats[$meilleur]['ordre'])) {
                    [$meilleur, $meilleurScore] = [$i, $s];
                }
            }
            if ($meilleur === null) {
                break;
            }
            $c = $candidats[$meilleur];
            unset($candidats[$meilleur]);
            $choisis[] = $c;
            $parCategorie[$c['slug']] = ($parCategorie[$c['slug']] ?? 0) + 1;
            $besoinsCouverts = array_merge($besoinsCouverts, $c['besoins']);
        }
        // Les conseils personnalisés d'abord, puis les conseils généraux.
        usort($choisis, static fn (array $a, array $b): int => [$a['type'] !== 'personnalise', -$a['score']] <=> [$b['type'] !== 'personnalise', -$b['score']]);
        return $choisis;
    }

    /** Sépare l'explication de l'action concrète (« À essayer : … »), si le conseil en contient une. */
    public static function decouper(string $contenu): array
    {
        $parts = preg_split('/\s*À essayer\s*:\s*/u', $contenu, 2);
        if (count($parts) !== 2 || trim($parts[1]) === '') {
            return [trim($contenu), null];
        }
        $action = trim($parts[1]);
        return [trim($parts[0]), mb_strtoupper(mb_substr($action, 0, 1)) . mb_substr($action, 1)];
    }

    /** Message de prudence quand l'objectif choisi demande un avis professionnel (repris du module Nutrition, en lecture). */
    private static function notice(ContexteBienEtre $ctx): ?string
    {
        if ($ctx->age !== null && $ctx->age < 18 && in_array($ctx->objectif, ['perte', 'prise'], true)) {
            return 'Avant 18 ans, un objectif de poids se discute avec un médecin : les conseils ci-dessous portent sur les habitudes, pas sur les calories.';
        }
        if ($ctx->imc !== null && in_array($ctx->objectif, ['perte', 'prise'], true)) {
            return NutritionPlan::goalNotice($ctx->objectif, $ctx->imc);
        }
        return null;
    }
}
