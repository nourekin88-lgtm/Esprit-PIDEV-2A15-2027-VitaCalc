# VitaCalc · Module 4 · Gestion nutritionnelle

Application locale en PHP natif, HTML, CSS et JavaScript. Le catalogue public présente les régimes alimentaires et les objectifs nutritionnels. Le back-office permet de créer, consulter, modifier et supprimer les fiches des deux collections.

## Installation avec XAMPP

1. Décompressez `VitaCalc-XAMPP.zip`. Copiez le dossier `VitaCalc` dans `C:\xampp\htdocs` en conservant les fichiers `.htaccess`.
2. Dans le panneau XAMPP, démarrez **Apache** et **MySQL**. Le projet utilise PHP 8.1 ou supérieur avec `pdo_mysql`, `mbstring` et les sessions PHP.
3. Ouvrez [phpMyAdmin](http://localhost/phpmyadmin/) et importez `VitaCalc.sql` depuis l’onglet **Importer** de la page d’accueil. Si vous souhaitez six fiches de démonstration supplémentaires, importez aussi `config/exemples.sql`. Toutes les tables sont accessibles sous la base `vitacalc_nutrition`. Les bases `vitacalc_utilisateurs`, `vitacalc_repas`, `vitacalc_events` et `vitacalc_conseils` se créent aussi automatiquement au premier accès si elles n’existent pas encore ; importer leurs scripts à la main reste possible.
4. **Module Utilisateurs** : les comptes (clients et administrateur) ont leur propre base `vitacalc_utilisateurs` (script `config/utilisateurs.sql`, créée automatiquement). Les recettes, favoris et avis ne gardent que l’identifiant de l’utilisateur. Sur une installation existante, les comptes de l’ancienne table `vitacalc_repas.utilisateurs` sont repris automatiquement au premier accès (mêmes identifiants) ; l’ancienne table est archivée sous le nom `utilisateurs_archive` et peut ensuite être supprimée.
5. Dans phpMyAdmin, importez `config/repas.sql` pour créer `vitacalc_repas`. VitaCalc y importe les données au premier accès. Sur une installation existante, conservez le fichier privé `preparation-repas/data/vitacalc.local.php` en place pendant la mise à jour pour reprendre les comptes, les recettes, les favoris et les avis. Une installation neuve démarre avec le catalogue fourni. Répéter l’import du SQL ne réinitialise pas les données.
6. Dans PowerShell, créez le premier compte administrateur local. Saisissez une adresse e-mail valide et confirmez votre mot de passe. Utilisez au moins 12 caractères, avec une majuscule, une minuscule, un chiffre et un symbole. La saisie est visible dans le terminal. Le projet enregistre son empreinte dans `config/admin.local.php`. Un administrateur connecté peut ensuite ouvrir **Ajouter un administrateur**. Les nouveaux comptes utilisent le formulaire général **Connexion**. Les anciens identifiants restent utilisables dans **Accès administrateur**.

   ```powershell
   Set-Location 'C:\xampp\htdocs\VitaCalc'
   & 'C:\xampp\php\php.exe' '.\tools\creer-admin.php'
   ```

7. Ouvrez [VitaCalc](http://localhost/VitaCalc/) ou [la connexion administrateur](http://localhost/VitaCalc/index.php?page=connexion-admin). Si Apache utilise un autre port, adaptez les adresses, par exemple `http://localhost:8080/VitaCalc/`.
8. Pour activer la rubrique **Événements** dans une nouvelle installation, importez aussi `config/evenements.sql`. Ce script crée la base `vitacalc_events` avec neuf événements de démonstration. Pour mettre à jour le catalogue d’une installation antérieure, importez `config/maj-evenements.sql`. La carte de la rubrique charge les tuiles OpenStreetMap lorsque la connexion Internet est disponible.
9. PHP doit pouvoir écrire dans `preparation-repas/data/` lors de l’import initial et dans `preparation-repas/assets/uploads/` pour les photos. Les fichiers de données privés et les identifiants administrateur sont exclus de l’archive.
10. Pour le **Mini Shop**, importez `config/mini-shop.sql` (base `mini_shop`, trois produits de démonstration) ; elle se crée aussi automatiquement au premier accès. Les clients ouvrent **Mini Shop** dans le menu ; les administrateurs gèrent les produits sous **Administration → Mini Shop**.
10. Importez `config/conseils.sql` dans phpMyAdmin pour installer la base `vitacalc_conseils` et son catalogue initial. Retrouvez la rubrique dans le menu **Conseils** et à la section **Conseils** du back-office.
11. Pour **Suivi sportif**, importez `config/suivi-sportif.sql` (base `yasmine_db`, deux programmes de démonstration) ; elle se crée aussi automatiquement au premier accès. Les programmes et exercices se gèrent sous **Administration → Suivi sportif**. Au premier accès, le module ajoute automatiquement les colonnes de la fiche exercice et installe un catalogue de 32 exercices répartis en 4 programmes (aucune action manuelle, y compris sur une base déjà installée).

Par défaut, PDO utilise `127.0.0.1:3306`, la base `vitacalc_nutrition` et le compte XAMPP `root` sans mot de passe. Si votre installation diffère, créez `config/db.local.php` avec les valeurs à remplacer. Par exemple, pour changer le port MariaDB :

```php
<?php
return ['port' => '3307'];
```

Les clés disponibles sont `host`, `port`, `name`, `user` et `password`. Si vous changez le nom de la base, adaptez aussi les fichiers SQL avant l’import.

## Parcours de démonstration

- **Compte VitaCalc** — La vue d’ensemble est accessible aux visiteurs. Lancez **Connexion** ou **S’inscrire** pour accéder aux modules. Les comptes Préparation des repas existants se connectent avec les mêmes identifiants. La connexion administrateur reste accessible depuis le formulaire **Connexion**.
- **Sécurité** — Après un mot de passe incorrect dans le formulaire **Connexion** ou **Accès administrateur**, la caméra s’ouvre automatiquement (le navigateur demande l’autorisation) et une photo est envoyée aux administrateurs, sans case à cocher. Les administrateurs peuvent consulter et supprimer les photos sous **Administration → Sécurité**. L’envoi fonctionne sur `localhost` ou en HTTPS. PHP doit pouvoir écrire dans `config/alertes-connexion.local/`. Les photos sont conservées sur le serveur local et exclues de l’archive.
- **Profil nutritionnel** — Ouvrez **Mon profil** après la connexion. Le formulaire guide la saisie du genre, de l’âge, du poids et de la taille. Le profil MySQL est associé au compte et retrouvé à la prochaine connexion.
- **Menu du compte et Mon compte** — Une fois connecté, le menu du compte (avatar, prénom) apparaît en haut de chaque rubrique : **Mon compte** (informations personnelles et mot de passe, page `index.php?page=mon-compte`), **Mon profil nutritionnel**, **Mes favoris** et **Se déconnecter**. L’ancienne page profil du module Préparation des repas renvoie vers **Mon compte**. Le profil nutritionnel présente ses repères sous forme de graphiques (fourchette d’énergie, répartition des macronutriments, verres d’eau, échelle d’IMC).
- **Repères et régime** — Après l’inscription, ouvrez **Mon profil** pour consulter l’IMC, les fourchettes de glucides et d’eau totale, et choisir un objectif et un niveau d’activité. Le choix est enregistré dans MySQL. La suggestion présente une journée de repas et ouvre la fiche liée du catalogue quand elle est disponible.
- **Notifications** — Choisissez les rappels de repas et d’hydratation et enregistrez leurs heures locales. Les réglages restent dans ce navigateur. Laissez un onglet public de VitaCalc ouvert. Le bouton d’autorisation permet d’afficher aussi les rappels dans les notifications du système, selon le navigateur et ses réglages.
- **Accueil** — La page d’accueil des visiteurs et celle des inscrits présentent chaque rubrique avec des images : régimes et objectifs (visuel selon l’objectif, comme dans les pages Régimes et Objectifs), repas, événements, Mini Shop et conseils.
- **Visiteur** — Ouvrir les régimes alimentaires ou les objectifs nutritionnels, rechercher une fiche et lire sa description.
- **Cartes d’accueil et du catalogue** — Survolez une carte pour voir son aperçu. Au toucher ou au clavier, utilisez le bouton de rotation. Le bouton de retour ou la touche Échap réaffiche le recto.
- **Vidéo d’accueil** — Le montage d’entraînement défile avec la page, avec un léger effet de profondeur. Le bouton dans le bandeau permet de mettre la vidéo en pause et de la relancer. Elle s’arrête aussi quand le bandeau sort de l’écran.
- **Administrateur** — Le tableau de bord regroupe les compteurs et les raccourcis des deux modules. La barre latérale donne accès aux régimes, aux objectifs, aux événements, aux inscriptions et à la liste d’attente. Les opérations de gestion utilisent le compte administrateur local.
- **Événements** — Depuis la vue d’ensemble (utilisateur ou administrateur), une carte d’événement ouvre la page **Événements** sur cet événement. Chaque carte porte une photo, un lien **Découvrir l’activité** (page de référence de l’activité, ou adresse officielle saisie en administration) et un bouton **Voir les détails** vers la fiche dynamique (places, favoris, réservation, autres événements).
- **Préparation des repas** — Consultez le catalogue classé par moment du repas. Un compte repas donne accès aux fiches complètes, au profil, aux favoris, aux avis, au frigo et aux courses. Le mode cuisine conserve les portions, les étapes, les minuteurs et la commande par gestes avec la caméra du navigateur. Utilisez la connexion administrateur VitaCalc pour gérer les recettes, leurs ingrédients et leurs photos.
- **Suivi sportif** — Le catalogue présente les programmes et une sélection d’exercices du jour. **Créer mon programme** compose une semaine d’entraînement selon l’objectif (perdre du poids, prendre du muscle, rester en forme, gagner en souplesse), le niveau, le temps par séance, le nombre de séances, le matériel et l’option « sans saut ». Le résultat peut être imprimé et les exercices terminés se cochent (progression gardée dans le navigateur). La **Bibliothèque** filtre les exercices ; chaque fiche affiche une illustration animée (zone sollicitée en orange), les étapes, un conseil et une vidéo. Un lien YouTube précis saisi dans l’administration est intégré à la fiche ; sinon, une recherche YouTube est proposée.
- **Vérification** — Ouvrir la collection publique après chaque changement pour vérifier la publication, la modification ou la disparition de la fiche.

## Structure et intégration

```text
VitaCalc/
├── index.php
├── VitaCalc.sql
├── config/     Conf.php, bootstrap, réglages locaux
├── controller/ contrôleurs et routes
├── model/      connexion PDO, modèles et données nutritionnelles
├── view/       view.php, header.php, footer.php et vues par rubrique
├── assets/     CSS/, JS/ et imges/
└── tools/      création du compte administrateur
```

La structure suit le projet d’exemple AdELo. Le dossier `view/` regroupe notamment les vues de l’accueil, de la nutrition, du profil, des notifications et des événements. **Événements** ouvre le catalogue, la carte, les favoris, les fiches et le formulaire d’inscription. L’administration commune propose **Gérer les événements**, avec les inscriptions et la liste d’attente.

Sur une installation existante, reportez les éventuels fichiers `app/admin.local.php` et `app/db.local.php` dans `config/`. L’arborescence ne nécessite pas de réimporter la base existante. Le script `VitaCalc.sql` peut servir à compléter une installation à laquelle il manque des tables.

## Méthode des repères nutritionnels

- L’IMC correspond au poids en kilogrammes divisé par la taille en mètres au carré. La page indique que les valeurs des mineurs s’interprètent avec les courbes de croissance. [OMS](https://apps.who.int/nutrition/landscape/help.aspx?helpid=420) · [CDC](https://www.cdc.gov/BMI/about/index.html)
- Pour les estimations de maintien chez les adultes entre 19 et 78 ans, les deux coefficients de Mifflin–St Jeor encadrent la dépense au repos. Le modèle multiplie ces deux valeurs par le niveau d’activité choisi. Le genre renseigné n’entre pas dans le calcul. [Mifflin–St Jeor](https://pubmed.ncbi.nlm.nih.gov/2305711/) · [Facteurs d’activité de l’EFSA](https://www.efsa.europa.eu/sites/default/files/2017_09_DRVs_summary_report.pdf)
- Les glucides sont estimés à 45–60 % de l’énergie de maintien, avec 4 kcal par gramme. Le repère d’eau totale utilise environ 1 mL/kcal et inclut les boissons et les aliments. [EFSA · Glucides](https://www.efsa.europa.eu/sites/default/files/2017_09_DRVs_summary_report.pdf) · [EFSA · Eau](https://backend.orbit.dtu.dk/ws/files/6350877/5.Scientific.pdf)
- Le bilan quotidien affiche aussi les lipides estimés (20–35 % de l’énergie, à 9 kcal/g), les protéines selon le poids (0,83 g/kg) et le repère adulte de 25 g de fibres par jour. Les fourchettes se lisent séparément. Les repas illustrent une journée avec des portions à adapter. [EFSA · Apports de référence](https://www.efsa.europa.eu/sites/default/files/2017_09_DRVs_summary_report.pdf)
- Les propositions de repas sont des exemples pour adultes. Elles s’appuient sur des repères de repas variés, d’enrichissement progressif et d’alimentation autour du renforcement musculaire. [Santé publique France](https://www.mangerbouger.fr/content/show/1597/file/L%E2%80%99essentiel%20des%20recommandations%20alimentaires.pdf) · [NHS](https://www.nhs.uk/live-well/healthy-weight/managing-your-weight/healthy-ways-to-gain-weight/) · [Nutrition et performance sportive](https://pubmed.ncbi.nlm.nih.gov/26920240/)

Le PDF d’atelier a servi de référence pour le découpage MVC, l’assemblage des vues et la navigation dynamique. La maquette verte et blanche est personnalisée pour VitaCalc. Le formulaire de connexion et les opérations d’écriture contrôlent le jeton CSRF. Les modifications et suppressions exigent une session administrateur. Les descriptions sont stockées et affichées sous forme de texte.

## Visuels et crédits

VitaCalc utilise le logo original fourni et des pictogrammes pour les rubriques, les objectifs et l’administration. Les photographies réelles illustrent les repas et les aliments. [Licence Pexels](https://www.pexels.com/license/)

- Matin. Bol d’avoine aux framboises par Mateusz Feliksik. [Pexels n° 8023873](https://www.pexels.com/photo/close-up-shot-of-an-oatmeal-in-a-bowl-8023873/)
- Midi. Poulet, riz et légumes par Nadin Sh. [Pexels n° 24738519](https://www.pexels.com/photo/chicken-with-rice-with-sesame-seeds-and-vegetables-24738519/)
- Collation. Pomme verte par Valentina Rosati. [Pexels n° 6227174](https://www.pexels.com/photo/green-apple-on-white-background-6227174/)
- Soir. Penne à la tomate par Polina Tankilevitch. [Pexels n° 5419338](https://www.pexels.com/photo/italian-pasta-in-white-bowl-5419338/)

- Assiette de légumes. [Pexels n° 5966437](https://www.pexels.com/photo/5966437/)
- Courses au marché. [Pexels n° 1884572](https://www.pexels.com/photo/1884572/)
- Bol au petit-déjeuner. [Pexels n° 4220141](https://www.pexels.com/photo/4220141/)
- Marché de légumes. [Pexels n° 16153899](https://www.pexels.com/photo/16153899/)
- Activité en plein air. [Pexels n° 10615642](https://www.pexels.com/photo/10615642/)
- Renforcement. [Pexels n° 14190588](https://www.pexels.com/photo/14190588/)
- Bol de salade. [Pexels n° 29266893](https://www.pexels.com/photo/29266893/)
- Bol d’avoine et banane. [Pexels n° 9304017](https://www.pexels.com/photo/9304017/)
- Riz. [Pexels n° 8923092](https://www.pexels.com/photo/8923092/)
- Oeuf. [Pexels n° 7947302](https://www.pexels.com/photo/7947302/)
- Pois. [Pexels n° 7421385](https://www.pexels.com/photo/7421385/)
- Haricot. [Pexels n° 34944742](https://www.pexels.com/photo/34944742/)
- Fruit. [Pexels n° 36076414](https://www.pexels.com/photo/36076414/)
- Volaille. [Pexels n° 12916874](https://www.pexels.com/photo/12916874/)
- Yaourt. [Pexels n° 8892364](https://www.pexels.com/photo/8892364/)
- Poisson. [Pexels n° 1321124](https://www.pexels.com/photo/1321124/)
- Legume. [Pexels n° 4504593](https://www.pexels.com/photo/4504593/)
- Huile. [Pexels n° 6094524](https://www.pexels.com/photo/6094524/)
- Pain. [Pexels n° 14594116](https://www.pexels.com/photo/14594116/)
- Avoine. [Pexels n° 19745775](https://www.pexels.com/photo/19745775/)
- Noix. [Pexels n° 4753637](https://www.pexels.com/photo/4753637/)
- Pates. [Pexels n° 22468831](https://www.pexels.com/photo/22468831/)
- Lait. [Pexels n° 5545921](https://www.pexels.com/photo/5545921/)
- Couscous. [Pexels n° 21531369](https://www.pexels.com/photo/21531369/)

La vidéo d’accueil est un montage muet à partir de deux plans de Mikhail Nilov, sous licence Pexels. [Haltères](https://www.pexels.com/video/a-woman-training-with-dumbbells-in-a-park-8456977/) · [Exercice en plein air](https://www.pexels.com/video/woman-exercising-outdoors-8457011/)

## Menu personnalisé

- Le menu dépend du profil, de l’objectif et du niveau d’activité. Les identifiants des aliments et leurs valeurs par 100 g sont conservés dans `model/data/foods.json`. [USDA · FoodData Central](https://fdc.nal.usda.gov/download-datasets/)
- Pour une portion de remplacement, le moteur rapproche les calories de la portion d’origine et contrôle les écarts de protéines, de glucides, de lipides et de fibres. Chaque produit et chaque préparation peuvent avoir leur propre composition et leurs allergènes.
- Le menu présente une journée type. Pour les profils auxquels les estimations adultes précédentes s’appliquent, l’énergie de maintien sert de base aux portions. La prise de poids utilise un modèle un peu plus énergétique. La perte de poids conserve des repas équilibrés et utilise un écart modéré uniquement lorsque le profil entre dans la plage prévue. [NHS · Prise de poids progressive](https://www.nhs.uk/live-well/healthy-weight/managing-your-weight/healthy-ways-to-gain-weight/) · [NHS · Équilibre alimentaire](https://www.nhs.uk/live-well/healthy-weight/managing-your-weight/understanding-calories/)


## Module Événements — métiers

| Niveau | Métier | Où le voir |
|---|---|---|
| Simple | **Favoris** | cartes ♥, filtre « Mes favoris » |
| Simple | **Avis et notes** (1–5 ★, commentaire, moyenne) — réservé aux inscrits, dès que l'événement a commencé, jamais sur un événement annulé ; un avis par personne | fiche événement › « Avis et notes » ; admin › « Avis et notes » |
| Avancé | **Liste d'attente** (promotion automatique) | fiche événement ; admin › « Liste d'attente » |
| Avancé | **Check-in par QR code** : billet unique par inscription (`VC-XXXX-XXXX-XXXX`), contrôles (billet connu, événement non annulé, bon jour, billet non déjà utilisé), présence / no-show | « Mes billets » › billet ; admin › « Check-in » |
| Avancé | **Statut automatique + annulation** : Ouvert → Presque complet (≥ 80 %) → Complet → En cours → Terminé / Annulé (calculé à chaque lecture) ; annulation par le participant (≥ 24 h avant, la première personne en attente est inscrite) ; annulation par l'admin (motif, liste des inscrits à prévenir) | cartes, fiche, billet ; admin › « Événements » (⛔ / ↺) |

La base `vitacalc_events` est mise à jour automatiquement à la première visite (`model/evenements/Database.php`) ; `config/maj-metiers-evenements.sql` est fourni à titre facultatif (il ajoute aussi un événement terminé avec des avis de démonstration).
Le QR code est généré dans le navigateur par `assets/lib/qr/qrcode.js` (QRCode.js de Kazuhiko Arase, licence MIT). Le scan par caméra utilise `BarcodeDetector` (Chrome/Edge, localhost ou HTTPS) ; la saisie manuelle du code fonctionne partout.


## Mini Shop : catégories et photos réelles

- Trois catégories : **Protéines**, **Compléments alimentaires**, **Équipements de sport** (colonne `categorie`, ajoutée et remplie automatiquement au premier accès, avec un catalogue de démonstration de 19 produits). La catégorie se choisit dans **Administration → Mini Shop**.
- Photos réelles : déposez une photo dans `assets/imges/shop/produits/` nommée comme le produit, en minuscules sans accents, avec des tirets (ex. `whey-protein-vanille-900-g.jpg`, `haltères` → `halteres-reglables-2-10-kg.jpg`). Formats `.jpg`, `.jpeg`, `.webp`, `.png`. Sans photo, une illustration par défaut s’affiche.
- L’accueil du module Préparation des repas est remplacé par l’accueil VitaCalc (tuiles repas du jour, frigo et courses incluses).
