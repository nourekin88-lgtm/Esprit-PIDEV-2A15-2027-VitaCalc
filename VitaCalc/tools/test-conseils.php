<?php
declare(strict_types=1);

/**
 * Tests du moteur de personnalisation du module Conseils (ligne de commande uniquement).
 *
 *   php tools/test-conseils.php            tests du moteur (profils A à F), sans base de données
 *   php tools/test-conseils.php --bdd      + tests de l'installation unique des nouveaux conseils, sur une base
 *                                          de TEST séparée (vitacalc_conseils_test), jamais sur la vraie base
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$racine = dirname(__DIR__);
require $racine . '/config/helpers.php';
require $racine . '/model/Model.php';
require $racine . '/model/NutritionPlan.php';
foreach (['MoteurConseils', 'ReperesSante', 'ContexteBienEtre', 'ReferentielCiblage', 'DeductionCiblage', 'SelecteurConseils', 'InstallationConseils'] as $classe) {
    require $racine . '/model/conseils/' . $classe . '.php';
}

const BASE_TEST = 'vitacalc_conseils_test';

/* ---------- Mode « installation seule », lancé en parallèle par le test de concurrence ---------- */
if (($argv[1] ?? '') === '--installer-seul') {
    $r = InstallationConseils::installer(connexionTest());
    echo $r['ajoutes'], "\n";
    exit;
}

$ok = 0;
$echecs = [];
function verifier(bool $condition, string $message): void
{
    global $ok, $echecs;
    if ($condition) {
        $ok++;
        echo "  ✔ $message\n";
    } else {
        $echecs[] = $message;
        echo "  ✘ $message\n";
    }
}

/* ---------- Catalogue en mémoire : les 30 conseils existants et les 60 nouveaux ---------- */
function catalogue(): array
{
    $images = ['nutrition' => 'nutrition.webp'];
    $cats = [];
    $id = 1;
    foreach (ReferentielCiblage::CONSEILS as $titre => [$nom, $contenu]) {
        $slug = str_replace(' ', '-', MoteurConseils::normaliser($nom));
        $cats[$slug] ??= ['label' => $nom, 'image' => $images[$slug] ?? null, 'conseils' => []];
        $cats[$slug]['conseils'][] = ['id' => $id++, 'titre' => $titre,
            'contenu' => $contenu ?? 'Conseil existant.', 'date' => $contenu === null ? '2026-11-01' : ReferentielCiblage::DATE_PUBLICATION];
    }
    return $cats;
}

function selection(?array $profil, string $objectif, ?string $activite, ?array $questionnaire = null, ?array $journal = null, string $graine = 'u1', string $jour = '2026-12-21'): array
{
    $cats = catalogue();
    $q = $questionnaire === null ? null : MoteurConseils::validerReponses($questionnaire, $objectif !== '');
    $ctx = ContexteBienEtre::construire($profil, $objectif, $activite, $q, $journal, $graine);
    $objectifMoteur = match ($objectif) { 'prise', 'muscle' => 'prise-de-masse', 'perte' => 'perte-de-poids', 'maintien' => 'maintien', default => null };
    $scores = MoteurConseils::recommander($q, $objectifMoteur, array_keys($cats));
    return SelecteurConseils::selectionner($cats, $scores, $ctx, $jour) + ['ctx' => $ctx];
}

function titres(array $sel): array
{
    return array_column($sel['conseils'], 'titre');
}

function contient(array $sel, string $titre): bool
{
    return in_array($titre, titres($sel), true);
}

function afficher(array $sel): void
{
    foreach ($sel['conseils'] as $c) {
        printf("    - [%s · %s] %s  (score %.1f)\n      raisons : %s%s\n", $c['type'], $c['label'], $c['titre'], $c['score'],
            implode(' | ', $c['raisons']), $c['repere'] ? "\n      repère : " . $c['repere'] : '');
    }
}

echo "Référentiel\n";
verifier(count(ReferentielCiblage::nouveaux()) === 60, '60 nouveaux conseils à installer');
verifier(count(ReferentielCiblage::CONSEILS) === 90, '90 fiches de ciblage (30 existantes + 60 nouvelles)');

