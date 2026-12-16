<header class="page-heading">
    <h1><?= e($title) ?></h1>
    <p>Photos envoyées avec l’accord de la personne après un échec de connexion.</p>
</header>

<?php if ($alerts === []): ?>
    <div class="empty">
        <p>Aucune photo reçue pour le moment.</p>
        <p>La photo s’affiche ici après un échec de connexion lorsque la personne coche la case d’accord et autorise la caméra.</p>
    </div>
<?php else: ?>
    <div class="table-panel">
        <table>
            <thead><tr><th>Photo</th><th>Identifiant saisi</th><th>Reçue le</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($alerts as $alert): ?>
                    <?php $image = route('admin-photo-connexion', ['id' => $alert['id']]); ?>
                    <tr>
                        <td><a href="<?= e($image) ?>" aria-label="Ouvrir la photo"><img src="<?= e($image) ?>" width="128" alt="Photo envoyée" loading="lazy"></a></td>
                        <td><?= e($alert['identifiant'] ?? $alert['email']) ?></td>
                        <td><time datetime="<?= e(gmdate('c', $alert['date'])) ?>"><?= e(date('d/m/Y à H:i', $alert['date'])) ?></time></td>
                        <td>
                            <form method="post" action="<?= e(route($currentPage)) ?>">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="id" value="<?= e($alert['id']) ?>">
                                <button type="submit" class="button button-secondary"><?= icon('trash', 16) ?> Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
