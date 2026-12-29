<?php
/**
 * Page d'accueil des visiteurs non inscrits.
 * Variables : $show (exemples de chaque rubrique, voir model/Showcase.php)
 * Chaque bouton « Voir plus » est verrouillé et mène à l'inscription.
 */
$signup = route('creer-compte');
$login = route('connexion');
$stats = $show['stats'];

/** Carte verrouillée (même gabarit pour toutes les rubriques). */
function visitorCard(array $item, string $chips, string $badge = '', string $col = 'col-lg-4 col-md-6'): void
{
    $signup = route('creer-compte'); ?>
    <div class="<?= e($col) ?>">
        <article class="recipe-card">
            <div class="cover cover-card"><img src="<?= e($item['image']) ?>" alt=""><?= $badge ?></div>
            <div class="recipe-body">
                <h3 class="recipe-title"><?= e($item['titre']) ?></h3>
                <?php if (($item['texte'] ?? '') !== ''): ?>
                    <p class="recipe-desc"><?= e(mb_strimwidth((string) $item['texte'], 0, 105, '…')) ?></p>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mb-3"><?= $chips ?></div>
                <a href="<?= e($signup) ?>" class="btn btn-outline-primary w-100 mt-auto">Voir plus <i class="bi bi-lock-fill ms-1"></i></a>
            </div>
        </article>
    </div>
<?php }

/** Icône Bootstrap de chaque objectif nutritionnel (mêmes objectifs que les pages Régimes et Objectifs). */
function vcGoalIcon(?string $goal): string
{
    return ['prise' => 'bi-graph-up-arrow', 'perte' => 'bi-graph-down-arrow', 'muscle' => 'bi-lightning-charge', 'maintien' => 'bi-arrow-left-right'][$goal ?? ''] ?? 'bi-basket2';
}

function vcChip(string $icon, string $text): string
{
    return '<span class="chip"><i class="bi ' . e($icon) . '"></i>' . e($text) . '</span>';
}

function vcDate(string $date): string
{
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $time = strtotime($date);
    return $time ? date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y', $time) : $date;
}

/** Hero interactif : un objectif = une couleur, une photo, une phrase et un exemple de menu (textes de NutritionPlan). */
$heroShort = ['perte' => 'Perdre', 'prise' => 'Prendre', 'muscle' => 'Muscle', 'maintien' => 'Maintien'];
$heroGoals = [];
foreach ($heroShort as $key => $short) {
    $goal = NutritionPlan::GOALS[$key];
    $heroGoals[$key] = [
        'short' => $short, 'label' => $goal['label'], 'icon' => vcGoalIcon($key),
        'motto' => NutritionPlan::STORY[$key]['motto'], 'points' => NutritionPlan::STORY[$key]['points'],
        'meals' => $goal['meals'], 'photo' => 'assets/imges/photos/' . $key . '.webp',
    ];
}
$heroFirst = array_key_first($heroGoals);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VitaCalc | Your Health, Your Balance.</title>
    <meta name="description" content="VitaCalc : nutrition, repas, événements et conseils bien-être au même endroit.">
    <meta name="theme-color" content="#24A89A">
    <link rel="icon" href="assets/visiteur/images/logo/favicon.png" type="image/png">
    <link href="preparation-repas/assets/lib/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="preparation-repas/assets/lib/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/visiteur/css/theme.css?v=2" rel="stylesheet">
    <link href="assets/visiteur/css/front.css?v=2" rel="stylesheet">
    <link href="assets/visiteur/css/visiteur.css?v=4" rel="stylesheet">
<link rel="stylesheet" href="assets/CSS/compact.css?v=3">
</head>
<body>
<div id="spinner" class="show"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Chargement...</span></div></div>

<nav class="navbar navbar-expand-lg vita-nav sticky-top">
    <div class="container">
        <a href="<?= e(route('accueil')) ?>" class="navbar-brand" aria-label="VitaCalc - Accueil">
            <img src="assets/visiteur/images/logo/vitacalc-logo.png" alt="VitaCalc - Your Health, Your Balance." class="site-logo">
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-lg-auto gap-lg-1 py-3 py-lg-0">
                <li class="nav-item"><a href="#haut" class="nav-link active">Accueil</a></li>
                <li class="nav-item"><a href="#nutrition" class="nav-link">Nutrition</a></li>
                <li class="nav-item"><a href="#repas" class="nav-link">Repas</a></li>
                <li class="nav-item"><a href="#sport" class="nav-link">Suivi sportif</a></li>
                <li class="nav-item"><a href="#evenements" class="nav-link">Événements</a></li>
                <li class="nav-item"><a href="#conseils" class="nav-link">Conseils</a></li>
                <li class="nav-item"><a href="#boutique" class="nav-link">Mini Shop</a></li>
            </ul>
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 pb-3 pb-lg-0">
                <a href="<?= e($login) ?>" class="btn btn-outline-primary">Se connecter</a>
                <a href="<?= e($signup) ?>" class="btn btn-primary">S'inscrire</a>
            </div>
        </div>
    </div>