echo "\nProfil A : homme, 20 ans, 66 kg, 1,85 m, objectif muscle, activité soutenue\n";
$a = selection(['age' => 20, 'genre' => 'homme', 'poids' => 66, 'taille' => 185], 'muscle', 'active');
afficher($a);
verifier(count($a['conseils']) === SelecteurConseils::MAX, 'six conseils proposés');
verifier(!contient($a, 'Privilégiez les aliments naturels'), 'pas de « Privilégiez les aliments naturels »');
verifier(!array_filter(titres($a), static fn ($t) => str_contains($t, 'perte de poids')), 'aucun conseil de perte de poids');
verifier(contient($a, 'Répartissez vos protéines sur la journée'), 'conseil sur les protéines');
$prot = array_values(array_filter($a['conseils'], static fn ($c) => $c['titre'] === 'Répartissez vos protéines sur la journée'))[0]['repere'] ?? '';
verifier(str_contains($prot, '92 à 132 g'), 'repère protéines calculé : 92 à 132 g (1,4–2,0 g/kg × 66 kg)');
verifier(count(array_filter($a['conseils'], static fn ($c) => $c['type'] === 'personnalise')) === 6, 'les six sont personnalisés');
$parCat = array_count_values(array_column($a['conseils'], 'slug'));
verifier(max($parCat) <= 2, 'au plus deux conseils par catégorie');
verifier(!contient($a, 'Commencez par 10 minutes de marche'), 'pas de conseil pour débutant (activité faible)');

echo "\nProfil B : femme, 35 ans, 82 kg, 1,65 m, objectif perte, activité faible\n";
$b = selection(['age' => 35, 'genre' => 'femme', 'poids' => 82, 'taille' => 165], 'perte', 'faible');
afficher($b);
verifier(contient($b, 'Commencez par 10 minutes de marche'), 'conseil de reprise douce de l’activité');
verifier(contient($b, 'Visez une perte de poids douce') || contient($b, 'Gardez des protéines à chaque repas pendant une perte de poids'), 'conseil de perte de poids non restrictif');
verifier(!contient($b, 'Ajoutez une collation nourrissante'), 'aucun conseil de prise de masse');
verifier(!contient($b, 'Progressez par petites charges'), 'aucun conseil pour sportif confirmé');
verifier(titres($a) !== titres($b), 'A et B reçoivent des conseils différents');
verifier(!contient($b, 'Ajoutez un verre de plus chaque jour'), 'conseil réservé à « boit peu » absent sans signal du journal');

echo "\nProfil C : homme, 45 ans, 75 kg, 1,78 m, objectif maintien, activité modérée\n";
$c = selection(['age' => 45, 'genre' => 'homme', 'poids' => 75, 'taille' => 178], 'maintien', 'moderee');
afficher($c);
verifier(contient($c, 'Gardez la même base de repas toute la semaine'), 'conseil sur l’équilibre et la régularité');
verifier(!contient($c, 'Visez une perte de poids douce') && !contient($c, 'Ajoutez une collation nourrissante'), 'ni perte ni prise de masse');

echo "\nProfil D : étudiant, 19 ans, examens, plus de 4 h d’écran, nuits courtes dans le journal\n";
$d = selection(['age' => 19, 'genre' => 'homme', 'poids' => 70, 'taille' => 176], 'maintien', 'moderee',
    ['aspect' => 'gestion-du-stress', 'sommeil' => 'mauvais', 'stress' => 'eleve', 'situation' => 'examens', 'temps' => 'plus8', 'ecrans' => 'plus4'],
    ['signaux' => ['sommeil_court' => [5, 7]], 'vus' => [], 'ecartes' => []]);
