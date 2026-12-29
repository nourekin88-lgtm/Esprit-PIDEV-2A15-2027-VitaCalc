<?php if ($adminArea): ?>
    <header class="page-heading">
        <h1>Tableau de bord</h1>
        <p>Gérez le contenu publié dans l’espace nutrition de VitaCalc.</p>
    </header>
<?php else: ?>
    <section class="hero" aria-labelledby="hero-title" data-reel>
        <div class="hero-media" aria-hidden="true">
            <video id="reel-entrainement" class="hero-video" muted loop playsinline preload="none" tabindex="-1">
                <source src="assets/imges/entrainement.mp4" type="video/mp4">
            </video>
        </div>
        <div class="hero-copy">
            <p class="hero-label"><?= icon('leaf', 17) ?> Votre espace VitaCalc</p>
            <h1 id="hero-title">Mieux vivre,<br><em>à votre rythme.</em></h1>
            <p>Nutrition, repas, événements et conseils : tout votre bien-être au même endroit.</p>
            <a class="button button-light" href="<?= e(route('regimes')) ?>">Découvrir les régimes <?= icon('arrow', 17) ?></a>
            <a class="button hero-profile" href="<?= e(route('inscription')) ?>"><?= nutritionProfileId() === null ? 'Créer mon profil' : 'Voir mon menu' ?></a>
        </div>
        <button class="reel-toggle" type="button" aria-controls="reel-entrainement" aria-label="Mettre la vidéo en pause" hidden>
            <span data-reel-pause><?= icon('pause', 21) ?></span>
            <span data-reel-play hidden><?= icon('play', 21) ?></span>
        </button>
    </section>
<?php endif; ?>

<?php if ($adminArea): ?>
<section class="section" aria-labelledby="collections">
    <div class="section-heading"><h2 id="collections">Collections à gérer</h2></div>
    <div class="two-grid">
        <?php foreach ($collections as $key => $meta): ?>
            <?php require __DIR__ . '/../partials/collection-card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<section class="section recent" aria-labelledby="dernieres-fiches">
    <div class="section-heading"><h2 id="dernieres-fiches">Dernières fiches ajoutées</h2></div>
    <div class="two-grid">
        <?php foreach ($collections as $key => $meta): ?>
            <div class="recent-panel">
                <h3><?= icon($meta['icon'], 17) ?> <?= e($meta['title']) ?></h3>
                <?php if ($latest[$key] === []): ?>
                    <p class="recent-empty">Aucune fiche publiée.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($latest[$key] as $record): ?>
                            <li>
                                <a href="<?= e(route($key . '-modifier', ['id' => $record['id']])) ?>">
                                    <span><?= e($record['nom']) ?></span> <?= icon('chevron', 16) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php else:
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $shortDate = static function (string $date) use ($months): string {
        $time = strtotime($date);
        return $time ? date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] : $date;
    };
    $nutritionTotal = (int) $show['stats']['nutrition'];
?>
<!-- Accès rapide : une tuile illustrée par rubrique -->
<section class="section hm-rail" aria-label="Accès rapide aux rubriques">
    <?php foreach ([
        ['regimes', 'assets/imges/photos/regimes.webp', 'Régimes alimentaires', (int) $counts['regimes'] . ' fiches'],
        ['objectifs', 'assets/imges/photos/objectif-cible.webp', 'Objectifs nutritionnels', (int) $counts['objectifs'] . ' fiches'],
        ['preparation-repas', 'assets/imges/photos/repas-midi.webp', 'Préparation des repas', (int) $show['stats']['recettes'] . ' recettes'],
        ['suivi-sportif', 'assets/imges/photos/muscle.webp', 'Suivi sportif', (int) $show['stats']['sport'] . ' programmes'],
        ['evenements', 'assets/imges/evenements/yoga-event.jpg', 'Événements', (int) $show['stats']['evenements'] . ' à découvrir'],
        ['conseils', 'assets/imges/conseils/sommeil.webp', 'Conseils', (int) $show['stats']['conseils'] . ' astuces'],
        ['mini-shop', $show['produits']['items'][0]['image'] ?? 'assets/imges/shop/sac.webp', 'Mini Shop', (int) $show['stats']['produits'] . ' produits'],
        ['notifications', 'assets/imges/conseils/hydratation.webp', 'Rappels', 'Repas & eau'],
    ] as [$key, $img, $label, $sub]): ?>
        <a class="hm-tile" href="<?= e(route($key)) ?>">
            <img src="<?= e($img) ?>" alt="" loading="lazy">
            <span class="hm-tile-text"><strong><?= e($label) ?></strong><small><?= e($sub) ?></small></span>
        </a>
    <?php endforeach; ?>
