<?php
/* Contenu motivant par objectif : visuel (assets/imges/photos/), accroche et trois repères courts. */
$goalStory = NutritionPlan::STORY;
$goalKeywords = [
    'prise' => ['prise', 'prendre', 'enrichi'],
    'perte' => ['perte', 'perdre'],
    'muscle' => ['muscl', 'renforcement'],
    'maintien' => ['maintien', 'maintenir', 'conserver'],
];
$goalOrder = array_keys($goalKeywords);
$goalOf = static function (array $record, int $index) use ($catalogueMap, $goalKeywords, $goalOrder, $collection): ?string {
    $goal = $catalogueMap[$record['id']] ?? null;
    if (isset(NutritionPlan::GOALS[$goal ?? ''])) {
        return $goal;
    }
    $name = mb_strtolower((string) $record['nom'], 'UTF-8');
    foreach ($goalKeywords as $key => $words) {
        foreach ($words as $word) {
            if (str_contains($name, $word)) {
                return $key;
            }
        }
    }
    return $collection === 'regimes' ? ($goalOrder[$index] ?? null) : null;
};
$isDiets = $collection === 'regimes';
$heroImage = photo($isDiets ? 'regimes' : 'objectifs');
?>
<section class="rg-hero" aria-labelledby="catalogue-titre">
    <div class="rg-hero-copy">
        <span class="rg-eyebrow"><?= icon($isDiets ? 'bowl' : 'target', 16) ?> <?= $isDiets ? 'Votre assiette, votre énergie' : 'Votre cap, votre rythme' ?></span>
        <h1 id="catalogue-titre"><?= e($title) ?></h1>
        <p><?= e($meta['intro']) ?></p>
        <div class="rg-actions">
            <a class="button button-light" href="<?= e(route('inscription')) ?>#mon-objectif"><?= icon('target', 17) ?> Mon objectif et mon menu</a>
            <span class="rg-count"><?= count($records) ?> fiche<?= count($records) > 1 ? 's' : '' ?> à découvrir</span>
        </div>
    </div>
    <div class="rg-hero-media" aria-hidden="true">
        <div class="rg-collage">
            <?php foreach (['perte', 'muscle', 'prise', 'maintien'] as $n => $shot): ?>
                <img class="rg-shot rg-shot-<?= $n + 1 ?>" src="<?= e(photo($shot)) ?>" alt="" width="550" height="360">
            <?php endforeach; ?>
        </div>
        <span class="rg-float rg-float-1"><?= icon('leaf', 16) ?> Frais et de saison</span>
        <span class="rg-float rg-float-2"><?= icon('energy', 16) ?> Plein d’énergie</span>
        <span class="rg-float rg-float-3"><?= icon('heart', 16) ?> Bon pour vous</span>
    </div>
</section>

<ul class="rg-strip">
    <li><span class="tile-icon"><?= icon('check', 20) ?></span><span><strong>Des repères clairs</strong>Des principes simples à appliquer</span></li>
    <li><span class="tile-icon"><?= icon('apple', 20) ?></span><span><strong>Des repas variés</strong>Pour garder l’envie chaque jour</span></li>
    <li><span class="tile-icon"><?= icon('trend-up', 20) ?></span><span><strong>À votre rythme</strong>Avancez pas à pas, sans pression</span></li>
</ul>

<div class="catalog-toolbar">
    <?php require __DIR__ . '/../partials/search.php'; ?>
    <span class="result-count"><?= count($records) ?> fiche<?= count($records) > 1 ? 's' : '' ?></span>
</div>

<?php if ($records === []): ?>
    <div class="empty">
        <?= icon('search', 27) ?>
        <h2>Aucune fiche trouvée</h2>
        <p><?= $query === '' ? 'Les fiches apparaîtront ici dès leur publication.' : 'Essayez une recherche avec d’autres mots.' ?></p>
    </div>
<?php else: ?>
    <div class="rg-grid">
        <?php foreach ($records as $index => $record): ?>
            <?php
            $goal = $goalOf($record, $index);
            $story = $goalStory[$goal ?? ''] ?? null;
            $image = photo($goal ?? ($isDiets ? 'regimes' : 'objectifs'));
            $badge = NutritionPlan::GOALS[$goal ?? '']['label'] ?? ($isDiets ? 'Régime' : 'Objectif');
            $badgeIcon = NutritionPlan::GOALS[$goal ?? '']['icon'] ?? $meta['icon'];
            ?>
            <article class="rg-card<?= $goal !== null ? ' rg-' . e($goal) : '' ?>">
                <div class="rg-cover">
                    <img src="<?= e($image) ?>" alt="" loading="lazy" width="550" height="360">
                    <span class="rg-badge"><?= icon($badgeIcon, 15) ?> <?= e($badge) ?></span>
                </div>
                <div class="rg-body">
                    <h2><?= e($record['nom']) ?></h2>
                    <p><?= e(excerpt($record['description'], 120)) ?></p>
                    <?php if ($story !== null): ?>
                        <div class="rg-chips">
                            <?php foreach ($story['points'] as $point): ?><span class="rg-chip"><?= e($point) ?></span><?php endforeach; ?>
                        </div>
                        <p class="rg-motto"><?= icon('energy', 16) ?> <span><?= e($story['motto']) ?></span></p>
                    <?php endif; ?>
                    <a class="rg-cta" href="<?= e(route($collection . '-fiche', ['id' => $record['id']])) ?>"
                       aria-label="<?= e('Lire la fiche ' . $record['nom']) ?>">Lire la fiche <?= icon('arrow', 16) ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <section class="rg-steps" aria-labelledby="rg-steps-title">
        <h2 id="rg-steps-title" class="section-title">Votre chemin en 3 étapes</h2>
        <ol>
            <?php foreach ([
                ['profil-mesures', 'Je me présente', 'Âge, poids, taille : en 1 minute, vos repères sont calculés.', 'profil-mesures'],
                ['objectif-cible', 'Je choisis mon cap', 'Perdre, prendre, gagner du muscle ou garder son poids.', 'objectif-cible'],
                ['repas-midi', 'Je mange à ma façon', 'Un menu du jour avec des aliments à remplacer selon vos goûts.', 'repas-midi'],
            ] as $n => [$picture, $name, $text]): ?>
                <li>
                    <img src="<?= e(photo($picture)) ?>" alt="" loading="lazy" width="850" height="550">
                    <span class="rg-step-no"><?= $n + 1 ?></span>
                    <strong><?= e($name) ?></strong>
                    <span><?= e($text) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <a class="hm-banner rg-end" href="<?= e(route('inscription')) ?>#mon-objectif">
        <span class="hm-banner-ico"><?= icon('trend-up', 24) ?></span>
        <span><strong>Prêt à vous lancer ?</strong><small>Choisissez votre objectif et découvrez un menu pensé pour vous.</small></span>
        <?= icon('arrow', 20) ?>
    </a>
<?php endif; ?>