afficher($d);
$titresD = mb_strtolower(implode(' ', titres($d)), 'UTF-8');
verifier(str_contains($titresD, 'révis') || str_contains($titresD, 'examen'), 'conseils d’organisation des révisions ou d’examen');
verifier((bool) array_filter($d['conseils'], static fn ($x) => str_contains(implode(' ', $x['raisons']), 'Votre journal')), 'une raison tirée du journal est affichée');
$e2 = selection(['age' => 40, 'genre' => 'femme', 'poids' => 64, 'taille' => 168], 'maintien', 'moderee',
    ['aspect' => 'gestion-du-stress', 'sommeil' => 'bon', 'stress' => 'eleve', 'situation' => 'salarie', 'temps' => 'plus8', 'ecrans' => '2a4']);
echo "\nProfil E : salariée, 40 ans, journées de plus de 8 h, stress élevé\n";
afficher($e2);
verifier(titres($d) !== titres($e2), 'l’étudiant en examens et la salariée reçoivent des conseils différents');
verifier(contient($e2, 'Instaurez un rituel de fin de journée de travail') || contient($e2, 'Faites des micro-pauses entre deux réunions'), 'conseil propre au travail');
verifier(!array_filter(titres($e2), static fn ($t) => str_contains($t, 'révision') || str_contains($t, 'examen')), 'aucun conseil d’examen pour la salariée');

echo "\nProfil F : adolescent, 16 ans, objectif perte\n";
$f = selection(['age' => 16, 'genre' => 'homme', 'poids' => 70, 'taille' => 172], 'perte', 'moderee');
afficher($f);
verifier(!array_filter(titres($f), static fn ($t) => str_contains($t, 'perte de poids')), 'aucun conseil de perte de poids avant 18 ans');
verifier($f['notice'] !== null, 'message de prudence affiché');
verifier(contient($f, 'Dormez davantage à l’adolescence'), 'conseil de sommeil propre à l’adolescence');
verifier(ReperesSante::sommeil(16)['mini'] === 480 && ReperesSante::sommeil(16)['maxi'] === 600, 'besoin de sommeil 8 à 10 h à 16 ans');
verifier(ReperesSante::sommeil(30)['cible'] === 450 && ReperesSante::sommeil(70)['maxi'] === 480, 'adulte 7 h 30 de cible, senior 7 à 8 h');

echo "\nSécurité, journal et rotation\n";
$maigre = selection(['age' => 25, 'genre' => 'femme', 'poids' => 45, 'taille' => 170], 'perte', 'faible');
verifier(!array_filter(titres($maigre), static fn ($t) => str_contains($t, 'perte de poids')), 'IMC 15,6 : aucun conseil de perte de poids');
verifier($maigre['notice'] !== null, 'IMC bas : message « demandez un avis professionnel »');
$isole = selection(null, '', null, null, ['signaux' => ['sommeil_court' => [1, 1], 'eau_faible' => [1, 2], 'humeur_basse' => [10, 1]], 'vus' => [], 'ecartes' => []]);
verifier($isole['ctx']->conditions === [], 'données isolées : aucun signal déclenché');
$aj = selection(['age' => 20, 'genre' => 'homme', 'poids' => 66, 'taille' => 185], 'muscle', 'active', null,
    ['signaux' => ['sommeil_court' => [5, 7], 'eau_faible' => [5, 7]], 'vus' => [], 'ecartes' => []]);
verifier((bool) array_filter($aj['conseils'], static fn ($x) => in_array('eau_faible', $x['besoins'], true))
    && (bool) array_filter($aj['conseils'], static fn ($x) => in_array('sommeil_court', $x['besoins'], true)), 'profil A + journal : chaque signal du journal obtient un conseil');