</section>

<?php
/** Carte illustrée commune aux rubriques (image, pastille, titre, texte, lien). */
$card = static function (string $image, string $title, string $text, string $href, string $badge = '', string $meta = '', bool $external = false, string $iconName = ''): void { ?>
    <a class="hm-card" href="<?= e($href) ?>"<?= $external ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
        <span class="hm-cover"><img src="<?= e($image) ?>" alt="" loading="lazy"><?php if ($badge !== ''): ?><span class="hm-badge"><?= $iconName !== '' ? icon($iconName, 14) . ' ' : '' ?><?= e($badge) ?></span><?php endif; ?></span>
        <span class="hm-body">
            <strong><?= e($title) ?></strong>
            <?php if ($text !== ''): ?><span class="hm-text"><?= e(mb_strimwidth($text, 0, 96, '…')) ?></span><?php endif; ?>
            <?php if ($meta !== ''): ?><span class="hm-meta"><?= e($meta) ?></span><?php endif; ?>
        </span>
    </a>
<?php }; ?>

<section class="section" aria-labelledby="hm-nutrition">
    <div class="section-heading"><h2 id="hm-nutrition">Nutrition</h2><a class="text-link" href="<?= e(route('regimes')) ?>">Tous les régimes <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid hm-four">
        <?php foreach ($show['regimes']['items'] as $item) {
            $card($item['image'], $item['titre'], (string) $item['texte'], isset($item['id']) ? route('regimes-fiche', ['id' => $item['id']]) : route('regimes'), (string) ($item['goalLabel'] ?? 'Régime'), '', false, (string) ($item['icon'] ?? ''));
        } ?>
    </div>
    <div class="section-heading hm-sub"><h3>Objectifs nutritionnels</h3><a class="text-link" href="<?= e(route('objectifs')) ?>">Tous les objectifs <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid hm-four">
        <?php foreach ($show['objectifs']['items'] as $item) {
            $card($item['image'], $item['titre'], (string) $item['texte'], isset($item['id']) ? route('objectifs-fiche', ['id' => $item['id']]) : route('objectifs'), (string) ($item['goalLabel'] ?? 'Objectif'), '', false, (string) ($item['icon'] ?? ''));
        } ?>
    </div>
</section>

<section class="section" aria-labelledby="hm-repas">
    <div class="section-heading"><h2 id="hm-repas">Préparation des repas</h2><a class="text-link" href="<?= e(route('preparation-repas')) ?>">Toutes les recettes <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid">
        <?php foreach ($show['recettes'] as $r) {
            $card($r['image'], $r['titre'], (string) $r['texte'],
                isset($r['id']) ? 'preparation-repas/index.php?page=recette&id=' . (int) $r['id'] : route('preparation-repas'),
                (string) $r['moment'], $r['duree'] . ' min · ' . $r['portions'] . ' portions');
        } ?>
    </div>
    <div class="hm-rail hm-moments">
        <?php foreach ([
            ['matin', 'repas-matin', 'Petit-déjeuner', 'Bien démarrer la journée'],
            ['dejeuner', 'repas-midi', 'Déjeuner', 'Facile à emporter'],
            ['diner', 'repas-soir', 'Dîner', 'Léger et réconfortant'],
        ] as [$moment, $picture, $label, $hint]): ?>
            <a class="hm-tile" href="<?= e('preparation-repas/index.php?page=recettes&moment=' . $moment) ?>">
                <img src="<?= e(photo($picture)) ?>" alt="" loading="lazy" width="850" height="550">
                <span class="hm-tile-text"><strong><?= e($label) ?></strong><small><?= e($hint) ?></small></span>
            </a>
        <?php endforeach; ?>
        <a class="hm-tile hm-tile-tool" href="preparation-repas/index.php?page=frigo">
            <img src="<?= e(photo('market')) ?>" alt="" loading="lazy" width="850" height="550">
            <span class="hm-tile-text"><strong>Mon frigo</strong><small>Que cuisiner avec ce que j’ai ?</small></span>
        </a>
        <a class="hm-tile hm-tile-tool" href="preparation-repas/index.php?page=courses">
            <img src="<?= e(photo('legume')) ?>" alt="" loading="lazy" width="850" height="550">
            <span class="hm-tile-text"><strong>Liste de courses</strong><small>Générée à partir de vos recettes</small></span>
        </a>
    </div>
