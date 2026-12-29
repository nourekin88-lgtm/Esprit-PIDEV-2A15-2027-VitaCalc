<?php
declare(strict_types=1);

/**
 * Repères de santé publique utilisés par le module Conseils, réunis au même endroit avec leur source.
 * Ce sont des repères généraux pour des personnes en bonne santé : jamais des prescriptions médicales.
 * Service sans état (aucune table, aucun attribut d'entité).
 */
final class ReperesSante
{
    public const SOURCES = [
        'sommeil' => 'National Sleep Foundation (2015) et American Academy of Sleep Medicine',
        'eau' => 'EFSA, valeurs de référence pour l’eau (2010)',
        'proteines' => 'EFSA (population générale) et International Society of Sports Nutrition (2017)',
        'activite' => 'Organisation mondiale de la santé, lignes directrices 2020',
        'poids' => 'NICE (Royaume-Uni), recommandations sur la perte de poids',
        'prise' => 'Revue de Larson-Meyer et al., Current Nutrition Reports (2022)',
    ];

    /** Tranche d'âge utilisée par le moteur : enfant, ado, jeune (18-25), adulte (26-64), senior (65+). */
    public static function trancheAge(?int $age): ?string
    {
        if ($age === null || $age <= 0) {
            return null;
        }
        return match (true) {
            $age < 13 => 'enfant',
            $age < 18 => 'ado',
            $age < 26 => 'jeune',
            $age < 65 => 'adulte',
            default => 'senior',
        };
    }

    /**
     * Besoin de sommeil selon l'âge, en minutes : [minimum, maximum, cible].
     * La cible est le minimum + 30 min, sans dépasser le maximum. Âge inconnu : repère adulte.
     */
    public static function sommeil(?int $age): array
    {
        [$min, $max, $libelle] = match (self::trancheAge($age)) {
            'enfant' => [9 * 60, 11 * 60, 'enfant de 6 à 12 ans'],
            'ado' => [8 * 60, 10 * 60, 'adolescent de 13 à 17 ans'],
            'senior' => [7 * 60, 8 * 60, 'adulte de 65 ans et plus'],
            default => [7 * 60, 9 * 60, $age === null ? 'adulte (âge non renseigné)' : 'adulte de 18 à 64 ans'],
        };
        return ['mini' => $min, 'maxi' => $max, 'cible' => min($max, $min + 30), 'libelle' => $libelle,
            'source' => self::SOURCES['sommeil']];
    }

    /**
     * Repères d'eau par jour (EFSA 2010), valables pour une activité modérée et une température modérée :
     *  - eau totale (boissons + aliments) : 2,5 L pour un homme et 2,0 L pour une femme dès 14 ans (garçons de 9 à 13 ans
     *    2,1 L, filles 1,9 L) ;
     *  - eau à boire : environ 80 % du total, le reste vient des aliments.
     * Aucune valeur n'est ajoutée pour l'activité : l'EFSA ne publie pas de repère chiffré pour la personne sédentaire ni
     * pour le sport. Le besoin augmente avec la sueur, la chaleur et la durée de l'effort (voir 'sportif' dans le résultat).
     * Genre non renseigné ou non binaire : fourchette entre les deux repères. Le paramètre $activite sert seulement à
     * signaler qu'une personne active doit adapter selon sa transpiration.
     */
    public static function eau(?string $genre, ?int $age, ?string $activite): array
    {
        $ado = $age !== null && $age >= 9 && $age < 14;
        [$femme, $homme] = $ado ? [1.9, 2.1] : [2.0, 2.5];
        $total = match ($genre) {
            'femme' => [$femme, $femme],
            'homme' => [$homme, $homme],
            default => [$femme, $homme],
        };
        $boissons = [round($total[0] * 0.8, 2), round($total[1] * 0.8, 2)];
        $milieu = ($boissons[0] + $boissons[1]) / 2;
        return [
            'total' => $total,
            'litres' => $boissons,
            'verres' => max(5, min(14, (int) round($milieu / 0.25))),
            'precis' => in_array($genre, ['femme', 'homme'], true),
            'sportif' => in_array($activite, ['moderee', 'active'], true),
            'source' => self::SOURCES['eau'],
        ];
    }

