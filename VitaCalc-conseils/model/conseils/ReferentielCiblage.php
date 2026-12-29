<?php
declare(strict_types=1);

/**
 * Fiches de ciblage des conseils fournis avec le module (service, aucune table ni colonne ajoutée).
 * Une fiche est reliée à un conseil par son titre normalisé (MoteurConseils::normaliser), jamais par son id,
 * qui change d'une installation à l'autre. Un conseil sans fiche (créé par l'admin, ou renommé) est ciblé
 * automatiquement par DeductionCiblage.
 *
 * Clés d'une fiche (toutes facultatives) :
 *   o   objectifs concernés : prise, muscle, perte, maintien, endurance (filtre strict si l'objectif est connu)
 *   act niveaux d'activité concernés : faible, moderee, active (filtre strict si l'activité est connue)
 *   age tranche [min, max] en années (filtre strict si l'âge est connu)
 *   c   conditions qui rendent le conseil pertinent (signaux du journal ou réponses au questionnaire)
 *   p   priorité éditoriale de 1 à 3 (2 par défaut)
 *   r   repère personnalisé ajouté sous le conseil (ReperesSante::phrase)
 *   cal conseil qui parle d'énergie ou de poids : jamais proposé avant 18 ans
 *
 * CONSEILS : titre => [nom de la catégorie, contenu (null = conseil déjà en base), fiche]
 * Les conseils dont le contenu est fourni sont installés une seule fois par InstallationConseils.
 */
final class ReferentielCiblage
{
    public const VERSION_INSTALLATION = 2;
    public const DATE_PUBLICATION = '2026-12-21';

    private const POIDS_MASSE = ['prise', 'muscle'];