</nav>

<main id="haut">
<!-- HERO -->
<section class="hero" data-hero-goals data-goal="<?= e($heroFirst) ?>">
    <span class="blob blob-a"></span><span class="blob blob-b"></span>
    <span class="plus plus-1">+</span><span class="plus plus-2">+</span><span class="plus plus-3">+</span>
    <div class="container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="eyebrow-pill"><i class="bi bi-heart-pulse me-1"></i>Your Health, Your Balance.</span>
                <h1 class="hero-title">Mangez mieux, bougez plus, <span class="hl">vivez équilibré</span>.</h1>
                <p class="hero-lead">VitaCalc réunit au même endroit votre <strong>profil nutritionnel</strong>, vos <strong>repas</strong>, des <strong>événements bien-être</strong> et des <strong>conseils</strong> pour garder le cap, jour après jour.</p>
                <div class="goal-switch" role="tablist" aria-label="Choisissez votre objectif" data-goal-tabs>
                    <?php foreach ($heroGoals as $key => $g): ?>
                        <button type="button" role="tab" class="goal-tab" id="goal-tab-<?= e($key) ?>" aria-controls="goal-panels"
                            aria-selected="<?= $key === $heroFirst ? 'true' : 'false' ?>" tabindex="<?= $key === $heroFirst ? '0' : '-1' ?>"
                            data-goal-tab="<?= e($key) ?>" data-photo="<?= e($g['photo']) ?>" data-label="<?= e($g['label']) ?>" data-icon="<?= e($g['icon']) ?>">
                            <i class="bi <?= e($g['icon']) ?>"></i><?= e($g['short']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="goal-panels" id="goal-panels" role="tabpanel" aria-live="polite">
                    <?php foreach ($heroGoals as $key => $g): ?>
                        <div class="goal-panel" data-goal-panel="<?= e($key) ?>" aria-labelledby="goal-tab-<?= e($key) ?>"<?= $key === $heroFirst ? '' : ' hidden' ?>>
                            <p class="goal-motto">« <?= e($g['motto']) ?> »</p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php foreach ($g['points'] as $point): ?><?= vcChip('bi-check2-circle', $point) ?><?php endforeach; ?>
                            </div>
                            <p class="goal-menu-title"><i class="bi bi-calendar-check me-1"></i>Exemple de journée</p>
                            <ul class="goal-menu">
                                <?php foreach ($g['meals'] as [$slot, $dish]): ?>
                                    <li><span class="goal-meal-slot"><?= e($slot) ?></span><span><?= e($dish) ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e($signup) ?>" class="btn btn-primary btn-lg">Créer mon compte gratuit <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="#nutrition" class="btn btn-outline-primary btn-lg bg-white">Découvrir VitaCalc</a>
                </div>
                <div class="hero-stats">
                    <div><div class="num"><?= (int) $stats['nutrition'] ?></div><div class="lbl">régimes &amp; objectifs</div></div>
                    <div><div class="num"><?= (int) $stats['recettes'] ?></div><div class="lbl">idées de repas</div></div>
                    <div><div class="num"><?= (int) $stats['sport'] ?></div><div class="lbl">programmes sportifs</div></div>
                    <div><div class="num"><?= (int) $stats['evenements'] ?></div><div class="lbl">événements</div></div>
                    <div><div class="num"><?= (int) $stats['conseils'] ?></div><div class="lbl">conseils</div></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-mosaic" aria-label="Aperçu des rubriques VitaCalc">
                    <?php foreach ([
                        ['m1', $heroGoals[$heroFirst]['photo'], $heroGoals[$heroFirst]['icon'], $heroGoals[$heroFirst]['label'], 'nutrition'],
                        ['m2', 'assets/imges/photos/repas-midi.webp', 'bi-egg-fried', 'Repas', 'repas'],
                        ['m3', 'assets/imges/evenements/yoga-event.jpg', 'bi-calendar-heart', 'Événements', 'evenements'],
                        ['m4', 'assets/imges/conseils/sommeil.webp', 'bi-lightbulb', 'Conseils', 'conseils'],
                    ] as [$cls, $img, $ico, $lbl, $anchor]): ?>
                        <a href="#<?= e($anchor) ?>" class="mosaic-tile <?= e($cls) ?>">
                            <img src="<?= e($img) ?>" alt=""<?= $cls === 'm1' ? ' data-goal-photo' : '' ?>>
                            <span class="mosaic-label"<?= $cls === 'm1' ? ' data-goal-label' : '' ?>><i class="bi <?= e($ico) ?>"></i><span><?= e($lbl) ?></span></span>
                        </a>
                    <?php endforeach; ?>
                    <span class="mosaic-core"><img src="assets/visiteur/images/logo/vitacalc-icon.png" alt=""></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ÉTAPES -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill">Simple &amp; efficace</span>
            <h2>VitaCalc en 3 étapes</h2>
            <p>Un compte gratuit suffit pour tout débloquer.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4"><div class="step-card"><span class="step-no">1</span><div class="step-ico"><i class="bi bi-person-plus"></i></div><h5>Créez votre compte</h5><p>Quelques secondes pour vous inscrire et accéder à toutes les rubriques.</p></div></div>
            <div class="col-md-4"><div class="step-card"><span class="step-no">2</span><div class="step-ico"><i class="bi bi-clipboard2-pulse"></i></div><h5>Calculez votre profil</h5><p>Saisissez âge, poids et taille : IMC, repères nutritionnels et menu du jour.</p></div></div>
            <div class="col-md-4"><div class="step-card"><span class="step-no">3</span><div class="step-ico"><i class="bi bi-stars"></i></div><h5>Mangez, bougez, progressez</h5><p>Profitez des repas, des événements et des conseils réunis dans un seul espace.</p></div></div>
        </div>
    </div>
</section>

<!-- RUBRIQUES -->
<section class="section section-tint">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-grid me-1"></i>Tout VitaCalc</span>
            <h2>Un seul compte, toutes les rubriques</h2>
            <p>Un aperçu de ce qui vous attend une fois inscrit.</p>
        </div>
        <div class="row g-4">
            <?php foreach ([
                ['nutrition', 'bi-basket2', 'Nutrition', 'Régimes alimentaires, objectifs et profil personnalisé.', '#nutrition', 'k-green'],
                ['repas', 'bi-egg-fried', 'Préparation des repas', 'Recettes, portions, frigo et liste de courses.', '#repas', 'k-sun'],
                ['sport', 'bi-activity', 'Suivi sportif', 'Programmes et exercices pour atteindre vos objectifs.', '#sport', 'k-moon'],
                ['evenements', 'bi-calendar-heart', 'Événements', 'Yoga, ateliers, sport : inscrivez-vous en ligne.', '#evenements', 'k-moon'],
                ['conseils', 'bi-lightbulb', 'Conseils', 'Sommeil, hydratation, stress : des astuces concrètes.', '#conseils', 'k-rose'],
                ['boutique', 'bi-bag-heart', 'Mini Shop', 'Compléments, accessoires et snacks : commandez en ligne.', '#boutique', 'k-green'],
            ] as [$key, $icon, $label, $text, $href, $tone]): ?>
                <div class="col-lg-3 col-md-6">
                    <a href="<?= e($href) ?>" class="moment-tile <?= e($tone) ?>">
                        <span class="moment-ico"><i class="bi <?= e($icon) ?>"></i></span>
                        <h5><?= e($label) ?></h5>
                        <p><?= e($text) ?></p>
                        <span class="moment-count">Découvrir <i class="bi bi-arrow-right ms-1"></i></span>
                    </a>
                </div>
            <?php endforeach; ?>
            <div class="col-lg-3 col-md-6">
                <a href="<?= e($signup) ?>" class="moment-tile k-lock">
                    <span class="moment-ico"><i class="bi bi-unlock"></i></span>
                    <h5>Tout débloquer</h5>
                    <p>Créez votre compte gratuit pour ouvrir chaque rubrique.</p>
                    <span class="moment-count">Je m'inscris <i class="bi bi-arrow-right ms-1"></i></span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- NUTRITION -->
<section class="section" id="nutrition">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-basket2 me-1"></i>Nutrition</span>
            <h2>Régimes alimentaires</h2>
            <p>Des façons simples de composer vos repas, adaptées à votre quotidien.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['regimes']['items'] as $item) { visitorCard($item, vcChip(vcGoalIcon($item['goal'] ?? null), (string) ($item['goalLabel'] ?? 'Régime alimentaire')), '', 'col-lg-3 col-md-6'); } ?>
        </div>
        <div class="section-head mt-5">
            <h2>Objectifs nutritionnels</h2>
            <p>Prise de poids, perte, muscle ou maintien : choisissez votre cap.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['objectifs']['items'] as $item) { visitorCard($item, vcChip(vcGoalIcon($item['goal'] ?? null), (string) ($item['goalLabel'] ?? 'Objectif nutritionnel')), '', 'col-lg-3 col-md-6'); } ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e($signup) ?>" class="btn btn-primary btn-lg px-5">Voir toute la nutrition <i class="bi bi-lock-fill ms-1"></i></a></div>
    </div>