    /**
     * Repère de protéines en g/jour (adultes uniquement, poids connu).
     * Population générale : 0,83 g/kg (EFSA). Personne qui s'entraîne : 1,4 à 2,0 g/kg (ISSN).
     */
    public static function proteines(?float $poids, ?int $age, bool $sportif): ?array
    {
        if ($poids === null || $poids <= 0 || $age === null || $age < 18) {
            return null;
        }
        return $sportif
            ? ['g' => [(int) round($poids * 1.4), (int) round($poids * 2.0)], 'parKg' => '1,4 à 2,0 g/kg', 'source' => self::SOURCES['proteines']]
            : ['g' => [(int) round($poids * 0.83), (int) round($poids * 0.83)], 'parKg' => '0,83 g/kg', 'source' => self::SOURCES['proteines']];
    }

    /** Activité recommandée par l'OMS selon l'âge. */
    public static function activite(?int $age): array
    {
        if ($age !== null && $age < 18) {
            return ['texte' => '60 minutes d’activité modérée à soutenue par jour en moyenne, avec du renforcement 3 jours par semaine',
                'source' => self::SOURCES['activite']];
        }
        return ['texte' => '150 à 300 minutes d’activité modérée par semaine, et du renforcement musculaire au moins 2 jours par semaine',
            'source' => self::SOURCES['activite']];
    }

    /** IMC arrondi à une décimale, ou null si les mesures manquent. */
    public static function imc(?float $poids, ?float $tailleCm): ?float
    {
        if ($poids === null || $tailleCm === null || $poids <= 0 || $tailleCm < 100) {
            return null;
        }
        return round($poids / (($tailleCm / 100) ** 2), 1);
    }

    /**
     * Phrase « repère pour vous » ajoutée sous certains conseils (clé définie dans le référentiel de ciblage).
     * Retourne null si le repère ne s'applique pas à ce profil (âge, données manquantes…).
     */
    public static function phrase(string $cle, ContexteBienEtre $ctx): ?string
    {
        $nombre = static fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ' '), '0'), ',');
        switch ($cle) {
            case 'proteines':
                $p = self::proteines($ctx->poids, $ctx->age, $ctx->estSportif());
                return $p === null ? null : sprintf('Repère pour vous : environ %d à %d g de protéines par jour (%s), à répartir sur 3 ou 4 repas.',
                    $p['g'][0], $p['g'][1], $p['parKg']);
            case 'surplus':
                return $ctx->age !== null && $ctx->age >= 18
                    ? 'Repère : un surplus modéré, de l’ordre de 300 à 500 kcal par jour, suffit ; au-delà, on stocke surtout de la graisse.'
                    : null;
            case 'rythme_perte':
                return $ctx->age !== null && $ctx->age >= 18
                    ? 'Repère : viser au plus 0,5 à 1 kg par semaine. Plus vite, on perd aussi du muscle et on tient moins longtemps.'
                    : null;
            case 'activite':
                return 'Repère OMS : ' . self::activite($ctx->age)['texte'] . '.';
            case 'sommeil':
                $s = self::sommeil($ctx->age);
                return sprintf('Repère pour vous (%s) : %d à %d heures de sommeil par nuit.', $s['libelle'], intdiv($s['mini'], 60), intdiv($s['maxi'], 60));
            case 'eau':
                $e = self::eau($ctx->genre, $ctx->age, $ctx->activite);
                $l = $e['litres'];
                return 'Repère pour vous : ' . ($l[0] === $l[1] ? 'environ ' . $nombre($l[0]) : $nombre($l[0]) . ' à ' . $nombre($l[1]))
                    . ' L de boissons par jour, soit à peu près ' . $e['verres'] . ' verres'
                    . ($e['sportif'] ? ', à ajuster selon votre transpiration.' : ', davantage s’il fait chaud.');
        }
        return null;
    }
}