    public const CONSEILS = [
        /* ---------- Conseils déjà présents en base (version 1) : fiches seulement ---------- */
        'Privilégiez les aliments naturels' => ['Nutrition', null, ['o' => ['perte', 'maintien'], 'p' => 1]],
        'Limitez les aliments trop sucrés et trop gras' => ['Nutrition', null, ['o' => ['perte', 'maintien'], 'p' => 1]],
        'Mangez à heures régulières' => ['Nutrition', null, ['c' => ['etudiant', 'longues_journees', 'examens'], 'p' => 2]],
        'Bougez au moins 30 minutes par jour' => ['Sport', null, ['act' => ['faible', 'moderee'], 'c' => ['activite_baisse'], 'r' => 'activite', 'p' => 2]],
        'Échauffez-vous avant l’effort' => ['Sport', null, ['act' => ['moderee', 'active'], 'p' => 1]],
        'Augmentez l’intensité progressivement' => ['Sport', null, ['o' => ['muscle', 'prise', 'endurance', 'maintien'], 'act' => ['moderee', 'active'], 'p' => 2]],
        'Couchez-vous à heures régulières' => ['Sommeil', null, ['c' => ['sommeil_irregulier', 'sommeil_mauvais'], 'p' => 2]],
        'Évitez les écrans avant de dormir' => ['Sommeil', null, ['c' => ['ecrans_eleves', 'sommeil_mauvais', 'sommeil_court'], 'p' => 2]],
        'Soignez votre chambre' => ['Sommeil', null, ['c' => ['sommeil_mauvais', 'reveil_precoce'], 'p' => 1]],
        'Buvez de l’eau tout au long de la journée' => ['Hydratation', null, ['c' => ['eau_faible'], 'r' => 'eau', 'p' => 2]],
        'Gardez une gourde à portée de main' => ['Hydratation', null, ['c' => ['eau_faible', 'etudiant', 'salarie'], 'p' => 2]],
        'Adaptez-vous à l’effort et à la chaleur' => ['Hydratation', null, ['act' => ['moderee', 'active'], 'r' => 'eau', 'p' => 2]],
        'Pratiquez la respiration profonde' => ['Gestion du stress', null, ['c' => ['stress_eleve', 'stress_recurrent', 'stress_moyen'], 'p' => 2]],
        'Faites des pauses dans votre journée' => ['Gestion du stress', null, ['c' => ['longues_journees', 'salarie', 'stress_moyen'], 'p' => 2]],
        'Organisez vos priorités' => ['Gestion du stress', null, ['c' => ['etudiant', 'salarie', 'stress_eleve'], 'p' => 2]],
        'Parlez de ce que vous ressentez' => ['Santé mentale', null, ['c' => ['humeur_basse', 'stress_recurrent'], 'p' => 2]],
        'Réservez du temps pour ce qui vous fait du bien' => ['Santé mentale', null, ['c' => ['humeur_basse', 'longues_journees'], 'p' => 1]],
        'Demandez de l’aide quand c’est difficile' => ['Santé mentale', null, ['c' => ['humeur_basse'], 'p' => 3]],
        'Réglez votre poste de travail' => ['Posture et ergonomie', null, ['c' => ['salarie', 'etudiant', 'longues_journees'], 'p' => 2]],
        'Faites des pauses régulières devant l’ordinateur' => ['Posture et ergonomie', null, ['c' => ['longues_journees', 'ecrans_eleves'], 'p' => 2]],
        'Alternez les positions' => ['Posture et ergonomie', null, ['c' => ['longues_journees'], 'p' => 1]],
        'Fixez des plages sans écran' => ['Bien-être numérique', null, ['c' => ['ecrans_eleves'], 'p' => 2]],
        'Réduisez les notifications' => ['Bien-être numérique', null, ['c' => ['ecrans_eleves', 'etudiant', 'examens'], 'p' => 2]],
        'Faites des pauses visuelles' => ['Bien-être numérique', null, ['c' => ['ecrans_eleves', 'longues_journees'], 'p' => 2]],
        'Prévoyez des jours de repos' => ['Récupération', null, ['o' => ['muscle', 'prise', 'endurance', 'maintien'], 'act' => ['moderee', 'active'], 'p' => 2]],
        'Étirez-vous après l’effort' => ['Récupération', null, ['act' => ['moderee', 'active'], 'p' => 1]],
        'Écoutez les signaux de fatigue' => ['Récupération', null, ['act' => ['moderee', 'active'], 'c' => ['sommeil_court'], 'p' => 2]],
        'Lavez-vous les mains régulièrement' => ['Hygiène de vie', null, ['p' => 1]],
        'Passez du temps dehors' => ['Hygiène de vie', null, ['c' => ['humeur_basse', 'sommeil_irregulier'], 'p' => 2]],
        'Faites un bilan régulier avec votre médecin' => ['Hygiène de vie', null, ['p' => 1]],

        /* ---------- Nouveaux conseils (version 2) : installés une seule fois par base ---------- */
        // Nutrition
        'Ajoutez une collation nourrissante' => ['Nutrition',
            'Pour prendre de la masse, il faut un léger surplus d’énergie, plus facile à atteindre avec une collation qu’en se forçant aux repas. À essayer : au goûter, un yaourt avec une poignée de noix et une banane.',
            ['o' => self::POIDS_MASSE, 'r' => 'surplus', 'cal' => true, 'p' => 3]],
        'Répartissez vos protéines sur la journée' => ['Nutrition',
            'Le muscle se construit mieux quand les protéines arrivent à chaque repas plutôt qu’en une seule fois. À essayer : une source de protéines à chaque repas (œufs, poulet, poisson, lentilles, pois chiches ou laitages).',
            ['o' => self::POIDS_MASSE, 'act' => ['moderee', 'active'], 'r' => 'proteines', 'p' => 3]],
        'Misez sur des aliments denses en énergie' => ['Nutrition',
            'Quand l’appétit est limité, les aliments riches sous un petit volume aident à manger plus sans se forcer. À essayer : ajoutez une cuillère d’huile d’olive, de beurre de cacahuète ou des fruits secs à un plat ou à un dessert.',
            ['o' => self::POIDS_MASSE, 'cal' => true, 'p' => 2]],
        'Ne sautez pas le petit-déjeuner quand vous voulez grossir' => ['Nutrition',
            'Un repas manqué est difficile à rattraper dans la journée quand on vise une prise de poids. À essayer : si vous n’avez pas faim le matin, commencez par un smoothie au lait, à la banane et aux flocons d’avoine.',
            ['o' => self::POIDS_MASSE, 'p' => 2]],
        'Mangez dans l’heure qui suit l’entraînement' => ['Nutrition',
            'Après l’effort, un repas qui associe protéines et féculents aide à récupérer et à progresser. À essayer : riz, poulet et légumes, ou un sandwich au thon avec un fruit.',
            ['o' => ['muscle', 'prise', 'endurance'], 'act' => ['moderee', 'active'], 'p' => 2]],
        'Commencez vos repas par des légumes' => ['Nutrition',
            'Les légumes apportent du volume et des fibres pour peu d’énergie : on est rassasié plus vite. À essayer : une crudité ou une soupe en entrée, puis le reste du repas à votre faim.',
            ['o' => ['perte', 'maintien'], 'p' => 3]],
        'Gardez des protéines à chaque repas pendant une perte de poids' => ['Nutrition',
            'Les protéines rassasient et aident à garder le muscle quand on mange un peu moins. À essayer : un œuf ou un yaourt au petit-déjeuner, une portion de viande, de poisson ou de légumineuses le midi et le soir.',
            ['o' => ['perte'], 'p' => 3]],
        'Visez une perte de poids douce' => ['Nutrition',
            'Les régimes très stricts fatiguent et se terminent souvent par une reprise de poids : mieux vaut un petit changement tenu dans la durée qu’une privation. À essayer : un seul changement cette semaine, par exemple remplacer la boisson sucrée du midi par de l’eau.',
            ['o' => ['perte'], 'age' => [18, 120], 'r' => 'rythme_perte', 'cal' => true, 'p' => 3]],
        'Mangez lentement et sans écran' => ['Nutrition',
            'Le sentiment de satiété met une vingtaine de minutes à arriver. À essayer : posez la fourchette entre les bouchées et prenez au moins un repas par jour loin du téléphone.',
            ['o' => ['perte', 'maintien'], 'c' => ['ecrans_eleves'], 'p' => 2]],
        'Préparez vos collations à l’avance' => ['Nutrition',
            'Quand la faim arrive sans rien de prévu, on prend ce qui est à portée de main. À essayer : glissez dans votre sac un fruit, une poignée d’amandes ou un yaourt à boire.',
            ['o' => ['perte', 'maintien'], 'c' => ['longues_journees', 'etudiant'], 'p' => 2]],
        'Gardez la même base de repas toute la semaine' => ['Nutrition',
            'Pour maintenir son poids, la régularité compte plus que la perfection. À essayer : une assiette type, avec une moitié de légumes, un quart de féculents et un quart de protéines.',
            ['o' => ['maintien'], 'p' => 3]],
        'Gardez le plaisir dans votre alimentation' => ['Nutrition',
            'Aucun aliment n’est interdit : ce sont la fréquence et la quantité qui comptent. À essayer : prévoyez vos plats préférés dans la semaine au lieu de vous les refuser.',
            ['o' => ['maintien', 'perte'], 'p' => 2]],
        'Préparez vos repas pendant les révisions' => ['Nutrition',
            'En période d’examens, on saute facilement des repas ou on grignote, ce qui fatigue davantage. À essayer : cuisinez deux plats le week-end et gardez-les en portions pour la semaine.',
            ['c' => ['examens', 'etudiant'], 'p' => 2]],
        // Sport
        'Faites du renforcement deux fois par semaine' => ['Sport',
            'L’OMS recommande de renforcer les grands groupes musculaires au moins deux jours par semaine, quel que soit l’objectif. À essayer : 20 minutes de squats, de pompes inclinées et de gainage, deux jours non consécutifs.',
            ['o' => ['maintien', 'muscle', 'prise', 'perte'], 'r' => 'activite', 'p' => 2]],
        'Progressez par petites charges' => ['Sport',
            'Le muscle se développe quand l’effort augmente peu à peu. À essayer : notez vos séries ; quand toutes les répétitions deviennent faciles, ajoutez un peu de charge ou une répétition.',
            ['o' => self::POIDS_MASSE, 'act' => ['moderee', 'active'], 'p' => 3]],
        'Privilégiez les exercices polyarticulaires' => ['Sport',
            'Squat, développé, tractions et soulevé de terre font travailler plusieurs muscles à la fois : idéal pour progresser avec peu de séances. À essayer : construisez chaque séance autour de deux ou trois de ces mouvements.',
            ['o' => self::POIDS_MASSE, 'act' => ['moderee', 'active'], 'p' => 2]],
        'Commencez par 10 minutes de marche' => ['Sport',
            'Toute activité compte, et un petit début tenu vaut mieux qu’un grand programme abandonné. À essayer : 10 minutes de marche après un repas, puis 5 minutes de plus chaque semaine.',
            ['act' => ['faible'], 'o' => ['perte', 'maintien'], 'r' => 'activite', 'p' => 3]],
        'Intégrez le mouvement dans vos trajets' => ['Sport',
            'Les déplacements à pied ou à vélo comptent dans l’activité de la semaine. À essayer : descendez un arrêt plus tôt, ou prenez les escaliers au lieu de l’ascenseur.',
            ['act' => ['faible', 'moderee'], 'c' => ['salarie', 'etudiant'], 'p' => 2]],
        'Choisissez une activité qui vous plaît' => ['Sport',
            'On garde une habitude quand elle fait plaisir, pas quand elle ressemble à une punition. À essayer : testez cette semaine une activité nouvelle, comme la danse, le vélo, la natation ou la marche avec un ami.',
            ['act' => ['faible'], 'c' => ['activite_baisse'], 'p' => 2]],
        'Reprenez en douceur après une pause' => ['Sport',
            'Après une baisse d’activité, repartir trop fort expose aux courbatures et au découragement. À essayer : reprenez à la moitié de votre volume habituel pendant une semaine.',
            ['c' => ['activite_baisse'], 'p' => 2]],
        'Alternez séances faciles et séances intenses' => ['Sport',
            'En endurance, la plupart des séances doivent être faciles, à une allure où l’on peut parler. À essayer : sur trois séances, gardez-en deux tranquilles et une plus rapide.',
            ['o' => ['endurance'], 'act' => ['moderee', 'active'], 'p' => 3]],
        'Bougez entre deux sessions de révision' => ['Sport',
            'Une courte activité physique aide à se concentrer et à évacuer la tension. À essayer : 10 minutes de marche ou quelques étirements entre deux blocs de révision.',
            ['c' => ['examens', 'etudiant'], 'p' => 2]],
        // Sommeil
        'Avancez votre coucher de 30 minutes' => ['Sommeil',
            'Pour rattraper un manque de sommeil, mieux vaut avancer peu à peu l’heure du coucher que dormir très tard le week-end. À essayer : avancez votre coucher de 30 minutes tous les 3 soirs, avec le coach de rythme.',
            ['c' => ['sommeil_court', 'sommeil_mauvais'], 'r' => 'sommeil', 'p' => 3]],
        'Fixez d’abord l’heure du lever' => ['Sommeil',
            'L’heure du lever est le repère principal de l’horloge interne ; quand elle bouge, tout le rythme se dérègle. À essayer : gardez le même réveil, à une heure près, 7 jours sur 7.',
            ['c' => ['sommeil_irregulier'], 'p' => 3]],
        'Exposez-vous à la lumière le matin' => ['Sommeil',
            'La lumière du matin recale l’horloge interne et aide à s’endormir plus tôt le soir. À essayer : 15 minutes dehors ou près d’une fenêtre dans l’heure qui suit le lever.',
            ['c' => ['sommeil_irregulier', 'humeur_basse'], 'p' => 2]],
        'Ne restez pas au lit éveillé trop longtemps' => ['Sommeil',
            'Rester des heures au lit sans dormir finit par associer le lit à l’éveil. À essayer : si le sommeil ne revient pas au bout de 20 minutes, levez-vous, restez en lumière douce et revenez quand vous avez sommeil.',
            ['c' => ['reveil_precoce', 'sommeil_mauvais'], 'p' => 3]],
        'Ne sacrifiez pas la nuit avant un examen' => ['Sommeil',
            'Le sommeil consolide ce que l’on a appris : une nuit blanche fait perdre plus qu’elle ne fait gagner. À essayer : arrêtez de réviser au moins une heure avant le coucher la veille de l’épreuve.',
            ['c' => ['examens'], 'p' => 3]],
        'Dormez davantage à l’adolescence' => ['Sommeil',
            'À l’adolescence, on a besoin de plus de sommeil qu’à l’âge adulte, alors que l’horloge interne pousse à se coucher tard. À essayer : visez 8 à 10 heures par nuit et laissez les écrans hors de la chambre.',
            ['age' => [13, 17], 'r' => 'sommeil', 'p' => 3]],
        'Gardez une sieste courte' => ['Sommeil',
            'Une sieste de 10 à 20 minutes recharge sans empêcher de dormir le soir. À essayer : si vous êtes fatigué, faites une courte sieste avant 15 h, avec un réveil.',
            ['c' => ['sommeil_court'], 'p' => 2]],
        'Créez un rituel du soir' => ['Sommeil',
            'Répéter les mêmes gestes chaque soir signale au corps qu’il est l’heure de ralentir. À essayer : lumière tamisée, douche tiède et 5 minutes de lecture, à la même heure chaque soir.',
            ['c' => ['stress_eleve', 'stress_recurrent', 'sommeil_mauvais'], 'p' => 2]],
        // Hydratation
        'Ajoutez un verre de plus chaque jour' => ['Hydratation',
            'Quand on boit peu, viser tout de suite l’objectif complet décourage : une étape à la fois fonctionne mieux. À essayer : cette semaine, ajoutez un seul verre à votre habitude, par exemple au réveil.',
            ['c' => ['eau_faible'], 'r' => 'eau', 'p' => 3]],
        'Associez un verre d’eau à chaque repas' => ['Hydratation',
            'Accrocher une habitude à un geste quotidien évite d’avoir à y penser. À essayer : un verre d’eau avant chaque repas et à chaque pause.',
            ['c' => ['eau_faible'], 'p' => 2]],
        'Buvez avant, pendant et après le sport' => ['Hydratation',
            'On perd de l’eau en transpirant, surtout quand il fait chaud. À essayer : quelques gorgées toutes les 15 à 20 minutes pendant l’effort, puis un grand verre après.',
            ['act' => ['moderee', 'active'], 'p' => 2]],
        'Aromatisez votre eau naturellement' => ['Hydratation',
            'Si l’eau nature vous lasse, un goût léger aide à boire plus, sans sucre ajouté. À essayer : quelques rondelles de citron ou de concombre, ou des feuilles de menthe dans votre carafe.',
            ['c' => ['eau_faible'], 'o' => ['perte', 'maintien'], 'p' => 2]],
        'Gardez de l’eau sur votre table de travail' => ['Hydratation',
            'Pendant un travail concentré, on oublie facilement de boire, et une légère déshydratation fatigue. À essayer : une bouteille pleine sur la table au début de chaque séance, à finir avant la fin.',
            ['c' => ['etudiant', 'examens', 'longues_journees'], 'p' => 2]],
        // Gestion du stress
        'Révisez en blocs avec des pauses' => ['Gestion du stress',
            'La concentration baisse au bout de 45 à 50 minutes ; une courte pause la relance. À essayer : 25 à 50 minutes de travail, puis 5 à 10 minutes de pause loin de l’écran.',
            ['c' => ['examens', 'etudiant'], 'p' => 3]],
        'Faites un planning à rebours avant les examens' => ['Gestion du stress',
            'Partir de la date de l’épreuve et répartir les chapitres évite l’effet d’entonnoir des derniers jours. À essayer : listez vos matières, puis réservez à chacune une révision finale la semaine avant l’examen.',
            ['c' => ['examens'], 'p' => 3]],
        'Entraînez-vous dans les conditions de l’examen' => ['Gestion du stress',
            'S’entraîner sur des sujets en temps limité rend la situation familière et réduit l’anxiété le jour J. À essayer : un sujet d’annale chronométré par semaine.',
            ['c' => ['examens'], 'p' => 2]],
        'Respirez avant de commencer une épreuve' => ['Gestion du stress',
            'Allonger l’expiration calme le rythme cardiaque en quelques minutes. À essayer : avant l’épreuve, 5 respirations, 4 secondes pour inspirer et 6 pour expirer.',
            ['c' => ['examens', 'stress_eleve'], 'p' => 2]],
        'Instaurez un rituel de fin de journée de travail' => ['Gestion du stress',
            'Sans frontière claire, le travail déborde sur la soirée et sur la récupération. À essayer : notez les 3 tâches de demain, rangez votre bureau, puis faites une courte marche.',
            ['c' => ['salarie', 'longues_journees'], 'p' => 3]],
        'Faites des micro-pauses entre deux réunions' => ['Gestion du stress',
            'Quelques minutes sans sollicitation suffisent à faire redescendre la tension. À essayer : 2 minutes de respiration guidée ou un tour du couloir entre deux tâches.',
            ['c' => ['salarie', 'longues_journees', 'stress_moyen'], 'p' => 2]],
        'Découpez les grosses tâches' => ['Gestion du stress',
            'Une tâche énorme paraît insurmontable ; une petite étape claire se commence facilement. À essayer : écrivez la toute première action de 10 minutes, et faites-la maintenant.',
            ['c' => ['stress_eleve', 'etudiant', 'salarie'], 'p' => 2]],
        'Notez ce qui vous inquiète' => ['Gestion du stress',
            'Mettre ses soucis sur papier les rend plus concrets et libère l’esprit. À essayer : 5 minutes d’écriture le soir, avec une solution possible pour chaque souci.',
            ['c' => ['stress_recurrent', 'stress_eleve'], 'p' => 2]],
        // Santé mentale
        'Gardez un contact social chaque jour' => ['Santé mentale',
            'Même en période chargée, un échange avec un proche protège le moral. À essayer : un appel ou un message aujourd’hui à quelqu’un que vous appréciez.',
            ['c' => ['humeur_basse', 'examens'], 'p' => 2]],
        'Notez trois choses positives le soir' => ['Santé mentale',
            'Prêter attention à ce qui s’est bien passé aide à rééquilibrer une journée difficile. À essayer : chaque soir pendant une semaine, notez trois petits moments agréables.',
            ['c' => ['humeur_basse', 'stress_recurrent'], 'p' => 2]],
        'Bougez pour soutenir votre moral' => ['Santé mentale',
            'L’activité physique aide à réduire l’anxiété et les baisses de moral. À essayer : une marche de 20 minutes dehors, de préférence à la lumière du jour.',
            ['c' => ['humeur_basse', 'activite_baisse'], 'p' => 2]],
        'Soyez bienveillant avec vous-même' => ['Santé mentale',
            'Se parler durement ajoute de la pression sans aider à avancer. À essayer : face à une erreur, demandez-vous ce que vous diriez à un ami dans la même situation.',
            ['c' => ['humeur_basse', 'stress_eleve'], 'p' => 2]],
        // Posture et ergonomie
        'Installez-vous bien pour réviser' => ['Posture et ergonomie',
            'Réviser des heures sur un lit ou un canapé tire sur la nuque et le dos. À essayer : une table, une chaise où vos pieds touchent le sol, et l’écran ou le livre à hauteur des yeux.',
            ['c' => ['etudiant', 'examens'], 'p' => 2]],
        'Levez-vous toutes les 30 à 60 minutes' => ['Posture et ergonomie',
            'Rester assis longtemps sans bouger raidit le dos et les hanches. À essayer : un rappel pour vous lever une minute toutes les heures, ou la pause posture guidée.',
            ['c' => ['longues_journees', 'salarie'], 'p' => 3]],
        'Surélevez l’écran de votre ordinateur portable' => ['Posture et ergonomie',
            'Un portable posé à plat oblige à baisser la tête pendant des heures. À essayer : posez-le sur un support ou sur des livres, et utilisez un clavier séparé.',
            ['c' => ['etudiant', 'salarie', 'ecrans_eleves'], 'p' => 2]],
        // Bien-être numérique
        'Rangez le téléphone pendant les révisions' => ['Bien-être numérique',
            'Chaque notification casse la concentration, même si l’on ne répond pas. À essayer : téléphone dans une autre pièce, ou en mode « ne pas déranger », pendant chaque bloc de travail.',
            ['c' => ['examens', 'etudiant', 'ecrans_eleves'], 'p' => 3]],
        'Fixez une heure de coupure des écrans le soir' => ['Bien-être numérique',
            'Les écrans du soir retardent l’endormissement et raccourcissent la nuit. À essayer : choisissez une heure fixe, par exemple 22 h, après laquelle le téléphone reste en charge hors de la chambre.',
            ['c' => ['ecrans_eleves', 'sommeil_court', 'sommeil_mauvais'], 'p' => 3]],
        'Mesurez votre temps d’écran' => ['Bien-être numérique',
            'On sous-estime souvent le temps passé sur les écrans ; le voir aide à choisir où le réduire. À essayer : consultez le temps d’écran de votre téléphone et fixez une limite sur l’application la plus utilisée.',
            ['c' => ['ecrans_eleves'], 'p' => 2]],
        'Remplacez un moment d’écran par une activité' => ['Bien-être numérique',
            'Réduire les écrans est plus facile quand on sait quoi faire à la place. À essayer : un créneau de 30 minutes sans écran chaque jour, pour lire, cuisiner, sortir ou appeler quelqu’un.',
            ['c' => ['ecrans_eleves', 'humeur_basse'], 'p' => 2]],
        // Récupération
        'Laissez 48 heures entre deux séances sur les mêmes muscles' => ['Récupération',
            'Le muscle se répare et se renforce pendant le repos qui suit l’entraînement. À essayer : alternez haut et bas du corps, ou gardez un jour de repos entre deux séances complètes.',
            ['o' => self::POIDS_MASSE, 'act' => ['moderee', 'active'], 'p' => 3]],
        'Dormez suffisamment pour progresser' => ['Récupération',
            'Une grande partie de la récupération se fait pendant le sommeil : avec des nuits courtes, les progrès ralentissent. À essayer : les jours d’entraînement, protégez une nuit complète en avançant votre coucher.',
            ['o' => ['muscle', 'prise', 'endurance'], 'c' => ['sommeil_court', 'sommeil_mauvais'], 'r' => 'sommeil', 'p' => 2]],
        'Prévoyez une semaine allégée toutes les 4 à 6 semaines' => ['Récupération',
            'Réduire le volume de temps en temps évite l’accumulation de fatigue et relance la progression. À essayer : une semaine avec moitié moins de séries ou de kilomètres.',
            ['o' => ['muscle', 'prise', 'endurance'], 'act' => ['active'], 'p' => 2]],
        'Faites une récupération active' => ['Récupération',
            'Une activité douce le lendemain d’un effort aide à atténuer les courbatures. À essayer : 20 minutes de marche, de vélo tranquille ou de mobilité.',
            ['act' => ['moderee', 'active'], 'p' => 2]],
        // Hygiène de vie
        'Gardez des horaires réguliers les jours de repos' => ['Hygiène de vie',
            'Décaler fortement ses horaires le week-end crée un petit décalage horaire au retour en semaine. À essayer : limitez la grasse matinée à une heure de plus que d’habitude.',
            ['c' => ['sommeil_irregulier', 'etudiant'], 'p' => 2]],
        'Préparez votre journée la veille' => ['Hygiène de vie',
            'Quelques minutes de préparation le soir réduisent la précipitation et le stress du matin. À essayer : préparez vos affaires, votre repas et votre liste de priorités avant d’aller dormir.',
            ['c' => ['longues_journees', 'examens', 'salarie'], 'p' => 2]],
    ];

    /** Fiche d'un conseil par son titre, ou null s'il n'est pas dans le référentiel. */
    public static function fiche(string $titre): ?array
    {
        static $index = null;
        if ($index === null) {
            $index = [];
            foreach (self::CONSEILS as $t => [, , $f]) {
                $index[MoteurConseils::normaliser($t)] = $f;
            }
        }
        return $index[MoteurConseils::normaliser($titre)] ?? null;
    }

    /** Conseils à installer (ceux dont le contenu est fourni) : [titre, nom de catégorie, contenu]. */
    public static function nouveaux(): array
    {
        $liste = [];
        foreach (self::CONSEILS as $titre => [$categorie, $contenu]) {
            if ($contenu !== null) {
                $liste[] = [$titre, $categorie, $contenu];
            }
        }
        return $liste;
    }
}