$eau = selection(null, '', null, null, ['signaux' => ['eau_faible' => [4, 5]], 'vus' => [], 'ecartes' => []]);
verifier(contient($eau, 'Ajoutez un verre de plus chaque jour'), 'eau faible sur 4 jours sur 5 : conseil progressif');
verifier(ContexteBienEtre::validerJournal('{"s":{"inconnu":[1,2],"eau_faible":[3,"x"]},"vus":[1,"a",-4]}') === ['signaux' => [], 'vus' => [1], 'ecartes' => []], 'journal invalide filtré (liste fermée, entiers bornés)');
$semaine1 = selection(['age' => 20, 'genre' => 'homme', 'poids' => 66, 'taille' => 185], 'muscle', 'active', null, null, 'u1', '2026-12-21');
$meme = selection(['age' => 20, 'genre' => 'homme', 'poids' => 66, 'taille' => 185], 'muscle', 'active', null, null, 'u1', '2026-12-23');
verifier(titres($semaine1) === titres($meme), 'même semaine : même sélection (pas de hasard)');
$vus = array_column($semaine1['conseils'], 'id');
$suivante = selection(['age' => 20, 'genre' => 'homme', 'poids' => 66, 'taille' => 185], 'muscle', 'active', null,
    ['signaux' => [], 'vus' => $vus, 'ecartes' => []], 'u1', '2026-12-28');
verifier(count(array_diff(titres($suivante), titres($semaine1))) >= 2, 'semaine suivante : au moins deux conseils renouvelés');
$ecarte = selection(['age' => 20, 'genre' => 'homme', 'poids' => 66, 'taille' => 185], 'muscle', 'active', null,
    ['signaux' => [], 'vus' => [], 'ecartes' => [$vus[0]]]);
verifier(!in_array($vus[0], array_column($ecarte['conseils'], 'id'), true), '« Pas pour moi » : le conseil disparaît');
$vide = selection(null, '', null);
verifier($vide['conseils'] === [], 'sans profil, ni questionnaire, ni journal : rien n’est présenté comme personnalisé');
verifier(SelecteurConseils::decouper('Pourquoi. À essayer : faire ceci.') === ['Pourquoi.', 'Faire ceci.'], 'action concrète extraite du contenu');
$deduit = DeductionCiblage::pour('Révisez avec un minuteur', 'Pendant les examens, travaillez par blocs.');
verifier(in_array('examens', $deduit['c'] ?? [], true) && $deduit['origine'] === 'deduit', 'conseil créé par l’admin : ciblage déduit (examens)');
$eauH = ReperesSante::eau('homme', 20, 'active');
$eauF = ReperesSante::eau('femme', 35, 'faible');
verifier($eauH['litres'] === [2.0, 2.0] && $eauH['total'] === [2.5, 2.5] && $eauH['verres'] === 8 && $eauH['sportif'] === true
    && $eauF['litres'] === [1.6, 1.6] && $eauF['total'] === [2.0, 2.0] && $eauF['verres'] === 6 && $eauF['sportif'] === false,
    'repère d’eau EFSA sans bonus d’activité : homme 2,5 L au total dont 2,0 L à boire ; femme 2,0 L dont 1,6 L');

/* ---------- Installation unique, sur une base de test séparée ---------- */
function connexionTest(): PDO
{
    $config = require dirname(__DIR__) . '/config/Conf.php';
    return new PDO("mysql:host={$config['host']};port={$config['port']};dbname=" . BASE_TEST . ';charset=utf8mb4',
        $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}

function baseNeuve(): PDO
{
    $config = require dirname(__DIR__) . '/config/Conf.php';
    $serveur = new PDO("mysql:host={$config['host']};port={$config['port']};charset=utf8mb4", $config['user'], $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]);
    $serveur->exec('DROP DATABASE IF EXISTS ' . BASE_TEST);
    $serveur->exec(str_replace('vitacalc_conseils', BASE_TEST, (string) file_get_contents(dirname(__DIR__) . '/config/conseils.sql')));
    return connexionTest();
}

function structure(PDO $db): string
{
    $s = '';
    foreach (['categorie_conseil', 'conseil', 'conseils_installation'] as $t) {
        // Le compteur AUTO_INCREMENT avance à chaque ajout : ce n'est pas un changement de structure.
        $s .= preg_replace('/ AUTO_INCREMENT=\d+/', '', $db->query("SHOW CREATE TABLE $t")->fetch()['Create Table']) . "\n";
    }
    return $s . json_encode($db->query('SHOW TABLES')->fetchAll());
}

