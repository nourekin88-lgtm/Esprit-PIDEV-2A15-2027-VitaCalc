<?php
declare(strict_types=1);

/**
 * Programme de fidélité du Mini Shop : 1 TND dépensé en produits = 1 point.
 * Les points se déduisent des commandes non annulées (annuler une commande retire donc ses points).
 * Trois niveaux : plus on en gagne, plus la livraison offerte arrive tôt et plus la remise membre grandit.
 */
final class Fidelite
{
    /** @var array<string, array{label: string, seuil: int, gratuit_des: float, remise: float, icone: string, avantages: list<string>}> */
    public const NIVEAUX = [
        'bronze' => [
            'label' => 'Bronze', 'seuil' => 0, 'gratuit_des' => 150.0, 'remise' => 0.0, 'icone' => 'award',
            'avantages' => ['1 point par TND dépensé', 'Livraison offerte dès 150 TND'],
        ],
        'argent' => [
            'label' => 'Argent', 'seuil' => 300, 'gratuit_des' => 100.0, 'remise' => 5.0, 'icone' => 'award',
            'avantages' => ['Livraison offerte dès 100 TND', '−5 % sur chaque commande'],
        ],
        'or' => [
            'label' => 'Or', 'seuil' => 800, 'gratuit_des' => 50.0, 'remise' => 10.0, 'icone' => 'award',
            'avantages' => ['Livraison offerte dès 50 TND', '−10 % sur chaque commande'],
        ],
    ];

    /** Points gagnés par un utilisateur : montant des commandes non annulées (produits, hors livraison). */
    public static function points(PDO $db, int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }
        $q = $db->prepare("SELECT COALESCE(SUM(montant_total), 0) FROM commande WHERE id_utilisateur = ? AND statut <> 'annulee'");
        $q->execute([$userId]);
        return max(0, (int) floor((float) $q->fetchColumn()));
    }

    /** Points rapportés par un montant de produits. */
    public static function pointsPour(float $montant): int
    {
        return max(0, (int) floor($montant));
    }

    /** Clé du niveau atteint avec ce nombre de points. */
    public static function cle(int $points): string
    {
        $cle = 'bronze';
        foreach (self::NIVEAUX as $key => $niveau) {
            if ($points >= $niveau['seuil']) {
                $cle = $key;
            }
        }
        return $cle;
    }

    /**
     * Situation complète pour l'affichage : niveau, niveau suivant, points manquants et avancement (0 à 100) vers le suivant.
     * $supplement : points d'un panier en attente, pour montrer ce que la commande ferait gagner.
     *
     * @return array<string, mixed>
     */
    public static function etat(int $points, int $supplement = 0): array
    {
        $cle = self::cle($points);
        $niveau = self::NIVEAUX[$cle];
        $cles = array_keys(self::NIVEAUX);
        $rang = (int) array_search($cle, $cles, true);
        $suivantCle = $cles[$rang + 1] ?? null;
        $suivant = $suivantCle !== null ? self::NIVEAUX[$suivantCle] : null;

        $pourcent = 100.0;
        $apercu = 100.0;
        $manque = 0;
        $manqueApres = 0;
        if ($suivant !== null) {
            $etendue = max(1, $suivant['seuil'] - $niveau['seuil']);
            $pourcent = round(min(100.0, ($points - $niveau['seuil']) / $etendue * 100), 1);
            $apercu = round(min(100.0, ($points + $supplement - $niveau['seuil']) / $etendue * 100), 1);
            $manque = max(0, $suivant['seuil'] - $points);
            $manqueApres = max(0, $suivant['seuil'] - $points - $supplement);
        }

        return [
            'points' => $points,
            'cle' => $cle,
            'niveau' => $niveau,
            'rang' => $rang,
            'suivant_cle' => $suivantCle,
            'suivant' => $suivant,
            'pourcent' => $pourcent,
            'apercu' => $apercu,
            'manque' => $manque,
            'manque_apres' => $manqueApres,
            'supplement' => $supplement,
            'monte' => $suivant !== null && $manqueApres === 0 && $supplement > 0,
        ];
    }
}
