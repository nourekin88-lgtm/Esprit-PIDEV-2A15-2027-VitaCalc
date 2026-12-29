<header class="admin-dashboard-header page-heading">
    <div>
        <h1>Tableau de bord</h1>
        <p>Pilotez les contenus nutritionnels, les événements et leurs inscriptions depuis le même espace.</p>
    </div>
    <a class="button button-secondary" href="<?= e(route('accueil')) ?>"><?= icon('up-right', 17) ?> Voir le site public</a>
</header>

<div class="admin-dashboard-grid">
    <section class="admin-module" aria-labelledby="dashboard-nutrition">
        <header class="admin-module-header">
            <span class="tile-icon"><?= icon('leaf', 24) ?></span>
            <h2 id="dashboard-nutrition">Nutrition</h2>
        </header>
        <ul class="admin-module-links">
            <?php foreach ($collections as $key => $meta): ?>
                <li>
                    <a class="admin-module-row" href="<?= e(route('admin-' . $key)) ?>">
                        <span class="nav-symbol"><?= icon($meta['icon'], 19) ?></span>
                        <strong><?= e($meta['title']) ?></strong>
                        <span class="count"><?= e($counts[$key]) ?> fiche<?= $counts[$key] > 1 ? 's' : '' ?></span>
                        <?= icon('chevron', 15) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="admin-module-actions">
            <a class="button button-primary" href="<?= e(route('regimes-ajouter')) ?>"><?= icon('plus', 17) ?> Ajouter un régime</a>
            <a class="button button-secondary" href="<?= e(route('objectifs-ajouter')) ?>"><?= icon('plus', 17) ?> Ajouter un objectif</a>
        </div>
    </section>

    <section class="admin-module" aria-labelledby="dashboard-events">
        <header class="admin-module-header">
            <span class="tile-icon objectifs"><?= icon('calendar', 24) ?></span>
            <h2 id="dashboard-events">Événements</h2>
        </header>
        <ul class="admin-module-links">
            <?php foreach ([
                'events' => ['Événements', 'calendar', 'total'],
                'registrations' => ['Inscriptions', 'profile', 'registrations'],
                'waitlist' => ['Liste d’attente', 'users', 'waiting'],
            ] as $view => [$label, $icon, $count]): ?>
                <li>
                    <a class="admin-module-row" href="<?= e(route('admin-evenements', ['vue' => $view])) ?>">
                        <span class="nav-symbol"><?= icon($icon, 19) ?></span>
                        <strong><?= e($label) ?></strong>
                        <?php if ($eventOverview !== null): ?>
                            <span class="count"><?= e($eventOverview['counts'][$count]) ?></span>
                        <?php endif; ?>
                        <?= icon('chevron', 15) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($eventOverview === null): ?>
            <p class="admin-module-note">Les compteurs sont indisponibles. Vérifiez que la base Événements est installée.</p>
        <?php else: ?>
            <div class="admin-module-actions">
                <a class="button button-primary" href="<?= e(route('admin-evenements', ['vue' => 'events', 'action' => 'creer'])) ?>"><?= icon('plus', 17) ?> Créer un événement</a>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="admin-dashboard-grid admin-dashboard-recent">
    <section class="recent-panel" aria-labelledby="dashboard-recent">
        <h2 id="dashboard-recent"><?= icon('leaf', 17) ?> Dernières fiches nutritionnelles</h2>
        <?php if ($latest['regimes'] === [] && $latest['objectifs'] === []): ?>
            <p class="recent-empty">Aucune fiche publiée.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($latest as $key => $records): ?>
                    <?php foreach (array_slice($records, 0, 2) as $record): ?>
                        <li><a href="<?= e(route($key . '-modifier', ['id' => $record['id']])) ?>">
                            <span><?= e($record['nom']) ?></span><?= icon('chevron', 16) ?>
                        </a></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="recent-panel" aria-labelledby="dashboard-next">
        <h2 id="dashboard-next"><?= icon('calendar', 17) ?> Prochains événements</h2>
        <?php if ($eventOverview === null): ?>
            <p class="recent-empty">Événements indisponibles.</p>
        <?php elseif ($eventOverview['nextEvents'] === []): ?>
            <p class="recent-empty">Aucun événement à venir.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($eventOverview['nextEvents'] as $event): ?>
                    <li><a href="<?= e(route('admin-evenements', ['vue' => 'events', 'modifier' => $event['id']])) ?>">
                        <span><?= e($event['titre']) ?></span>
                        <time datetime="<?= e($event['date'] . 'T' . substr($event['heure'], 0, 5)) ?>"><?= e((new DateTimeImmutable($event['date']))->format('d/m/Y')) ?></time>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
