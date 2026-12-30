# Module Suivi sportif (VitaCalc)

Architecture MVC :
- model/suivi-sportif/ : données et logique (programmes, exercices, planificateur)
- view/suivi-sportif/ : pages utilisateur et admin
- controller/controllerSuiviSportif.php : contrôleur
- config/suivi-sportif.sql : base de données du module
- assets/ : CSS, JavaScript et image du module

Ce dossier ne fonctionne pas seul : il s'intègre dans le projet VitaCalc,
qui fournit index.php, les routes, le contrôleur et le modèle de base,
la configuration et les vues communes (header, footer...).
