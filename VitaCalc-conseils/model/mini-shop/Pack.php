<?php
declare(strict_types=1);

/**
 * Packs par objectif : plusieurs produits du catalogue vendus ensemble avec une remise automatique.
 * Les produits sont retrouvés par mots-clés dans le catalogue : si l'administrateur renomme ou retire un produit,
 * le pack s'adapte (il disparaît s'il lui reste moins de deux produits).
 */
final class Pack
{
    /** Nombre minimum de produits d'un pack pour obtenir la remise. */
    public const MINIMUM = 2;

    /**
     * clé => libellé, icône, remise (%), accroche, produits (rôle => mots-clés possibles, du plus précis au plus large).
     *
     * @var array<string, array{label: string, icone: string, remise: float, accroche: string, produits: list<list<string>>}>
     */
    public const DEFINITIONS = [
        'muscle' => [
            'label' => 'Pack Prise de muscle', 'icone' => 'dumbbell', 'remise' => 10.0,
            'accroche' => 'Whey, créatine et shaker : le trio de base pour construire du muscle.',
            'produits' => [['whey protein', 'whey'], ['creatine'], ['shaker']],
        ],
        'prise' => [
            'label' => 'Pack Prise de poids', 'icone' => 'trend-up', 'remise' => 12.0,
            'accroche' => 'Gainer, caséine du soir et shaker pour manger plus, sans forcer.',
            'produits' => [['gainer'], ['casein'], ['shaker']],
        ],
        'perte' => [
            'label' => 'Pack Perte de poids', 'icone' => 'trend-down', 'remise' => 12.0,
            'accroche' => 'Cardio, résistance, hydratation et oméga-3 pour avancer pas à pas.',
            'produits' => [['corde'], ['bande', 'elastique'], ['bouteille'], ['omega']],
        ],
        'maintien' => [
            'label' => 'Pack Forme au quotidien', 'icone' => 'leaf', 'remise' => 8.0,
            'accroche' => 'Suivi, souplesse et micronutriments pour garder le rythme toute l’année.',
            'produits' => [['montre'], ['tapis'], ['vitamines et mineraux', 'vitamine'], ['magnesium']],
        ],
    ];

    private static function plain(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        return strtr($text, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'ç' => 'c', 'û' => 'u']);
    }

    /**
     * Packs disponibles d'après le catalogue.
     *
     * @param list<array<string, mixed>> $catalogue lignes de la table produit
     * @return array<string, array<string, mixed>>
     */
    public static function tous(array $catalogue): array
    {
        $packs = [];
        foreach (self::DEFINITIONS as $cle => $definition) {
            $items = [];
            $pris = [];
            foreach ($definition['produits'] as $motsCles) {
                foreach ($motsCles as $mot) {
                    foreach ($catalogue as $produit) {
                        $id = (int) $produit['id_produit'];
                        if (isset($pris[$id]) || !str_contains(self::plain((string) $produit['nom']), $mot)) {
                            continue;
                        }
                        $pris[$id] = true;
                        $items[] = [
                            'id' => $id,
                            'nom' => (string) $produit['nom'],
                            'prix' => (float) $produit['prix'],
                            'stock' => (int) $produit['quantite_stock'],
                            'image' => Showcase::productImage((string) $produit['nom']),
                        ];
                        continue 3;
                    }
                }
            }
            if (count($items) < self::MINIMUM) {
                continue;
            }
            $brut = array_sum(array_column($items, 'prix'));
            $economie = round($brut * $definition['remise'] / 100, 2);
            $packs[$cle] = $definition + [
                'cle' => $cle,
                'items' => $items,
                'brut' => round($brut, 2),
                'economie' => $economie,
                'net' => round($brut - $economie, 2),
            ];
        }
        return $packs;
    }

    /** Prix après remise pack d'un montant brut, arrondi au centime. */
    public static function net(float $brut, float $remise): float
    {
        return round($brut * (1 - $remise / 100), 2);
    }
}
