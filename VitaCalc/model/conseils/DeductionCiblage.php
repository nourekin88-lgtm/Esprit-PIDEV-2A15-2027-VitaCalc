<?php
declare(strict_types=1);

/**
 * Ciblage d'un conseil absent du référentiel (créé par l'admin, ou renommé) : déduit de son titre et de son
 * contenu avec un petit lexique. Moins précis qu'une fiche, mais automatique, et sans colonne en base.
 * Les mots sont cherchés en début de mot, sur le texte normalisé (minuscules, sans accents).
 */
final class DeductionCiblage
{
    private const OBJECTIFS = [
        'prise' => ['prise de masse', 'prendre du poids', 'grossir', 'surplus', 'dense en energie', 'collation nourrissante'],
        'muscle' => ['muscle', 'musculation', 'proteine', 'hypertrophie', 'charge'],
        'perte' => ['perte de poids', 'perdre du poids', 'mincir', 'satiete', 'grignot', 'deficit'],
        'endurance' => ['endurance', 'course a pied', 'cardio', 'footing', 'marathon'],
    ];
    private const CONDITIONS = [
        'examens' => ['examen', 'revision', 'reviser', 'partiel', 'epreuve'],
        'etudiant' => ['etudiant', 'etudes', 'cours', 'revision'],
        'salarie' => ['bureau', 'reunion', 'collegue', 'travail'],
        'longues_journees' => ['longue journee', 'journee chargee', 'assis longtemps'],
        'ecrans_eleves' => ['ecran', 'telephone', 'smartphone', 'notification', 'reseaux sociaux'],
        'stress_eleve' => ['stress', 'anxiete', 'pression', 'tension'],
        'humeur_basse' => ['moral', 'tristesse', 'deprime', 'emotion'],
        'sommeil_court' => ['manque de sommeil', 'nuit courte', 'dette de sommeil'],
        'sommeil_irregulier' => ['horaire irregulier', 'rythme', 'grasse matinee'],
        'reveil_precoce' => ['reveil nocturne', 'reveil precoce', 'rendormir'],
        'eau_faible' => ['boire', 'eau', 'gourde', 'hydrat'],
    ];
    private const ACTIVITES = [
        'faible' => ['debutant', 'commencer a bouger', 'sedentaire', 'premiers pas'],
        'active' => ['athlete', 'competition', 'entrainement intense'],
    ];

    /** Fiche déduite (même format qu'une fiche du référentiel), avec 'origine' = deduit ou general. */
    public static function deduire(string $titre, string $contenu): array
    {
        $texte = ' ' . MoteurConseils::normaliser($titre . ' ' . $contenu) . ' ';
        $trouve = static function (array $mots) use ($texte): bool {
            foreach ($mots as $mot) {
                if (str_contains($texte, ' ' . $mot)) {
                    return true;
                }
            }
            return false;
        };
        $fiche = ['p' => 2];
        $objectifs = array_keys(array_filter(self::OBJECTIFS, $trouve));
        if ($objectifs !== []) {
            $fiche['o'] = in_array('prise', $objectifs, true) || in_array('muscle', $objectifs, true)
                ? array_values(array_unique(array_merge($objectifs, ['prise', 'muscle'])))
                : $objectifs;
        }
        $conditions = array_keys(array_filter(self::CONDITIONS, $trouve));
        if ($conditions !== []) {
            $fiche['c'] = $conditions;
        }
        $activites = array_keys(array_filter(self::ACTIVITES, $trouve));
        if ($activites !== []) {
            $fiche['act'] = $activites;
        }
        if ($trouve(['adolescent', 'ado ', 'lyceen', 'collegien'])) {
            $fiche['age'] = [12, 17];
        } elseif ($trouve(['senior', 'personne agee'])) {
            $fiche['age'] = [60, 120];
        }
        if ($trouve(['calorie', 'kcal', 'regime', 'perte de poids', 'prise de poids', 'surplus', 'deficit'])) {
            $fiche['cal'] = true;
        }
        $fiche['origine'] = count($fiche) > 1 ? 'deduit' : 'general';
        return $fiche;
    }

    /** Fiche du référentiel si elle existe, sinon fiche déduite. */
    public static function pour(string $titre, string $contenu): array
    {
        $fiche = ReferentielCiblage::fiche($titre);
        if ($fiche !== null) {
            return $fiche + ['origine' => 'referentiel'];
        }
        return self::deduire($titre, $contenu);
    }
}
