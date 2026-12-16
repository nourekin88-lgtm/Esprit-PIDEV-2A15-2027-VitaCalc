<?php
declare(strict_types=1);

/**
 * Mise à jour automatique de la base yasmine_db (colonnes de la fiche exercice) et catalogue de démonstration.
 * S'exécute une seule fois par base : la version 2 est consignée dans installation_sport.
 */
final class SportSchema
{
    private const VERSION = 3;

    public const EQUIPEMENTS = ['aucun' => 'Sans matériel', 'halteres' => 'Haltères'];
    public const OBJECTIFS = ['perte' => 'Perdre du poids', 'masse' => 'Prendre du muscle', 'maintien' => 'Rester en forme', 'souplesse' => 'Gagner en souplesse'];
    public const ZONES = ['haut' => 'Haut du corps', 'bas' => 'Bas du corps', 'core' => 'Abdos et dos', 'tout' => 'Tout le corps'];
    public const UNITES = ['reps' => 'Répétitions', 'secondes' => 'Secondes'];

    public static function ready(PDO $db): void
    {
        static $fait = [];
        $cle = spl_object_id($db);
        if (isset($fait[$cle])) {
            return;
        }
        $fait[$cle] = true;
        $db->exec('CREATE TABLE IF NOT EXISTS installation_sport (version INT PRIMARY KEY) ENGINE=InnoDB');
        $versions = array_map('intval', $db->query('SELECT version FROM installation_sport')->fetchAll(PDO::FETCH_COLUMN));
        if (in_array(self::VERSION, $versions, true)) {
            return;
        }
        if (!in_array(2, $versions, true)) {
            ensureColumns($db, 'exercice', [
                'niveau' => "ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant'",
                'zone' => "ENUM('haut','bas','core','tout') NOT NULL DEFAULT 'tout'",
                'muscle' => "VARCHAR(120) NOT NULL DEFAULT ''",
                'equipement' => "ENUM('aucun','halteres') NOT NULL DEFAULT 'aucun'",
                'objectifs' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'unite' => "ENUM('reps','secondes') NOT NULL DEFAULT 'reps'",
                'impact_fort' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'visuel' => 'VARCHAR(40) NULL',
                'description' => 'TEXT NULL',
                'etapes' => 'TEXT NULL',
                'conseil' => 'VARCHAR(255) NULL',
                'video_url' => 'VARCHAR(255) NULL',
            ]);
            self::semer($db);
            $db->prepare('INSERT IGNORE INTO installation_sport (version) VALUES (2)')->execute();
        }
        // Version 3 : nouveaux types d'exercices et catalogue étendu.
        $db->exec("ALTER TABLE exercice MODIFY type ENUM('cardio','hiit','musculation','gainage','pilates','yoga','mobilite','equilibre','etirement') NOT NULL");
        SportCatalogue::semer($db);
        $db->prepare('INSERT IGNORE INTO installation_sport (version) VALUES (?)')->execute([self::VERSION]);
    }

