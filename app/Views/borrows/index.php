<?php
/**
 * app/Views/borrows/index.php
 * Page des emprunts de l'utilisateur
 */
?>

<section class="section borrows">
    <div class="container">
        <header class="section__header">
            <h1 class="section__title">Mes emprunts</h1>
            <p class="section__subtitle">Gérez vos lectures en cours et consultez votre historique.</p>
        </header>

        <!-- Emprunts actifs -->
        <div class="borrows__section">
            <h2 class="borrows__title-group">📖 Lectures en cours</h2>
            <?php if (empty($active)): ?>
                <div class="empty-state card">
                    <p>Vous n'avez aucun livre en cours d'emprunt.</p>
                    <a href="<?= APP_URL ?>/livres" class="btn btn--primary mt-4">Parcourir le catalogue</a>
                </div>
            <?php else: ?>
                <div class="borrows__grid">
                    <?php foreach ($active as $b): ?>
                        <?php
                        $isOverdue = $b['jours_restants'] < 0;
                        $isUrgent = !$isOverdue && $b['jours_restants'] <= 3;
                        $statusClass = $isOverdue ? 'status--danger' : ($isUrgent ? 'status--warning' : 'status--success');
                        ?>
                        <article class="borrow-card card">
                            <div class="borrow-card__content">
                                <div class="borrow-card__img">
                                    <img src="<?= $b['couverture'] ? APP_URL . $b['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                        alt="">
                                </div>
                                <div class="borrow-card__info">
                                    <h3 class="borrow-card__book-title">
                                        <?= e($b['titre']) ?>
                                    </h3>
                                    <p class="borrow-card__date">Emprunté le :
                                        <?= date('d/m/Y', strtotime($b['date_emprunt'])) ?>
                                    </p>

                                    <div class="borrow-card__status <?= $statusClass ?>">
                                        <?php if ($b['statut'] === 'en_attente'): ?>
                                            ⌛ En attente de validation
                                        <?php elseif ($b['statut'] === 'retour_demande'): ?>
                                            📦 Retour en attente de validation par l'admin
                                        <?php elseif ($isOverdue): ?>
                                            ⚠️ En retard de
                                            <?= abs($b['jours_restants']) ?> jour(s)
                                        <?php elseif ($isUrgent): ?>
                                            ⏳ À rendre dans
                                            <?= $b['jours_restants'] ?> jour(s)
                                        <?php else: ?>
                                            ✅ Retour prévu le
                                            <?= date('d/m/Y', strtotime($b['date_retour_prevue'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="borrow-card__actions">
                                <?php if ($b['statut'] === 'en_attente'): ?>
                                    <button class="btn btn--outline btn--full" disabled>Demande en cours...</button>
                                <?php elseif ($b['statut'] === 'retour_demande'): ?>
                                    <button class="btn btn--outline btn--full" disabled>Retour en attente de validation...</button>
                                <?php else: ?>
                                    <form action="<?= APP_URL ?>/emprunts/<?= $b['id'] ?>/retour" method="POST"
                                        onsubmit="return confirm('Confirmer le retour de ce livre ?')">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn--outline btn--full">Retourner le livre</button>
                                    </form>
                                <?php endif; ?>
                                <a href="<?= APP_URL ?>/emprunts/<?= $b['id'] ?>/recu"
                                    class="btn btn--link btn--sm mt-2 btn--block" target="_blank">
                                    🖨️ Reçu (PDF)
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Historique -->
        <div class="borrows__section mt-12">
            <h2 class="borrows__title-group">📜 Historique</h2>
            <div class="history-table-wrapper card">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th class="hide-mobile">Date Emprunt</th>
                            <th>Date Retour</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-8">Aucun historique disponible.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><strong><?= e($h['titre']) ?></strong></td>
                                    <td class="hide-mobile">
                                        <?= date('d/m/Y', strtotime($h['date_emprunt'])) ?>
                                    </td>
                                    <td>
                                        <?= $h['date_retour_effective'] ? date('d/m/Y', strtotime($h['date_retour_effective'])) : '—' ?>
                                    </td>
                                    <td>
                                        <?php if ($h['statut'] === 'refuse'): ?>
                                            <span class="badge badge--danger">Refusée</span>
                                        <?php else: ?>
                                            <span class="badge badge--success">Rendu</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<style>
    .borrows__title-group {
        font-size: 1.5rem;
        margin-bottom: 2rem;
        color: var(--color-primary);
        border-left: 4px solid var(--color-accent);
        padding-left: 1rem;
    }

    .borrows__grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 2rem;
    }

    .borrow-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 1.5rem;
        transition: transform 0.3s ease;
    }

    .borrow-card:hover {
        transform: translateY(-5px);
    }

    .borrow-card__content {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .borrow-card__img {
        width: 100px;
        flex-shrink: 0;
    }

    .borrow-card__img img {
        width: 100%;
        height: 140px;
        object-fit: cover;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-md);
    }

    .borrow-card__info {
        flex: 1;
    }

    .borrow-card__book-title {
        font-size: 1.1rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        color: var(--color-text);
    }

    .borrow-card__date {
        font-size: 0.85rem;
        color: var(--color-text-muted);
        margin-bottom: 1rem;
    }

    .borrow-card__status {
        font-size: 0.9rem;
        font-weight: 600;
        padding: 0.5rem 0.75rem;
        border-radius: var(--radius-sm);
        display: inline-block;
    }

    .status--success {
        background: rgba(16, 185, 129, 0.1);
        color: #059669;
    }

    .status--warning {
        background: rgba(245, 158, 11, 0.1);
        color: #d97706;
    }

    .status--danger {
        background: rgba(239, 68, 68, 0.1);
        color: #dc2626;
    }

    /* History Table */
    .history-table-wrapper {
        overflow-x: auto;
    }

    .history-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .history-table th {
        padding: 1.25rem 1.5rem;
        background: var(--color-bg-alt);
        color: var(--color-text-muted);
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .history-table td {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--color-border);
    }

    .badge--success {
        background: #d1fae5;
        color: #065f46;
        padding: 0.25rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .mt-12 {
        margin-top: 3rem;
    }

    .btn--full {
        width: 100%;
    }

    @media (max-width: 640px) {
        .borrows__grid {
            grid-template-columns: 1fr;
        }

        .hide-mobile {
            display: none;
        }
    }
</style>