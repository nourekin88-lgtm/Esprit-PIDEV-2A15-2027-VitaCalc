<?php
$genres = ['femme' => 'Femme', 'homme' => 'Homme', 'non_binaire' => 'Non-binaire', 'non_precise' => 'Non précisé'];
$objectifs = ['prise' => 'Prendre du poids', 'perte' => 'Perdre du poids', 'muscle' => 'Gagner du muscle', 'maintien' => 'Conserver son poids'];
$nombre = static fn ($valeur, int $decimales = 1): string => rtrim(rtrim(number_format((float) $valeur, $decimales, ',', ''), '0'), ',');
?>
<div class="vita-module">
    <header class="admin-dashboard-header page-heading">
        <div>
            <h1>Utilisateurs</h1>
            <p>Chaque compte avec son profil nutritionnel, ses commandes et ses inscriptions : tout est relié dans la base de données.</p>
        </div>
    </header>

    <dl class="module-stats">
        <div><dt>Comptes clients</dt><dd><?= e($totals['users']) ?></dd></div>
        <div><dt>Profils renseignés</dt><dd><?= e($totals['withProfile']) ?></dd></div>
        <div><dt>Profils sans compte</dt><dd><?= e($totals['orphans']) ?></dd></div>
    </dl>

    <section class="module-section table-panel module-table" aria-labelledby="comptes-titre">
        <h2 id="comptes-titre" class="module-table-heading">Comptes inscrits</h2>
        <?php if ($users === []): ?>
            <p class="empty">Aucun compte client pour le moment.</p>
        <?php else: ?>
            <table class="user-table">
                <thead><tr>
                    <th scope="col">Utilisateur</th><th scope="col">Contact</th><th scope="col">Profil</th>
                    <th scope="col">Objectif</th><th scope="col">Commandes</th><th scope="col">Événements</th><th scope="col">Dernière connexion</th>
                </tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <th scope="row"><?= e($user['prenom'] . ' ' . $user['nom']) ?>
                            <small class="user-meta">#<?= e($user['id']) ?> · inscrit le <?= e(date('d/m/Y', strtotime((string) $user['dateInscription']))) ?></small></th>
                        <td><?= e($user['email']) ?><?php if ($user['telephone'] !== ''): ?><small class="user-meta"><?= e($user['telephone']) ?></small><?php endif; ?></td>
                        <td>
                            <?php if ($user['age'] === null): ?>
                                <span class="module-chip module-chip-out">Non renseigné</span>
                            <?php else: ?>
                                <?= e($genres[$user['genre']] ?? '—') ?>, <?= e((int) $user['age']) ?> ans
                                <small class="user-meta"><?= e($nombre($user['poidsKg'])) ?> kg · <?= e($nombre($user['tailleCm'])) ?> cm</small>
                            <?php endif; ?>
                        </td>
                        <td><?= $user['objectif'] ? e($objectifs[$user['objectif']] ?? $user['objectif']) : '—' ?></td>
                        <td><?= $user['commandes'] > 0 ? e($user['commandes']) . ' · ' . e(number_format($user['totalCommandes'], 2, ',', ' ')) . ' TND' : '—' ?></td>
                        <td><?= $user['evenements'] > 0 ? e($user['evenements']) : '—' ?></td>
                        <td><?= $user['derniereConnexion'] ? e(date('d/m/Y H:i', strtotime((string) $user['derniereConnexion']))) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <?php if ($orphans !== []): ?>
        <section class="module-section table-panel module-table" aria-labelledby="orphelins-titre">
            <h2 id="orphelins-titre" class="module-table-heading">Profils nutritionnels sans compte</h2>
            <table>
                <thead><tr><th scope="col">Profil</th><th scope="col">Genre</th><th scope="col">Âge</th><th scope="col">Mesures</th><th scope="col">Objectif</th></tr></thead>
                <tbody>
                <?php foreach ($orphans as $profile): ?>
                    <tr>
                        <th scope="row">#<?= e($profile['idProfil']) ?></th>
                        <td><?= e($genres[$profile['genre']] ?? '—') ?></td>
                        <td><?= e((int) $profile['age']) ?> ans</td>
                        <td><?= e($nombre($profile['poidsKg'])) ?> kg · <?= e($nombre($profile['tailleCm'])) ?> cm</td>
                        <td><?= $profile['objectif'] ? e($objectifs[$profile['objectif']] ?? $profile['objectif']) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
</div>
