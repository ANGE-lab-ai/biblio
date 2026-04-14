<?php
/**
 * app/Views/admin/dashboard.php
 * Tableau de bord administrateur avec Analytics (Chart.js)
 */
?>

<div class="admin-container">
    <header class="admin-header">
        <h1 class="admin-title">Tableau de bord</h1>
        <div class="admin-header__actions">
            <form method="POST" action="<?= APP_URL ?>/admin/clear-cache" style="display: inline;">
                <?= csrfField() ?>
                <button type="submit" class="btn btn--outline btn--sm" title="Vidange du cache des statistiques">
                    🔄 Vider le cache
                </button>
            </form>
        </div>
    </header>

    <!-- Alerte pour les retours en attente -->
    <?php if ($pendingReturnsCount > 0): ?>
        <div class="alert alert--warning card mb-6 flex items-center gap-3" style="background: #fef3c7; border-color: #fcd34d; padding: 16px; border-left: 4px solid #f59e0b;">
            <span style="font-size: 24px;">📦</span>
            <div>
                <strong><?= $pendingReturnsCount ?> retour<?= $pendingReturnsCount > 1 ? 's' : '' ?> à valider</strong>
                <p style="margin: 4px 0 0 0; font-size: 14px; color: #92400e;">
                    Des utilisateurs demandent la validation de retours de livres.
                    <a href="<?= APP_URL ?>/admin/emprunts/pending-returns" style="color: #b45309; font-weight: 500;">Voir les détails →</a>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Widgets Statistiques -->
    <div class="admin-stats-grid"
        style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card card">
            <div class="stat-card__icon">📚</div>
            <div class="stat-card__content">
                <span class="stat-card__label">Total livres</span>
                <span class="stat-card__value"><?= $stats['total_livres'] ?></span>
            </div>
        </div>
        <div class="stat-card card">
            <div class="stat-card__icon">👥</div>
            <div class="stat-card__content">
                <span class="stat-card__label">Utilisateurs</span>
                <span class="stat-card__value"><?= $stats['total_utilisateurs'] ?></span>
            </div>
        </div>
        <div class="stat-card card">
            <div class="stat-card__icon">🔄</div>
            <div class="stat-card__content">
                <span class="stat-card__label">Emprunts totaux</span>
                <span class="stat-card__value"><?= $stats['total_emprunts'] ?></span>
            </div>
        </div>
        <div class="stat-card card" style="border-left: 4px solid var(--color-danger);">
            <div class="stat-card__icon">⚠️</div>
            <div class="stat-card__content">
                <span class="stat-card__label">Retards actuels</span>
                <span class="stat-card__value" style="color: var(--color-danger);"><?= $stats['total_retards'] ?></span>
            </div>
        </div>
    </div>

    <div class="admin-dashboard-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">

        <!-- Analyse Graphique -->
        <div class="dashboard-charts">
            <div class="card mb-8">
                <h3 class="card__title">Popularité des catégories</h3>
                <div style="height: 300px; position: relative;">
                    <canvas id="categoriesChart"></canvas>
                </div>
            </div>

            <div class="card">
                <h3 class="card__title">Top 5 des livres les plus empruntés</h3>
                <div style="height: 300px; position: relative;">
                    <canvas id="booksChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Sidebar : Activité & Liens -->
        <aside class="dashboard-sidebar">
            <div class="card mb-8">
                <h3 class="card__title">Liens rapides</h3>
                <div class="admin-shortcuts"
                    style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 1rem;">
                    <a href="<?= APP_URL ?>/admin/livres" class="btn btn--primary btn--sm"
                        style="grid-column: span 2;">📖 Gestion livres</a>
                    <a href="<?= APP_URL ?>/admin/validations" class="btn btn--warning btn--sm flex items-center justify-center gap-2"
                        style="grid-column: span 2;">
                        ⚖️ Centre de validation
                        <?php if (!empty($pending_validations_count) && $pending_validations_count > 0): ?>
                            <span class="badge badge--dark" style="background: rgba(0,0,0,0.2); color: inherit; padding: 2px 8px; border-radius: 10px; font-size: 0.75rem;">
                                <?= $pending_validations_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= APP_URL ?>/admin/livres/creer" class="btn btn--outline btn--sm">➕ Nouveau livre</a>
                    <a href="<?= APP_URL ?>/admin/profiles" class="btn btn--outline btn--sm">🔐 Profils autorisés</a>
                    <a href="<?= APP_URL ?>/admin/emprunts" class="btn btn--outline btn--sm">⏳ Gestion emprunts</a>
                    <a href="<?= APP_URL ?>/admin/categories" class="btn btn--outline btn--sm">🏷️ Catégories</a>
                    <a href="<?= APP_URL ?>/admin/utilisateurs" class="btn btn--outline btn--sm">👥 Utilisateurs</a>
                    <a href="<?= APP_URL ?>/admin/auteurs" class="btn btn--outline btn--sm">✍️ Auteurs</a>
                    <a href="<?= APP_URL ?>/admin/avis" class="btn btn--outline btn--sm">💬 Modérer avis</a>
                </div>
            </div>

            <div class="card mb-8">
                <h3 class="card__title">🔍 Audit et sécurité</h3>
                <div class="admin-shortcuts"
                    style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 1rem;">
                    <a href="<?= APP_URL ?>/admin/audit" class="btn btn--primary btn--sm"
                        style="grid-column: span 2;">📊 Tous les logs</a>
                    <a href="<?= APP_URL ?>/admin/audit/connexions" class="btn btn--outline btn--sm">🔐 Connexions</a>
                    <a href="<?= APP_URL ?>/admin/audit/actions" class="btn btn--outline btn--sm">✏️ Modifications</a>
                    <a href="<?= APP_URL ?>/admin/audit/sensibles" class="btn btn--outline btn--sm">⚠️ Actions sensibles</a>
                    <a href="<?= APP_URL ?>/admin/audit/export" class="btn btn--outline btn--sm" target="_blank">📥 Export CSV</a>
                </div>
            </div>

            <div class="card">
                <h3 class="card__title">Activité récente</h3>
                <div class="activity-feed mt-4">
                    <?php foreach ($recentActivity as $act): ?>
                        <?php
                        $nom = htmlspecialchars($act['user_prenom'] . ' ' . $act['user_nom']);
                        $titre = htmlspecialchars($act['livre_titre']);
                        $date = date('d/m/Y à H\hi', strtotime($act['updated_at']));

                        if ($act['statut'] === 'en_attente') {
                            $icon = '📩';
                            $message = "<strong>$nom</strong> a fait une demande d'emprunt de <em>« $titre »</em>";
                            $dateLabel = 'le ' . date('d/m/Y à H\hi', strtotime($act['created_at']));
                            $badgeClass = 'badge--warning';
                        } elseif ($act['statut'] === 'refuse') {
                            $icon = '❌';
                            $message = "La demande de <strong>$nom</strong> pour <em>« $titre »</em> a été <strong>refusée</strong>";
                            $dateLabel = 'le ' . $date;
                            $badgeClass = 'badge--danger';
                        } else {
                            // en_cours, en_retard, rendu
                            $icon = '✅';
                            $message = "La demande de <strong>$nom</strong> pour <em>« $titre »</em> a été <strong>acceptée</strong>";
                            $dateLabel = 'le ' . $date;
                            $badgeClass = 'badge--success';
                        }
                        ?>
                        <div class="activity-item"
                            style="padding: 0.75rem 0; border-bottom: 1px solid var(--color-border); font-size: 0.85rem;">
                            <div style="display:flex; gap: 0.5rem; align-items: flex-start;">
                                <span style="font-size: 1.1rem; flex-shrink:0;"><?= $icon ?></span>
                                <div>
                                    <p style="margin: 0 0 0.2rem;"><?= $message ?></p>
                                    <small class="text-muted"><?= $dateLabel ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= APP_URL ?>/admin/emprunts" class="btn btn--link btn--sm btn--block mt-4">Voir tout
                    l'historique</a>
            </div>
        </aside>
    </div>
