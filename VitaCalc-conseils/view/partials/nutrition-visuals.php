<?php
/*
 * Graphiques en couleur du profil : macronutriments en grammes, énergie répartie sur la journée,
 * énergie selon l'activité, poids de forme et assiette équilibrée. Tout est calculé à partir de $estimate et $profile.
 */
$hasEnergy = $estimate['energy'] !== null;
$midOf = static fn (array $limits): float => ($limits[0] + $limits[1]) / 2;
$visualGoal = isset($goals[$selectedGoal ?? '']) ? $selectedGoal : '';

if ($hasEnergy) {
    $energyMid = $midOf($estimate['energy']);

    /* 1. Macronutriments en grammes (barres horizontales) */
    $gramRows = [
        ['Glucides', 'grain', 'carbs', $midOf($estimate['carbs'])],
        ['Protéines', 'egg', 'protein', (float) $estimate['protein']],
        ['Lipides', 'drop', 'fat', $midOf($estimate['fat'])],
        ['Fibres', 'fibre', 'fibre', (float) $estimate['fibre']],
    ];
    $gramMax = max(array_column($gramRows, 3));

    /* 2. Énergie répartie sur la journée (colonnes) */
    $dayRows = [
        ['Petit-déjeuner', 'sun', 'matin', 25],
        ['Déjeuner', 'bowl', 'midi', 35],
        ['Collation', 'apple', 'collation', 10],
        ['Dîner', 'moon', 'soir', 30],
    ];
    $dayMax = max(array_column($dayRows, 3));

    /* 3. Énergie selon le niveau d'activité (colonnes, le choix actuel est mis en avant) */
    $restingBase = 10 * (float) $profile['poids'] + 6.25 * (float) $profile['taille'] - 5 * (int) $profile['age'];
    $activityRows = [];
    foreach ($activities as $key => $option) {
        $activityRows[$key] = [$option['label'], (int) round(($restingBase - 78) * $option['factor'])];
    }
    $activityMax = max(array_column($activityRows, 1));
    $activityMin = min(array_column($activityRows, 1));
}

/* 4. Poids de forme : l'échelle d'IMC de 15 à 40 convertie en kilos pour la taille du profil. */
$heightM = (float) $profile['taille'] / 100;
$showWeight = $estimate['adult'] && $estimate['bmi'] !== null && $heightM > 0;
if ($showWeight) {
    $kg = static fn (float $bmiValue): float => $bmiValue * $heightM ** 2;
    $kgMin = $kg(15);
    $kgMax = $kg(40);
    $kgX = static fn (float $value): float => round(10 + max(0.0, min(1.0, ($value - $kgMin) / ($kgMax - $kgMin))) * 280, 1);
    $weightZones = [[15, 18.5, 'z-low', 'Léger'], [18.5, 25, 'z-ok', 'Référence'], [25, 30, 'z-high', 'Élevé'], [30, 40, 'z-max', 'Très élevé']];
    $weight = (float) $profile['poids'];
    $healthyLow = $kg(18.5);
    $healthyHigh = $kg(25);
    $weightInRange = $weight >= $healthyLow && $weight <= $healthyHigh;
    $weightGap = $weight < $healthyLow ? $healthyLow - $weight : ($weight > $healthyHigh ? $weight - $healthyHigh : 0.0);
}