</section>

<!-- REPAS -->
<section class="section section-tint" id="repas">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-egg-fried me-1"></i>Préparation des repas</span>
            <h2>Des recettes pour chaque repas</h2>
            <p>Petit-déjeuner, déjeuner ou dîner : cuisinez une fois, mangez toute la semaine.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['recettes'] as $r) {
                $badge = '';
                visitorCard(
                    $r,
                    vcChip('bi-sun', $r['moment']) . vcChip('bi-clock', $r['duree'] . ' min') . vcChip('bi-people', $r['portions'] . ' portions')
                    . ($r['apercu'] ? '<span class="recipe-apercu w-100">' . e(implode(' · ', $r['apercu'])) . ($r['plus'] ? ' <strong>+' . (int) $r['plus'] . '</strong>' : '') . '</span>' : '')
                );
            } ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e($signup) ?>" class="btn btn-primary btn-lg px-5">Voir toutes les recettes <i class="bi bi-lock-fill ms-1"></i></a></div>
    </div>
</section>

<!-- SUIVI SPORTIF -->
<section class="section" id="sport">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-activity me-1"></i>Suivi sportif</span>
            <h2>Des programmes pour bouger avec méthode</h2>
            <p>Choisissez un programme selon votre objectif et suivez vos exercices, séries et calories.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['sport']['items'] as $sp) {
                visitorCard(
                    $sp,
                    vcChip('bi-lightning-charge', (string) $sp['niveau']) . vcChip('bi-calendar-week', $sp['semaines'] . ' sem.')
                    . vcChip('bi-list-check', $sp['exercices'] . ' exercice' . ($sp['exercices'] > 1 ? 's' : ''))
                    . ($sp['calories'] > 0 ? vcChip('bi-fire', $sp['calories'] . ' kcal') : ''),
                    '<span class="cover-date">' . e((string) $sp['semaines']) . ' sem.</span>'
                );
            } ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e($signup) ?>" class="btn btn-primary btn-lg px-5">Voir tous les programmes <i class="bi bi-lock-fill ms-1"></i></a></div>
    </div>