</div>

<!-- Scripts Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Configuration Chart.js
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#64748b';

        // 1. Graphique catégories (Doughnut)
        const catCtx = document.getElementById('categoriesChart').getContext('2d');
        const categoriesData = <?= json_encode($popularCategories) ?>;

        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: categoriesData.map(d => d.label),
                datasets: [{
                    data: categoriesData.map(d => d.value),
                    backgroundColor: [
                        '#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right' }
                }
            }
        });

        // 2. Graphique livres (Barres horizontales)
        const bookCtx = document.getElementById('booksChart').getContext('2d');
        const booksData = <?= json_encode($popularBooks) ?>;

        new Chart(bookCtx, {
            type: 'bar',
            data: {
                labels: booksData.map(d => d.label),
                datasets: [{
                    label: 'Nombre d\'emprunts',
                    data: booksData.map(d => d.value),
                    backgroundColor: [
                        '#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'
                    ],
                    borderRadius: 4
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { beginAtZero: true, grid: { display: false } },
                    y: { grid: { display: false } }
                }
            }
        });
    });
</script>

<style>
    .stat-card {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        padding: 1.5rem;
    }

    .stat-card__icon {
        font-size: 2.5rem;
        background: var(--color-bg-alt);
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: var(--radius-lg);
    }

    .stat-card__label {
        display: block;
        font-size: 0.875rem;
        color: var(--color-text-muted);
    }

    .stat-card__value {
        display: block;
        font-size: 1.5rem;
        font-weight: 700;
    }

    @media (max-width: 992px) {
        .admin-dashboard-grid {
            grid-template-columns: 1fr !important;
        }
    }
</style>