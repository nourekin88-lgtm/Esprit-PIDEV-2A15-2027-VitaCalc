<?php
declare(strict_types=1);

/**
 * Tout ce que le moteur sait de la personne, assemblé en un seul objet (service, pas une entité) :
 *  - le profil du module Nutrition, lu sans rien modifier (âge, genre, poids, taille, objectif, activité) ;
 *  - les réponses au questionnaire Conseils (session) ;
 *  - les signaux du journal calculés dans le navigateur (session, jamais en base).
 * Les seuils du journal sont vérifiés ici : une donnée isolée ne déclenche jamais de signal.
 */
final class ContexteBienEtre
{
    /** Objectifs du module Nutrition (ChoixNutritionnel.objectif) et du questionnaire, ramenés à un seul vocabulaire. */
    public const OBJECTIFS = [
        'prise' => 'Prendre du poids', 'muscle' => 'Gagner du muscle', 'perte' => 'Perdre du poids',
        'maintien' => 'Conserver son poids', 'endurance' => 'Endurance',
    ];
    public const ACTIVITES = ['faible' => 'Activité faible', 'moderee' => 'Activité modérée', 'active' => 'Activité soutenue'];

    /** Signaux que le navigateur peut envoyer (liste fermée) et leur seuil minimal, vérifié côté serveur. */
    public const SIGNAUX_JOURNAL = ['sommeil_court', 'sommeil_irregulier', 'reveil_precoce', 'eau_faible', 'activite_baisse', 'humeur_basse', 'stress_recurrent'];

    public ?int $age = null;
    public ?string $genre = null;
    public ?float $poids = null;
    public ?float $taille = null;
    public ?float $imc = null;
    public ?string $tranche = null;
    public ?string $objectif = null;
    public ?string $objectifSource = null;
    public ?string $activite = null;
    /** condition => ['source' => 'journal'|'questionnaire', 'raison' => texte affiché] */
    public array $conditions = [];
    /** Identifiants de conseils vus les semaines précédentes (rotation) ou écartés par la personne. */
    public array $vus = [];
    public array $ecartes = [];
    public string $graine = 'anon';
    public bool $aDesDonnees = false;

    /**
     * @param array|null $profil   ['age','genre','poids','taille'] du module Nutrition, ou null
     * @param string     $objectifNutrition objectif choisi dans Nutrition ('' si aucun)
     * @param string|null $activiteNutrition activité choisie dans Nutrition (null si aucun choix enregistré)
     * @param array|null $questionnaire réponses validées par MoteurConseils::validerReponses
     * @param array|null $journal  signaux validés par self::validerJournal
     */
    public static function construire(?array $profil, string $objectifNutrition, ?string $activiteNutrition,
        ?array $questionnaire, ?array $journal, string $graine): self
    {
        $c = new self();
        $c->graine = $graine;
        if ($profil !== null) {
            $c->age = isset($profil['age']) ? (int) $profil['age'] : null;
            $c->genre = isset($profil['genre']) ? (string) $profil['genre'] : null;
            $c->poids = isset($profil['poids']) ? (float) $profil['poids'] : null;
            $c->taille = isset($profil['taille']) ? (float) $profil['taille'] : null;
            $c->imc = ReperesSante::imc($c->poids, $c->taille);
            $c->tranche = ReperesSante::trancheAge($c->age);
        }
        if (isset(self::OBJECTIFS[$objectifNutrition]) && $objectifNutrition !== 'endurance') {
            [$c->objectif, $c->objectifSource] = [$objectifNutrition, 'profil'];
        } elseif ($questionnaire !== null) {
            $c->objectif = match ($questionnaire['objectif'] ?? null) {
                'prise-de-masse' => 'muscle', 'perte-de-poids' => 'perte', 'maintien' => 'maintien', 'endurance' => 'endurance',
                default => null,
            };
            $c->objectifSource = $c->objectif === null ? null : 'questionnaire';
        }
        if ($activiteNutrition !== null && isset(self::ACTIVITES[$activiteNutrition])) {
            $c->activite = $activiteNutrition;
        }

        if ($questionnaire !== null) {
            $c->ajouterQuestionnaire($questionnaire);
        }
        if ($journal !== null) {
            $c->ajouterJournal($journal);
        }
        $c->aDesDonnees = $profil !== null || $questionnaire !== null || $c->conditions !== [];
        return $c;
    }