    private static function semer(PDO $db): void
    {
        $idProgramme = [];
        $trouver = $db->prepare('SELECT id FROM programme WHERE nom = ?');
        $creer = $db->prepare('INSERT INTO programme (nom, objectif, niveau, duree_semaines) VALUES (?, ?, ?, ?)');
        foreach (self::programmes() as $nom => [$objectif, $niveau, $semaines]) {
            $trouver->execute([$nom]);
            $id = $trouver->fetchColumn();
            if ($id === false) {
                $creer->execute([$nom, $objectif, $niveau, $semaines]);
                $id = $db->lastInsertId();
            }
            $idProgramme[$nom] = (int) $id;
        }

        $existe = $db->prepare('SELECT id FROM exercice WHERE nom = ? AND id_programme = ?');
        $insert = $db->prepare(
            'INSERT INTO exercice (nom, type, duree_minutes, calories, series, repetitions, id_programme, niveau, zone, muscle,
                equipement, objectifs, unite, impact_fort, visuel, description, etapes, conseil, video_url)
             VALUES (:nom, :type, :duree, :cal, :series, :reps, :prog, :niveau, :zone, :muscle,
                :equip, :obj, :unite, :impact, :visuel, :descr, :etapes, :conseil, :video)'
        );
        $maj = $db->prepare(
            'UPDATE exercice SET niveau = :niveau, zone = :zone, muscle = :muscle, equipement = :equip, objectifs = :obj,
                unite = :unite, impact_fort = :impact, visuel = :visuel, description = :descr, etapes = :etapes,
                conseil = :conseil, video_url = COALESCE(NULLIF(video_url, \'\'), :video) WHERE id = :id'
        );
        foreach (self::exercices() as $x) {
            $prog = $idProgramme[$x['prog']];
            $existe->execute([$x['nom'], $prog]);
            $id = $existe->fetchColumn();
            $communs = [
                ':niveau' => $x['niveau'], ':zone' => $x['zone'], ':muscle' => $x['muscle'], ':equip' => $x['equip'],
                ':obj' => $x['obj'], ':unite' => $x['unite'], ':impact' => $x['impact'], ':visuel' => $x['visuel'],
                ':descr' => $x['descr'], ':etapes' => implode("\n", $x['etapes']), ':conseil' => $x['conseil'],
                ':video' => 'https://www.youtube.com/results?search_query=' . rawurlencode($x['nom'] . ' exercice technique correcte'),
            ];
            if ($id !== false) {
                $maj->execute($communs + [':id' => $id]);
                continue;
            }
            $insert->execute($communs + [
                ':nom' => $x['nom'], ':type' => $x['type'], ':duree' => $x['duree'], ':cal' => $x['cal'],
                ':series' => $x['series'], ':reps' => $x['reps'], ':prog' => $prog,
            ]);
        }
    }

    /** nom => [objectif, niveau, durée en semaines] */
    private static function programmes(): array
    {
        return [
            'Perte de poids' => ['Brûler des calories', 'debutant', 8],
            'Prise de masse' => ['Gagner du muscle', 'intermediaire', 12],
            'Forme et maintien' => ['Rester en forme et tonifier tout le corps', 'debutant', 6],
            'Souplesse et récupération' => ['Gagner en souplesse et relâcher les tensions', 'debutant', 4],
        ];
    }

    private static function exercices(): array
    {
        $x = static fn (string $nom, string $type, string $prog, string $niveau, string $zone, string $muscle, string $equip,
            string $obj, int $duree, int $cal, int $series, int $reps, string $unite, int $impact, string $visuel,
            string $descr, array $etapes, string $conseil): array => compact('nom', 'type', 'prog', 'niveau', 'zone', 'muscle',
                'equip', 'obj', 'duree', 'cal', 'series', 'reps', 'unite', 'impact', 'visuel', 'descr', 'etapes', 'conseil');
        $tous = 'perte,masse,maintien,souplesse';
        $PP = 'Perte de poids';
        $PM = 'Prise de masse';
        $FM = 'Forme et maintien';
        $SR = 'Souplesse et récupération';

        return [
            $x('Montées de genoux', 'cardio', $PP, 'debutant', 'bas', 'Cuisses, abdominaux, cœur', 'aucun', 'perte,maintien', 3, 30, 3, 30, 'secondes', 0, 'genoux-hauts',
                'Une course sur place qui fait monter le rythme cardiaque sans matériel. Idéal pour s’échauffer ou brûler des calories.',
                ['Tiens-toi droit, pieds écartés à la largeur du bassin.', 'Monte un genou vers la hauteur de la hanche, puis l’autre, en rythme.', 'Balance les bras en opposition avec les jambes.', 'Respire régulièrement et garde le dos droit.'],
                'Besoin de moins d’impact ? Marche sur place en montant les genoux, sans sauter.'),
            $x('Talons-fesses', 'cardio', $PP, 'debutant', 'bas', 'Arrière des cuisses, mollets, cœur', 'aucun', 'perte,maintien', 3, 28, 3, 30, 'secondes', 0, 'talons-fesses',
                'Course sur place où les talons viennent toucher les fessiers. Elle travaille l’arrière des cuisses et relève le cardio.',
                ['Debout, buste droit, regard devant.', 'Ramène un talon vers la fesse, puis change de jambe.', 'Garde les genoux qui pointent vers le sol.', 'Accélère progressivement le rythme.'],
                'Ne penche pas le buste vers l’avant : les cuisses restent verticales.'),
            $x('Mountain climbers', 'cardio', $PP, 'intermediaire', 'core', 'Abdominaux, épaules, cuisses', 'aucun', 'perte,maintien', 4, 40, 3, 30, 'secondes', 0, 'mountain',
                'En position de pompe, tu ramènes les genoux vers la poitrine comme si tu grimpais. Cardio et gainage en même temps.',
                ['Place-toi en appui sur les mains, corps aligné de la tête aux talons.', 'Ramène un genou vers la poitrine.', 'Change de jambe rapidement, comme une course à plat ventre.', 'Garde le bassin bas et le ventre serré.'],
                'Trop dur au début ? Va lentement, un genou à la fois, en gardant le dos plat.'),
            $x('Squat sauté', 'cardio', $PP, 'intermediaire', 'bas', 'Cuisses, fessiers, mollets', 'aucun', 'perte', 4, 45, 3, 12, 'reps', 1, 'squat-saute',
                'Un squat suivi d’un saut explosif. Très efficace pour dépenser des calories, mais exigeant pour les articulations.',
                ['Pieds écartés à la largeur des épaules, descends en squat.', 'Pousse fort dans le sol et saute en tendant le corps.', 'Réceptionne en douceur, genoux fléchis.', 'Enchaîne directement le squat suivant.'],
                'Réception silencieuse : si tu fais du bruit, tu sautes trop haut ou tu fléchis trop peu.'),
            $x('Burpees', 'cardio', $PP, 'avance', 'tout', 'Tout le corps', 'aucun', 'perte', 5, 60, 3, 10, 'reps', 1, 'burpees',
                'Un enchaînement complet : accroupi, planche, retour et saut. L’un des exercices les plus énergivores.',
                ['Debout, descends en position accroupie, mains au sol.', 'Envoie les pieds en arrière pour te retrouver en planche.', 'Ramène les pieds vers les mains.', 'Saute en tendant les bras vers le haut.'],
                'Garde le ventre gainé en planche pour protéger le bas du dos.'),
            $x('Squat', 'musculation', $PP, 'debutant', 'bas', 'Cuisses, fessiers', 'aucun', 'perte,masse,maintien', 4, 35, 3, 15, 'reps', 0, 'squat',
                'Le mouvement de base pour les jambes : tu t’assois vers l’arrière comme sur une chaise invisible puis tu te relèves.',
                ['Pieds écartés à la largeur des épaules, pointes légèrement ouvertes.', 'Pousse les fesses vers l’arrière et fléchis les genoux.', 'Descends jusqu’à ce que les cuisses soient parallèles au sol.', 'Pousse dans les talons pour remonter.'],
                'Les genoux suivent la direction des pieds et le dos reste droit.'),
            $x('Fentes', 'musculation', $PP, 'debutant', 'bas', 'Cuisses, fessiers, équilibre', 'aucun', 'perte,masse,maintien', 5, 40, 3, 12, 'reps', 0, 'fentes',
                'Tu fais un grand pas en avant et tu descends le genou arrière vers le sol. Excellent pour les jambes et l’équilibre.',
                ['Debout, mains sur les hanches.', 'Fais un grand pas en avant.', 'Descends jusqu’à former deux angles de 90° avec les jambes.', 'Pousse sur le pied avant pour revenir, puis change de jambe.'],
                'Le genou avant ne dépasse pas la pointe du pied et le buste reste droit.'),
            $x('Pompes sur les genoux', 'musculation', $FM, 'debutant', 'haut', 'Pectoraux, épaules, triceps', 'aucun', 'perte,maintien,masse', 4, 28, 3, 10, 'reps', 0, 'pompes-genoux',
                'La version accessible des pompes : les genoux sont au sol, ce qui réduit la charge tout en travaillant la même technique.',
                ['Mains un peu plus larges que les épaules, genoux au sol.', 'Aligne la tête, le dos et les cuisses.', 'Fléchis les coudes jusqu’à approcher la poitrine du sol.', 'Pousse pour remonter sans cambrer le dos.'],
                'Les coudes restent à environ 45° du corps, pas écartés à l’horizontale.'),
            $x('Planche', 'musculation', $FM, 'debutant', 'core', 'Abdominaux profonds, épaules, dos', 'aucun', $tous, 3, 20, 3, 30, 'secondes', 0, 'planche',
                'Gainage statique sur les avant-bras. Le corps forme une ligne droite : tu renforces les abdos et le dos sans bouger.',
                ['Avant-bras au sol, coudes sous les épaules.', 'Monte les hanches pour former une ligne de la tête aux talons.', 'Serre les abdominaux et les fessiers.', 'Tiens la position en respirant normalement.'],
                'Si tes hanches s’affaissent ou montent, arrête la série : la qualité passe avant la durée.'),
            $x('Pont fessier', 'musculation', $FM, 'debutant', 'bas', 'Fessiers, arrière des cuisses, bas du dos', 'aucun', $tous, 4, 25, 3, 15, 'reps', 0, 'pont',
                'Allongé sur le dos, tu soulèves le bassin. Un exercice doux pour les fessiers qui soulage aussi le bas du dos.',
                ['Allongé sur le dos, genoux fléchis, pieds à plat.', 'Pousse dans les talons et monte le bassin.', 'Marque une pause en haut en serrant les fessiers.', 'Redescends lentement, vertèbre par vertèbre.'],
                'Ne cambre pas le bas du dos en haut : l’effort doit rester dans les fessiers.'),
            $x('Crunch', 'musculation', $FM, 'debutant', 'core', 'Abdominaux', 'aucun', 'perte,maintien,masse', 3, 20, 3, 15, 'reps', 0, 'crunch',
                'Un enroulement du haut du dos qui cible la sangle abdominale.',
                ['Allongé, genoux fléchis, mains légèrement derrière la tête.', 'Contracte les abdos et décolle les épaules du sol.', 'Marque une courte pause en haut.', 'Redescends lentement sans relâcher complètement.'],
                'Ne tire pas sur la nuque : le regard reste vers le plafond.'),
            $x('Superman', 'musculation', $FM, 'debutant', 'core', 'Muscles du dos, fessiers', 'aucun', 'maintien,masse,souplesse', 3, 18, 3, 12, 'reps', 0, 'superman',
                'Allongé sur le ventre, tu soulèves bras et jambes en même temps pour renforcer toute la chaîne du dos.',
                ['Allongé sur le ventre, bras tendus devant toi.', 'Soulève en même temps les bras, la poitrine et les jambes.', 'Tiens une seconde en haut.', 'Redescends en contrôlant le mouvement.'],
                'Garde la nuque dans le prolongement de la colonne : regarde le sol.'),
            $x('Pompes', 'musculation', $PM, 'intermediaire', 'haut', 'Pectoraux, épaules, triceps', 'aucun', 'masse,perte,maintien', 4, 35, 4, 12, 'reps', 0, 'pompes',
                'Le grand classique du haut du corps. Tout le corps travaille en gainage pendant que bras et pectoraux poussent.',
                ['Mains au sol à la largeur des épaules, corps aligné.', 'Fléchis les coudes et descends la poitrine près du sol.', 'Pousse fort pour te redresser.', 'Garde le ventre serré tout du long.'],
                'Pour progresser, ralentis la descente (3 secondes) au lieu d’ajouter des répétitions.'),
            $x('Squat avec haltère', 'musculation', $PM, 'intermediaire', 'bas', 'Cuisses, fessiers, sangle abdominale', 'halteres', 'masse,perte,maintien', 5, 45, 4, 12, 'reps', 0, 'goblet',
                'Un squat en tenant un haltère contre la poitrine. La charge t’aide à garder le buste droit et muscle davantage les jambes.',
                ['Tiens un haltère à deux mains contre la poitrine.', 'Descends en squat en gardant les coudes à l’intérieur des genoux.', 'Remonte en poussant dans les talons.', 'Reste gainé pendant tout le mouvement.'],
                'Choisis une charge qui te permet de finir la série avec 2 répétitions « en réserve ».'),
            $x('Curl biceps', 'musculation', $PM, 'debutant', 'haut', 'Biceps, avant-bras', 'halteres', 'masse,maintien', 4, 28, 3, 12, 'reps', 0, 'curl',
                'Flexion du coude avec un haltère. L’exercice de référence pour les biceps.',
                ['Debout, un haltère dans chaque main, bras le long du corps.', 'Plie les coudes pour monter les haltères vers les épaules.', 'Serre le biceps une seconde en haut.', 'Redescends lentement, coudes collés au corps.'],
                'Pas d’élan avec le dos : si tu balances, la charge est trop lourde.'),
            $x('Développé épaules', 'musculation', $PM, 'debutant', 'haut', 'Épaules, triceps', 'halteres', 'masse,maintien', 4, 30, 3, 12, 'reps', 0, 'developpe-epaules',
                'Tu pousses deux haltères au-dessus de la tête pour construire des épaules solides.',
                ['Debout, haltères à hauteur des épaules, paumes vers l’avant.', 'Pousse les haltères vers le plafond jusqu’à tendre les bras.', 'Redescends en contrôlant jusqu’aux épaules.', 'Garde le ventre gainé, sans cambrer.'],
                'Si le dos se creuse, passe à une charge plus légère ou assieds-toi sur une chaise.'),
            $x('Rowing penché', 'musculation', $PM, 'intermediaire', 'haut', 'Dos, biceps, arrière des épaules', 'halteres', 'masse,maintien', 5, 35, 4, 12, 'reps', 0, 'rowing',
                'Penché en avant, tu tires l’haltère vers la hanche. Excellent pour épaissir le dos et améliorer la posture.',
                ['Fléchis légèrement les genoux et penche le buste, dos plat.', 'Laisse pendre les haltères bras tendus.', 'Tire les coudes vers l’arrière en serrant les omoplates.', 'Redescends lentement.'],
                'Imagine que tu mets les haltères dans tes poches arrière : le coude passe près du corps.'),
            $x('Soulevé de terre roumain', 'musculation', $PM, 'intermediaire', 'bas', 'Arrière des cuisses, fessiers, bas du dos', 'halteres', 'masse,maintien,perte', 5, 45, 4, 10, 'reps', 0, 'souleve-roumain',
                'Tu fais glisser les haltères le long des cuisses en poussant les hanches vers l’arrière. Il cible l’arrière de la chaîne musculaire.',
                ['Debout, haltères devant les cuisses, genoux à peine fléchis.', 'Pousse les hanches vers l’arrière en gardant le dos plat.', 'Descends jusqu’à sentir l’étirement derrière les cuisses.', 'Reviens en poussant les hanches vers l’avant.'],
                'Le dos reste plat du début à la fin : arrête-toi dès qu’il s’arrondit.'),
            $x('Développé couché haltères', 'musculation', $PM, 'intermediaire', 'haut', 'Pectoraux, épaules, triceps', 'halteres', 'masse', 5, 40, 4, 10, 'reps', 0, 'developpe-couche',
                'Allongé sur un banc ou au sol, tu pousses les haltères vers le plafond. Un exercice de base pour la poitrine.',
                ['Allongé sur le dos, un haltère dans chaque main au niveau de la poitrine.', 'Pousse les haltères vers le plafond jusqu’à tendre les bras.', 'Redescends lentement jusqu’à ce que les coudes touchent le sol ou la hauteur du banc.', 'Garde les pieds bien ancrés au sol.'],
                'Au sol, c’est une bonne option sécurisée : les coudes s’arrêtent naturellement.'),
            $x('Fentes arrière', 'musculation', $PP, 'debutant', 'bas', 'Cuisses, fessiers', 'aucun', 'perte,masse,maintien', 5, 38, 3, 12, 'reps', 0, 'fentes',
                'Au lieu d’avancer, tu recules une jambe. Plus facile pour les genoux et pour l’équilibre que les fentes avant.',
                ['Debout, pieds joints, mains sur les hanches.', 'Fais un grand pas en arrière et descends le genou arrière vers le sol.', 'Garde le buste droit et le genou avant au-dessus de la cheville.', 'Pousse sur la jambe avant pour revenir, puis change de jambe.'],
                'Regarde droit devant toi : cela t’aide à garder l’équilibre.'),
            $x('Fentes avec haltères', 'musculation', $PM, 'intermediaire', 'bas', 'Cuisses, fessiers', 'halteres', 'masse,perte,maintien', 5, 48, 4, 10, 'reps', 0, 'fentes',
                'La fente classique, avec un haltère dans chaque main pour augmenter la charge sur les jambes.',
                ['Debout, un haltère dans chaque main, bras le long du corps.', 'Fais un grand pas en avant et descends en gardant le buste droit.', 'Les deux genoux forment un angle proche de 90°.', 'Pousse sur la jambe avant pour revenir, puis change de côté.'],
                'Si l’équilibre est difficile, commence sans charge puis ajoute les haltères.'),
            $x('Curl marteau', 'musculation', $PM, 'debutant', 'haut', 'Biceps, avant-bras', 'halteres', 'masse,maintien', 4, 26, 3, 12, 'reps', 0, 'curl',
                'Comme le curl biceps, mais les paumes se font face. Il sollicite aussi les avant-bras.',
                ['Debout, haltères le long du corps, paumes tournées vers les cuisses.', 'Plie les coudes pour monter les haltères vers les épaules.', 'Garde les poignets droits et les coudes fixes.', 'Redescends lentement.'],
                'Ne balance pas le buste : si tu as besoin de l’élan, allège la charge.'),
            $x('Pompes diamant', 'musculation', $PM, 'avance', 'haut', 'Triceps, pectoraux', 'aucun', 'masse', 4, 35, 4, 10, 'reps', 0, 'pompes',
                'Une pompe avec les mains rapprochées sous la poitrine : les triceps travaillent davantage.',
                ['En position de pompe, forme un losange avec les pouces et les index.', 'Fléchis les coudes en les gardant proches du corps.', 'Descends jusqu’à effleurer les mains avec la poitrine.', 'Pousse pour remonter, corps bien aligné.'],
                'Trop difficile ? Fais-les sur les genoux avant de passer en position complète.'),
            $x('Pont fessier une jambe', 'musculation', $FM, 'intermediaire', 'bas', 'Fessiers, arrière des cuisses, équilibre', 'aucun', 'perte,maintien,masse', 4, 30, 3, 10, 'reps', 0, 'pont',
                'Le pont fessier, avec une jambe tendue en l’air : le fessier de la jambe d’appui fait tout le travail.',
                ['Allongé sur le dos, un pied à plat, l’autre jambe tendue vers le plafond.', 'Pousse dans le talon et monte le bassin.', 'Garde le bassin bien horizontal.', 'Redescends doucement, puis change de jambe.'],
                'Ne laisse pas le bassin pivoter d’un côté : les hanches restent alignées.'),
            $x('Rowing à un bras', 'musculation', $PM, 'debutant', 'haut', 'Dos, biceps', 'halteres', 'masse,maintien', 4, 30, 3, 12, 'reps', 0, 'rowing',
                'Tu tires un haltère vers la hanche, une main appuyée sur une chaise. Un bon exercice pour le dos et la posture.',
                ['Appuie une main sur une chaise, genoux légèrement fléchis, dos plat.', 'Laisse pendre l’haltère bras tendu.', 'Tire le coude vers le plafond en serrant l’omoplate.', 'Redescends lentement, puis change de bras.'],
                'Le dos reste plat : ne tourne pas le buste pour monter la charge.'),
            $x('Squat tempo lent', 'musculation', $FM, 'intermediaire', 'bas', 'Cuisses, fessiers', 'aucun', 'masse,maintien,perte', 4, 32, 3, 10, 'reps', 0, 'squat',
                'Un squat sans charge, mais très lent : trois secondes pour descendre, une pause, puis on remonte. L’effort est plus intense sans matériel.',
                ['Pieds à la largeur des épaules, buste droit.', 'Descends en comptant trois secondes.', 'Marque une pause d’une seconde en bas.', 'Remonte sans à-coup.'],
                'Compter à voix haute aide à tenir le bon rythme.'),
            $x('Marche rapide sur place', 'cardio', $PP, 'debutant', 'bas', 'Jambes, cœur', 'aucun', 'perte,maintien', 3, 22, 3, 40, 'secondes', 0, 'genoux-hauts',
                'Une marche active sur place, genoux relevés, sans aucun saut. Idéale pour s’échauffer ou pour une séance silencieuse.',
                ['Debout, buste droit.', 'Marche sur place en montant bien les genoux.', 'Balance les bras en rythme.', 'Accélère progressivement.'],
                'Parfait en appartement : aucun impact, aucun bruit.'),
            $x('Fentes sautées', 'cardio', $PP, 'avance', 'bas', 'Cuisses, fessiers, cœur', 'aucun', 'perte', 4, 50, 3, 12, 'reps', 1, 'fentes',
                'Une fente où tu changes de jambe en l’air. Très intense pour le cardio et les jambes.',
                ['Pars en position de fente.', 'Saute en changeant de jambe en l’air.', 'Réceptionne en fente, genoux fléchis.', 'Enchaîne sans te précipiter.'],
                'Si tu sens une gêne dans les genoux, reviens aux fentes normales.'),
            $x('Étirement des ischio-jambiers', 'etirement', $SR, 'debutant', 'bas', 'Arrière des cuisses, bas du dos', 'aucun', $tous, 2, 8, 3, 30, 'secondes', 0, 'ischio',
                'Assis jambes tendues, tu t’inclines vers l’avant pour étirer l’arrière des cuisses.',
                ['Assis au sol, jambes tendues devant toi.', 'Penche le buste vers l’avant en gardant le dos long.', 'Descends jusqu’à sentir un étirement, sans douleur.', 'Respire profondément et maintiens.'],
                'Vise les orteils avec la poitrine plutôt qu’avec la tête : ne courbe pas le dos.'),
            $x('Étirement des quadriceps', 'etirement', $SR, 'debutant', 'bas', 'Devant des cuisses', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'quadriceps',
                'Debout, tu ramènes le talon vers la fesse pour étirer le devant de la cuisse.',
                ['Debout sur une jambe, appuie-toi à un mur si besoin.', 'Attrape ta cheville et ramène le talon vers la fesse.', 'Garde les genoux proches l’un de l’autre.', 'Maintiens puis change de jambe.'],
                'Garde le bassin droit : ne cambre pas le bas du dos.'),
            $x('Posture de l’enfant', 'etirement', $SR, 'debutant', 'tout', 'Dos, hanches, épaules', 'aucun', $tous, 2, 6, 2, 40, 'secondes', 0, 'enfant',
                'Posture de yoga relaxante : assis sur les talons, tu t’allonges vers l’avant, bras tendus devant toi.',
                ['À genoux, assieds-toi sur les talons.', 'Déroule le buste vers l’avant, front vers le sol.', 'Étire les bras loin devant toi.', 'Respire lentement dans le dos.'],
                'Si les genoux tirent, place un coussin entre les fesses et les talons.'),
            $x('Cobra', 'etirement', $SR, 'debutant', 'core', 'Abdominaux, bas du dos, poitrine', 'aucun', $tous, 2, 6, 3, 20, 'secondes', 0, 'cobra',
                'Allongé sur le ventre, tu redresses la poitrine pour ouvrir le haut du corps et assouplir la colonne.',
                ['Allongé sur le ventre, avant-bras au sol, coudes sous les épaules.', 'Pousse doucement et lève la poitrine.', 'Garde les épaules loin des oreilles.', 'Respire et maintiens, puis redescends doucement.'],
                'Tu dois sentir un étirement, jamais une pincée dans le bas du dos : monte moins haut si besoin.'),
        ];
    }
}