</section>

<!-- ÉVÉNEMENTS -->
<section class="section section-tint" id="evenements">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-calendar-heart me-1"></i>Événements</span>
            <h2>Bougez, partagez, ressourcez-vous</h2>
            <p>Les prochains rendez-vous VitaCalc. Inscrivez-vous en quelques clics.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['evenements']['items'] as $ev) {
                visitorCard(
                    $ev,
                    vcChip('bi-calendar-event', vcDate((string) $ev['date'])) . vcChip('bi-geo-alt', (string) $ev['lieu']) . vcChip('bi-tag', $ev['prix'] > 0 ? number_format($ev['prix'], 0) . ' DT' : 'Gratuit'),
                    '<span class="cover-date">' . e(vcDate((string) $ev['date'])) . '</span>'
                );
            } ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e($signup) ?>" class="btn btn-primary btn-lg px-5">Voir tous les événements <i class="bi bi-lock-fill ms-1"></i></a></div>
    </div>
</section>

<!-- CONSEILS -->
<section class="section" id="conseils">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-lightbulb me-1"></i>Conseils</span>
            <h2>Des habitudes simples qui changent tout</h2>
            <p>Sommeil, hydratation, posture, stress : des conseils courts et concrets.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['conseils']['items'] as $c) {
                visitorCard($c, vcChip('bi-bookmark', (string) $c['categorie']) . vcChip('bi-calendar3', vcDate((string) $c['date'])));
            } ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e($signup) ?>" class="btn btn-primary btn-lg px-5">Voir tous les conseils <i class="bi bi-lock-fill ms-1"></i></a></div>
    </div>
</section>

