<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">✏️ Actions CRUD</h1>
            <p class="text-muted"><strong><?= htmlspecialchars((string)$total) ?></strong> modifications enregistrées</p>
        </div>
        <a href="<?= APP_URL ?>/admin/audit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>

    <!-- Filtres -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-3">
                <div class="col-12 col-md-8">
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

                <div class="col-12 col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-search"></i> Filtrer
                    </button>
                    <a href="/admin/audit/actions" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau -->
    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucune action CRUD trouvée.
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Type</th>
                            <th>Ressource</th>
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
                                    <span class="badge" style="background-color: <?= getActionColorCrud($log['action']) ?>; font-size: 0.75rem;">
                                        <?= getActionLabelCrud($log['action']) ?>
                                    </span>
                                </td>
                                <td><strong><?= htmlspecialchars(getResourceCrud($log['action'])) ?></strong></td>
                                <td>
                                    <?php if ($log['utilisateur_id']): ?>
                                        <a href="/admin/audit/utilisateur/<?= $log['utilisateur_id'] ?>" class="link-primary text-decoration-none small">
                                            <?= htmlspecialchars(substr($log['nom'] ?? '', 0, 15)) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary small">Système</span>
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
        <div class="d-lg-none mb-4">
            <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($logs, 0, 20) as $log): ?>
                    <div class="card border-0 shadow-sm rounded-2 <?= getCrudCardBg($log['action']) ?>">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge" style="background-color: <?= getActionColorCrud($log['action']) ?>; font-size: 0.75rem;">
                                    <?= getActionLabelCrud($log['action']) ?>
                                </span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <p class="mb-2 small"><strong><?= htmlspecialchars(getResourceCrud($log['action'])) ?></strong></p>
                            <p class="mb-2 small text-muted"><?= htmlspecialchars($log['contexte'] ?? '') ?></p>
                            <code class="small text-secondary">→ <?= htmlspecialchars($log['ip_address']) ?></code>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination" class="mt-4">
                <ul class="pagination pagination-sm justify-content-center flex-wrap">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=1<?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">Première</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">← Prev</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">Next →</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $pages ?><?= $userFilter ? '&user=' . urlencode($userFilter) : '' ?>">Dernière</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Statistiques -->
    <?php
    $created = array_filter($logs, fn($l) => str_ends_with($l['action'], '_created'));
    $updated = array_filter($logs, fn($l) => str_ends_with($l['action'], '_updated'));
    $deleted = array_filter($logs, fn($l) => str_ends_with($l['action'], '_deleted'));
    ?>

    <div class="row g-3 mt-4">
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-success border-2">
                <div class="card-body py-3">
                    <h4 class="text-success mb-1"><?= count($created) ?></h4>
                    <small class="text-muted">Créations</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-info border-2">
                <div class="card-body py-3">
                    <h4 class="text-info mb-1"><?= count($updated) ?></h4>
                    <small class="text-muted">Modifications</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-danger border-2">
                <div class="card-body py-3">
                    <h4 class="text-danger mb-1"><?= count($deleted) ?></h4>
                    <small class="text-muted">Suppressions</small>
                </div>
            </div>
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
function getCrudCardBg(string $action): string {
    if (str_ends_with($action, '_created')) return 'bg-success bg-opacity-5';
    if (str_ends_with($action, '_updated')) return 'bg-info bg-opacity-5';
    if (str_ends_with($action, '_deleted')) return 'bg-danger bg-opacity-5';
    return '';
}
?>

<?php
/**
 * Retourne la classe CSS pour la ligne selon l'action
 */
function getActionRowClass(string $action): string
{
    if (str_ends_with($action, '_created')) {
        return 'table-success';
    } elseif (str_ends_with($action, '_updated')) {
        return 'table-info';
    } elseif (str_ends_with($action, '_deleted')) {
        return 'table-danger';
    }
    return '';
}

/**
 * Retourne la couleur pour le badge d'action
 */
function getActionColorCrud(string $action): string
{
    if (str_ends_with($action, '_created')) {
        return '#28a745'; // vert
    } elseif (str_ends_with($action, '_updated')) {
        return '#17a2b8'; // cyan
    } elseif (str_ends_with($action, '_deleted')) {
        return '#dc3545'; // rouge
    }
    return '#6c757d';
}

/**
 * Retourne le label d'action à afficher
 */
function getActionLabelCrud(string $action): string
{
    if (str_ends_with($action, '_created')) {
        return '➕ Créé';
    } elseif (str_ends_with($action, '_updated')) {
        return '✏️ Modifié';
    } elseif (str_ends_with($action, '_deleted')) {
        return '🗑️ Supprimé';
    }
    return $action;
}

/**
 * Retourne le nom de la ressource concernée
 */
function getResourceCrud(string $action): string
{
    $names = [
        'book' => 'Livre',
        'category' => 'Catégorie',
        'author' => 'Auteur',
        'auteur' => 'Auteur',
        'utilisateur' => 'Utilisateur',
        'review' => 'Avis',
        'avis' => 'Avis',
        'borrow' => 'Emprunt',
        'emprunt' => 'Emprunt',
        'reservation' => 'Réservation',
        'favorite' => 'Favori',
    ];

    foreach ($names as $en => $fr) {
        if (str_contains($action, $en)) {
            return $fr;
        }
    }

    return ucfirst($action);
}
?>