if (in_array('--bdd', $argv, true)) {
    echo "\nInstallation unique (base de test « " . BASE_TEST . " »)\n";
    $db = baseNeuve();
    $avant = structure($db);
    verifier((int) $db->query('SELECT COUNT(*) FROM conseil')->fetchColumn() === 30, 'base neuve : 30 conseils d’origine');
    $r1 = InstallationConseils::installer($db);
    verifier($r1['installe'] && $r1['ajoutes'] === 60, '1re ouverture : 60 conseils ajoutés');
    $r2 = InstallationConseils::installer($db);
    verifier(!$r2['installe'] && $r2['ajoutes'] === 0, '2e ouverture : rien n’est ajouté');
    verifier((int) $db->query('SELECT COUNT(*) FROM conseil')->fetchColumn() === 90, '90 conseils au total');
    verifier((int) $db->query('SELECT COUNT(*) FROM (SELECT titre FROM conseil GROUP BY titre HAVING COUNT(*) > 1) d')->fetchColumn() === 0, 'aucun titre en double');
    verifier(structure($db) === $avant, 'structure des tables strictement inchangée');

    // Base déjà utilisée : l'admin a modifié un conseil, ajouté lui-même un des nouveaux titres et renommé une catégorie.
    $db = baseNeuve();
    $db->exec("UPDATE conseil SET contenu = 'Texte modifié par l’admin.' WHERE titre = 'Soignez votre chambre'");
    $db->exec("INSERT INTO conseil (titre, contenu, date_publication, id_categorie) VALUES ('Gardez une sieste courte', 'Version de l’admin.', '2026-12-01', 3)");
    $db->exec("UPDATE categorie_conseil SET nom = 'Écrans' WHERE nom = 'Bien-être numérique'");
    $avantContenus = $db->query('SELECT id, titre, contenu, date_publication, id_categorie FROM conseil ORDER BY id')->fetchAll();
    $r = InstallationConseils::installer($db);
    $apres = $db->query('SELECT id, titre, contenu, date_publication, id_categorie FROM conseil ORDER BY id')->fetchAll();
    verifier(array_slice($apres, 0, count($avantContenus)) === $avantContenus, 'les conseils déjà présents ne sont ni supprimés ni modifiés');
    verifier((int) $db->query("SELECT COUNT(*) FROM conseil WHERE titre = 'Gardez une sieste courte'")->fetchColumn() === 1, 'titre déjà créé par l’admin : pas de doublon');
    verifier(count($r['ignores']) === 4 && $r['ajoutes'] === 55, 'catégorie renommée : ses 4 conseils ignorés, aucune catégorie créée (55 ajoutés)');
    verifier((int) $db->query('SELECT COUNT(*) FROM categorie_conseil')->fetchColumn() === 10, 'toujours 10 catégories');

    // Concurrence : 8 ouvertures simultanées sur une base neuve.
    baseNeuve();
    $procs = [];
    for ($i = 0; $i < 8; $i++) {
        $procs[] = proc_open([PHP_BINARY, __FILE__, '--installer-seul'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $sorties[$i] = $pipes;
    }
    $ajoutes = [];
    foreach ($procs as $i => $p) {
        $ajoutes[] = (int) trim(stream_get_contents($sorties[$i][1]));
        proc_close($p);
    }
    $db = connexionTest();
    sort($ajoutes);
    verifier($ajoutes === [0, 0, 0, 0, 0, 0, 0, 60], '8 ouvertures simultanées : une seule installe (60), les 7 autres n’ajoutent rien');
    verifier((int) $db->query('SELECT COUNT(*) FROM conseil')->fetchColumn() === 90, 'concurrence : 90 conseils, aucun doublon');
    $db->exec('DROP DATABASE ' . BASE_TEST);
}

echo "\n" . ($echecs === [] ? "TOUT OK : $ok vérifications" : count($echecs) . " ÉCHEC(S) sur " . ($ok + count($echecs))) . "\n";
exit($echecs === [] ? 0 : 1);
