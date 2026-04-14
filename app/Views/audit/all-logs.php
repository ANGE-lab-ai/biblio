<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">🔍 Tous les logs</h1>
            <p class="text-muted"><strong><?= htmlspecialchars((string)$total) ?></strong> événements enregistrés</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= APP_URL ?>/admin/audit/export" class="btn btn-outline-success btn-sm" target="_blank">
                <i class="bi bi-download"></i> Export
            </a>
            <a href="<?= APP_URL ?>/admin" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-house"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-3">
                <div class="col-12 col-md-5">
                    <label for="action" class="form-label small fw-600">Action</label>
                    <select name="action" id="action" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        <?php foreach (array_slice($stats, 0, 10) as $stat): ?>
                            <option value="<?= htmlspecialchars($stat['action']) ?>" <?= $actionFilter === $stat['action'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($stat['action']) ?> (<?= $stat['count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-5">
                    <label for="user" class="form-label small fw-600">Utilisateur</label>
                    <select name="user" id="user" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <?php foreach ($utilisateurs as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $userFilter == $u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-search"></i> Filtrer
                    </button>
                    <a href="/admin/audit" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau -->
    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucun log trouvé.
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Action</th>
                            <th>Utilisateur</th>
                            <th>Contexte</th>
                            <th class="pe-3">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="border-bottom-light">
                                <td class="ps-3 text-muted" nowrap>
                                    <?= date('d/m H:i', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <span class="badge" style="background-color: <?= getActionColor($log['action']) ?>; font-size: 0.75rem;">
                                        <?= htmlspecialchars(substr($log['action'], 0, 15)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($log['utilisateur_id']): ?>
                                        <a href="/admin/audit/utilisateur/<?= $log['utilisateur_id'] ?>" class="link-primary text-decoration-none small">
                                            <?= htmlspecialchars(substr($log['nom'] ?? '', 0, 20)) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary small">Anonyme</span>
                                    <?php endif; ?>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars(substr($log['contexte'] ?? '', 0, 50)) ?></small></td>
                                <td class="pe-3"><code class="small"><?= htmlspecialchars($log['ip_address']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vue Mobile -->
        <div class="d-lg-none">
            <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($logs, 0, 20) as $log): ?>
                    <div class="card border-0 shadow-sm rounded-2 overflow-hidden">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge" style="background-color: <?= getActionColor($log['action']) ?>; font-size: 0.75rem;">
                                    <?= htmlspecialchars(substr($log['action'], 0, 12)) ?>
                                </span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <p class="mb-2 small">
                                <strong>
                                    <?php if ($log['utilisateur_id']): ?>
                                        <?= htmlspecialchars($log['nom'] ?? 'Inconnu') ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Anonyme</span>
                                    <?php endif; ?>
                                </strong>
                            </p>
                            <p class="mb-2 small text-muted"><?= htmlspecialchars($log['contexte'] ?? '') ?></p>
                            <code class="small text-secondary">→ <?= htmlspecialchars($log['ip_address']) ?></code>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="text-center text-muted small mt-3">Affichage limité à 20 lignes sur mobile.</p>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination" class="mt-4">
                <ul class="pagination pagination-sm justify-content-center flex-wrap">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=1<?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">Première</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">← Précédent</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">Suivant →</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $pages ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">Dernière</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Raccourcis -->
    <div class="row g-3 mt-5 ps-2 ps-md-0">
        <div class="col-6 col-md-3">
            <a href="<?= APP_URL ?>/admin/audit/connexions" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.6rem;">🔐</div>
                    <h6 class="small fw-600 mt-2">Connexions</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= APP_URL ?>/admin/audit/actions" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.6rem;">✏️</div>
                    <h6 class="small fw-600 mt-2">CRUD</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= APP_URL ?>/admin/audit/sensibles" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.6rem;">⚠️</div>
                    <h6 class="small fw-600 mt-2">Sensibles</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= APP_URL ?>/admin/audit/utilisateurs" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.6rem;">👥</div>
                    <h6 class="small fw-600 mt-2">Utilisateurs</h6>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
    .border-bottom-light { border-bottom: 1px solid #f0f0f0 !important; }
    
    /* Force proper display of responsive elements */
    @media (min-width: 992px) {
        .d-lg-none { display: none !important; }
    }
    @media (max-width: 991px) {
        .d-none.d-lg-block { display: none !important; }
    }
    
    @media (max-width: 576px) {
        h1 { font-size: 1.5rem; }
    }
</style>

<?php
/**
 * Retourne une couleur selon le type d'action
 */
function getActionColor(string $action): string
{
    $colors = [
        'login_success' => '#28a745',
        'login_failed' => '#dc3545',
        'logout' => '#6c757d',
        'login_blocked' => '#dc3545',
        'login_inactive' => '#ffc107',
        'book_created' => '#007bff',
        'book_updated' => '#17a2b8',
        'book_deleted' => '#dc3545',
        'book_requested' => '#ffc107',
        'borrow_validated' => '#28a745',
        'borrow_refused' => '#dc3545',
        'category_created' => '#007bff',
        'category_updated' => '#17a2b8',
        'category_deleted' => '#dc3545',
        'ebook_read' => '#9b59b6',
        'review_created' => '#007bff',
        'review_deleted' => '#dc3545',
    ];

    return $colors[$action] ?? '#6c757d';
}

/**
 * Retourne le nom du navigateur
 */
function getBrowserName(string $userAgent): string
{
    if (strpos($userAgent, 'Firefox') !== false) {
        return 'Firefox';
    } elseif (strpos($userAgent, 'Chrome') !== false || strpos($userAgent, 'Chromium') !== false) {
        return 'Chrome';
    } elseif (strpos($userAgent, 'Safari') !== false) {
        return 'Safari';
    } elseif (strpos($userAgent, 'Edge') !== false) {
        return 'Edge';
    } elseif (strpos($userAgent, 'Opera') !== false) {
        return 'Opera';
    }
    return 'Inconnu';
}

/**
 * Retourne la classe CSS pour la ligne
 */
function getLogRowClass(string $action): string
{
    if (str_starts_with($action, 'login')) {
        return 'table-light';
    } elseif (str_ends_with($action, '_deleted')) {
        return 'table-danger';
    } elseif (str_ends_with($action, '_created')) {
        return 'table-success';
    } elseif (str_ends_with($action, '_updated')) {
        return 'table-info';
    }
    return '';
}
?>
