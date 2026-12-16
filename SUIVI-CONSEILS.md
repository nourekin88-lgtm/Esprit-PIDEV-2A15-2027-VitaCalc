# Suivi du module 1 — Conseils bien-être (Nour Skhiri)

Classes : `Conseil`, `CategorieConseil` · Base : `vitacalc_conseils` · Dossier : `VitaCalc-conseils/`

## ✅ Terminé
- [x] CRUD Conseil / CategorieConseil (back-office + catalogue public)
- [x] Jointure applicative avec Nutrition (lecture seule) : objectif d'eau, collation conseillée
- [x] Exercices guidés : respiration, pause posture (SVG animé), relaxation musculaire, défi hydratation
- [x] Calculateur de cycles de sommeil + courbe
- [x] **Check-in humeur** : 5 niveaux (Très bien → Mal), 6 familles / 34 émotions, astuces, message de soutien
- [x] **Coach de rythme de sommeil** : diagnostic, alerte réveil précoce, plan progressif (30 min / 3 nuits)
- [x] **Bilan mensuel personnalisé** : eau, sommeil, humeur, exercices, score /100, série, objectifs, impression
- [x] Données d'exemple (45 jours) pour la démo
- [x] Aucun nouvel attribut ni table : suivi dans `localStorage`, diagramme de classes inchangé
- [x] Aucun autre module modifié (comparaison avec `finale1`)

## 🔧 À faire / améliorations
- [ ] Rappels d'eau et de pause (notifications)
- [ ] « Conseil du jour » sur la page d'accueil
- [ ] Export du bilan en PDF
- [ ] Badges de série (7, 30 jours)
- [ ] Tests sur serveur MySQL réel avec les autres modules

## 📝 Notes
- Fichiers du module : `controller/controllerConseils.php`, `model/conseils/*`, `view/conseils/*`,
  `assets/JS/conseils-*.js`, `assets/CSS/styleConseils*.css`
- Branche de travail : `feature/conseils` (pas de merge dans `main`)
