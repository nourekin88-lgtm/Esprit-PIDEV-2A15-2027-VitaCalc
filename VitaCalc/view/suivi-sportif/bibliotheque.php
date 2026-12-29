<div class="vita-module">
    <a class="back-link" href="<?= e(route('suivi-sportif')) ?>"><?= icon('back', 16) ?> Suivi sportif</a>
    <header class="admin-dashboard-header page-heading">
        <div><h1>Bibliothèque d’exercices</h1><p>Chaque exercice a son illustration animée, ses étapes et une vidéo pour bien faire le geste.</p></div>
        <a class="button button-primary" href="<?= e(route('suivi-sportif-mon-programme')) ?>">Créer mon programme <?= icon('arrow', 17) ?></a>
    </header>
    <form class="sport-filtres" method="get" action="index.php">
        <input type="hidden" name="page" value="suivi-sportif-exercices">
        <label class="search-field"><?= icon('search', 17) ?>
            <input type="search" name="q" maxlength="60" value="<?= e($filtres['q']) ?>" placeholder="Rechercher un exercice ou un muscle" aria-label="Rechercher un exercice ou un muscle">
        </label>
        <?php
        $listes = [
            'type' => ['Tous les types', SuiviSportifController::TYPES],
            'objectif' => ['Tous les objectifs', SportSchema::OBJECTIFS],
            'niveau' => ['Tous les niveaux', SuiviSportifController::NIVEAUX],
            'equipement' => ['Tout le matériel', SportSchema::EQUIPEMENTS],
        ];
        ?>
        <?php foreach ($listes as $nom => [$vide, $choix]): ?>
            <select name="<?= e($nom) ?>" aria-label="<?= e($vide) ?>">
                <option value=""><?= e($vide) ?></option>
                <?php foreach ($choix as $valeur => $libelle): ?>
                    <option value="<?= e($valeur) ?>" <?= $filtres[$nom] === (string) $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
        <button type="submit" class="button button-secondary">Filtrer</button>
        <?php if (array_filter($filtres) !== []): ?>
            <a class="text-link" href="<?= e(route('suivi-sportif-exercices')) ?>">Réinitialiser</a>
        <?php endif; ?>
    </form>
    <p class="sport-compteur" role="status"><?= count($exercices) ?> exercice<?= count($exercices) > 1 ? 's' : '' ?></p>
    <?php if ($exercices === []): ?>
        <p class="empty">Aucun exercice ne correspond à ces filtres.</p>
    <?php else: ?>
        <div class="module-grid">
            <?php foreach ($exercices as $carte): ?>
                <?php require __DIR__ . '/_carte-exercice.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
