<?php
declare(strict_types=1);

/**
 * Extension du catalogue (version 3) : nouveaux types d'exercices, nouveaux programmes et une cinquantaine
 * d'exercices supplémentaires. Un exercice déjà présent (même nom) n'est jamais écrasé ni dupliqué.
 */
final class SportCatalogue
{
    public static function semer(PDO $db): void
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

        $existe = $db->prepare('SELECT id, visuel FROM exercice WHERE nom = ? LIMIT 1');
        $completer = $db->prepare('UPDATE exercice SET visuel = ? WHERE id = ?');
        $insert = $db->prepare(
            'INSERT INTO exercice (nom, type, duree_minutes, calories, series, repetitions, id_programme, niveau, zone, muscle,
                equipement, objectifs, unite, impact_fort, visuel, description, etapes, conseil, video_url)
             VALUES (:nom, :type, :duree, :cal, :series, :reps, :prog, :niveau, :zone, :muscle,
                :equip, :obj, :unite, :impact, :visuel, :descr, :etapes, :conseil, :video)'
        );
        foreach (self::exercices() as $x) {
            $existe->execute([$x['nom']]);
            $ligne = $existe->fetch();
            if ($ligne !== false) {
                if (($ligne['visuel'] ?? '') === '') {
                    $completer->execute([$x['visuel'], $ligne['id']]);
                }
                continue;
            }
            $insert->execute([
                ':nom' => $x['nom'], ':type' => $x['type'], ':duree' => $x['duree'], ':cal' => $x['cal'], ':series' => $x['series'],
                ':reps' => $x['reps'], ':prog' => $idProgramme[$x['prog']], ':niveau' => $x['niveau'], ':zone' => $x['zone'],
                ':muscle' => $x['muscle'], ':equip' => $x['equip'], ':obj' => $x['obj'], ':unite' => $x['unite'],
                ':impact' => $x['impact'], ':visuel' => $x['visuel'], ':descr' => $x['descr'],
                ':etapes' => str_replace('|', "\n", $x['etapes']), ':conseil' => $x['conseil'],
                ':video' => 'https://www.youtube.com/results?search_query=' . rawurlencode($x['nom'] . ' exercice technique correcte'),
            ]);
        }
    }

    private static function programmes(): array
    {
        return [
            'Cardio à la maison' => ['Brûler des calories sans matériel', 'debutant', 6],
            'HIIT brûle-graisse' => ['Intervalles courts et intenses', 'intermediaire', 4],
            'Force sans matériel' => ['Se muscler avec le poids du corps', 'intermediaire', 8],
            'Force aux haltères' => ['Se muscler avec des haltères', 'intermediaire', 8],
            'Gainage et abdos' => ['Renforcer le centre du corps', 'debutant', 6],
            'Pilates et posture' => ['Se renforcer en douceur et se tenir droit', 'debutant', 6],
            'Yoga et équilibre' => ['Gagner en souplesse et en équilibre', 'debutant', 6],
            'Mobilité et échauffement' => ['Préparer le corps avant l’effort', 'debutant', 3],
            'Souplesse et récupération' => ['Gagner en souplesse et relâcher les tensions', 'debutant', 4],
        ];
    }

    private static function exercices(): array
    {
        $x = static fn (string $nom, string $type, string $prog, string $niveau, string $zone, string $muscle, string $equip,
            string $obj, int $duree, int $cal, int $series, int $reps, string $unite, int $impact, string $visuel,
            string $descr, string $etapes, string $conseil): array => compact('nom', 'type', 'prog', 'niveau', 'zone', 'muscle',
                'equip', 'obj', 'duree', 'cal', 'series', 'reps', 'unite', 'impact', 'visuel', 'descr', 'etapes', 'conseil');
        $CM = 'Cardio à la maison'; $HI = 'HIIT brûle-graisse'; $FS = 'Force sans matériel'; $FH = 'Force aux haltères';
        $GA = 'Gainage et abdos'; $PI = 'Pilates et posture'; $YE = 'Yoga et équilibre'; $ME = 'Mobilité et échauffement'; $SR = 'Souplesse et récupération';
        $tous = 'perte,masse,maintien,souplesse';
        $hiit = static fn (string $nom, string $niveau, string $zone, string $muscle, int $impact, string $visuel, string $descr, string $etapes, string $conseil): array =>
            $x('Intervalles ' . $nom, 'hiit', $HI, $niveau, $zone, $muscle, 'aucun', 'perte,maintien', 4, 52, 4, 40, 'secondes', $impact, $visuel,
                $descr . ' Protocole : 40 secondes d’effort, 15 à 20 secondes de repos.', $etapes, $conseil);

        return [
            // ---- Cardio ----
            $x('Jumping Jacks', 'cardio', $CM, 'debutant', 'tout', 'Tout le corps, cœur', 'aucun', 'perte,maintien', 3, 35, 3, 30, 'secondes', 1, 'jumping-jack',
                'Un classique : sauts en écartant jambes et bras, puis retour pieds joints. Il active tout le corps.',
                'Debout, pieds joints, bras le long du corps.|Saute en écartant les jambes et lève les bras au-dessus de la tête.|Reviens pieds joints, bras en bas.|Garde un rythme régulier.',
                'Sans saut : pose un pied sur le côté puis l’autre, bras levés, comme un pas chassé.'),
            $x('Corde à sauter', 'cardio', $CM, 'debutant', 'bas', 'Mollets, épaules, cœur', 'aucun', 'perte,maintien', 4, 45, 3, 45, 'secondes', 1, 'corde',
                'Tu fais tourner une corde et tu sautes à petits sauts. Sans corde, imite simplement le mouvement.',
                'Tiens les poignées près des hanches, coudes collés.|Saute légèrement sur la pointe des pieds.|Fais tourner la corde avec les poignets, pas avec les bras.|Garde un rythme régulier.',
                'Des sauts bas suffisent : plus tu sautes haut, plus tu te fatigues pour rien.'),
            $x('Boxe dans le vide', 'cardio', $CM, 'debutant', 'haut', 'Épaules, bras, cœur', 'aucun', 'perte,maintien', 4, 38, 3, 45, 'secondes', 0, 'boxe',
                'Tu enchaînes des directs, bras après bras, devant toi. Bon cardio et bon travail des épaules.',
                'Jambes légèrement fléchies, poings devant le visage.|Lance un bras devant toi, puis l’autre.|Tourne légèrement les hanches à chaque coup.|Reviens toujours en garde.',
                'Ne tends pas le coude à fond : il reste légèrement fléchi pour protéger l’articulation.'),
            $x('Sprint sur place', 'cardio', $CM, 'intermediaire', 'bas', 'Cuisses, cœur', 'aucun', 'perte', 3, 40, 4, 20, 'secondes', 1, 'genoux-hauts',
                'Course sur place à pleine vitesse, genoux hauts. Très intense mais très court.',
                'Debout, buste légèrement penché.|Cours sur place le plus vite possible.|Monte les genoux et balance les bras.|Récupère 40 secondes entre les séries.',
                'Reste sur l’avant du pied et garde les foulées légères.'),
            $x('Burpees sans pompe', 'cardio', $CM, 'intermediaire', 'tout', 'Tout le corps', 'aucun', 'perte', 4, 48, 3, 10, 'reps', 1, 'burpees',
                'Les burpees, sans la pompe : plus abordables mais toujours efficaces.',
                'Debout, descends mains au sol.|Envoie les pieds en arrière en planche.|Ramène les pieds vers les mains.|Redresse-toi et saute en levant les bras.',
                'Le dos reste plat en planche : serre le ventre.'),

            // ---- HIIT ----
            $hiit('squats sautés', 'intermediaire', 'bas', 'Cuisses, fessiers, cœur', 1, 'squat-saute', 'Squats avec saut explosif.',
                'Descends en squat.|Saute en tendant le corps.|Réceptionne en douceur et enchaîne.|Respire sans bloquer.', 'Si ton rythme chute, passe en squats normaux.'),
            $hiit('mountain climbers', 'intermediaire', 'core', 'Abdominaux, épaules, cuisses', 0, 'mountain', 'Genoux vers la poitrine en position de planche.',
                'Mains au sol, corps aligné.|Ramène un genou vers la poitrine.|Change de jambe rapidement.|Garde le bassin bas.', 'Ralentis plutôt que de cambrer le dos.'),
            $hiit('burpees', 'avance', 'tout', 'Tout le corps', 1, 'burpees', 'Burpees à haute intensité.',
                'Descends mains au sol.|Pieds en arrière en planche, pompe.|Reviens et saute.|Enchaîne.', 'Choisis un rythme que tu peux tenir 40 secondes.'),
            $hiit('genoux hauts', 'debutant', 'bas', 'Cuisses, cœur', 1, 'genoux-hauts', 'Course sur place avec genoux hauts.',
                'Debout, buste droit.|Monte les genoux vite.|Balance les bras en opposition.|Reste léger sur les pieds.', 'Version douce : marche rapide sur place.'),
            $hiit('boxe', 'debutant', 'haut', 'Épaules, bras, cœur', 0, 'boxe', 'Enchaînements de coups de poing rapides.',
                'Garde haute, jambes fléchies.|Enchaîne les directs bras après bras.|Tourne les hanches.|Reste mobile sur les pieds.', 'Aucun saut : idéal en appartement.'),
            $hiit('corde à sauter', 'intermediaire', 'bas', 'Mollets, cœur', 1, 'corde', 'Sauts à la corde rapides, avec ou sans corde.',
                'Poignets près des hanches.|Saute bas sur la pointe des pieds.|Garde le rythme.|Respire régulièrement.', 'Réceptionne toujours sur la pointe des pieds.'),
            $hiit('jumping jacks', 'debutant', 'tout', 'Tout le corps', 1, 'jumping-jack', 'Jumping jacks rapides.',
                'Pieds joints, bras le long du corps.|Saute en écartant bras et jambes.|Reviens pieds joints.|Enchaîne.', 'Garde les genoux souples à la réception.'),
            $hiit('fentes sautées', 'avance', 'bas', 'Cuisses, fessiers, cœur', 1, 'fentes', 'Fentes avec changement de jambe en l’air.',
                'Position de fente.|Saute en changeant de jambe.|Réceptionne en fente.|Garde le buste droit.', 'Reviens aux fentes simples si les genoux tirent.'),

            // ---- Musculation sans matériel ----
            $x('Pompes larges', 'musculation', $FS, 'intermediaire', 'haut', 'Pectoraux, épaules', 'aucun', 'masse,maintien', 4, 34, 4, 10, 'reps', 0, 'pompes',
                'Des pompes avec les mains plus écartées que les épaules : les pectoraux travaillent davantage.',
                'Mains bien au-delà des épaules, corps aligné.|Descends la poitrine vers le sol.|Pousse pour remonter.|Serre le ventre tout du long.', 'Ne descends pas plus bas que ce que tes épaules acceptent sans gêne.'),
            $x('Pompes inclinées', 'musculation', $FS, 'debutant', 'haut', 'Pectoraux, épaules, triceps', 'aucun', 'perte,maintien,masse', 4, 28, 3, 12, 'reps', 0, 'pompes',
                'Les mains posées sur un support stable (table, canapé) : la charge est réduite, parfait pour débuter.',
                'Mains sur un support solide, corps en ligne.|Fléchis les coudes et descends la poitrine.|Pousse pour remonter.|Plus le support est bas, plus c’est dur.', 'Vérifie que le support ne glisse pas.'),
            $x('Pompes pike', 'musculation', $FS, 'avance', 'haut', 'Épaules, triceps', 'aucun', 'masse', 4, 32, 3, 8, 'reps', 0, 'chien',
                'Hanches en l’air, en forme de V inversé : tu pousses avec les épaules comme dans un développé.',
                'Position du chien tête en bas, mains au sol.|Fléchis les coudes et descends la tête vers le sol.|Pousse pour remonter.|Garde les jambes presque tendues.', 'Avance doucement : la tête descend entre les mains, jamais sur le sol.'),
            $x('Dips sur chaise', 'musculation', $FS, 'intermediaire', 'haut', 'Triceps, épaules', 'aucun', 'masse,maintien', 4, 30, 3, 10, 'reps', 0, 'dips',
                'Mains sur le bord d’une chaise, tu fléchis les coudes pour descendre les fesses. Idéal pour les triceps.',
                'Assieds-toi au bord d’une chaise stable, mains sur le bord.|Avance les fesses, jambes tendues ou fléchies.|Fléchis les coudes à 90° pour descendre.|Pousse pour remonter.', 'Les coudes restent près du corps et pointent vers l’arrière.'),
            $x('Squat bulgare', 'musculation', $FS, 'avance', 'bas', 'Cuisses, fessiers, équilibre', 'aucun', 'masse,perte', 5, 45, 3, 10, 'reps', 0, 'fentes',
                'Un pied posé sur une chaise derrière toi, tu descends sur la jambe avant. Très exigeant pour les jambes.',
                'Pose le pied arrière sur une chaise.|Descends en pliant la jambe avant.|Garde le buste droit.|Pousse sur le talon avant pour remonter.', 'Fais un pas assez grand : le genou avant ne dépasse pas trop la pointe du pied.'),
            $x('Fentes marchées', 'musculation', $FS, 'debutant', 'bas', 'Cuisses, fessiers', 'aucun', 'perte,maintien', 5, 42, 3, 16, 'reps', 0, 'fentes',
                'Des fentes en avançant dans la pièce : tu enchaînes un pas après l’autre.',
                'Fais un grand pas en avant et descends.|Pousse sur la jambe avant pour te relever.|Enchaîne avec l’autre jambe en avançant.|Reste droit.', 'Compte les pas : une répétition = un pas.'),
            $x('Chaise murale', 'musculation', $FS, 'debutant', 'bas', 'Cuisses, fessiers', 'aucun', 'perte,maintien,masse', 3, 22, 3, 30, 'secondes', 0, 'chaise',
                'Dos contre le mur, tu restes assis dans le vide. Un travail statique pour les cuisses.',
                'Dos contre un mur, pieds écartés à la largeur du bassin.|Descends jusqu’à ce que les cuisses soient horizontales.|Garde le dos collé au mur.|Tiens la position en respirant.', 'Les genoux restent au-dessus des chevilles.'),
            $x('Montées sur pointes', 'musculation', $FS, 'debutant', 'bas', 'Mollets', 'aucun', 'maintien,masse', 3, 16, 3, 20, 'reps', 0, 'mollets',
                'Tu te hisses sur la pointe des pieds pour travailler les mollets.',
                'Debout, pieds à la largeur du bassin.|Monte le plus haut possible sur la pointe des pieds.|Marque une pause en haut.|Redescends lentement.', 'Appuie-toi à un mur si l’équilibre manque.'),
            $x('Hip thrust au sol', 'musculation', $FS, 'intermediaire', 'bas', 'Fessiers, arrière des cuisses', 'aucun', 'perte,maintien,masse', 4, 30, 3, 15, 'reps', 0, 'pont',
                'Une variante du pont fessier avec une montée plus lente et plus haute pour cibler les fessiers.',
                'Allongé, genoux fléchis, pieds à plat.|Monte le bassin en poussant dans les talons.|Serre fort les fessiers en haut, 2 secondes.|Redescends sans poser complètement.', 'Menton légèrement rentré, regard vers le plafond.'),
            $x('Donkey kicks', 'musculation', $FS, 'debutant', 'bas', 'Fessiers', 'aucun', 'perte,maintien,masse', 4, 24, 3, 15, 'reps', 0, 'donkey',
                'À quatre pattes, tu envoies une jambe vers le plafond, genou plié. Un exercice ciblé pour les fessiers.',
                'À quatre pattes, mains sous les épaules, genoux sous les hanches.|Soulève une jambe, genou plié, talon vers le plafond.|Serre le fessier en haut.|Redescends sans toucher le sol.', 'Garde le bassin stable : le dos ne se creuse pas.'),
            $x('Good morning', 'musculation', $FS, 'debutant', 'bas', 'Arrière des cuisses, bas du dos', 'aucun', 'maintien,masse', 4, 24, 3, 12, 'reps', 0, 'souleve-roumain',
                'Un mouvement de charnière de hanche sans charge : le buste bascule vers l’avant, dos plat.',
                'Debout, genoux souples, mains derrière la tête ou croisées.|Pousse les fesses vers l’arrière et penche le buste.|Arrête-toi quand le dos ne peut plus rester plat.|Reviens en poussant les hanches.', 'Garde la colonne neutre : si le dos s’arrondit, tu es trop bas.'),

            // ---- Haltères ----
            $x('Extension triceps haltère', 'musculation', $FH, 'debutant', 'haut', 'Triceps', 'halteres', 'masse,maintien', 4, 26, 3, 12, 'reps', 0, 'triceps-haltere',
                'Un haltère tenu au-dessus de la tête : tu plies et étires les coudes pour travailler l’arrière du bras.',
                'Debout, haltère tenu à deux mains au-dessus de la tête.|Plie les coudes pour descendre l’haltère derrière la tête.|Tends les bras pour remonter.|Garde les coudes proches de la tête.', 'Si le dos se creuse, assieds-toi sur une chaise.'),
            $x('Élévations frontales', 'musculation', $FH, 'debutant', 'haut', 'Épaules', 'halteres', 'masse,maintien', 3, 24, 3, 12, 'reps', 0, 'elevation-frontale',
                'Tu soulèves les haltères devant toi, bras presque tendus, jusqu’à hauteur d’épaules.',
                'Debout, haltères devant les cuisses.|Monte les bras tendus jusqu’aux épaules.|Redescends lentement.|Garde le buste immobile.', 'Une charge légère suffit : ne balance pas le buste.'),
            $x('Développé Arnold', 'musculation', $FH, 'intermediaire', 'haut', 'Épaules, triceps', 'halteres', 'masse', 5, 34, 3, 10, 'reps', 0, 'developpe-epaules',
                'Un développé épaules avec une rotation des poignets pendant la montée.',
                'Haltères devant la poitrine, paumes vers toi.|Monte en tournant les paumes vers l’avant.|Tends les bras au-dessus de la tête.|Redescends en inversant la rotation.', 'Mouvement lent et contrôlé.'),
            $x('Rowing deux bras haltères', 'musculation', $FH, 'intermediaire', 'haut', 'Dos, biceps', 'halteres', 'masse,maintien', 5, 36, 4, 10, 'reps', 0, 'rowing',
                'Penché en avant, tu tires les deux haltères vers le ventre pour renforcer le dos.',
                'Genoux fléchis, buste penché, dos plat.|Laisse pendre les haltères.|Tire les coudes vers l’arrière en serrant les omoplates.|Redescends lentement.', 'Garde le regard vers le sol, nuque neutre.'),
            $x('Pull-over haltère', 'musculation', $FH, 'intermediaire', 'haut', 'Pectoraux, dos', 'halteres', 'masse', 4, 30, 3, 12, 'reps', 0, 'developpe-couche',
                'Allongé, un haltère tenu à deux mains passe de la poitrine à derrière la tête.',
                'Allongé, haltère à bout de bras au-dessus de la poitrine.|Descends l’haltère derrière la tête, bras presque tendus.|Reviens au-dessus de la poitrine.|Garde le ventre serré.', 'Charge légère : l’amplitude compte plus que le poids.'),
            $x('Écartés couchés haltères', 'musculation', $FH, 'intermediaire', 'haut', 'Pectoraux', 'halteres', 'masse', 4, 32, 3, 12, 'reps', 0, 'developpe-couche',
                'Allongé, tu ouvres les bras comme pour une accolade puis tu les ramènes au-dessus de la poitrine.',
                'Allongé, haltères au-dessus de la poitrine, coudes légèrement fléchis.|Ouvre les bras en arc de cercle.|Reviens en serrant les pectoraux.|Garde les coudes souples.', 'Ne descends pas les coudes plus bas que les épaules.'),
            $x('Mollets avec haltères', 'musculation', $FH, 'debutant', 'bas', 'Mollets', 'halteres', 'maintien,masse', 3, 18, 3, 15, 'reps', 0, 'mollets',
                'Des montées sur pointes en tenant un haltère dans chaque main.',
                'Debout, un haltère dans chaque main.|Monte sur la pointe des pieds.|Marque une pause en haut.|Redescends lentement.', 'Appuie-toi à un mur si l’équilibre est difficile.'),
            $x('Hip thrust avec haltère', 'musculation', $FH, 'intermediaire', 'bas', 'Fessiers', 'halteres', 'masse,perte', 5, 38, 4, 12, 'reps', 0, 'pont',
                'Un haltère posé sur le bassin ajoute de la charge au pont fessier.',
                'Allongé, haltère posé sur le bassin.|Pousse dans les talons et monte les hanches.|Serre les fessiers en haut.|Redescends sans poser.', 'Place une serviette sous l’haltère si l’appui est inconfortable.'),
            $x('Soulevé jambes tendues haltères', 'musculation', $FH, 'intermediaire', 'bas', 'Arrière des cuisses, fessiers', 'halteres', 'masse,maintien', 5, 40, 4, 10, 'reps', 0, 'souleve-roumain',
                'Les haltères glissent le long des jambes presque tendues : tu étires et renforces l’arrière des cuisses.',
                'Debout, haltères devant les cuisses.|Pousse les hanches vers l’arrière, dos plat.|Descends jusqu’à mi-tibia.|Reviens en poussant les hanches.', 'Si le dos s’arrondit, arrête-toi plus haut.'),

            // ---- Gainage et abdos ----
            $x('Planche haute', 'gainage', $GA, 'debutant', 'core', 'Abdominaux, épaules', 'aucun', $tous, 3, 20, 3, 30, 'secondes', 0, 'planche-haute',
                'En appui sur les mains, bras tendus, corps en ligne droite.',
                'Mains sous les épaules, bras tendus.|Corps aligné de la tête aux talons.|Serre le ventre et les fessiers.|Respire en tenant la position.', 'Si ça tremble trop, pose les genoux au sol.'),
            $x('Planche touche-épaule', 'gainage', $GA, 'intermediaire', 'core', 'Abdominaux, épaules', 'aucun', 'perte,masse,maintien', 4, 28, 3, 16, 'reps', 0, 'planche-haute',
                'En planche haute, tu touches une épaule avec la main opposée sans bouger le bassin.',
                'Planche haute, pieds un peu écartés.|Lève une main et touche l’épaule opposée.|Repose-la et change de côté.|Le bassin reste immobile.', 'Écarte les pieds pour plus de stabilité.'),
            $x('Gainage dynamique', 'gainage', $GA, 'intermediaire', 'core', 'Abdominaux, épaules', 'aucun', 'perte,masse,maintien', 4, 28, 3, 12, 'reps', 0, 'planche',
                'Tu alternes planche sur les avant-bras et planche sur les mains.',
                'Commence sur les avant-bras.|Pose une main puis l’autre pour monter.|Redescends un avant-bras après l’autre.|Alterne le bras qui commence.', 'Garde le bassin stable pendant les transitions.'),
            $x('Dead bug', 'gainage', $GA, 'debutant', 'core', 'Abdominaux profonds', 'aucun', $tous, 3, 18, 3, 10, 'reps', 0, 'dead-bug',
                'Allongé, tu étends bras et jambe opposés tout en gardant le bas du dos plaqué au sol.',
                'Allongé, bras tendus vers le plafond, genoux à 90°.|Étends un bras derrière la tête et la jambe opposée.|Reviens et change de côté.|Le bas du dos reste au sol.', 'Si le dos se creuse, réduis l’amplitude.'),
            $x('Oiseau-chien', 'gainage', $GA, 'debutant', 'core', 'Abdominaux, dos, fessiers', 'aucun', $tous, 3, 18, 3, 10, 'reps', 0, 'oiseau-chien',
                'À quatre pattes, tu tends un bras et la jambe opposée pour travailler équilibre et dos.',
                'À quatre pattes, dos plat.|Tends un bras et la jambe opposée à l’horizontale.|Tiens une seconde.|Reviens et change de côté.', 'Imagine un verre d’eau posé sur ton dos : il ne doit pas tomber.'),
            $x('Relevés de jambes', 'gainage', $GA, 'intermediaire', 'core', 'Bas des abdominaux', 'aucun', 'perte,masse,maintien', 4, 26, 3, 12, 'reps', 0, 'releve-jambes',
                'Allongé sur le dos, tu montes les jambes tendues jusqu’à la verticale puis tu redescends sans toucher le sol.',
                'Allongé, mains sous les fesses.|Monte les jambes jusqu’à la verticale.|Redescends lentement sans toucher le sol.|Le bas du dos reste collé.', 'Fléchis les genoux si le bas du dos se décolle.'),
            $x('Ciseaux', 'gainage', $GA, 'debutant', 'core', 'Bas des abdominaux', 'aucun', 'perte,maintien', 3, 22, 3, 30, 'secondes', 0, 'ciseaux',
                'Jambes tendues au-dessus du sol, tu les croises comme des ciseaux.',
                'Allongé, mains sous les fesses, jambes tendues.|Soulève les jambes de quelques centimètres.|Croise-les en alternant.|Respire normalement.', 'Plus les jambes sont basses, plus c’est dur.'),
            $x('Vélo abdominal', 'gainage', $GA, 'intermediaire', 'core', 'Abdominaux, obliques', 'aucun', 'perte,maintien', 4, 28, 3, 20, 'reps', 0, 'velo',
                'Tu pédales dans le vide en rapprochant le coude du genou opposé.',
                'Allongé, mains derrière la tête.|Rapproche un coude du genou opposé.|Change de côté en pédalant.|Garde les épaules décollées.', 'Mouvement lent : la qualité compte plus que la vitesse.'),
            $x('V-up', 'gainage', $GA, 'avance', 'core', 'Abdominaux', 'aucun', 'masse,perte', 4, 28, 3, 10, 'reps', 0, 'v-up',
                'Allongé, tu relèves en même temps buste et jambes pour former un V.',
                'Allongé, bras tendus derrière la tête.|Monte buste et jambes en même temps.|Touche tes pieds ou tes chevilles.|Redescends lentement.', 'Plie les genoux pour une version plus accessible.'),
            $x('Relevé de buste', 'gainage', $GA, 'debutant', 'core', 'Abdominaux', 'aucun', 'perte,maintien,masse', 3, 20, 3, 12, 'reps', 0, 'releve-buste',
                'Un redressement assis lent, bras tendus devant toi.',
                'Allongé, genoux fléchis, pieds à plat.|Enroule le dos pour t’asseoir, bras devant toi.|Redescends en déroulant lentement.|Garde le menton légèrement rentré.', 'Cale tes pieds sous un meuble si tu as du mal à monter.'),
            $x('Crunch inversé', 'gainage', $GA, 'debutant', 'core', 'Bas des abdominaux', 'aucun', 'perte,maintien', 3, 20, 3, 12, 'reps', 0, 'releve-jambes',
                'Tu ramènes les genoux vers la poitrine en décollant légèrement le bassin.',
                'Allongé, genoux fléchis en l’air.|Ramène les genoux vers la poitrine.|Décolle légèrement le bassin.|Redescends doucement.', 'Ne balance pas les jambes : le geste vient des abdominaux.'),

            // ---- Pilates ----
            $x('Le Cent (Pilates)', 'pilates', $PI, 'intermediaire', 'core', 'Abdominaux profonds', 'aucun', 'maintien,perte,souplesse', 4, 24, 2, 60, 'secondes', 0, 'ciseaux',
                'Un grand classique du Pilates : tu bats des bras de petits mouvements en respirant, jambes tendues en l’air.',
                'Allongé, tête et épaules décollées.|Jambes tendues vers l’avant, à 45°.|Bats des bras de haut en bas.|Inspire sur 5 battements, expire sur 5.', 'Fléchis les genoux si le dos se creuse.'),
            $x('Roll-up', 'pilates', $PI, 'intermediaire', 'core', 'Abdominaux, colonne', 'aucun', 'maintien,souplesse', 4, 22, 3, 8, 'reps', 0, 'releve-buste',
                'Tu t’assieds en enroulant la colonne, vertèbre par vertèbre, puis tu redescends en la déroulant.',
                'Allongé, jambes tendues, bras au-dessus de la tête.|Enroule la colonne pour venir t’asseoir.|Penche-toi vers les pieds.|Redescends lentement en déroulant le dos.', 'Plie les genoux si les jambes se soulèvent.'),
            $x('Single leg stretch', 'pilates', $PI, 'debutant', 'core', 'Abdominaux', 'aucun', 'maintien,perte', 3, 22, 3, 16, 'reps', 0, 'velo',
                'Tu alternes un genou ramené vers la poitrine et l’autre jambe tendue.',
                'Allongé, tête et épaules décollées.|Ramène un genou vers la poitrine, l’autre jambe tendue.|Change de jambe à chaque expiration.|Garde le bassin stable.', 'Reste lent et fluide.'),
            $x('Swimming', 'pilates', $PI, 'debutant', 'core', 'Dos, fessiers', 'aucun', 'maintien,souplesse', 3, 20, 3, 30, 'secondes', 0, 'superman',
                'Allongé sur le ventre, bras et jambes décollés, tu bats comme en nageant.',
                'Allongé sur le ventre, bras devant toi.|Soulève bras, poitrine et jambes.|Bats bras et jambes en alternance.|Garde la nuque longue.', 'Si le bas du dos tire, soulève moins haut.'),
            $x('Teaser', 'pilates', $PI, 'avance', 'core', 'Abdominaux, équilibre', 'aucun', 'maintien,masse', 4, 24, 3, 8, 'reps', 0, 'v-up',
                'Tu formes un V en équilibre sur le bassin, bras tendus devant toi.',
                'Allongé, jambes et bras tendus.|Monte buste et jambes pour former un V.|Tiens une seconde en équilibre.|Redescends lentement.', 'Plie les genoux pour une version plus simple.'),
            $x('Pont des épaules', 'pilates', $PI, 'debutant', 'bas', 'Fessiers, arrière des cuisses, dos', 'aucun', 'maintien,souplesse,perte', 4, 24, 3, 10, 'reps', 0, 'pont',
                'Un pont fessier réalisé en déroulant lentement la colonne vertèbre par vertèbre.',
                'Allongé, genoux fléchis, pieds à plat.|Décolle le bassin puis monte vertèbre par vertèbre.|Marque une pause en haut.|Redescends en déroulant le dos.', 'Pense à « dérouler » la colonne comme un tapis.'),

            // ---- Yoga ----
            $x('Chien tête en bas', 'yoga', $YE, 'debutant', 'tout', 'Dos, épaules, arrière des jambes', 'aucun', $tous, 2, 10, 3, 30, 'secondes', 0, 'chien',
                'Une posture en V inversé qui étire le dos, les épaules et l’arrière des jambes.',
                'À quatre pattes, mains devant les épaules.|Monte les hanches vers le plafond.|Pousse le sol avec les mains, talons vers le sol.|Respire profondément.', 'Plie les genoux si le dos s’arrondit.'),
            $x('Posture de la montagne', 'yoga', $YE, 'debutant', 'tout', 'Tout le corps, posture', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'montagne',
                'Debout, grand et droit, bras levés : la posture de base du yoga pour se grandir.',
                'Debout, pieds parallèles.|Répartis le poids sur les deux pieds.|Lève les bras au-dessus de la tête.|Respire et allonge-toi vers le haut.', 'Les épaules restent basses et détendues.'),
            $x('Fente basse', 'yoga', $YE, 'debutant', 'bas', 'Hanches, cuisses', 'aucun', $tous, 3, 10, 2, 30, 'secondes', 0, 'fente-basse',
                'Un genou au sol, tu étires le devant de la hanche et la cuisse.',
                'Un pas en avant, le genou arrière au sol.|Monte le buste et les bras.|Avance légèrement le bassin.|Change de jambe après la série.', 'Place un coussin sous le genou arrière si besoin.'),
            $x('Posture de la chaise (yoga)', 'yoga', $YE, 'debutant', 'bas', 'Cuisses, fessiers, dos', 'aucun', 'maintien,perte,masse', 3, 14, 3, 20, 'secondes', 0, 'chaise',
                'Tu t’assieds dans le vide, bras levés : un travail de force des jambes.',
                'Pieds joints ou légèrement écartés.|Plie les genoux comme pour t’asseoir.|Lève les bras.|Tiens en respirant.', 'Le poids reste dans les talons.'),
            $x('Chaturanga', 'yoga', $YE, 'intermediaire', 'haut', 'Bras, épaules, abdominaux', 'aucun', 'maintien,masse', 3, 18, 3, 8, 'reps', 0, 'pompes',
                'Une pompe lente, coudes collés au corps, utilisée dans les enchaînements de yoga.',
                'En planche haute.|Descends lentement en gardant les coudes près du corps.|Arrête-toi à hauteur des coudes.|Reviens en planche.', 'Plus lent que la pompe classique.'),
            $x('Sphinx', 'yoga', $YE, 'debutant', 'core', 'Dos, abdominaux', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'cobra',
                'Allongé sur le ventre, appuyé sur les avant-bras, tu ouvres doucement la poitrine.',
                'Allongé sur le ventre, avant-bras au sol.|Monte la poitrine.|Garde les épaules basses.|Respire profondément.', 'Pas de douleur dans le bas du dos : monte moins haut.'),
            $x('Guerrier III', 'yoga', $YE, 'intermediaire', 'tout', 'Équilibre, dos, jambes', 'aucun', 'maintien,souplesse', 3, 14, 2, 20, 'secondes', 0, 'avion',
                'En équilibre sur une jambe, buste penché, l’autre jambe tendue derrière toi, bras devant.',
                'Debout sur une jambe.|Penche le buste en levant la jambe arrière.|Étire les bras devant toi.|Tiens puis change de jambe.', 'Fixe un point devant toi pour garder l’équilibre.'),
            $x('Flexion avant debout', 'yoga', $YE, 'debutant', 'bas', 'Arrière des jambes, dos', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'flexion-avant',
                'Debout, tu te penches vers l’avant en laissant pendre le haut du corps.',
                'Debout, pieds à la largeur du bassin.|Penche-toi en avant, dos long.|Laisse pendre les bras et la tête.|Plie les genoux si besoin.', 'Le poids du haut du corps travaille à ta place : relâche la nuque.'),
            $x('Pont yogi', 'yoga', $YE, 'debutant', 'bas', 'Dos, fessiers, poitrine', 'aucun', $tous, 3, 12, 2, 30, 'secondes', 0, 'pont',
                'Un pont tenu quelques respirations pour ouvrir la poitrine et renforcer les fessiers.',
                'Allongé, genoux fléchis.|Monte le bassin.|Joins les mains sous le dos si possible.|Respire profondément.', 'Garde les genoux parallèles.'),

            // ---- Mobilité et échauffement ----
            $x('Cercles de bras', 'mobilite', $ME, 'debutant', 'haut', 'Épaules', 'aucun', $tous, 2, 8, 2, 20, 'secondes', 0, 'montagne',
                'Des cercles larges avec les bras pour réveiller les épaules.',
                'Debout, bras écartés.|Trace de petits cercles puis de plus grands.|Change de sens.|Garde les épaules basses.', 'À faire avant toute séance de haut du corps.'),
            $x('Squat de mobilité', 'mobilite', $ME, 'debutant', 'bas', 'Hanches, chevilles', 'aucun', $tous, 3, 14, 2, 10, 'reps', 0, 'squat',
                'Un squat lent et profond pour assouplir hanches et chevilles.',
                'Pieds un peu plus larges que les épaules.|Descends lentement le plus bas possible.|Pousse les genoux vers l’extérieur.|Remonte doucement.', 'Garde les talons au sol.'),
            $x('Fente de mobilité', 'mobilite', $ME, 'debutant', 'bas', 'Hanches', 'aucun', $tous, 3, 12, 2, 8, 'reps', 0, 'fente-basse',
                'Des fentes lentes pour ouvrir les hanches avant l’effort.',
                'Fais un grand pas en avant.|Descends doucement.|Remonte en poussant sur le pied avant.|Change de jambe.', 'Reste lent : c’est de la mobilité, pas de la force.'),
            $x('Chat-vache', 'mobilite', $ME, 'debutant', 'core', 'Colonne vertébrale', 'aucun', $tous, 2, 8, 2, 10, 'reps', 0, 'oiseau-chien',
                'À quatre pattes, tu alternes dos creux et dos rond pour assouplir la colonne.',
                'À quatre pattes, mains sous les épaules.|Inspire : creuse le dos.|Expire : arrondis le dos.|Enchaîne lentement.', 'Suis le rythme de ta respiration.'),
            $x('Flexion avant dynamique', 'mobilite', $ME, 'debutant', 'bas', 'Arrière des jambes, dos', 'aucun', $tous, 2, 8, 2, 10, 'reps', 0, 'flexion-avant',
                'Tu te penches en avant puis tu te redresses doucement pour échauffer le dos et les jambes.',
                'Debout, genoux souples.|Penche-toi en avant, bras vers le sol.|Remonte en déroulant le dos.|Enchaîne lentement.', 'Les genoux restent légèrement fléchis.'),
            $x('Montées de talons', 'mobilite', $ME, 'debutant', 'bas', 'Mollets, chevilles', 'aucun', $tous, 2, 8, 2, 15, 'reps', 0, 'mollets',
                'Tu te hisses sur la pointe des pieds pour réveiller mollets et chevilles.',
                'Debout, pieds parallèles.|Monte sur la pointe des pieds.|Redescends lentement.|Garde l’équilibre.', 'Idéal avant de courir ou de sauter.'),
            $x('Marche genoux hauts lente', 'mobilite', $ME, 'debutant', 'bas', 'Hanches, cuisses', 'aucun', $tous, 2, 10, 2, 30, 'secondes', 0, 'genoux-hauts',
                'Une marche lente genoux hauts pour monter doucement en température.',
                'Marche sur place.|Monte les genoux à hauteur de hanche.|Balance les bras.|Garde un rythme calme.', 'Parfait pour commencer une séance.'),
            $x('Talons-fesses lents', 'mobilite', $ME, 'debutant', 'bas', 'Arrière des cuisses', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'talons-fesses',
                'Tu amènes doucement les talons vers les fessiers pour échauffer l’arrière des cuisses.',
                'Debout, buste droit.|Ramène un talon vers la fesse.|Change de jambe à rythme calme.|Les genoux restent proches.', 'Reste lent et contrôlé.'),

            // ---- Équilibre ----
            $x('Équilibre sur une jambe', 'equilibre', $YE, 'debutant', 'tout', 'Équilibre, chevilles, hanches', 'aucun', 'maintien,souplesse', 2, 8, 3, 20, 'secondes', 0, 'avion',
                'Tu te tiens sur une jambe, l’autre jambe tendue derrière toi, bras en avant.',
                'Debout, fixe un point devant toi.|Lève une jambe derrière toi.|Penche légèrement le buste.|Tiens puis change de jambe.', 'Reste près d’un mur au début.'),
            $x('Montées de genou en équilibre', 'equilibre', $YE, 'debutant', 'bas', 'Équilibre, hanches', 'aucun', 'maintien,perte', 3, 12, 3, 10, 'reps', 0, 'genoux-hauts',
                'Tu montes un genou et tu tiens une seconde en équilibre avant de reposer le pied.',
                'Debout, buste droit.|Monte un genou à hauteur de hanche.|Tiens une seconde.|Repose et change de jambe.', 'Garde le regard fixe.'),
            $x('Pointes de pieds en équilibre', 'equilibre', $YE, 'debutant', 'bas', 'Mollets, équilibre', 'aucun', 'maintien', 2, 8, 3, 20, 'secondes', 0, 'mollets',
                'Tu restes sur la pointe des pieds pour travailler équilibre et mollets.',
                'Debout, pieds parallèles.|Monte sur la pointe des pieds.|Garde la position.|Redescends lentement.', 'Appuie un doigt contre un mur au début.'),

            // ---- Étirements ----
            $x('Étirement des fléchisseurs de hanche', 'etirement', $SR, 'debutant', 'bas', 'Devant de la hanche, cuisses', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'fente-basse',
                'En fente basse, tu étires le devant de la hanche, souvent raide quand on reste assis.',
                'Un genou au sol, l’autre pied devant.|Avance doucement le bassin.|Monte le buste.|Tiens puis change de jambe.', 'Serre le fessier de la jambe arrière pour accentuer l’étirement.'),
            $x('Grand étirement debout', 'etirement', $SR, 'debutant', 'tout', 'Tout le corps', 'aucun', $tous, 2, 6, 2, 30, 'secondes', 0, 'montagne',
                'Tu t’allonges debout, bras tendus au-dessus de la tête, pour étirer tout le corps.',
                'Debout, pieds à la largeur du bassin.|Lève les bras au-dessus de la tête.|Monte sur la pointe des pieds si tu veux.|Respire profondément.', 'Idéal le matin au réveil.'),
            $x('Étirement du dos (chat)', 'etirement', $SR, 'debutant', 'core', 'Dos', 'aucun', $tous, 2, 6, 2, 30, 'secondes', 0, 'oiseau-chien',
                'À quatre pattes, tu arrondis doucement le dos pour l’étirer.',
                'À quatre pattes, mains sous les épaules.|Arrondis le dos vers le plafond.|Rentre le menton.|Respire lentement.', 'Reste sans douleur.'),
            $x('Flexion avant (ischio debout)', 'etirement', $SR, 'debutant', 'bas', 'Arrière des cuisses, dos', 'aucun', $tous, 2, 8, 2, 30, 'secondes', 0, 'flexion-avant',
                'Debout, tu t’inclines vers l’avant pour étirer l’arrière des jambes.',
                'Debout, pieds à la largeur du bassin.|Penche-toi en avant, dos long.|Laisse pendre les bras.|Tiens en respirant.', 'Plie un peu les genoux si besoin.'),
        ];
    }
}
