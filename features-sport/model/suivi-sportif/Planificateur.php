<?php
declare(strict_types=1);

/**
 * Compose un programme hebdomadaire personnalisé à partir de la bibliothèque d'exercices.
 * Les choix sont déterministes : les mêmes besoins donnent toujours le même programme (lien partageable).
 */
final class Planificateur
{
    public const DUREES = [20 => '20 minutes', 30 => '30 minutes', 45 => '45 minutes', 60 => '1 heure'];
    public const JOURS = [2 => '2 jours', 3 => '3 jours', 4 => '4 jours', 5 => '5 jours', 6 => '6 jours'];
    public const MATERIEL = ['aucun' => 'Aucun matériel (à la maison)', 'halteres' => 'J’ai des haltères'];

    private const RANG = ['debutant' => 1, 'intermediaire' => 2, 'avance' => 3];
    private const REPOS = ['perte' => 30, 'masse' => 75, 'maintien' => 45, 'souplesse' => 15];
    private const SEMAINE = [
        2 => ['Lundi', 'Jeudi'],
        3 => ['Lundi', 'Mercredi', 'Vendredi'],
        4 => ['Lundi', 'Mardi', 'Jeudi', 'Samedi'],
        5 => ['Lundi', 'Mardi', 'Mercredi', 'Vendredi', 'Samedi'],
        6 => ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'],
    ];
    private const TITRES = [
        'cardio' => 'Cardio et dépense calorique', 'force:haut' => 'Haut du corps', 'force:bas' => 'Bas du corps',
        'force:core' => 'Abdos et dos', 'force:tout' => 'Corps entier', 'souple' => 'Souplesse et récupération',
    ];

    /** Valeurs reconnues ; toute autre valeur est ramenée à un choix par défaut. */
    public static function besoins(array $source): array
    {
        $texte = static fn (string $k): string => is_string($source[$k] ?? null) ? $source[$k] : '';
        $objectif = $texte('objectif');
        $niveau = $texte('niveau');
        $duree = (int) $texte('duree');
        $jours = (int) $texte('jours');
        $materiel = $texte('materiel');
        return [
            'objectif' => isset(SportSchema::OBJECTIFS[$objectif]) ? $objectif : 'perte',
            'niveau' => isset(self::RANG[$niveau]) ? $niveau : 'debutant',
            'duree' => isset(self::DUREES[$duree]) ? $duree : 30,
            'jours' => isset(self::JOURS[$jours]) ? $jours : 3,
            'materiel' => isset(self::MATERIEL[$materiel]) ? $materiel : 'aucun',
            'sans_saut' => $texte('sans_saut') === '1',
        ];
    }

    public static function generer(array $exercices, array $b): array
    {
        $rang = self::RANG[$b['niveau']];
        $pool = array_values(array_filter($exercices, static fn (array $x): bool =>
            (self::RANG[$x['niveau']] ?? 1) <= $rang
            && ($x['equipement'] === 'aucun' || $b['materiel'] === 'halteres')
            && !($b['sans_saut'] && (int) $x['impact_fort'] === 1)));

        $alertes = [];
        $modes = self::modes($b['objectif'], $b['jours']);
        $jours = [];
        foreach ($modes as $i => $mode) {
            $jours[] = self::seance($pool, $b, $mode, $i, $alertes) + [
                'numero' => $i + 1, 'jour' => self::SEMAINE[$b['jours']][$i], 'mode' => $mode, 'titre' => self::TITRES[$mode],
            ];
        }
        if (min(array_column($jours, 'minutes')) < $b['duree'] * 0.75) {
            $alertes[] = 'Certaines séances (souplesse ou abdos) sont plus courtes que le temps choisi : la bibliothèque compte encore peu d’exercices de ce type. Profite du temps restant pour marcher ou t’étirer librement.';
        }
        $totaux = [
            'seances' => count($jours),
            'minutes' => array_sum(array_column($jours, 'minutes')),
            'calories' => array_sum(array_column($jours, 'calories')),
        ];
        $reposJours = array_values(array_diff(['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'], self::SEMAINE[$b['jours']]));
        return ['jours' => $jours, 'totaux' => $totaux, 'repos' => $reposJours, 'conseils' => self::conseils($b), 'alertes' => array_values(array_unique($alertes))];
    }

