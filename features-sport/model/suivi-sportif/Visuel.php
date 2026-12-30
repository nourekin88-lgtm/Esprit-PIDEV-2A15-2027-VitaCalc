<?php
declare(strict_types=1);

/**
 * Illustrations animées des exercices (SVG inline, aucune image externe).
 *
 * Chaque exercice est décrit par deux positions (début → fin). Le personnage est calculé
 * par cinématique directe : un angle par segment, mesuré depuis la verticale descendante
 * (0° = vers le bas, 90° = vers l'avant, 180° = vers le haut). Le navigateur anime la transition.
 *
 * Position = [tronc, [cuisse proche, tibia proche], [cuisse lointaine, tibia lointain] | null,
 *             [bras proche, avant-bras proche], [bras lointain, avant-bras lointain] | null, décollage en px]
 * Pour le tronc, l'angle part de la verticale montante (0° = debout, positif = penché vers l'avant).
 */
final class ExerciceVisuel
{
    private const L = ['torse' => 58, 'cuisse' => 46, 'tibia' => 44, 'bras' => 32, 'avbras' => 30, 'tete' => 11];
    private const W = 320;
    private const H = 220;

    /** Libellés pour le formulaire d'administration. */
    public const NOMS = [
        'squat' => 'Squat', 'squat-saute' => 'Squat sauté', 'fentes' => 'Fentes', 'pompes' => 'Pompes',
        'pompes-genoux' => 'Pompes sur les genoux', 'planche' => 'Planche (gainage)', 'mountain' => 'Mountain climbers',
        'burpees' => 'Burpees', 'pont' => 'Pont fessier', 'crunch' => 'Crunch', 'superman' => 'Superman',
        'goblet' => 'Squat avec haltère', 'curl' => 'Curl biceps', 'developpe-epaules' => 'Développé épaules',
        'rowing' => 'Rowing penché', 'souleve-roumain' => 'Soulevé de terre roumain', 'developpe-couche' => 'Développé couché',
        'genoux-hauts' => 'Montées de genoux', 'talons-fesses' => 'Talons-fesses', 'ischio' => 'Étirement ischio-jambiers',
        'quadriceps' => 'Étirement quadriceps', 'enfant' => 'Posture de l’enfant', 'cobra' => 'Cobra',
        'jumping-jack' => 'Jumping jack', 'chaise' => 'Chaise (dos au mur)', 'dips' => 'Dips sur chaise',
        'oiseau-chien' => 'Oiseau-chien (quatre pattes)', 'chien' => 'Chien tête en bas', 'fente-basse' => 'Fente basse',
        'releve-jambes' => 'Relevé de jambes', 'ciseaux' => 'Ciseaux (abdos)', 'velo' => 'Vélo abdominal', 'dead-bug' => 'Dead bug',
        'v-up' => 'V-up / bateau', 'releve-buste' => 'Relevé de buste', 'triceps-haltere' => 'Extension triceps',
        'elevation-frontale' => 'Élévation frontale', 'mollets' => 'Montées sur pointes', 'corde' => 'Corde à sauter',
        'boxe' => 'Boxe dans le vide', 'avion' => 'Avion (équilibre)', 'montagne' => 'Montagne (grand étirement)',
        'flexion-avant' => 'Flexion avant', 'donkey' => 'Donkey kick', 'planche-haute' => 'Planche haute',
    ];

    /** Poses par défaut si l'administrateur ne choisit pas d'illustration. */
    private const PAR_TYPE = ['cardio' => 'genoux-hauts', 'musculation' => 'squat', 'etirement' => 'ischio'];