    private function ajouterQuestionnaire(array $q): void
    {
        $sommeil = $q['sommeil'] ?? null;
        if ($sommeil === 'mauvais' || $sommeil === 'moyen') {
            $this->conditions['sommeil_mauvais'] = ['source' => 'questionnaire',
                'raison' => $sommeil === 'mauvais' ? 'Vous jugez votre sommeil mauvais' : 'Vous jugez votre sommeil moyen'];
        }
        $stress = $q['stress'] ?? null;
        if ($stress === 'eleve') {
            $this->conditions['stress_eleve'] = ['source' => 'questionnaire', 'raison' => 'Vous déclarez un stress élevé'];
        } elseif ($stress === 'moyen') {
            $this->conditions['stress_moyen'] = ['source' => 'questionnaire', 'raison' => 'Vous déclarez un stress moyen'];
        }
        switch ($q['situation'] ?? null) {
            case 'examens':
                $this->conditions['examens'] = ['source' => 'questionnaire', 'raison' => 'Vous êtes en période d’examens'];
                $this->conditions['etudiant'] = ['source' => 'questionnaire', 'raison' => 'Vous êtes étudiant'];
                break;
            case 'etudiant':
                $this->conditions['etudiant'] = ['source' => 'questionnaire', 'raison' => 'Vous êtes étudiant'];
                break;
            case 'salarie':
                $this->conditions['salarie'] = ['source' => 'questionnaire', 'raison' => 'Vous travaillez en journée'];
                break;
        }
        if (($q['temps'] ?? null) === 'plus8') {
            $this->conditions['longues_journees'] = ['source' => 'questionnaire', 'raison' => 'Vos journées de travail ou d’études dépassent 8 h'];
        }
        if (($q['ecrans'] ?? null) === 'plus4') {
            $this->conditions['ecrans_eleves'] = ['source' => 'questionnaire', 'raison' => 'Plus de 4 h d’écran par jour hors travail'];
        }
    }

    private function ajouterJournal(array $j): void
    {
        $s = $j['signaux'];
        $besoin = ReperesSante::sommeil($this->age);
        $heures = intdiv($besoin['mini'], 60);
        // [nuits trop courtes, nuits notées sur 7 jours] : au moins 3 nuits notées et la moitié trop courtes.
        if (isset($s['sommeil_court']) && $s['sommeil_court'][1] >= 3 && $s['sommeil_court'][0] * 2 >= $s['sommeil_court'][1]) {
            $this->journal('sommeil_court', sprintf('Votre journal : moins de %d h sur %d des %d dernières nuits notées', $heures, ...$s['sommeil_court']));
        }
        // [écart moyen des heures de coucher en minutes, nuits notées] : au moins 4 nuits et plus d'une heure d'écart.
        if (isset($s['sommeil_irregulier']) && $s['sommeil_irregulier'][1] >= 4 && $s['sommeil_irregulier'][0] > 60) {
            $this->journal('sommeil_irregulier', 'Votre journal : vos heures de coucher varient de plus d’une heure');
        }
        // [réveils avant 5 h 30 avec une nuit trop courte, nuits notées] : au moins 3 réveils.
        if (isset($s['reveil_precoce']) && $s['reveil_precoce'][0] >= 3) {
            $this->journal('reveil_precoce', sprintf('Votre journal : réveil avant 5 h 30 sur %d des %d dernières nuits', ...$s['reveil_precoce']));
        }
        // [jours sous 60 % de l'objectif, jours notés] : au moins 4 jours notés, et la moitié en dessous.
        if (isset($s['eau_faible']) && $s['eau_faible'][1] >= 4 && $s['eau_faible'][0] * 2 >= $s['eau_faible'][1]) {
            $this->journal('eau_faible', sprintf('Votre journal : moins de 60 %% de votre objectif d’eau sur %d des %d jours notés', ...$s['eau_faible']));
        }
        // [séances les 14 jours d'avant, séances les 14 derniers jours] : au moins 4 avant, et au moins moitié moins.
        if (isset($s['activite_baisse']) && $s['activite_baisse'][0] >= 4 && $s['activite_baisse'][1] * 2 <= $s['activite_baisse'][0]) {
            $this->journal('activite_baisse', sprintf('Votre journal : %d séances guidées ces 2 semaines, contre %d les 2 précédentes',
                $s['activite_baisse'][1], $s['activite_baisse'][0]));
        }
        // [moyenne d'humeur × 10, check-ins sur 7 jours] : au moins 3 check-ins, moyenne de 2 sur 5 ou moins.
        if (isset($s['humeur_basse']) && $s['humeur_basse'][1] >= 3 && $s['humeur_basse'][0] <= 20) {
            $this->journal('humeur_basse', 'Votre journal : humeur plutôt basse sur vos derniers check-ins');
        }
        // [émotions de stress choisies, check-ins sur 7 jours] : au moins 3 fois.
        if (isset($s['stress_recurrent']) && $s['stress_recurrent'][0] >= 3) {
            $this->journal('stress_recurrent', sprintf('Votre journal : émotions de stress notées %d fois cette semaine', $s['stress_recurrent'][0]));
        }
        $this->vus = $j['vus'];
        $this->ecartes = $j['ecartes'];
    }

