-- Mise à jour du catalogue de démonstration d'une installation déjà en place.
USE vitacalc_events;
START TRANSACTION;

UPDATE Evenement AS evenement
JOIN (
    SELECT 'Atelier cuisine saine' AS titre, 'community-event.jpg' AS ancienne, '2bbc2038f39d3095.webp' AS nouvelle
    UNION ALL SELECT 'Marche & respiration', 'yoga-event.jpg', '7172dd5ef340bf09.webp'
    UNION ALL SELECT 'Nutrition & énergie au quotidien', 'meditation-event.jpg', '89460830e5df26d5.webp'
    UNION ALL SELECT 'Étirements & détente', 'yoga-event.jpg', '3d2c6807c940fc42.jpg'
) AS Photos ON Photos.titre = evenement.titre
SET evenement.image = CONCAT('assets/imges/evenements/', Photos.nouvelle)
WHERE evenement.image IN (CONCAT('assets/imges/evenements/', Photos.ancienne), CONCAT('Views/assets/img/events/', Photos.ancienne));

INSERT INTO Evenement (titre, description, dateEvenement, heure, lieu, categorie, capacite, prix, format, image)
SELECT 'Yoga au calme',
       'Une séance de yoga en plein air pour commencer la journée dans une ambiance calme et relaxante. Respiration, étirements et mouvements adaptés aux débutants.',
       '2026-12-04', '07:00', 'Parc du Belvédère, Tunis', 'Bien-être', 24, 15.00, 'Présentiel',
       'assets/imges/evenements/3dd1c3a905ddf9a1.jpg'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE titre IN ('Yoga au calm', 'Yoga au calme'));

INSERT INTO Evenement (titre, description, dateEvenement, heure, lieu, categorie, capacite, prix, format, image)
SELECT 'Basketball',
       'Participez à un tournoi de basketball réunissant plusieurs équipes dans une ambiance sportive, dynamique et conviviale. Joueurs et supporters, venez partager une journée de compétition et de fair-play.',
       '2026-12-08', '10:30', 'Espace Vita, Ariana', 'Bien-être', 2029, 25.00, 'Présentiel',
       'assets/imges/evenements/a0a13e27f19c393d.webp'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE titre = 'Basketball');

COMMIT;