    /** Type de chaque séance de la semaine selon l'objectif. */
    private static function modes(string $objectif, int $jours): array
    {
        $plans = [
            'perte' => ['cardio', 'force:tout', 'cardio', 'force:bas', 'cardio', 'force:haut'],
            'masse' => $jours === 2 ? ['force:tout', 'force:tout'] : ['force:haut', 'force:bas', 'force:tout', 'force:haut', 'force:bas', 'force:core'],
            'maintien' => ['force:tout', 'cardio', 'force:tout', 'souple', 'force:tout', 'cardio'],
            'souplesse' => ['souple', 'force:core', 'souple', 'souple', 'force:core', 'souple'],
        ];
        return array_slice($plans[$objectif], 0, $jours);
    }

    private static function seance(array $pool, array $b, string $mode, int $index, array &$alertes): array
    {
        $T = $b['duree'];
        $chauffe = $T >= 30 ? 5 : 3;
        $calme = $mode === 'souple' ? 0 : ($T >= 45 ? 6 : ($T >= 30 ? 4 : 3));
        $principal = $T - $chauffe - $calme;
        $zone = str_starts_with($mode, 'force:') ? substr($mode, 6) : null;

        $parType = static fn (string|array $types): array => array_values(array_filter($pool, static fn (array $x): bool => in_array($x['type'], (array) $types, true)));
        $melange = static fn (array $liste): array => self::melanger($liste, $index . $b['objectif'] . $mode);
        $vise = static fn (array $liste): array => array_values(array_filter($liste, static fn (array $x): bool =>
            in_array($b['objectif'], explode(',', (string) $x['objectifs']), true)));

        // Principal
        if ($mode === 'cardio') {
            $cardio = $melange($vise($parType(['cardio', 'hiit'])));
            $force = $melange(array_values(array_filter($vise($parType(['musculation', 'gainage'])), static fn (array $x): bool => $x['equipement'] === 'aucun')));
            $candidats = self::alterner($cardio, $force);
        } elseif ($mode === 'souple') {
            $etir = $melange($parType(['etirement', 'yoga', 'mobilite', 'equilibre', 'pilates']));
            $gainage = $melange(array_values(array_filter($vise($parType(['gainage', 'pilates', 'musculation'])), static fn (array $x): bool => $x['zone'] === 'core')));
            $candidats = self::alterner($etir, $gainage);
        } else {
            $force = $vise($parType(['musculation', 'gainage']));
            $cible = array_values(array_filter($force, static fn (array $x): bool => $zone === 'tout' || $x['zone'] === $zone || $x['zone'] === 'tout'));
            if (count($cible) < 3) {
                $alertes[] = 'Peu d’exercices correspondent exactement à ton profil : certaines séances reprennent des exercices proches. Demande à l’équipe d’en ajouter.';
                $cible = array_values(array_filter($parType(['musculation', 'gainage']), static fn (array $x): bool => $zone === 'tout' || $x['zone'] === $zone || $x['zone'] === 'tout'));
            }
            $candidats = $melange($cible);
        }
        $blocPrincipal = self::remplir($candidats, $principal, $b, [], $T <= 20 ? 2 : 3);
        $manque = $principal - array_sum(array_column($blocPrincipal, 'minutes'));
        if ($zone !== null && $manque > 3) {
            // Peu d'exercices pour cette zone : on complète avec des exercices proches (abdos, puis le reste).
            $deja = array_column(array_column($blocPrincipal, 'ex'), 'id');
            $voisins = array_values(array_filter($vise($parType(['musculation', 'gainage'])), static fn (array $x): bool => !in_array($x['id'], $deja, true)));
            usort($voisins, static fn (array $p, array $q): int => [(int) ($p['zone'] !== 'core'), crc32($p['nom'] . $index)] <=> [(int) ($q['zone'] !== 'core'), crc32($q['nom'] . $index)]);
            $blocPrincipal = array_merge($blocPrincipal, self::remplir($voisins, $manque, $b, [], 0));
        }
        $blocPrincipal = self::reduire(self::completer($blocPrincipal, $principal, $b), $principal, $b);

        $utilises = array_column(array_column($blocPrincipal, 'ex'), 'id');
        // Échauffement : cardio léger, hors exercices déjà utilisés
        $legers = array_values(array_filter($parType(['cardio', 'mobilite']), static fn (array $x): bool => !in_array($x['id'], $utilises, true)));
        usort($legers, static fn (array $p, array $q): int => [self::RANG[$p['niveau']], crc32($p['nom'] . $index)] <=> [self::RANG[$q['niveau']], crc32($q['nom'] . $index)]);
        $blocChauffe = self::remplir($legers, $chauffe, $b, ['series' => 2], 1);

        // Retour au calme : étirements adaptés à la zone travaillée
        $etirements = array_values(array_filter($parType(['etirement', 'yoga']), static fn (array $x): bool => !in_array($x['id'], $utilises, true)));
        usort($etirements, static fn (array $p, array $q): int =>
            [self::zonePertinente($p, $zone), crc32($p['nom'] . $index)] <=> [self::zonePertinente($q, $zone), crc32($q['nom'] . $index)]);
        $blocCalme = $calme > 0 ? self::remplir($etirements, $calme, $b, ['series' => 2], 2) : [];

        $blocs = [];
        if ($blocChauffe) { $blocs[] = ['phase' => 'Échauffement', 'icone' => 'energy', 'items' => $blocChauffe]; }
        $blocs[] = ['phase' => $mode === 'souple' ? 'Étirements et gainage doux' : 'Bloc principal', 'icone' => 'dumbbell', 'items' => $blocPrincipal];
        if ($blocCalme) { $blocs[] = ['phase' => 'Retour au calme', 'icone' => 'leaf', 'items' => $blocCalme]; }

        $minutes = 0;
        $calories = 0;
        foreach ($blocs as $bloc) {
            $minutes += array_sum(array_column($bloc['items'], 'minutes'));
            $calories += array_sum(array_column($bloc['items'], 'calories'));
        }
        if ($blocPrincipal === []) {
            $alertes[] = 'Aucun exercice ne correspond à ces critères : essaie un autre niveau ou le matériel disponible.';
        }
        return ['blocs' => $blocs, 'minutes' => $minutes, 'calories' => $calories];
    }