    private function journal(string $cle, string $raison): void
    {
        $this->conditions[$cle] = ['source' => 'journal', 'raison' => $raison];
    }

    /**
     * Contrôle ce que le navigateur envoie : liste fermée de signaux, nombres entiers bornés, listes d'identifiants courtes.
     * Retourne null si le format est invalide.
     */
    public static function validerJournal(string $json): ?array
    {
        if (strlen($json) > 4000) {
            return null;
        }
        $d = json_decode($json, true);
        if (!is_array($d)) {
            return null;
        }
        $signaux = [];
        foreach (self::SIGNAUX_JOURNAL as $cle) {
            $v = $d['s'][$cle] ?? null;
            if (is_array($v) && count($v) === 2 && is_int($v[0] ?? null) && is_int($v[1] ?? null)
                && $v[0] >= 0 && $v[0] <= 600 && $v[1] >= 0 && $v[1] <= 600) {
                $signaux[$cle] = [$v[0], $v[1]];
            }
        }
        $ids = static fn ($l): array => is_array($l)
            ? array_values(array_unique(array_filter($l, static fn ($id): bool => is_int($id) && $id > 0 && $id < 10_000_000)))
            : [];
        return ['signaux' => $signaux, 'vus' => array_slice($ids($d['vus'] ?? []), 0, 200), 'ecartes' => array_slice($ids($d['ecartes'] ?? []), 0, 200)];
    }

    /** La personne s'entraîne régulièrement (activité soutenue, ou objectif muscle / endurance avec une activité au moins modérée). */
    public function estSportif(): bool
    {
        return $this->activite === 'active'
            || (in_array($this->objectif, ['muscle', 'endurance'], true) && $this->activite !== 'faible');
    }

    public function a(string $condition): bool
    {
        return isset($this->conditions[$condition]);
    }

    /** Petit résumé affiché au-dessus des conseils (puces). */
    public function resume(): array
    {
        $r = [];
        if ($this->age !== null) {
            $r[] = $this->age . ' ans';
        }
        if ($this->objectif !== null) {
            $r[] = self::OBJECTIFS[$this->objectif];
        }
        if ($this->activite !== null) {
            $r[] = self::ACTIVITES[$this->activite];
        }
        $nb = count(array_filter($this->conditions, static fn (array $c): bool => $c['source'] === 'journal'));
        if ($nb > 0) {
            $r[] = $nb . ($nb > 1 ? ' signaux' : ' signal') . ' du journal';
        }
        return $r;
    }
}
