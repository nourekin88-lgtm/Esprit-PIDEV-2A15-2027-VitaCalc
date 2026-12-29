<?php
$range = static fn (array $limits, int $digits = 0): string => $format($limits[0], $digits) . '–' . $format($limits[1], $digits);
$nutrients = [
    ['Glucides', 'grain', 'carbs', $estimate['carbs'] === null ? null : $range($estimate['carbs']), '45 à 60 % de l’énergie'],
    ['Protéines', 'egg', 'protein', $estimate['protein'] === null ? null : $format($estimate['protein']), 'Repère adulte selon le poids'],
    ['Lipides', 'drop', 'fat', $estimate['fat'] === null ? null : $range($estimate['fat']), '20 à 35 % de l’énergie'],
    ['Fibres', 'fibre', 'fibre', $estimate['fibre'] === null ? null : $format($estimate['fibre']), 'Repère adulte de l’EFSA'],
];

$energy = $estimate['energy'];
$mid = static fn (array $limits): float => ($limits[0] + $limits[1]) / 2;

/* Graphique 1 : fourchette d'énergie sur une échelle de 1 000 à 3 500 kcal. */
$energyScale = ['min' => 1000, 'max' => 3500, 'width' => 460];
$energyX = static fn (float $value): float => round(max(0.0, min(1.0, ($value - $energyScale['min']) / ($energyScale['max'] - $energyScale['min']))) * $energyScale['width'], 1);

/* Graphique 2 : répartition indicative de l'énergie (milieu des fourchettes de glucides, protéines, lipides). */
$macros = [];
if ($energy !== null) {
    $kcal = [
        'carbs' => $mid($estimate['carbs']) * 4,
        'protein' => (float) $estimate['protein'] * 4,
        'fat' => $mid($estimate['fat']) * 9,
    ];
    $total = array_sum($kcal);
    $percent = array_map(static fn (float $value): int => (int) round($value / $total * 100), $kcal);
    $percent['carbs'] += 100 - array_sum($percent);
    $labels = ['carbs' => ['Glucides', $range($estimate['carbs'])], 'protein' => ['Protéines', $format($estimate['protein'])], 'fat' => ['Lipides', $range($estimate['fat'])]];
    $offset = 25.0;
    foreach ($kcal as $key => $value) {
        $share = $value / $total * 100;
        $macros[$key] = ['share' => round($share, 2), 'offset' => round($offset, 2), 'percent' => $percent[$key], 'label' => $labels[$key][0], 'grams' => $labels[$key][1]];
        $offset -= $share;
    }
}

$topMacro = '';
if ($macros !== []) {
    $leaderKey = 'carbs';
    foreach ($macros as $key => $macro) {
        if ($macro['share'] > $macros[$leaderKey]['share']) {
            $leaderKey = $key;
        }
    }
    $topMacro = ['carbs' => 'Les glucides sont votre carburant principal : privilégiez les féculents complets.', 'protein' => 'Les protéines soutiennent vos muscles : variez viande, poisson, œufs ou légumineuses.', 'fat' => 'Les bons lipides comptent : huile d’olive, noix et poissons gras.'][$leaderKey];
}

/* Graphique 3 : eau totale en verres de 25 cl. */
$glasses = [];
$glassRange = null;
if ($estimate['water'] !== null) {
    $waterMid = $mid($estimate['water']);
    $whole = (int) floor($waterMid / 0.25);
    $rest = $waterMid / 0.25 - $whole;
    $glasses = array_fill(0, min($whole, 12), 1.0);
    if ($rest >= 0.1 && count($glasses) < 12) {
        $glasses[] = round($rest, 2);
    }
    $glassRange = [(int) round($estimate['water'][0] / 0.25), (int) round($estimate['water'][1] / 0.25)];
}
$glassSvg = static function (float $fill): string {
    $top = 27 - 22 * $fill;
    $inset = ($top - 3) * (2 / 24);
    $left = round(4 + $inset, 2);
    $right = round(20 - $inset, 2);
    return '<svg class="glass" viewBox="0 0 24 30" aria-hidden="true"><path class="glass-water" d="M' . $left . ' ' . round($top, 2)
        . 'H' . $right . 'L18 27H6Z"/><path class="glass-outline" d="M4 3h16l-2 24H6z"/></svg>';
};