<!-- MINI SHOP -->
<section class="section section-tint" id="boutique">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill"><i class="bi bi-bag-heart me-1"></i>Mini Shop</span>
            <h2>La boutique VitaCalc</h2>
            <p>Compléments, accessoires et snacks pour accompagner vos objectifs.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($show['produits']['items'] as $p) {
                visitorCard(
                    $p,
                    vcChip('bi-tag', number_format((float) $p['prix'], 2, ',', ' ') . ' DT') . vcChip('bi-box-seam', $p['stock'] > 0 ? 'En stock' : 'Rupture'),
                    '<span class="cover-date">' . e(number_format((float) $p['prix'], 0)) . ' DT</span>'
                );
            } ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e($signup) ?>" class="btn btn-primary btn-lg px-5">Voir toute la boutique <i class="bi bi-lock-fill ms-1"></i></a></div>
    </div>
</section>

<!-- DÉBLOQUER -->
<section class="section">
    <div class="container">
        <div class="unlock">
            <span class="blob blob-a"></span>
            <div class="row align-items-center g-4 position-relative">
                <div class="col-lg-7">
                    <span class="eyebrow-pill on-dark"><i class="bi bi-unlock me-1"></i>Gratuit</span>
                    <h2>Créez votre compte et débloquez tout VitaCalc</h2>
                    <ul class="unlock-list">
                        <li><i class="bi bi-check-circle-fill"></i>Votre profil : IMC, repères nutritionnels et menu personnalisé</li>
                        <li><i class="bi bi-check-circle-fill"></i>Les recettes complètes, portions, favoris et liste de courses</li>
                        <li><i class="bi bi-check-circle-fill"></i>Les programmes de suivi sportif, les inscriptions aux événements, la boutique, les conseils et les rappels</li>
                    </ul>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <a href="<?= e($signup) ?>" class="btn btn-light btn-lg px-5 text-primary fw-bold">Je m'inscris</a>
                    <p class="mt-3 mb-0 small">Déjà inscrit ? <a href="<?= e($login) ?>" class="text-white fw-semibold">Se connecter</a></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- AVANTAGES -->
<section class="section pt-0">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow-pill">Les avantages</span>
            <h2>Pourquoi VitaCalc ?</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4"><div class="benefit"><div class="ico"><i class="bi bi-sliders"></i></div><div><h6>Personnalisé</h6><p>Un menu et des repères calculés à partir de votre profil.</p></div></div></div>
            <div class="col-md-4"><div class="benefit"><div class="ico"><i class="bi bi-hourglass-split"></i></div><div><h6>Gain de temps</h6><p>Recettes, courses et rappels au même endroit.</p></div></div></div>
            <div class="col-md-4"><div class="benefit"><div class="ico"><i class="bi bi-people"></i></div><div><h6>Une communauté</h6><p>Des événements pour bouger et se ressourcer ensemble.</p></div></div></div>
        </div>
    </div>
</section>
</main>

<footer class="site-footer">
    <div class="container py-5">
        <div class="row g-5">
            <div class="col-lg-5">
                <a href="<?= e(route('accueil')) ?>" class="footer-brand">
                    <img src="assets/visiteur/images/logo/vitacalc-icon.png" alt="" class="footer-icon">
                    <span><span class="v">Vita</span><span class="c">Calc</span></span>
                </a>
                <p class="mt-3 mb-0 footer-text">Your Health, Your Balance. Nutrition, repas, événements et conseils pour manger mieux et vivre équilibré.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="footer-title">Navigation</h6>
                <a class="footer-link" href="#nutrition">Nutrition</a>
                <a class="footer-link" href="#repas">Repas</a>
                <a class="footer-link" href="#sport">Suivi sportif</a>
                <a class="footer-link" href="#evenements">Événements</a>
                <a class="footer-link" href="#conseils">Conseils</a>
                <a class="footer-link" href="#boutique">Mini Shop</a>
                <a class="footer-link" href="<?= e($login) ?>">Se connecter</a>
                <a class="footer-link" href="<?= e($signup) ?>">S'inscrire</a>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="footer-title">Contact</h6>
                <p class="footer-text mb-2"><i class="bi bi-geo-alt me-2"></i>Tunis, Tunisie</p>
                <p class="footer-text mb-2"><i class="bi bi-envelope me-2"></i>contact@vitacalc.tn</p>
            </div>
        </div>
    </div>
    <div class="footer-bottom"><div class="container py-3 text-center">&copy; <?= date('Y') ?> VitaCalc · Projet Technologies Web 2A · ESPRIT</div></div>
</footer>
<a href="#haut" class="btn btn-primary back-to-top" id="backToTop" aria-label="Haut de page"><i class="bi bi-arrow-up"></i></a>

<script src="preparation-repas/assets/lib/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/visiteur/js/front.js"></script>
<script src="assets/visiteur/js/hero-objectif.js"></script>
</body>
</html>