/* 5. Assiette équilibrée, légèrement adaptée à l'objectif choisi. */
$plateShares = match ($visualGoal) {
    'perte' => ['veg' => 55, 'prot' => 25, 'starch' => 20],
    'muscle' => ['veg' => 40, 'prot' => 30, 'starch' => 30],
    'prise' => ['veg' => 35, 'prot' => 25, 'starch' => 40],
    default => ['veg' => 50, 'prot' => 25, 'starch' => 25],
};
$plateParts = [
    ['veg', 'Légumes et fruits', 'leaf', 'Colorés, de saison, à chaque repas'],
    ['prot', 'Protéines', 'egg', 'Poisson, œufs, volaille, légumineuses'],
    ['starch', 'Féculents complets', 'grain', 'Riz, pâtes, pain ou boulgour complets'],
];
$plateOffset = 25.0;
foreach ($plateParts as $i => [$key]) {
    $share = (float) $plateShares[$key];
    $plateParts[$i][4] = $share;
    $plateParts[$i][5] = round($plateOffset, 2);
    $plateOffset -= $share;
}
?>
<section class="plan-section viz-section" aria-labelledby="viz-title" data-charts>
    <div class="section-heading"><h2 id="viz-title">Mon profil en couleurs</h2></div>
    <div class="viz-grid">
        <?php if ($hasEnergy): ?>
            <article class="viz-card viz-grams">
                <header><span class="viz-ico viz-ico-carbs"><?= icon('grain', 20) ?></span><div><h3>Mes apports du jour</h3><p>En grammes, au milieu des fourchettes</p></div></header>
                <ul class="viz-bars">
                    <?php foreach ($gramRows as $n => [$label, $symbol, $tone, $value]): ?>
                        <li class="viz-bar viz-<?= e($tone) ?>" style="--w: <?= e((string) max(5, round($value / $gramMax * 100))) ?>%; --d: <?= e((string) ($n * 0.12)) ?>s">
                            <span class="viz-bar-label"><?= icon($symbol, 16) ?> <?= e($label) ?></span>
                            <span class="viz-track"><span class="viz-fill"></span></span>
                            <strong><span data-count="<?= (int) round($value) ?>"><?= e($format($value)) ?></span> g</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="chart-insight"><?= icon('leaf', 15) ?> <span>Les glucides forment la plus grande part, les fibres restent un petit repère à ne pas oublier.</span></p>
            </article>

            <article class="viz-card viz-day">
                <header><span class="viz-ico viz-ico-sun"><?= icon('sun', 20) ?></span><div><h3>Mon énergie sur la journée</h3><p>Répartition indicative en kcal</p></div></header>
                <div class="viz-cols viz-cols-day" role="img" aria-label="Énergie répartie sur la journée : <?= e(implode(', ', array_map(static fn (array $row): string => $row[0] . ' ' . $row[3] . ' %', $dayRows))) ?>">
                    <?php foreach ($dayRows as $n => [$label, $symbol, $slot, $percent]): ?>
                        <?php $kcal = (int) (round($energyMid * $percent / 100 / 10) * 10); ?>
                        <div class="viz-col-wrap viz-meal-<?= e($slot) ?>">
                            <span class="viz-col-value"><span data-count="<?= $kcal ?>"><?= e($format($kcal)) ?></span><small>kcal</small></span>
                            <div class="viz-col-area"><span class="viz-col" style="--h: <?= e((string) round($percent / $dayMax * 100)) ?>%; --d: <?= e((string) ($n * 0.12)) ?>s"><b><?= $percent ?> %</b></span></div>
                            <span class="viz-col-label"><?= icon($symbol, 16) ?> <?= e($label) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="chart-caption">Un repère pour répartir vos repas : adaptez-le à votre faim et à votre emploi du temps.</p>
            </article>
        <?php endif; ?>

        <article class="viz-card viz-plate">
            <header><span class="viz-ico viz-ico-leaf"><?= icon('bowl', 20) ?></span><div><h3>Mon assiette équilibrée</h3><p><?= $visualGoal !== '' ? 'Adaptée à votre objectif : ' . e(mb_strtolower($goals[$visualGoal]['label'], 'UTF-8')) : 'Le repère de base pour chaque repas' ?></p></div></header>
            <div class="viz-plate-body">
                <svg class="plate" viewBox="0 0 42 42" role="img"
                     aria-label="Assiette : <?= e(implode(', ', array_map(static fn (array $part): string => $part[1] . ' ' . (int) $part[4] . ' %', $plateParts))) ?>">
                    <circle class="plate-rim" cx="21" cy="21" r="20"/>
                    <circle class="plate-inner" cx="21" cy="21" r="18.4"/>
                    <?php foreach ($plateParts as $i => [$key, , , , $share, $offset]): ?>
                        <circle class="plate-seg plate-<?= e($key) ?>" cx="21" cy="21" r="9.5493"
                                stroke-dasharray="<?= round($share * 0.6, 2) ?> <?= round(60 - $share * 0.6, 2) ?>" stroke-dashoffset="<?= round($offset * 0.6, 2) ?>"
                                style="--d: <?= e((string) ($i * 0.18)) ?>s"/>
                    <?php endforeach; ?>
                </svg>
                <ul class="plate-legend">
                    <?php foreach ($plateParts as [$key, $label, $symbol, $hint, $share]): ?>
                        <li><span class="plate-dot plate-dot-<?= e($key) ?>"><?= icon($symbol, 15) ?></span><span><strong><?= e($label) ?></strong><small><?= e($hint) ?></small></span><b><?= (int) $share ?> %</b></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </article>

        <?php if ($showWeight): ?>
            <article class="viz-card viz-weight">
                <header><span class="viz-ico viz-ico-scale"><?= icon('scale', 20) ?></span><div><h3>Mon poids de référence</h3><p>Pour une taille de <?= e($measure((string) $profile['taille'])) ?> cm</p></div></header>
                <p class="viz-weight-range"><b><?= e($format($healthyLow)) ?>–<?= e($format($healthyHigh)) ?></b> kg <small>plage de référence adulte (IMC 18,5 à 25)</small></p>
                <svg class="bmi-gauge weight-gauge" viewBox="0 0 300 70" role="img"
                     aria-label="Poids de <?= e($format($weight, 1)) ?> kg sur l’échelle de <?= e($format($kgMin)) ?> à <?= e($format($kgMax)) ?> kg ; plage de référence <?= e($format($healthyLow)) ?> à <?= e($format($healthyHigh)) ?> kg">
                    <defs><clipPath id="weight-clip"><rect x="10" y="26" width="280" height="16" rx="8"/></clipPath></defs>
                    <g clip-path="url(#weight-clip)">
                        <?php foreach ($weightZones as [$from, $to, $class]): ?>
                            <rect class="<?= $class ?>" x="<?= $kgX($kg((float) $from)) ?>" y="26" width="<?= round($kgX($kg((float) $to)) - $kgX($kg((float) $from)), 1) ?>" height="16"/>
                        <?php endforeach; ?>
                    </g>
                    <?php foreach ([18.5, 25, 30] as $limit): ?>
                        <text class="gauge-tick" x="<?= $kgX($kg($limit)) ?>" y="60" text-anchor="middle"><?= e($format($kg($limit))) ?></text>
                    <?php endforeach; ?>
                    <g transform="translate(<?= $kgX($weight) ?> 0)">
                        <g class="bmi-pin">
                            <path class="pin-body" d="M-7 6h14l-7 14z"/>
                            <rect class="pin-dot" x="-2.5" y="22" width="5" height="22" rx="2.5"/>
                        </g>
                    </g>
                </svg>
                <p class="chart-insight"><?= icon('check', 15) ?> <span>Votre poids : <strong><?= e($format($weight, 1)) ?> kg</strong>.
                    <?= $weightInRange ? 'Il se situe dans la plage de référence.' : 'Il est à ' . e($format($weightGap, 1)) . ' kg de la plage de référence : un professionnel peut vous aider à interpréter cet écart.' ?></span></p>
            </article>
        <?php endif; ?>

        <?php if ($hasEnergy): ?>
            <article class="viz-card viz-activity">
                <header><span class="viz-ico viz-ico-energy"><?= icon('energy', 20) ?></span><div><h3>Mon énergie selon l’activité</h3><p>kcal par jour, selon votre niveau d’activité</p></div></header>
                <div class="viz-cols viz-cols-activity" role="img" aria-label="Énergie par niveau d’activité : <?= e(implode(', ', array_map(static fn (array $row): string => $row[0] . ' ' . $row[1] . ' kcal', $activityRows))) ?>">
                    <?php $n = 0; foreach ($activityRows as $key => [$label, $kcal]): ?>
                        <?php $height = 35 + ($activityMax === $activityMin ? 65 : ($kcal - $activityMin) / ($activityMax - $activityMin) * 65); ?>
                        <div class="viz-col-wrap viz-act-<?= e($key) ?><?= $key === $activity ? ' is-me' : '' ?>">
                            <span class="viz-col-value"><span data-count="<?= $kcal ?>"><?= e($format($kcal)) ?></span><small>kcal</small></span>
                            <div class="viz-col-area"><span class="viz-col" style="--h: <?= e((string) round($height)) ?>%; --d: <?= e((string) ($n * 0.14)) ?>s"><?= $key === $activity ? '<b>Vous</b>' : '' ?></span></div>
                            <span class="viz-col-label"><?= e($label) ?></span>
                        </div>
                    <?php $n++; endforeach; ?>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>
