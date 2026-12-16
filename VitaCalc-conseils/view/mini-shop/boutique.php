<?php
$quantitePanier = (int) array_sum(array_column($cart, 'quantite'));
// $cartNet : montant du panier après remises de pack et remise du niveau (c'est lui qui compte pour la livraison offerte).
$totalPanier = (float) $cartNet;
$prix = static fn ($valeur): string => number_format((float) $valeur, 2, ',', ' ') . ' TND';
$niveau = $fidelite['niveau'];
$gratuitDes = (float) $niveau['gratuit_des'];
$brutPanier = (float) array_sum(array_column($cart, 'sous_total_brut'));
$remisePack = round($brutPanier - (float) $afterPack, 2);
$remiseMembre = round((float) $afterPack - $cartNet, 2);
$pointsPanier = Fidelite::pointsPour($cartNet);
$pourcent = static fn (float $v): string => rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
$etapes = Livraison::ETAPES;
$tarifs = Livraison::tarifs($checkout['ville'] ?? '');

// Commandes déjà évaluées à l'instant du serveur : la page affiche le même état que le suivi en direct.
$suivi = [];
$enCours = [];
foreach ($orders as $order) {
    $suivi[$order['reference']] = Livraison::etape($order, $now);
    if (in_array($suivi[$order['reference']]['cle'], ['confirmee', 'preparation', 'expediee'], true)) {
        $enCours[] = $order;
    }
}
$prochaine = null; // la commande en cours dont l'arrivée est la plus proche
foreach ($enCours as $order) {
    if ($prochaine === null || $suivi[$order['reference']]['fin'] < $suivi[$prochaine['reference']]['fin']) {
        $prochaine = $order;
    }
}
?>
<div class="vita-module shop" data-shop data-now="<?= e($now) ?>" data-free-from="<?= e((string) $gratuitDes) ?>"<?= $focus !== null ? ' data-focus="' . e($focus) . '"' : '' ?>>
    <header class="module-intro shop-intro">
        <div class="module-intro-copy">
            <h1>Mini Shop</h1>
            <p>Les produits et accessoires qui accompagnent tes entraînements, livrés chez toi.</p>
            <ul class="shop-perks">
                <li><?= icon('gift', 16) ?> Livraison offerte dès <?= e($prix($gratuitDes)) ?></li>
                <li><?= icon('tag', 16) ?> Packs jusqu’à −12 %</li>
                <li><?= icon('award', 16) ?> 1 TND = 1 point</li>
                <li><?= icon('energy', 16) ?> Express en 24 h</li>
                <li><?= icon('clock', 16) ?> Suivi de commande en direct</li>
            </ul>
            <div class="form-actions">
                <a class="button button-primary" href="#boutique">Voir les produits <?= icon('arrow', 16) ?></a>
                <a class="button button-secondary" href="#panier"><?= icon('cart', 16) ?> Mon panier<?= $quantitePanier > 0 ? ' (' . e($quantitePanier) . ')' : '' ?></a>
                <?php if ($orders !== []): ?>
                    <a class="button button-secondary" href="#commandes"><?= icon('receipt', 16) ?> Mes commandes</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="shop-hero-media" aria-hidden="true">
            <?php foreach (['Whey Protein', 'Haltères', 'Vitamines'] as $n => $sample): ?>
                <img class="shop-hero-shot shop-hero-shot-<?= $n + 1 ?>" src="<?= e(Showcase::productImage($sample)) ?>" alt="" width="850" height="550">
            <?php endforeach; ?>
        </div>
    </header>

    <?php if ($prochaine !== null): ?>
        <?php $etat = $suivi[$prochaine['reference']]; ?>
        <a class="shop-track" href="#commandes" data-track-banner data-start="<?= e($etat['debut']) ?>" data-end="<?= e($etat['fin']) ?>">
            <span class="shop-track-icon"><?= icon('truck', 20) ?></span>
            <span class="shop-track-text">
                <strong>Commande <?= e($prochaine['reference']) ?> · <span data-track-label><?= e($etat['libelle']) ?></span></strong>
                <span>Arrivée dans <b data-countdown data-end="<?= e($etat['fin']) ?>"><?= e(Livraison::duree($etat['reste'])) ?></b></span>
            </span>
            <?= icon('chevron', 16) ?>
        </a>
    <?php endif; ?>

    <?php if ($error !== null): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

    <?php
    $f = $fidelite;
    $niveaux = Fidelite::NIVEAUX;
    ?>
    <section class="shop-loyalty loy-<?= e($f['cle']) ?>" id="fidelite" data-loyalty aria-labelledby="fidelite-titre"
        style="--loy-fill: <?= e((string) $f['pourcent']) ?>%; --loy-preview: <?= e((string) $f['apercu']) ?>%">
        <div class="loy-head">
            <span class="loy-medal"><?= icon('award', 28) ?></span>
            <div class="loy-title">
                <h2 id="fidelite-titre">Programme fidélité</h2>
                <p>Niveau <b><?= e($niveau['label']) ?></b> · 1 TND dépensé = 1 point</p>
            </div>
            <p class="loy-points"><b data-loy-count="<?= e((int) $f['points']) ?>"><?= e((int) $f['points']) ?></b><span>point<?= $f['points'] > 1 ? 's' : '' ?></span></p>
        </div>

        <?php if ($f['suivant'] !== null): ?>
            <div class="loy-track">
                <div class="loy-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e((int) round($f['pourcent'])) ?>"
                    aria-label="Avancement vers le niveau <?= e($f['suivant']['label']) ?>">
                    <span class="loy-fill-preview"></span>
                    <span class="loy-fill"></span>
                </div>
                <div class="loy-ends"><span><?= e($niveau['label']) ?> · <?= e((int) $niveau['seuil']) ?></span><span><?= e($f['suivant']['label']) ?> · <?= e((int) $f['suivant']['seuil']) ?></span></div>
            </div>
            <p class="loy-next">
                <?= icon('sparkles', 16) ?>
                <span>Encore <b data-loy-count="<?= e((int) $f['manque']) ?>" data-loy-from="<?= e((int) ($f['suivant']['seuil'] - $niveau['seuil'])) ?>"><?= e((int) $f['manque']) ?></b> points pour le niveau <b><?= e($f['suivant']['label']) ?></b></span>
            </p>
            <?php if ($userId > 0 && $f['supplement'] > 0): ?>
                <p class="loy-cart">
                    <?= icon('cart', 15) ?>
                    <span>Ton panier te rapporte <b>+<?= e((int) $f['supplement']) ?> points</b><?= $f['monte'] ? ' : tu passes au niveau <b>' . e($f['suivant']['label']) . '</b> !' : ' : encore ' . e((int) $f['manque_apres']) . ' après cette commande.' ?></span>
                </p>
            <?php endif; ?>
        <?php else: ?>
            <p class="loy-next"><?= icon('sparkles', 16) ?> <span>Niveau maximum atteint : profite de tous les avantages <?= e($niveau['label']) ?> !</span></p>
        <?php endif; ?>

        <?php if ($userId < 1): ?>
            <p class="loy-login"><?= icon('lock', 15) ?> Connecte-toi avec un compte client pour gagner des points à chaque achat.</p>
        <?php endif; ?>

        <ol class="loy-levels">
            <?php foreach ($niveaux as $cle => $n): ?>
                <li class="loy-level loy-level-<?= e($cle) ?><?= $cle === $f['cle'] ? ' is-current' : '' ?><?= $f['points'] >= $n['seuil'] ? ' is-reached' : '' ?>">
                    <span class="loy-level-medal"><?= icon('award', 18) ?></span>
                    <strong><?= e($n['label']) ?></strong>
                    <small><?= $n['seuil'] === 0 ? 'Dès l’inscription' : e((int) $n['seuil']) . ' points' ?></small>
                    <ul><?php foreach ($n['avantages'] as $avantage): ?><li><?= icon('check', 12) ?> <?= e($avantage) ?></li><?php endforeach; ?></ul>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <?php if ($packs !== []): ?>
    <section class="module-section shop-packs" id="packs" aria-labelledby="packs-titre">
        <div class="module-section-header">
            <h2 id="packs-titre" class="section-title">Packs par objectif</h2>
            <p class="shop-packs-sub"><?= icon('tag', 15) ?> La remise s’applique automatiquement dès <?= e(Pack::MINIMUM) ?> produits du pack.</p>
        </div>
        <div class="pack-grid">
            <?php foreach ($packs as $pack): ?>
                <?php
                $dispo = array_values(array_filter($pack['items'], static fn (array $item): bool => $item['stock'] > 0));
                $brutPack = (float) array_sum(array_column($dispo, 'prix'));
                $actif = count($dispo) >= Pack::MINIMUM;
                $economie = $actif ? round($brutPack * $pack['remise'] / 100, 2) : 0.0;
                ?>
                <form class="pack-card pack-<?= e($pack['cle']) ?>" method="post" action="<?= e(route('mini-shop')) ?>#panier"
                    data-pack data-discount="<?= e((string) $pack['remise']) ?>" data-min="<?= e(Pack::MINIMUM) ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="ajouter_pack">
                    <input type="hidden" name="pack" value="<?= e($pack['cle']) ?>">
                    <header class="pack-head">
                        <span class="pack-ico"><?= icon($pack['icone'], 22) ?></span>
                        <div><h3><?= e($pack['label']) ?></h3><p><?= e($pack['accroche']) ?></p></div>
                        <span class="pack-off">−<?= e($pourcent((float) $pack['remise'])) ?> %</span>
                    </header>
                    <ul class="pack-items">
                        <?php foreach ($pack['items'] as $item): ?>
                            <li>
                                <label class="pack-item<?= $item['stock'] === 0 ? ' is-out' : '' ?>">
                                    <input type="checkbox" name="produits[]" value="<?= e($item['id']) ?>" data-price="<?= e((string) $item['prix']) ?>"
                                        <?= $item['stock'] === 0 ? 'disabled' : 'checked' ?>>
                                    <img src="<?= e($item['image']) ?>" alt="" width="56" height="56" loading="lazy">
                                    <span class="pack-item-text"><strong><?= e($item['nom']) ?></strong><small><?= $item['stock'] === 0 ? 'Épuisé' : e($prix($item['prix'])) ?></small></span>
                                    <span class="pack-toggle" aria-hidden="true"><?= icon('plus', 14) ?><?= icon('check', 14) ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="pack-saving" aria-live="polite">
                        <div class="pack-saving-main">
                            <span><?= icon('sparkles', 15) ?> Tu économises</span>
                            <strong><b data-pack-saving data-value="<?= e((string) $economie) ?>"><?= e(number_format($economie, 2, ',', ' ')) ?></b> TND</strong>
                        </div>
                        <div class="pack-meter" aria-hidden="true"><span data-pack-meter style="--w: <?= e((string) (count($pack['items']) ? round(count($dispo) / count($pack['items']) * 100) : 0)) ?>%"></span></div>
                        <p class="pack-hint" data-pack-hint><?= $actif ? 'Remise −' . e($pourcent((float) $pack['remise'])) . ' % appliquée.' : 'Pack indisponible pour le moment.' ?></p>
                    </div>
                    <div class="pack-buy">
                        <p class="pack-price"><s data-pack-old><?= e($prix($brutPack)) ?></s> <strong data-pack-new><?= e($prix($brutPack - $economie)) ?></strong></p>
                        <button type="submit" class="button button-primary" <?= $actif ? '' : 'disabled' ?>><?= icon('cart', 15) ?> Ajouter le pack</button>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="module-section" id="boutique" aria-labelledby="produits-titre">
        <div class="module-section-header">
            <h2 id="produits-titre" class="section-title">Nos produits</h2>
            <?php if ($products !== []): ?>
                <div class="shop-tools">
                    <label class="search-field module-search" hidden data-module-search>
                        <?= icon('search', 16) ?>
                        <input type="search" placeholder="Rechercher un produit" aria-label="Rechercher un produit" aria-controls="produits-catalogue">
                    </label>
                    <label class="shop-sort" hidden data-shop-sort>
                        <span class="module-sr-only">Trier les produits</span>
                        <select aria-controls="produits-catalogue">
                            <option value="recent">Plus récents</option>
                            <option value="prix-asc">Prix croissant</option>
                            <option value="prix-desc">Prix décroissant</option>
                            <option value="nom">Nom (A–Z)</option>
                        </select>
                    </label>
                </div>
            <?php endif; ?>
        </div>
        <nav class="shop-cats" aria-label="Catégories de produits">
            <a class="shop-cat<?= $category === '' ? ' is-active' : '' ?>" href="<?= e(route('mini-shop')) ?>#boutique" <?= $category === '' ? 'aria-current="page"' : '' ?>>
                <span class="shop-cat-icon"><?= icon('grid', 22) ?></span>
                <span><strong>Tous les produits</strong><small><?= count($everything) ?> articles</small></span>
            </a>
            <?php foreach (Produit::CATEGORIES as $key => [$label, $symbol, $hint]): ?>
                <?php
                $sample = '';
                foreach ($everything as $candidate) {
                    if ($candidate['categorie'] === $key) {
                        $sample = Showcase::productImage((string) $candidate['nom']);
                        break;
                    }
                }
                ?>
                <a class="shop-cat<?= $category === $key ? ' is-active' : '' ?>" href="<?= e(route('mini-shop', ['categorie' => $key])) ?>#boutique" <?= $category === $key ? 'aria-current="page"' : '' ?>>
                    <?php if ($sample !== ''): ?><img src="<?= e($sample) ?>" alt="" loading="lazy" width="850" height="550"><?php endif; ?>
                    <span class="shop-cat-icon"><?= icon($symbol, 22) ?></span>
                    <span><strong><?= e($label) ?></strong><small><?= e((string) $counts[$key]) ?> article<?= $counts[$key] > 1 ? 's' : '' ?> · <?= e($hint) ?></small></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($products === []): ?>
            <p class="empty">Aucun produit dans cette catégorie pour le moment.</p>
        <?php else: ?>
            <div class="module-grid shop-grid" id="produits-catalogue">
                <?php foreach ($products as $index => $product): ?>
                    <?php $productId = (int) $product['id_produit']; $stock = (int) $product['quantite_stock']; ?>
                    <article class="module-card shop-card" data-shop-product data-rank="<?= e($index) ?>"
                        data-price="<?= e((string) (float) $product['prix']) ?>" data-name="<?= e($product['nom']) ?>"
                        data-search-text="<?= e($product['nom'] . ' ' . ($product['description'] ?? '')) ?>">
                        <div class="shop-photo">
                            <img class="module-product-img" src="<?= e(Showcase::productImage((string) $product['nom'])) ?>" alt="<?= e($product['nom']) ?>" width="850" height="550" loading="lazy">
                            <span class="shop-badge"><?= icon(Produit::CATEGORIES[$product['categorie']][1] ?? 'box', 14) ?> <?= e(Produit::CATEGORIES[$product['categorie']][0] ?? 'Boutique') ?></span>
                            <?php if ($stock === 0): ?>
                                <span class="module-chip module-chip-out shop-stock">Épuisé</span>
                            <?php elseif ($stock <= 5): ?>
                                <span class="module-chip module-chip-low shop-stock">Plus que <?= e($stock) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="module-card-top"><h3><?= e($product['nom']) ?></h3></div>
                        <p class="shop-desc"><?= e($product['description'] ?? '') ?></p>
                        <p class="module-price"><?= e($prix($product['prix'])) ?></p>
                        <?php if ($stock > 0): ?>
                            <form class="shop-add" method="post" action="<?= e(route('mini-shop')) ?>">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="ajouter">
                                <input type="hidden" name="id_produit" value="<?= e($productId) ?>">
                                <div class="qty" data-qty>
                                    <button type="button" class="qty-btn" data-qty-minus aria-label="Diminuer la quantité"><?= icon('minus', 14) ?></button>
                                    <input id="quantite-<?= e($productId) ?>" name="quantite" type="number" min="1" max="<?= e($stock) ?>" value="1" required aria-label="Quantité de <?= e($product['nom']) ?>">
                                    <button type="button" class="qty-btn" data-qty-plus aria-label="Augmenter la quantité"><?= icon('plus', 14) ?></button>
                                </div>
                                <button type="submit" class="button button-primary"><?= icon('cart', 15) ?> Ajouter <span class="module-sr-only"><?= e($product['nom']) ?> au panier</span></button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="empty" data-shop-empty hidden role="status">Aucun produit ne correspond à ta recherche.</p>
        <?php endif; ?>
    </section>

    <section class="module-section" id="panier" aria-labelledby="panier-titre">
        <div class="module-section-header"><h2 id="panier-titre" class="section-title">Mon panier</h2></div>
        <?php if ($cart === []): ?>
            <div class="empty"><p>Ton panier est vide.</p><a class="back-link" href="#boutique">Découvrir les produits <?= icon('arrow', 14) ?></a></div>
        <?php else: ?>
            <div class="shop-checkout">
                <div class="shop-cart-col">
                <ul class="cart-list">
                    <?php foreach ($cart as $item): ?>
                        <?php $line = (int) $item['id_panier']; ?>
                        <li class="cart-line">
                            <img src="<?= e(Showcase::productImage((string) $item['nom'])) ?>" alt="" width="64" height="64" loading="lazy">
                            <div class="cart-line-info">
                                <strong><?= e($item['nom']) ?></strong>
                                <?php if ($item['remise_pct'] > 0): ?>
                                    <span><?= e($prix($item['sous_total'] / max(1, (int) $item['quantite']))) ?> l’unité <s><?= e($prix($item['prix'])) ?></s>
                                        <em class="cart-pack"><?= icon('tag', 11) ?> Pack −<?= e($pourcent((float) $item['remise_pct'])) ?> %</em></span>
                                <?php else: ?>
                                    <span><?= e($prix($item['prix'])) ?> l’unité</span>
                                <?php endif; ?>
                            </div>
                            <form class="cart-qty-form" method="post" action="<?= e(route('mini-shop')) ?>#panier">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="modifier">
                                <input type="hidden" name="id_panier" value="<?= e($line) ?>">
                                <div class="qty" data-qty>
                                    <button type="button" class="qty-btn" data-qty-minus aria-label="Diminuer la quantité de <?= e($item['nom']) ?>"><?= icon('minus', 14) ?></button>
                                    <input name="quantite" type="number" min="1" max="<?= e((int) $item['quantite_stock']) ?>" value="<?= e((int) $item['quantite']) ?>" required aria-label="Quantité de <?= e($item['nom']) ?>">
                                    <button type="button" class="qty-btn" data-qty-plus aria-label="Augmenter la quantité de <?= e($item['nom']) ?>"><?= icon('plus', 14) ?></button>
                                </div>
                                <button type="submit" class="icon-button" aria-label="Mettre à jour la quantité de <?= e($item['nom']) ?>" title="Mettre à jour"><?= icon('check', 15) ?></button>
                            </form>
                            <strong class="cart-line-total"><?php if ($item['economie'] > 0): ?><s><?= e($prix($item['sous_total_brut'])) ?></s><br><?php endif; ?><?= e($prix($item['sous_total'])) ?></strong>
                            <form method="post" action="<?= e(route('mini-shop')) ?>" data-module-confirm="Retirer ce produit du panier ?">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id_panier" value="<?= e($line) ?>">
                                <button type="submit" class="icon-button danger-icon" aria-label="Retirer <?= e($item['nom']) ?>" title="Retirer"><?= icon('trash', 15) ?></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="shop-free" data-free>
                    <?php if ($totalPanier >= $gratuitDes): ?>
                        <p class="shop-free-ok"><?= icon('gift', 15) ?> Livraison standard offerte !</p>
                    <?php else: ?>
                        <p>Plus que <b><?= e($prix($gratuitDes - $totalPanier)) ?></b> pour la livraison standard offerte<?= $fidelite['cle'] !== 'or' ? ' (plus tôt avec le niveau supérieur)' : '' ?>.</p>
                    <?php endif; ?>
                    <progress max="<?= e((string) $gratuitDes) ?>" value="<?= e((string) min($gratuitDes, $totalPanier)) ?>"></progress>
                    <?php if ($suggestions !== []): ?>
                        <div class="shop-gap" data-gap>
                            <p class="shop-gap-title"><?= icon('sparkles', 14) ?> Zid <b><?= e($prix($ecart)) ?></b> et la livraison est offerte :</p>
                            <ul class="shop-gap-list">
                                <?php foreach ($suggestions as $suggestion): ?>
                                    <li>
                                        <img src="<?= e($suggestion['image']) ?>" alt="" width="44" height="44" loading="lazy">
                                        <span class="shop-gap-text">
                                            <strong><?= e($suggestion['nom']) ?><?= $suggestion['quantite'] > 1 ? ' × ' . e($suggestion['quantite']) : '' ?></strong>
                                            <small>
                                                <?php if (!$suggestion['complet']): ?>
                                                    <?= e($prix($suggestion['total'])) ?> · il resterait <?= e($prix($ecart - $suggestion['total'])) ?>
                                                <?php elseif ($suggestion['depasse'] <= 1.0): ?>
                                                    <?= e($prix($suggestion['total'])) ?> · <b>le compte est bon</b>
                                                <?php else: ?>
                                                    <?= e($prix($suggestion['total'])) ?> · +<?= e($prix($suggestion['depasse'])) ?> au-delà du seuil
                                                <?php endif; ?>
                                            </small>
                                        </span>
                                        <form method="post" action="<?= e(route('mini-shop')) ?>#panier">
                                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="action" value="ajouter">
                                            <input type="hidden" name="ancre" value="panier">
                                            <input type="hidden" name="id_produit" value="<?= e($suggestion['id']) ?>">
                                            <input type="hidden" name="quantite" value="<?= e($suggestion['quantite']) ?>">
                                            <button type="submit" class="button button-secondary shop-gap-add"><?= icon('plus', 13) ?> Ajouter</button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
                </div>

                <form class="shop-summary" method="post" action="<?= e(route('mini-shop')) ?>#panier" data-module-confirm="Confirmer cette commande ?"
                    data-checkout data-subtotal="<?= e((string) $totalPanier) ?>" data-points="<?= e($pointsPanier) ?>"
                    data-zones="<?= e(json_encode($zones, JSON_UNESCAPED_UNICODE)) ?>" data-zone-of="<?= e(json_encode($gouvernorats, JSON_UNESCAPED_UNICODE)) ?>"
                    data-relais="<?= e(json_encode($relais, JSON_UNESCAPED_UNICODE)) ?>" data-relais-chosen="<?= e($checkout['relais']) ?>">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="commander">
                    <h3>Livraison</h3>
                    <label class="form-field">Gouvernorat
                        <select name="ville" required autocomplete="address-level1" data-governorate>
                            <option value="" <?= $checkout['ville'] === '' ? 'selected' : '' ?> disabled>Choisir…</option>
                            <?php foreach ($gouvernorats as $name => $zone): ?>
                                <option value="<?= e($name) ?>" <?= $checkout['ville'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <fieldset class="delivery-modes">
                        <legend class="module-sr-only">Mode de livraison</legend>
                        <?php foreach ($modes as $key => $mode): ?>
                            <label class="delivery-mode">
                                <input type="radio" name="mode" value="<?= e($key) ?>" <?= $checkout['mode'] === $key ? 'checked' : '' ?>
                                    data-hours="<?= e($mode['heures']) ?>" data-fee="<?= e((string) $tarifs[$key]) ?>">
                                <span class="delivery-mode-body">
                                    <span class="delivery-mode-icon"><?= icon($mode['icone'], 16) ?></span>
                                    <span class="delivery-mode-text"><strong><?= e($mode['label']) ?></strong><small><?= e($mode['delai']) ?></small></span>
                                    <span class="delivery-mode-price" data-price-of="<?= e($key) ?>">
                                        <?php if ($key === 'standard' && $totalPanier >= $gratuitDes): ?>
                                            Offerte
                                        <?php else: ?>
                                            <?= $tarifs[$key] > 0 ? e($prix($tarifs[$key])) : 'Gratuit' ?>
                                        <?php endif; ?>
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>


                    <div class="module-form-grid">
                        <label class="form-field">Destinataire<input name="nom" maxlength="140" required autocomplete="name" value="<?= e($checkout['nom']) ?>"></label>
                        <label class="form-field">Téléphone WhatsApp<input name="telephone" type="tel" maxlength="20" required autocomplete="tel" placeholder="20 123 456" value="<?= e($checkout['telephone']) ?>"></label>
                    </div>
                    <label class="form-field" data-address-field>Adresse (rue, délégation, immeuble)
                        <input name="adresse" maxlength="255" required autocomplete="street-address" placeholder="Rue, numéro, immeuble" value="<?= e($checkout['adresse']) ?>"></label>
                    <label class="form-field" data-relais-field hidden>Point relais
                        <select name="relais" data-relais-select></select>
                    </label>
                    <label class="form-field">Note pour le livreur <span class="form-hint">(facultatif)</span>
                        <input name="note" maxlength="255" placeholder="Étage, digicode, horaires…" value="<?= e($checkout['note']) ?>"></label>

                    <dl class="shop-totals">
                        <div><dt>Sous-total</dt><dd><?= e($prix($brutPanier)) ?></dd></div>
                        <?php if ($remisePack > 0): ?>
                            <div class="shop-totals-off"><dt><?= icon('tag', 13) ?> Remise packs</dt><dd>−<?= e($prix($remisePack)) ?></dd></div>
                        <?php endif; ?>
                        <?php if ($remiseMembre > 0): ?>
                            <div class="shop-totals-off"><dt><?= icon('award', 13) ?> Remise <?= e($niveau['label']) ?> (−<?= e($pourcent($memberRate)) ?> %)</dt><dd>−<?= e($prix($remiseMembre)) ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Livraison</dt><dd data-fee-output>—</dd></div>
                        <div class="shop-totals-main"><dt>Total</dt><dd data-total-output><?= e($prix($totalPanier)) ?></dd></div>
                    </dl>
                    <?php if ($userId > 0 && $pointsPanier > 0): ?>
                        <p class="shop-points"><?= icon('award', 15) ?> <span>Cette commande te rapporte <b>+<?= e($pointsPanier) ?> points</b> de fidélité.</span></p>
                    <?php endif; ?>
                    <p class="shop-eta"><?= icon('clock', 15) ?> Livraison estimée : <b data-eta-output>—</b></p>
                    <button type="submit" class="button button-primary shop-confirm">Confirmer la commande <?= icon('arrow', 16) ?></button>
                    <p class="form-hint"><?= icon('truck', 13) ?> Paiement à la livraison (espèces). VitaCalc valide ta commande puis t’envoie le message de confirmation (dans cet espace, et par SMS ou WhatsApp quand c’est activé).</p>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($notifications !== []): ?>
        <section class="module-section shop-messages" id="messages" aria-labelledby="messages-titre">
            <div class="module-section-header"><h2 id="messages-titre" class="section-title"><?= icon('bell', 18) ?> Messages de VitaCalc</h2></div>
            <ul class="shop-message-list">
                <?php foreach ($notifications as $note): ?>
                    <li class="shop-message<?= (int) $note['lu'] === 0 ? ' is-new' : '' ?>">
                        <div class="shop-message-head">
                            <strong><?= e($note['expediteur']) ?></strong>
                            <time datetime="<?= e($note['date_creation']) ?>"><?= e(Livraison::date((int) strtotime($note['date_creation']))) ?></time>
                            <?php if ((int) $note['lu'] === 0): ?><span class="module-chip order-confirmed">Nouveau</span><?php endif; ?>
                        </div>
                        <p class="shop-message-title"><?= e($note['titre']) ?></p>
                        <p class="shop-message-body"><?= nl2br(e($note['message'])) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section class="module-section" id="commandes" aria-labelledby="commandes-titre">
        <div class="module-section-header"><h2 id="commandes-titre" class="section-title">Mes commandes</h2></div>
        <?php if ($userId < 1): ?>
            <div class="empty"><p>L’historique est réservé aux comptes clients.</p></div>
        <?php elseif ($orders === []): ?>
            <div class="empty"><p>Tu n’as pas encore passé de commande.</p><a class="back-link" href="#boutique">Faire mes premiers achats <?= icon('arrow', 14) ?></a></div>
        <?php else: ?>
            <div class="order-list">
                <?php foreach ($orders as $order): ?>
                    <?php
                    $etat = $suivi[$order['reference']];
                    $annulee = $etat['cle'] === 'annulee';
                    $mode = $modes[$order['mode']] ?? $modes['standard'];
                    ?>
                    <article class="order<?= $annulee ? ' order-cancelled' : '' ?>" data-order data-status="<?= e($order['statut']) ?>"
                        data-start="<?= e($etat['debut']) ?>" data-end="<?= e($etat['fin']) ?>">
                        <header class="order-head">
                            <div>
                                <h3><?= e($order['reference']) ?></h3>
                                <span class="order-date">Passée le <?= e(date('d/m/Y à H:i', $etat['debut'])) ?></span>
                            </div>
                            <span class="module-chip order-chip order-chip-<?= e($etat['cle']) ?>" data-order-chip><?= e($etat['libelle']) ?></span>
                            <strong class="order-total"><?= e($prix($order['total'])) ?></strong>
                        </header>

                        <?php if (!$annulee): ?>
                            <ol class="order-steps" aria-label="Avancement de la commande">
                                <?php foreach (array_values($etapes) as $rang => $libelle): ?>
                                    <li data-step="<?= e($rang) ?>" class="<?= $rang < $etat['rang'] ? 'done' : ($rang === $etat['rang'] ? 'current' : '') ?>"
                                        <?= $rang === $etat['rang'] ? 'aria-current="step"' : '' ?>><span><?= e($libelle) ?></span></li>
                                <?php endforeach; ?>
                            </ol>
                            <progress class="order-progress" max="100" value="<?= e((int) round($etat['progression'] * 100)) ?>" aria-hidden="true"></progress>
                            <p class="order-eta" data-eta>
                                <?= icon('clock', 15) ?>
                                <?php if ($etat['cle'] === 'livree'): ?>
                                    <span data-eta-text>Livrée le <b><?= e(Livraison::date($etat['fin'])) ?></b></span>
                                <?php else: ?>
                                    <span data-eta-text>Arrivée prévue le <b><?= e(Livraison::date($etat['fin'])) ?></b> · il reste
                                        <b class="order-countdown" data-countdown data-end="<?= e($etat['fin']) ?>" data-live><?= e(Livraison::duree($etat['reste'])) ?></b></span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <ul class="order-items">
                            <?php foreach ($order['lignes'] as $line): ?>
                                <li>
                                    <img src="<?= e(Showcase::productImage((string) $line['nom'])) ?>" alt="" width="40" height="40" loading="lazy">
                                    <span><?= e($line['nom']) ?></span>
                                    <span class="order-qty">× <?= e((int) $line['quantite']) ?></span>
                                    <span class="order-line-price"><?= e($prix($line['montant_total'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <footer class="order-foot">
                            <p class="order-delivery"><?= icon($mode['icone'], 15) ?> <?= e($mode['label']) ?> · <?= $order['frais'] > 0 ? e($prix($order['frais'])) : 'frais offerts' ?>
                                <?php if ($order['adresse'] !== ''): ?> · <?= e($order['adresse'] . ', ' . $order['ville']) ?><?php endif; ?></p>
                            <div class="order-actions">
                                <?php if (in_array($etat['cle'], ['confirmee', 'preparation'], true)): ?>
                                    <?php if (($order['confirmation'] ?? 'attente') === 'confirmee'): ?>
                                        <span class="module-chip order-confirmed"><?= icon('check', 13) ?> Confirmée par VitaCalc</span>
                                    <?php else: ?>
                                        <span class="module-chip order-pending"><?= icon('clock', 13) ?> En attente de confirmation par VitaCalc</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <form method="post" action="<?= e(route('mini-shop')) ?>">
                                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="recommander">
                                    <input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
                                    <button type="submit" class="button button-secondary"><?= icon('rotate', 15) ?> Commander à nouveau</button>
                                </form>
                                <?php if (in_array($etat['cle'], ['confirmee', 'preparation'], true)): ?>
                                    <form method="post" action="<?= e(route('mini-shop')) ?>" data-module-confirm="Annuler cette commande ?" data-cancel-form>
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="annuler">
                                        <input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
                                        <button type="submit" class="button button-danger-outline">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
