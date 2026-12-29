<?php $prix = static fn ($valeur): string => number_format((float) $valeur, 2, ',', ' ') . ' TND'; ?>
<div class="vita-module">
    <header class="admin-dashboard-header page-heading">
        <div><h1><?= e($title) ?></h1><p>Gère le catalogue, le stock et les commandes.</p></div>
        <a class="button button-secondary" href="<?= e(route('mini-shop')) ?>">Voir la boutique <?= icon('up-right', 17) ?></a>
    </header>
    <dl class="module-stats">
        <div><dt>Produits</dt><dd><?= count($products) ?></dd></div>
        <div><dt>Articles en stock</dt><dd><?= e((int) array_sum(array_column($products, 'quantite_stock'))) ?></dd></div>
        <div><dt>Commandes</dt><dd><?= count($orders) ?></dd></div>
    </dl>
    <?php if ($errors !== []): ?><p class="notice error" role="alert"><?= e(implode(' ', $errors)) ?></p><?php endif; ?>
    <?php if (!empty($whatsapp['lien'])): ?>
        <p class="notice" role="status">Commande <?= e($whatsapp['reference']) ?> : le message de confirmation est prêt.
            <a class="button button-primary" href="<?= e($whatsapp['lien']) ?>" target="_blank" rel="noopener noreferrer">Envoyer sur WhatsApp <?= icon('up-right', 15) ?></a></p>
    <?php endif; ?>
    <div class="module-admin-grid">
        <section class="form-panel" id="produit-formulaire" aria-labelledby="form-produit-titre">
            <h2 id="form-produit-titre" class="section-title"><?= $editId ? 'Modifier le produit' : 'Ajouter un produit' ?></h2>
            <form method="post" action="<?= e(route('admin-mini-shop', $editId ? ['edit' => $editId] : [])) ?>">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="enregistrer">
                <label class="form-field">Nom<input name="nom" maxlength="150" required value="<?= e($edit['nom'] ?? '') ?>"></label>
                <label class="form-field">Description<textarea name="description"><?= e($edit['description'] ?? '') ?></textarea></label>
                <label class="form-field">Catégorie
                    <select name="categorie" required>
                        <option value="">Choisir…</option>
                        <?php foreach (Produit::CATEGORIES as $key => [$label]): ?>
                            <option value="<?= e($key) ?>" <?= ($edit['categorie'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select></label>
                <div class="module-form-grid">
                    <label class="form-field">Prix (TND)<input name="prix" type="number" min="0" max="99999999.99" step="0.01" required value="<?= e((string) ($edit['prix'] ?? '')) ?>"></label>
                    <label class="form-field">Stock<input name="quantite_stock" type="number" min="0" max="2147483647" required value="<?= e($edit['quantite_stock'] ?? '0') ?>"></label>
                </div>
                <div class="form-actions"><button type="submit" class="button button-primary"><?= icon('check', 17) ?> Enregistrer</button>
                    <?php if ($editId): ?><a class="button button-secondary" href="<?= e(route('admin-mini-shop')) ?>">Annuler</a><?php endif; ?>
                </div>
            </form>
        </section>
        <section class="table-panel module-table" aria-labelledby="inventaire-titre">
            <h2 id="inventaire-titre" class="module-table-heading">Inventaire</h2>
            <?php if ($products === []): ?><p class="empty">Aucun produit.</p><?php else: ?>
                <table>
                    <thead><tr><th scope="col">Produit</th><th scope="col">Catégorie</th><th scope="col">Prix</th><th scope="col">Stock</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr><th scope="row"><?= e($product['nom']) ?></th><td><?= e(Produit::CATEGORIES[$product['categorie']][0] ?? '—') ?></td><td><?= e($prix($product['prix'])) ?></td><td><?= e($product['quantite_stock']) ?></td>
                                <td><div class="row-actions">
                                    <a class="icon-button" aria-label="Modifier <?= e($product['nom']) ?>" title="Modifier" href="<?= e(route('admin-mini-shop', ['edit' => $product['id_produit']])) ?>#produit-formulaire"><?= icon('edit', 17) ?></a>
                                    <form method="post" action="<?= e(route('admin-mini-shop')) ?>" data-module-confirm="Supprimer ce produit ?">
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id_produit" value="<?= e($product['id_produit']) ?>">
                                        <button type="submit" class="icon-button danger-icon" aria-label="Supprimer <?= e($product['nom']) ?>" title="Supprimer"><?= icon('trash', 17) ?></button>
                                    </form>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </div>
    <section class="module-section table-panel module-table" aria-labelledby="commandes-titre">
        <h2 id="commandes-titre" class="module-table-heading">Historique des commandes</h2>
        <?php if ($orders === []): ?><p class="empty">Aucune commande enregistrée.</p><?php else: ?>
            <table class="admin-orders">
                <thead><tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Articles</th><th scope="col">Livraison</th><th scope="col">Montant</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $etat = Livraison::etape($order, $now); $mode = Livraison::MODES[$order['mode']] ?? Livraison::MODES['standard']; ?>
                        <tr>
                            <th scope="row"><?= e($order['reference']) ?><small class="user-meta"><?= e(date('d/m/Y H:i', $etat['debut'])) ?></small></th>
                            <td><?= $order['nom_client'] !== '' ? e($order['nom_client']) : '—' ?>
                                <?php if ($order['telephone'] !== ''): ?><small class="user-meta"><?= e($order['telephone']) ?></small><?php endif; ?>
                                <?php if ($order['adresse'] !== ''): ?><small class="user-meta"><?= e($order['adresse'] . ', ' . $order['ville']) ?></small><?php endif; ?></td>
                            <td><?php foreach ($order['lignes'] as $line): ?><?= e($line['nom']) ?> × <?= e((int) $line['quantite']) ?><br><?php endforeach; ?></td>
                            <td><?= e($mode['label']) ?><small class="user-meta">prévue le <?= e(Livraison::date($etat['fin'])) ?></small></td>
                            <td><?= e($prix($order['total'])) ?><small class="user-meta">dont livraison <?= (float) $order['frais'] > 0 ? e($prix($order['frais'])) : 'offerte' ?></small></td>
                            <td><span class="module-chip order-chip order-chip-<?= e($etat['cle']) ?>"><?= e($etat['libelle']) ?></span>
                                <?php if (!in_array($etat['cle'], ['livree', 'annulee'], true)): ?>
                                    <?php if (($order['confirmation'] ?? 'attente') === 'confirmee'): ?>
                                        <small class="module-chip order-confirmed">Client prévenu par VitaCalc</small>
                                    <?php else: ?>
                                        <small class="module-chip order-pending">À confirmer</small>
                                    <?php endif; ?>
                                <?php endif; ?></td>
                            <td>
                                <?php if (!in_array($etat['cle'], ['livree', 'annulee'], true)): ?>
                                    <div class="row-actions">
                                        <?php if (($order['confirmation'] ?? 'attente') !== 'confirmee'): ?>
                                            <form method="post" action="<?= e(route('admin-mini-shop')) ?>" data-module-confirm="Confirmer cette commande ? Tu pourras ensuite envoyer le message au client sur WhatsApp.">
                                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="confirmer">
                                                <input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
                                                <button type="submit" class="icon-button" aria-label="Confirmer la commande <?= e($order['reference']) ?>" title="Confirmer, puis envoyer le message au client sur WhatsApp"><?= icon('shield', 15) ?> Confirmer</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="<?= e(route('admin-mini-shop')) ?>">
                                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="renvoyer">
                                                <input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
                                                <button type="submit" class="icon-button" aria-label="Renvoyer la confirmation de <?= e($order['reference']) ?>" title="Préparer à nouveau le message WhatsApp pour le client"><?= icon('bell', 15) ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if (($order['confirmation'] ?? 'attente') === 'confirmee' && ($lienWa = Livraison::lienConfirmationBoutique($order)) !== ''): ?>
                                            <a class="icon-button" href="<?= e($lienWa) ?>" target="_blank" rel="noopener noreferrer" aria-label="Envoyer la confirmation de <?= e($order['reference']) ?> sur WhatsApp" title="Envoyer le message au client sur WhatsApp">WhatsApp <?= icon('up-right', 15) ?></a>
                                        <?php endif; ?>
                                        <form method="post" action="<?= e(route('admin-mini-shop')) ?>" data-module-confirm="Marquer cette commande comme livrée ?">
                                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="livree">
                                            <input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
                                            <button type="submit" class="icon-button" aria-label="Marquer <?= e($order['reference']) ?> comme livrée" title="Marquer livrée"><?= icon('check', 15) ?></button>
                                        </form>
                                        <form method="post" action="<?= e(route('admin-mini-shop')) ?>" data-module-confirm="Annuler cette commande et remettre les produits en stock ?">
                                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="annuler">
                                            <input type="hidden" name="reference" value="<?= e($order['reference']) ?>">
                                            <button type="submit" class="icon-button danger-icon" aria-label="Annuler <?= e($order['reference']) ?>" title="Annuler"><?= icon('close', 15) ?></button>
                                        </form>
                                    </div>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