    /** anchor: point immobile ; focus: zone mise en valeur ; prop: haltère ; frames: début, fin. */
    private static function poses(): array
    {
        $debout = [0, [0, 0], null, [0, 0], null, 0];
        $plancheHaut = [65, [-65, -65], null, [0, 0], null, 0];
        $couche = [-90, [125, 54], null, [90, 90], null, 0];
        return [
            'squat' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [0, [0, 0], null, [20, 20], null, 0], [35, [80, -15], null, [90, 90], null, 0]]],
            'squat-saute' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [35, [80, -15], null, [-30, -30], null, 0], [0, [0, 0], null, [180, 180], null, 30]]],
            'fentes' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [0, [0, 0], [0, 0], [60, 90], null, 0], [0, [90, 0], [-20, -95], [60, 90], null, 0]]],
            'pompes' => ['anchor' => 'hand', 'focus' => 'arm', 'frames' => [
                [65, [-65, -65], null, [0, 0], null, 0], [76, [-76, -76], null, [-80, 0], null, 0]]],
            'pompes-genoux' => ['anchor' => 'hand', 'focus' => 'arm', 'frames' => [
                [53, [-53, -110], null, [0, 0], null, 0], [70, [-70, -112], null, [-80, 0], null, 0]]],
            'planche' => ['anchor' => 'hand', 'focus' => 'core', 'frames' => [
                [77, [-77, -77], null, [0, 90], null, 0], [75, [-75, -75], null, [0, 90], null, 0]]],
            'mountain' => ['anchor' => 'hand', 'focus' => 'core', 'frames' => [
                [65, [60, -71], [-65, -65], [0, 0], null, 0], [65, [-65, -65], [60, -71], [0, 0], null, 0]]],
            'burpees' => ['anchor' => 'hand', 'focus' => 'full', 'frames' => [
                [40, [120, -20], null, [0, 0], null, 0], $plancheHaut]],
            'pont' => ['anchor' => 'shoulder', 'focus' => 'leg', 'frames' => [
                $couche, [-112, [105, 40], null, [90, 90], null, 0]]],
            'crunch' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-90, [125, 54], null, [-150, 150], null, 0], [-58, [125, 54], null, [-150, 150], null, 0]]],
            'superman' => ['anchor' => 'hip', 'focus' => 'back', 'frames' => [
                [-90, [90, 90], null, [-90, -90], null, 0], [-70, [110, 110], null, [-110, -110], null, 0]]],
            'goblet' => ['anchor' => 'foot', 'focus' => 'leg', 'prop' => true, 'frames' => [
                [0, [0, 0], null, [15, 150], null, 0], [30, [80, -15], null, [15, 150], null, 0]]],
            'curl' => ['anchor' => 'foot', 'focus' => 'arm', 'prop' => true, 'frames' => [
                $debout, [0, [0, 0], null, [0, 150], null, 0]]],
            'developpe-epaules' => ['anchor' => 'foot', 'focus' => 'arm', 'prop' => true, 'frames' => [
                [0, [0, 0], null, [30, 175], null, 0], [0, [0, 0], null, [178, 180], null, 0]]],
            'rowing' => ['anchor' => 'foot', 'focus' => 'back', 'prop' => true, 'frames' => [
                [70, [25, -10], null, [0, 0], null, 0], [70, [25, -10], null, [-110, 0], null, 0]]],
            'souleve-roumain' => ['anchor' => 'foot', 'focus' => 'back', 'prop' => true, 'frames' => [
                $debout, [75, [12, -5], null, [0, 0], null, 0]]],
            'developpe-couche' => ['anchor' => 'hip', 'focus' => 'arm', 'prop' => true, 'frames' => [
                [-90, [125, 54], null, [80, 180], null, 0], [-90, [125, 54], null, [180, 180], null, 0]]],
            'genoux-hauts' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [0, [100, 0], [0, 0], [-50, 40], [50, 140], 0], [0, [0, 0], [100, 0], [50, 140], [-50, 40], 0]]],
            'talons-fesses' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [0, [0, -150], [0, 0], [-40, 50], [40, 130], 0], [0, [0, 0], [0, -150], [40, 130], [-40, 50], 0]]],
            'ischio' => ['anchor' => 'hip', 'focus' => 'leg', 'frames' => [
                [8, [90, 90], null, [60, 60], null, 0], [80, [90, 90], null, [90, 90], null, 0]]],
            'quadriceps' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                $debout, [0, [-8, -170], [0, 0], [-25, -1], [90, 90], 0]]],
            'enfant' => ['anchor' => 'hip', 'focus' => 'back', 'frames' => [
                [8, [70, -95], null, [20, 20], null, 0], [85, [70, -95], null, [70, 70], null, 0]]],
            'cobra' => ['anchor' => 'hip', 'focus' => 'back', 'frames' => [
                [-90, [90, 90], null, [-90, -90], null, 0], [-57, [90, 90], null, [0, -90], null, 0]]],
            'jumping-jack' => ['anchor' => 'foot', 'focus' => 'full', 'frames' => [
                [0, [0, 0], [0, 0], [0, 0], [0, 0], 0], [0, [22, 22], [-22, -22], [170, 170], [-170, -170], 14]]],
            'chaise' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                $debout, [0, [90, 0], null, [90, 90], null, 0]]],
            'dips' => ['anchor' => 'hand', 'focus' => 'arm', 'frames' => [
                [-5, [70, 0], null, [-10, -10], null, 0], [-5, [85, 25], null, [-60, 20], null, 0]]],
            'oiseau-chien' => ['anchor' => 'hand', 'focus' => 'core', 'frames' => [
                [75, [0, -90], [0, -90], [0, 0], [0, 0], 0], [75, [0, -90], [-90, -90], [90, 90], [0, 0], 0]]],
            'chien' => ['anchor' => 'hand', 'focus' => 'back', 'frames' => [
                $plancheHaut, [130, [-30, -30], null, [49, 49], null, 0]]],
            'fente-basse' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [0, [90, 0], [-20, -95], [20, 20], null, 0], [0, [90, 0], [-20, -95], [175, 175], null, 0]]],
            'releve-jambes' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-90, [90, 90], null, [90, 90], null, 0], [-90, [180, 180], null, [90, 90], null, 0]]],
            'ciseaux' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-80, [140, 140], [115, 115], [90, 90], null, 0], [-80, [115, 115], [140, 140], [90, 90], null, 0]]],
            'velo' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-60, [150, 110], [100, 100], [-150, 150], null, 0], [-60, [100, 100], [150, 110], [-150, 150], null, 0]]],
            'dead-bug' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-90, [170, 95], [170, 95], [180, 180], [180, 180], 0], [-90, [170, 95], [95, 95], [-95, -95], [180, 180], 0]]],
            'v-up' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-80, [105, 105], null, [90, 90], null, 0], [-40, [130, 130], null, [90, 90], null, 0]]],
            'releve-buste' => ['anchor' => 'hip', 'focus' => 'core', 'frames' => [
                [-90, [125, 54], null, [60, 60], null, 0], [-5, [125, 54], null, [90, 90], null, 0]]],
            'triceps-haltere' => ['anchor' => 'foot', 'focus' => 'arm', 'prop' => true, 'frames' => [
                [0, [0, 0], null, [180, -20], null, 0], [0, [0, 0], null, [180, 180], null, 0]]],
            'elevation-frontale' => ['anchor' => 'foot', 'focus' => 'arm', 'prop' => true, 'frames' => [
                $debout, [0, [0, 0], null, [90, 90], null, 0]]],
            'mollets' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                $debout, [0, [0, 0], null, [0, 0], null, 14]]],
            'corde' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                [0, [0, 0], null, [35, 85], null, 0], [0, [0, 0], null, [35, 85], null, 16]]],
            'boxe' => ['anchor' => 'foot', 'focus' => 'arm', 'frames' => [
                [5, [15, 0], [-15, 0], [90, 90], [20, 160], 0], [5, [15, 0], [-15, 0], [20, 160], [90, 90], 0]]],
            'avion' => ['anchor' => 'foot', 'focus' => 'back', 'frames' => [
                [0, [0, 0], [0, 0], [0, 0], null, 0], [75, [0, 0], [-80, -80], [90, 90], null, 0]]],
            'montagne' => ['anchor' => 'foot', 'focus' => 'full', 'frames' => [
                $debout, [0, [0, 0], null, [180, 180], null, 0]]],
            'flexion-avant' => ['anchor' => 'foot', 'focus' => 'leg', 'frames' => [
                $debout, [145, [0, 0], null, [55, 55], null, 0]]],
            'donkey' => ['anchor' => 'hand', 'focus' => 'leg', 'frames' => [
                [75, [0, -90], [0, -90], [0, 0], [0, 0], 0], [75, [-90, 180], [0, -90], [0, 0], [0, 0], 0]]],
            'planche-haute' => ['anchor' => 'hand', 'focus' => 'core', 'frames' => [
                [65, [-65, -65], null, [0, 0], null, 0], [68, [-68, -68], null, [0, 0], null, 0]]],
        ];
    }

    /** Clé de pose pour un exercice (choix de l'admin, sinon pose générique du type). */
    public static function cle(?string $visuel, string $type): string
    {
        return isset(self::NOMS[(string) $visuel]) ? (string) $visuel : (self::PAR_TYPE[$type] ?? 'squat');
    }

    public static function focusLabel(string $cle): string
    {
        return ['leg' => 'jambes et fessiers', 'arm' => 'bras, épaules et pectoraux', 'core' => 'abdominaux et gainage',
            'back' => 'dos', 'full' => 'tout le corps'][self::poses()[$cle]['focus'] ?? ''] ?? 'tout le corps';
    }

    /** Couverture large d'un programme : mêmes figures, cadre panoramique et thème de couleurs (0 à 7). */
    public static function couverture(string $cle, int $theme): string
    {
        return self::svg($cle, '', null, $theme, true);
    }

    /** SVG animé. $titre sert de description accessible ; $theme (0-7) change les couleurs ; $couverture = format panoramique. */
    public static function svg(string $cle, string $titre = '', ?bool $haltere = null, ?int $theme = null, bool $couverture = false): string
    {
        $poses = self::poses();
        $pose = $poses[$cle] ?? $poses['squat'];
        [$a, $b] = [self::calculer($pose['frames'][0], $pose['anchor']), self::calculer($pose['frames'][1], $pose['anchor'])];
        $W = self::W;
        $H = $couverture ? 150 : self::H;

        // Cadre commun aux deux positions : on cadre l'ensemble et on pose le sol sous le point le plus bas.
        $xs = $ys = [];
        foreach ([$a, $b] as $f) {
            foreach ($f['pts'] as [$x, $y]) { $xs[] = $x; $ys[] = $y; }
        }
        $largeur = max($xs) - min($xs) + 30;
        $hauteur = max($ys) - min($ys) + 24;
        $echelle = min(($W - 60) / $largeur, ($H - ($couverture ? 30 : 52)) / $hauteur, $couverture ? 1.35 : 1.6);
        $dx = $W / 2 - (max($xs) + min($xs)) / 2 * $echelle;
        $sol = $H - ($couverture ? 12 : 22);
        $dy = $sol - max($ys) * $echelle - 5;

        $p = static fn (array $pt): array => [round($pt[0] * $echelle + $dx, 1), round($pt[1] * $echelle + $dy, 1)];
        $fa = array_map($p, $a['pts']);
        $fb = array_map($p, $b['pts']);
        $focus = $pose['focus'];
        $classe = static fn (string $zone): string => ($focus === $zone || $focus === 'full') ? 'fx-focus' : 'fx-base';

        $racine = 'ex-figure' . ($couverture ? ' ex-cover' : '') . ($theme !== null ? ' ex-theme-' . ($theme % 8) : '');
        $id = 'fxbg-' . $cle . '-' . ($theme ?? 'x') . ($couverture ? 'c' : '');
        $acces = $couverture ? 'aria-hidden="true"' : 'role="img" aria-label="' . e('Illustration animée : ' . $titre) . '"';
        $svg = '<svg class="' . $racine . '" viewBox="0 0 ' . $W . ' ' . $H . '" ' . $acces . ' focusable="false">';
        $svg .= '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1"><stop class="fx-s1" offset="0"/><stop class="fx-s2" offset="1"/></linearGradient></defs>';
        $svg .= '<rect width="' . $W . '" height="' . $H . '" rx="' . ($couverture ? 0 : 18) . '" fill="url(#' . $id . ')"/>';
        if ($couverture) {
            $svg .= '<circle class="fx-deco" cx="' . ($W - 36) . '" cy="30" r="78"/><circle class="fx-deco" cx="34" cy="' . ($H - 10) . '" r="58"/>';
        }
        $svg .= '<line class="fx-sol" x1="24" y1="' . ($sol + 1) . '" x2="' . ($W - 24) . '" y2="' . ($sol + 1) . '"/>';

        // pts : 0 hanche, 1 épaule, 2 tête, 3 genou proche, 4 cheville proche, 5 coude proche, 6 main proche,
        //       7 genou lointain, 8 cheville lointaine, 9 coude lointain, 10 main lointaine
        $chaine = static function (array $f, array $ids): string {
            return implode(' ', array_map(static fn (int $i): string => $f[$i][0] . ',' . $f[$i][1], $ids));
        };
        $groupes = [
            ['fx-far ' . $classe('leg'), [0, 7, 8]],
            ['fx-far ' . $classe('arm'), [1, 9, 10]],
            ['fx-torso ' . ($focus === 'core' || $focus === 'back' || $focus === 'full' ? 'fx-focus' : 'fx-base'), [0, 1]],
            ['fx-near ' . $classe('leg'), [0, 3, 4]],
            ['fx-near ' . $classe('arm'), [1, 5, 6]],
        ];
        foreach ($groupes as [$cl, $ids]) {
            $svg .= '<polyline class="' . $cl . '" points="' . $chaine($fa, $ids) . '">'
                . self::animer('points', $chaine($fa, $ids), $chaine($fb, $ids)) . '</polyline>';
        }
        if ($haltere ?? !empty($pose['prop'])) {
            foreach ([6, 10] as $i) {
                $h = static fn (array $f): string => ($f[$i][0] - 9) . ',' . $f[$i][1] . ' ' . ($f[$i][0] + 9) . ',' . $f[$i][1];
                $svg .= '<polyline class="fx-haltere" points="' . $h($fa) . '">' . self::animer('points', $h($fa), $h($fb)) . '</polyline>';
            }
        }
        $svg .= '<circle class="fx-tete" r="' . round(self::L['tete'] * $echelle, 1) . '" cx="' . $fa[2][0] . '" cy="' . $fa[2][1] . '">'
            . self::animer('cx', (string) $fa[2][0], (string) $fb[2][0]) . self::animer('cy', (string) $fa[2][1], (string) $fb[2][1])
            . '</circle>';
        return $svg . '</svg>';
    }

    private static function animer(string $attribut, string $debut, string $fin): string
    {
        return '<animate attributeName="' . $attribut . '" values="' . $debut . ';' . $fin . ';' . $debut . '" dur="2.8s" '
            . 'repeatCount="indefinite" calcMode="spline" keyTimes="0;0.5;1" keySplines=".45 0 .55 1;.45 0 .55 1"/>';
    }

    /** Points du squelette pour une position (hanche à l'origine, puis recalage sur le point d'ancrage et le sol). */
    private static function calculer(array $frame, string $anchor): array
    {
        [$torse, $nj, $lj, $nb, $lb, $lift] = $frame;
        $lj ??= $nj;
        $lb ??= $nb;
        $dir = static fn (float $deg, float $len, array $from): array => [
            $from[0] + $len * sin(deg2rad($deg)), $from[1] + $len * cos(deg2rad($deg)),
        ];
        $hanche = [0.0, 0.0];
        $epaule = [self::L['torse'] * sin(deg2rad($torse)), -self::L['torse'] * cos(deg2rad($torse))];
        $tete = [$epaule[0] + (self::L['tete'] + 7) * sin(deg2rad($torse)), $epaule[1] - (self::L['tete'] + 7) * cos(deg2rad($torse))];
        $genou = $dir($nj[0], self::L['cuisse'], $hanche);
        $cheville = $dir($nj[1], self::L['tibia'], $genou);
        $genouL = $dir($lj[0], self::L['cuisse'], $hanche);
        $chevilleL = $dir($lj[1], self::L['tibia'], $genouL);
        $coude = $dir($nb[0], self::L['bras'], $epaule);
        $main = $dir($nb[1], self::L['avbras'], $coude);
        $coudeL = $dir($lb[0], self::L['bras'], $epaule);
        $mainL = $dir($lb[1], self::L['avbras'], $coudeL);
        $pts = [$hanche, $epaule, $tete, $genou, $cheville, $coude, $main, $genouL, $chevilleL, $coudeL, $mainL];

        $ref = match ($anchor) {
            'hand' => $main, 'hip' => $hanche, 'shoulder' => $epaule, default => $cheville,
        };
        $bas = max($cheville[1], $chevilleL[1], $main[1], $mainL[1], $hanche[1], $epaule[1], $genou[1], $genouL[1], $coude[1]);
        foreach ($pts as $i => $pt) {
            $pts[$i] = [$pt[0] - $ref[0], $pt[1] - $bas - $lift];
        }
        return ['pts' => $pts];
    }
}
