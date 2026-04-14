<?php
/**
 * app/Views/admin/emprunts/index.php
 * Gestion des emprunts (Admin)
 */
?>

<div class="admin-container">
    <header class="admin-header">
        <div>
            <h1 class="admin-title">Gestion des emprunts</h1>
            <p class="admin-subtitle">Suivi et contrôle de l'activité de prêt.</p>
            <div class="admin-header__actions">
                <a href="<?= APP_URL ?>/admin/export/emprunts" class="btn btn--outline btn--sm" target="_blank">
                    📊 Exporter Historique (CSV)
                </a>
            </div>
    </header>

    <!-- Statistiques -->
    <div class="stats-grid mb-8">
        <div class="stats-card card">
            <div class="stats-card__icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">⏳</div>
            <div class="stats-card__info">
                <span class="stats-card__label">Demandes en attente</span>
                <span class="stats-card__value">
                    <?= $stats['en_attente'] ?>
                </span>
            </div>
        </div>
        <div class="stats-card card">
            <div class="stats-card__icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">📖</div>
            <div class="stats-card__info">
                <span class="stats-card__label">Emprunts en cours</span>
                <span class="stats-card__value">
                    <?= $stats['actifs'] ?>
                </span>
            </div>
        </div>
        <div class="stats-card card">
            <div class="stats-card__icon" style="background: rgba(239, 68, 68, 0.1); color: #ef4444;">⚠️</div>
            <div class="stats-card__info">
                <span class="stats-card__label">En retard</span>
                <span class="stats-card__value">
                    <?= $stats['retards'] ?>
                </span>
            </div>
        </div>
        <div class="stats-card card stats-card--large">
            <h3 class="stats-card__title">🔥 Livres les plus empruntés</h3>
            <ul class="stats-list">
                <?php foreach ($stats['top_livres'] as $book): ?>
                    <li>
                        <span class="stats-list__name">
                            <?= e($book['titre']) ?>
                        </span>
                        <span class="stats-list__count">
                            <?= $book['total'] ?> prêts
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Filtres et Recherche -->
    <div class="admin-actions card mb-8">
        <form action="<?= APP_URL ?>/admin/emprunts" method="GET" class="search-form-admin">
            <div class="search-group">
                <input type="text" name="q" value="<?= e($filters['q']) ?>"
                    placeholder="Rechercher un livre ou un utilisateur..." class="form-control">
                <button type="submit" class="btn btn--primary">Rechercher</button>
            </div>
            <div class="filter-group mt-4">
                <a href="<?= APP_URL ?>/admin/emprunts"
                    class="btn btn--sm <?= empty($filters['statut']) ? 'btn--primary' : 'btn--outline' ?>">Tous</a>
                <a href="<?= APP_URL ?>/admin/emprunts?statut=en_attente"
                    class="btn btn--sm <?= $filters['statut'] === 'en_attente' ? 'btn--primary' : 'btn--outline' ?>">En
                    attente</a>
                <a href="<?= APP_URL ?>/admin/emprunts?statut=en_cours"
                    class="btn btn--sm <?= $filters['statut'] === 'en_cours' ? 'btn--primary' : 'btn--outline' ?>">En
                    cours</a>
                <a href="<?= APP_URL ?>/admin/emprunts?statut=en_retard"
                    class="btn btn--sm <?= $filters['statut'] === 'en_retard' ? 'btn--primary' : 'btn--outline' ?>">En
                    retard</a>
                <a href="<?= APP_URL ?>/admin/emprunts?statut=rendu"
                    class="btn btn--sm <?= $filters['statut'] === 'rendu' ? 'btn--primary' : 'btn--outline' ?>">Rendus</a>
                <a href="<?= APP_URL ?>/admin/emprunts?statut=refuse"
                    class="btn btn--sm <?= $filters['statut'] === 'refuse' ? 'btn--primary' : 'btn--outline' ?>">Refusés</a>
            </div>
        </form>
    </div>

    <!-- Liste des emprunts -->
    <div class="table-container card overflow-x-auto">
        <table class="table w-full data-table">
            <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Livre</th>
                    <th>Date emprunt</th>
                    <th>Date prévue</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($emprunts)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-8">Aucun emprunt trouvé.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($emprunts as $e): ?>
                        <tr>
                            <td>
                                <strong>
                                    <?= e($e['prenom']) ?>
                                    <?= e($e['nom']) ?>
                                </strong><br>
                                <small class="text-muted">
                                    <?= e($e['email']) ?>
                                </small>
                            </td>
                            <td>
                                <?= e($e['titre']) ?>
                            </td>
                            <td>
                                <?= date('d/m/Y', strtotime($e['date_emprunt'])) ?>
                            </td>
                            <td>
                                <?php
                                $prevue = strtotime($e['date_retour_prevue']);
                                $isOverdue = !in_array($e['statut'], ['rendu', 'refuse', 'en_attente']) && $prevue < time();
                                ?>
                                <span class="<?= $isOverdue ? 'text-danger font-bold' : '' ?>">
                                    <?= date('d/m/Y', $prevue) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $s = strtolower(trim($e['statut']));
                                if ($s === 'rendu'):
                                    ?>
                                    <span class="badge badge--success">Rendu</span>
                                <?php elseif ($s === 'refuse'): ?>
                                    <span class="badge badge--danger">Refusé</span>
                                <?php elseif ($s === 'en_attente'): ?>
                                    <span class="badge badge--warning">En attente</span>
                                <?php elseif ($isOverdue): ?>
                                    <span class="badge badge--danger">En retard</span>
                                <?php else: ?>
                                    <span class="badge badge--primary"><?= $s === 'en_cours' ? 'En cours' : e($s) ?></span>
                                <?php endif; ?>
                            </td>
                             <td class="admin-actions-cell">
                                <div class="admin-actions-wrap">
                                    <?php
                                    $s = strtolower(trim($e['statut']));
                                    if ($s === 'en_attente'):
                                        ?>
                                        <!-- Valider l'emprunt -->
                                        <form action="<?= APP_URL ?>/admin/emprunts/<?= $e['id'] ?>/valider" method="POST"
                                            class="inline-form">
                                            <?= csrfField() ?>
                                            <button type="submit" class="btn btn--icon btn--primary"
                                                title="Valider l'emprunt">✔️</button>
                                        </form>

                                        <!-- Refuser l'emprunt -->
                                        <form action="<?= APP_URL ?>/admin/emprunts/<?= $e['id'] ?>/refuser" method="POST"
                                            class="inline-form">
                                            <?= csrfField() ?>
                                            <button type="submit" class="btn btn--icon btn--danger" title="Refuser l'emprunt">❌</button>
                                        </form>
                                    <?php elseif ($s === 'en_cours' || $s === 'en_retard'): ?>
                                        <!-- Forcer le retour -->
                                        <form action="<?= APP_URL ?>/admin/emprunts/<?= $e['id'] ?>/retour" method="POST"
                                            class="inline-form">
                                            <?= csrfField() ?>
                                            <button type="submit" class="btn btn--icon btn--success"
                                                title="Forcer le retour">📥</button>
                                        </form>

                                        <!-- Prolongation -->
                                        <button type="button" class="btn btn--icon btn--warning" onclick="showProlongModal(<?= $e['id'] ?>)"
                                            title="Prolonger">⏰</button>
                                    <?php elseif ($s === 'rendu'): ?>
                                        <small class="text-muted">Rendu le
                                            <?= date('d/m/Y', strtotime($e['date_retour_effective'])) ?></small>
                                    <?php elseif ($s === 'refuse'): ?>
                                        <small class="text-danger">Demande refusée</small>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Prolongation -->