    /** Ajoute des exercices jusqu'à remplir le temps demandé (tolérance d'une minute, $minimum exercices au moins). */
    private static function remplir(array $candidats, int $budget, array $b, array $forcer, int $minimum): array
    {
        $items = [];
        $total = 0;
        foreach ($candidats as $ex) {
            $p = self::prescrire($ex, $b, $forcer);
            $depasse = $total + $p['minutes'] > $budget + 1;
            if ($depasse && count($items) >= $minimum) {
                continue;
            }
            $items[] = $p;
            $total += $p['minutes'];
            if ($total >= $budget - 1 && count($items) >= $minimum) {
                break;
            }
        }
        return $items;
    }

    /** Si la bibliothèque ne suffit pas à remplir la séance, on ajoute des séries plutôt que de raccourcir l'entraînement. */
    private static function completer(array $items, int $budget, array $b): array
    {
        for ($tour = 0; $tour < 4; $tour++) {
            $ajoute = false;
            foreach ($items as $k => $item) {
                if (array_sum(array_column($items, 'minutes')) >= $budget - 1) {
                    return $items;
                }
                if ($item['series'] < 5) {
                    $items[$k] = self::prescrire($item['ex'], $b, ['series' => $item['series'] + 1]);
                    $ajoute = true;
                }
            }
            if (!$ajoute) {
                break;
            }
        }
        return $items;
    }

    /** Si la séance dépasse le temps choisi (niveau avancé, peu d'exercices), on retire des séries. */
    private static function reduire(array $items, int $budget, array $b): array
    {
        for ($tour = 0; $tour < 4; $tour++) {
            foreach (array_reverse(array_keys($items)) as $k) {
                if (array_sum(array_column($items, 'minutes')) <= $budget + 1) {
                    return $items;
                }
                if ($items[$k]['series'] > 2) {
                    $items[$k] = self::prescrire($items[$k]['ex'], $b, ['series' => $items[$k]['series'] - 1]);
                }
            }
        }
        return $items;
    }