/* Graphique 4 : position de l'IMC sur l'échelle adulte (15 à 40). */
$bmi = $estimate['bmi'];
$bmiGauge = $bmi !== null && $estimate['adult'];
if ($bmiGauge) {
    $gaugeX = static fn (float $value): float => round(10 + max(0.0, min(1.0, ($value - 15) / 25)) * 280, 1);
    $zones = [[15, 18.5, 'z-low'], [18.5, 25, 'z-ok'], [25, 30, 'z-high'], [30, 40, 'z-max']];
    [$zoneLabel, $zoneClass] = match (true) {
        $bmi < 18.5 => ['Insuffisance pondérale', 'z-low'],
        $bmi < 25 => ['Corpulence normale', 'z-ok'],
        $bmi < 30 => ['Surpoids', 'z-high'],
        default => ['Obésité', 'z-max'],
    };
}
?>
<section class="plan-section" aria-labelledby="repere-title" data-charts>
    <div class="section-heading"><h2 id="repere-title">Mes repères personnels</h2></div>
    <div class="report-top">
        <article class="report-energy">
            <span class="energy-emblem"><?= icon('energy', 45) ?></span>
            <div class="energy-content">
                <h3>Énergie de maintien estimée</h3>
                <?php if ($energy !== null): ?>
                    <p class="energy-number"><span data-count="<?= (int) $energy[0] ?>"><?= e($format($energy[0])) ?></span>–<span data-count="<?= (int) $energy[1] ?>"><?= e($format($energy[1])) ?></span></p>
                    <p class="energy-unit">kcal / jour</p>
                    <p class="energy-note">C’est l’énergie dont votre corps a besoin chaque jour pour garder son poids stable.</p>
                    <a class="energy-activity" href="#mon-objectif">Activité <?= e(mb_strtolower($activities[$activity]['label'], 'UTF-8')) ?></a>
                    <svg class="energy-range" viewBox="0 0 <?= $energyScale['width'] ?> 50" role="img"
                         aria-label="Fourchette de <?= e($range($energy)) ?> kcal par jour sur une échelle de 1 000 à 3 500 kcal">
                        <rect class="er-track" x="0" y="12" width="<?= $energyScale['width'] ?>" height="10" rx="5"/>
                        <rect class="er-fill" x="<?= $energyX((float) $energy[0]) ?>" y="12" width="<?= max(8.0, $energyX((float) $energy[1]) - $energyX((float) $energy[0])) ?>" height="10" rx="5"/>
                        <?php foreach ([1500, 2000, 2500, 3000] as $tick): ?>
                            <line class="er-tick-line" x1="<?= $energyX((float) $tick) ?>" x2="<?= $energyX((float) $tick) ?>" y1="26" y2="31"/>
                            <text class="er-tick" x="<?= $energyX((float) $tick) ?>" y="44" text-anchor="middle"><?= e($format((float) $tick)) ?></text>
                        <?php endforeach; ?>
                    </svg>
                <?php else: ?>
                    <p class="energy-number">—</p>
                    <p class="energy-unit">kcal / jour</p>
                <?php endif; ?>
            </div>
        </article>

        <div class="report-side">
            <article class="plan-metric side-metric side-water">
                <span class="tile-icon"><?= icon('drop', 23) ?></span>
                <div>
                    <h3>Eau totale estimée</h3>
                    <?php if ($estimate['water'] !== null): ?>
                        <p class="metric-value"><?= e($range($estimate['water'], 1)) ?> <span>L/jour</span></p>
                    <?php else: ?>
                        <p class="metric-value">—</p>
                    <?php endif; ?>
                    <p>Boissons et aliments</p>
                </div>
                <?php if ($glasses !== []): ?>
                    <div class="side-chart">
                        <div class="glass-row" role="img" aria-label="Environ <?= $glassRange[0] === $glassRange[1] ? $glassRange[0] : $glassRange[0] . ' à ' . $glassRange[1] ?> verres de 25 cl par jour">
                            <?php foreach ($glasses as $fill): ?><?= $glassSvg((float) $fill) ?><?php endforeach; ?>
                        </div>
                        <p class="chart-insight"><?= icon('drop', 15) ?> Buvez régulièrement, un verre à la fois.</p>
                        <p class="chart-caption">≈ <?= $glassRange[0] === $glassRange[1] ? $glassRange[0] : $glassRange[0] . ' à ' . $glassRange[1] ?> verres de 25 cl, dont une partie vient des aliments</p>
                    </div>
                <?php endif; ?>
            </article>

            <article class="plan-metric side-metric side-bmi">
                <span class="tile-icon"><?= icon('scale', 23) ?></span>
                <div>
                    <h3>IMC</h3>
                    <?php if ($bmi !== null): ?>
                        <p class="metric-value"><b class="num" data-count-decimal="<?= e(number_format((float) $bmi, 1, '.', '')) ?>"><?= e($format($bmi, 1)) ?></b> <span>kg/m²</span></p>
                        <p><?= $estimate['adult'] ? 'Poids rapporté à la taille' : 'À lire avec les courbes de croissance' ?></p>
                    <?php else: ?>
                        <p class="metric-value">—</p>
                        <p>Calcul à partir de 2 ans</p>
                    <?php endif; ?>
                </div>
                <?php if ($bmiGauge): ?>
                    <div class="side-chart">
                        <svg class="bmi-gauge" viewBox="0 0 300 62" role="img"
                             aria-label="IMC de <?= e($format($bmi, 1)) ?> : <?= e(mb_strtolower($zoneLabel, 'UTF-8')) ?> sur l’échelle adulte de 15 à 40">
                            <defs><clipPath id="bmi-clip"><rect x="10" y="24" width="280" height="14" rx="7"/></clipPath></defs>
                            <g clip-path="url(#bmi-clip)">
                                <?php foreach ($zones as [$from, $to, $class]): ?>
                                    <rect class="<?= $class ?>" x="<?= $gaugeX((float) $from) ?>" y="24" width="<?= round($gaugeX((float) $to) - $gaugeX((float) $from), 1) ?>" height="14"/>
                                <?php endforeach; ?>
                            </g>
                            <?php foreach ([18.5, 25, 30] as $limit): ?>
                                <text class="gauge-tick" x="<?= $gaugeX($limit) ?>" y="55" text-anchor="middle"><?= e($format($limit, $limit === 18.5 ? 1 : 0)) ?></text>
                            <?php endforeach; ?>
                            <g transform="translate(<?= $gaugeX((float) $bmi) ?> 0)">
                                <g class="bmi-pin">
                                    <path class="pin-body" d="M-7 6h14l-7 14z"/>
                                    <rect class="pin-dot" x="-2.5" y="22" width="5" height="18" rx="2.5"/>
                                </g>
                            </g>
                        </svg>
                        <p class="chart-insight"><?= icon('check', 15) ?> <?= $bmi >= 18.5 && $bmi < 25 ? 'Vous êtes dans la plage de référence adulte. Continuez ainsi !' : 'Un professionnel peut vous aider à interpréter cette valeur.' ?></p>
                        <p class="chart-caption"><span class="zone-pill <?= $zoneClass ?>"><?= e($zoneLabel) ?></span> repère adulte (OMS)</p>
                    </div>
                <?php endif; ?>
            </article>
        </div>
    </div>

    <div class="report-macros<?= $macros === [] ? ' report-macros--solo' : '' ?>">
            <?php if ($macros !== []): ?>
                <article class="plan-metric macro-card">
                    <h3>Répartition de l’énergie</h3>
                    <div class="macro-body">
                        <svg class="donut" viewBox="0 0 42 42" role="img"
                             aria-label="Répartition indicative : glucides <?= $macros['carbs']['percent'] ?> %, protéines <?= $macros['protein']['percent'] ?> %, lipides <?= $macros['fat']['percent'] ?> %">
                            <circle class="donut-ring" cx="21" cy="21" r="15.9155"/>
                            <?php foreach ($macros as $key => $macro): ?>
                                <circle class="donut-seg donut-<?= e($key) ?>" cx="21" cy="21" r="15.9155"
                                        stroke-dasharray="<?= $macro['share'] ?> <?= round(100 - $macro['share'], 2) ?>" stroke-dashoffset="<?= $macro['offset'] ?>"/>
                            <?php endforeach; ?>
                            <text class="donut-title" x="21" y="20.5" text-anchor="middle">Répartition</text>
                            <text class="donut-sub" x="21" y="25" text-anchor="middle">indicative</text>
                        </svg>
                        <ul class="macro-legend">
                            <?php foreach ($macros as $key => $macro): ?>
                                <li><span class="dot dot-<?= e($key) ?>"></span><span><?= e($macro['label']) ?><small><?= e($macro['grams']) ?> g</small></span><strong><?= $macro['percent'] ?> %</strong></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <p class="chart-caption">Calculée sur le milieu des fourchettes ci-contre.</p>
                <p class="chart-insight"><?= icon('leaf', 15) ?> <?= e($topMacro) ?></p>
                </article>
            <?php endif; ?>

        <div class="plan-metrics report-nutrients">
            <?php foreach ($nutrients as [$name, $symbol, $tone, $value, $detail]): ?>
                <article class="plan-metric nutrient-card nutrient-<?= e($tone) ?>">
                    <span class="tile-icon"><?= icon($symbol, 21) ?></span>
                    <h3><?= e($name) ?></h3>
                    <p class="metric-value"><?= e($value ?? '—') ?> <?php if ($value !== null): ?><span>g/jour</span><?php endif; ?></p>
                    <p><?= e($detail) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($energy === null): ?>
        <p class="plan-note report-note">Les apports journaliers estimés s’affichent lorsque le profil entre dans la plage prévue par le calcul. Un professionnel peut vous aider à définir des repères adaptés.</p>
    <?php else: ?>
        <p class="report-reading">Les fourchettes de maintien se lisent séparément. Les menus proposés illustrent une journée, avec des portions à adapter.</p>
    <?php endif; ?>

    <details class="plan-method">
        <summary>Comment lire et calculer mes repères</summary>
        <p>L’IMC est le poids en kg divisé par la taille en mètres au carré. <a href="https://www.cdc.gov/BMI/about/index.html">CDC · IMC</a></p>
        <p>L’énergie de maintien combine les deux coefficients de Mifflin–St Jeor et le niveau d’activité choisi. Le calcul utilise l’âge, le poids et la taille. <a href="https://pubmed.ncbi.nlm.nih.gov/2305711/">Équation de Mifflin–St Jeor</a></p>
        <p>Les glucides représentent 45 à 60 % de l’énergie, à 4 kcal/g, et les lipides 20 à 35 %, à 9 kcal/g. Les protéines suivent le repère adulte de 0,83 g/kg/jour. Le repère adulte pour les fibres est de 25 g/jour. <a href="https://www.efsa.europa.eu/sites/default/files/2017_09_DRVs_summary_report.pdf">EFSA · Repères nutritionnels</a></p>
        <p>L’eau totale utilise un repère approximatif de 1 mL par kcal de dépense. La chaleur et l’entraînement peuvent modifier les besoins. <a href="https://backend.orbit.dtu.dk/ws/files/6350877/5.Scientific.pdf">EFSA · Eau</a></p>
        <p>Ces estimations sont prévues pour des adultes en bonne santé de 19 à 78 ans. Une grossesse, un allaitement, une restriction hydrique ou une situation médicale demandent des repères adaptés.</p>
    </details>
</section>