</section>

<section class="section" aria-labelledby="hm-sport">
    <div class="section-heading"><h2 id="hm-sport">Suivi sportif</h2><a class="text-link" href="<?= e(route('suivi-sportif')) ?>">Tous les programmes <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid">
        <?php foreach ($show['sport']['items'] as $sp) {
            $card($sp['image'], $sp['titre'], (string) $sp['texte'],
                $sp['id'] > 0 ? route('suivi-sportif-programme', ['id' => $sp['id']]) : route('suivi-sportif'),
                (string) $sp['niveau'], $sp['semaines'] . ' sem. · ' . $sp['exercices'] . ' exercice' . ($sp['exercices'] > 1 ? 's' : '') . ($sp['calories'] > 0 ? ' · ' . $sp['calories'] . ' kcal' : ''), false, 'dumbbell');
        } ?>
    </div>
</section>

<section class="section" aria-labelledby="hm-evenements">
    <div class="section-heading"><h2 id="hm-evenements">Événements</h2><a class="text-link" href="<?= e(route('evenements')) ?>">Tous les événements <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid">
        <?php foreach ($show['evenements']['items'] as $ev) {
            // Un clic mène à la page Événements, sur la carte de cet événement (bouton « Voir les détails »).
            $href = route('evenements') . (isset($ev['id']) && $ev['id'] > 0 ? '#event-' . (int) $ev['id'] : '');
            $card($ev['image'], $ev['titre'], (string) $ev['texte'], $href, $shortDate((string) $ev['date']),
                $ev['lieu'] . ' · ' . ($ev['prix'] > 0 ? number_format($ev['prix'], 0) . ' DT' : 'Gratuit'));
        } ?>
    </div>
</section>

<section class="section" aria-labelledby="hm-conseils">
    <div class="section-heading"><h2 id="hm-conseils">Conseils</h2><a class="text-link" href="<?= e(route('conseils')) ?>">Tous les conseils <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid">
        <?php foreach ($show['conseils']['items'] as $c) {
            $card($c['image'], $c['titre'], '', route('conseils'), (string) $c['categorie'], $shortDate((string) $c['date']));
        } ?>
    </div>
</section>

<section class="section" aria-labelledby="hm-boutique">
    <div class="section-heading"><h2 id="hm-boutique">Mini Shop</h2><a class="text-link" href="<?= e(route('mini-shop')) ?>">Toute la boutique <?= icon('arrow', 16) ?></a></div>
    <div class="hm-grid">
        <?php foreach ($show['produits']['items'] as $p) {
            $card($p['image'], $p['titre'], (string) $p['texte'], route('mini-shop'), number_format((float) $p['prix'], 2, ',', ' ') . ' DT', $p['stock'] > 0 ? $p['stock'] . ' en stock' : 'Rupture de stock');
        } ?>
    </div>
</section>

<section class="section">
    <a class="hm-banner" href="<?= e(route('notifications')) ?>">
        <span class="hm-banner-ico"><?= icon('bell', 26) ?></span>
        <span><strong>Ne ratez plus un repas ni un verre d’eau</strong><small>Programmez vos rappels de repas et d’hydratation.</small></span>
        <?= icon('arrow', 20) ?>
    </a>
</section>
<?php endif; ?>