    /** Séries, répétitions/secondes, repos, durée et calories pour un exercice, selon le profil. */
    private static function prescrire(array $ex, array $b, array $forcer): array
    {
        $rang = self::RANG[$b['niveau']];
        $series = (int) $ex['series'];
        $valeur = (int) $ex['repetitions'];
        if (in_array($ex['type'], ['etirement', 'yoga', 'mobilite', 'equilibre'], true)) {
            $valeur = max(15, (int) (round($valeur * [1 => 0.85, 2 => 1.0, 3 => 1.2][$rang] / 5) * 5));
        } else {
            $series = max(2, min(5, $series + [1 => -1, 2 => 0, 3 => 1][$rang]));
            if ($ex['unite'] === 'secondes') {
                $valeur = max(15, (int) (round($valeur * [1 => 0.8, 2 => 1.0, 3 => 1.3][$rang] / 5) * 5));
            } elseif ($b['objectif'] === 'perte') {
                $valeur = (int) round($valeur * 1.2);
            } elseif ($b['objectif'] === 'masse') {
                $valeur = min($valeur, 12);
            }
        }
        $series = (int) ($forcer['series'] ?? $series);
        $repos = in_array($ex['type'], ['etirement', 'yoga', 'mobilite', 'equilibre'], true) ? 10 : ($ex['type'] === 'hiit' ? 15 : ($ex['type'] === 'cardio' ? 20 : self::REPOS[$b['objectif']]));
        $travail = $ex['unite'] === 'secondes' ? $valeur : $valeur * 3.5;
        $minutes = max(1, (int) ceil($series * ($travail + $repos) / 60));
        $calories = (int) round(((int) $ex['calories']) * $minutes / max(1, (int) $ex['duree_minutes']));
        return ['ex' => $ex, 'series' => $series, 'valeur' => $valeur, 'unite' => $ex['unite'], 'repos' => $repos, 'minutes' => $minutes, 'calories' => $calories];
    }

    private static function melanger(array $liste, string $graine): array
    {
        usort($liste, static fn (array $p, array $q): int => crc32($p['nom'] . $graine) <=> crc32($q['nom'] . $graine));
        return $liste;
    }

    private static function alterner(array $a, array $b): array
    {
        $out = [];
        for ($i = 0, $n = max(count($a), count($b)); $i < $n; $i++) {
            if (isset($a[$i])) { $out[] = $a[$i]; }
            if (isset($b[$i])) { $out[] = $b[$i]; }
        }
        return $out;
    }

    /** 0 = étirement de la zone travaillée (passe en premier). */
    private static function zonePertinente(array $x, ?string $zone): int
    {
        return ($zone === null || $zone === 'tout' || $x['zone'] === $zone || $x['zone'] === 'tout') ? 0 : 1;
    }

    private static function conseils(array $b): array
    {
        $communs = [
            ['Progression', 'Semaines 1 et 2 : apprends les gestes. Semaines 3 et 4 : ajoute 2 répétitions ou 5 secondes. Semaines 5 et 6 : ajoute une série. Semaine 7 : allège, puis recommence un cran au-dessus.'],
            ['Hydratation', 'Bois un verre d’eau avant la séance et quelques gorgées entre les exercices.'],
        ];
        $specifiques = [
            'perte' => ['Pour perdre du poids', 'Ajoute 20 à 30 minutes de marche rapide les jours de repos. La régularité compte plus que l’intensité : mieux vaut 3 séances tenues que 6 abandonnées.'],
            'masse' => ['Pour prendre du muscle', 'Augmente la charge dès que tu réalises toutes les séries sans difficulté. Dors 7 à 8 heures et mange assez de protéines : retrouve des idées dans le module nutrition.'],
            'maintien' => ['Pour rester en forme', 'Varie les séances d’une semaine à l’autre pour garder la motivation, et garde un jour de repos complet.'],
            'souplesse' => ['Pour gagner en souplesse', 'Reste dans un inconfort modéré, jamais dans la douleur. Respire lentement : l’expiration aide le muscle à se relâcher.'],
        ];
        $communs[] = $specifiques[$b['objectif']];
        $communs[] = ['Écoute ton corps', 'Si une douleur vive apparaît, arrête l’exercice. En cas de problème de santé ou de blessure, demande l’avis d’un médecin avant de commencer.'];
        return $communs;
    }
}