<div id="prolongModal" class="modal">
    <div class="modal-content card">
        <h2 class="modal-title">Prolonger l'emprunt</h2>
        <form id="prolongForm" action="" method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="days">Nombre de jours à ajouter :</label>
                <select name="days" id="days" class="form-control">
                    <option value="7">7 jours (1 semaine)</option>
                    <option value="14">14 jours (2 semaines)</option>
                    <option value="30">30 jours (1 mois)</option>
                </select>
            </div>
            <div class="modal-actions mt-6">
                <button type="button" class="btn btn--outline" onclick="closeProlongModal()">Annuler</button>
                <button type="submit" class="btn btn--primary">Confirmer</button>
            </div>
        </form>
    </div>
</div>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.5rem;
    }

    .stats-card {
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
    }

    .stats-card--large {
        flex-direction: column;
        align-items: flex-start;
        grid-column: span 2;
    }

    .stats-card__icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }

    .stats-card__label {
        display: block;
        color: var(--color-text-muted);
        font-size: 0.9rem;
    }

    .stats-card__value {
        display: block;
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--color-primary);
    }

    .stats-list {
        width: 100%;
        list-style: none;
        padding: 0;
        margin: 1rem 0 0 0;
    }

    .stats-list li {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
        border-bottom: 1px solid var(--color-border);
    }

    .stats-list li:last-child {
        border: none;
    }

    .stats-list__count {
        font-weight: 600;
        color: var(--color-accent);
    }

    .search-form-admin {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .search-group {
        display: flex;
        gap: 1rem;
    }

    .search-group .form-control {
        flex: 1;
    }

    .admin-table tbody td {
        vertical-align: middle;
    }

    .admin-actions-wrap {
        display: flex;
        gap: 0.5rem;
        align-items: center;
        justify-content: flex-start;
    }

    .inline-form {
        display: inline-flex;
        margin: 0;
        padding: 0;
    }

    .text-danger {
        color: #dc2626;
    }

    .font-bold {
        font-weight: 700;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(4px);
    }

    .modal-content {
        width: 90%;
        max-width: 400px;
        padding: 2rem;
    }

    @media (max-width: 768px) {
        .stats-card--large {
            grid-column: span 1;
        }

        .search-group {
            flex-direction: column;
        }
    }
</style>

<script>
    function showProlongModal(id) {
        const modal = document.getElementById('prolongModal');
        const form = document.getElementById('prolongForm');
        form.action = '<?= APP_URL ?>/admin/emprunts/' + id + '/prolonger';
        modal.style.display = 'flex';
    }

    function closeProlongModal() {
        document.getElementById('prolongModal').style.display = 'none';
    }

    window.onclick = function (event) {
        const modal = document.getElementById('prolongModal');
        if (event.target == modal) {
            closeProlongModal();
        }
    }
</script>