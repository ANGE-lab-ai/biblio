<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="mb-4">
        <h1 class="h2 mb-2">📋 Mon historique</h1>
        <p class="text-muted">Toutes vos actions enregistrées</p>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge bg-light text-dark">
                <i class="bi bi-list-check"></i> <?= htmlspecialchars((string)$total) ?> actions
            </span>
            <?php if ($isAdmin): ?>
                <a href="/admin/audit" class="link-primary text-decoration-none small">
                    <i class="bi bi-graph-up"></i> Voir l'audit global →
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucune action enregistrée pour le moment.
        </div>
    <?php else: ?>
        <!-- Vue Desktop: Tableau -->
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Action</th>
                            <th>Contexte</th>
                            <th class="pe-3">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="border-bottom-light">
                                <td class="ps-3 small text-muted" nowrap>
                                    <?= date('d/m à H:i', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <span class="badge" style="background-color: <?= getActionColor($log['action']) ?>; font-size: 0.8rem;">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(substr($log['contexte'] ?? '', 0, 80)) ?>
                                    </small>
                                </td>
                                <td class="pe-3 text-muted" nowrap>
                                    <code class="small"><?= htmlspecialchars($log['ip_address']) ?></code>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vue Mobile: Cartes -->
        <div class="d-lg-none">
            <div class="d-flex flex-column gap-2">
                <?php foreach ($logs as $log): ?>
                    <div class="card border-0 shadow-sm rounded-2">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge" style="background-color: <?= getActionColor($log['action']) ?>; font-size: 0.75rem;">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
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
                            <a class="page-link" href="?page=1">Première</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>">← Prev</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>">Next →</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $pages ?>">Dernière</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Raccourcis -->
    <div class="row g-3 mt-5">
        <div class="col-6 col-md-4">
            <a href="/audit/mes-connexions" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3 transition">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.8rem; margin-bottom: 0.5rem;">🔐</div>
                    <h6 class="small fw-600">Connexions</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <a href="/audit/mes-actions" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3 transition">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.8rem; margin-bottom: 0.5rem;">✏️</div>
                    <h6 class="small fw-600">Modifications</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <a href="/profil" class="card shadow-sm border-0 text-decoration-none text-dark h-100 rounded-3 transition">
                <div class="card-body text-center py-4">
                    <div style="font-size: 1.8rem; margin-bottom: 0.5rem;">👤</div>
                    <h6 class="small fw-600">Profil</h6>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
    .border-bottom-light { border-bottom: 1px solid #f0f0f0 !important; }
    .transition { transition: transform 0.2s, box-shadow 0.2s; }
    .transition:hover { transform: translateY(-4px); box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important; }
    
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
        'login_success' => '#28a745',      // vert
        'login_failed' => '#dc3545',        // rouge
        'logout' => '#6c757d',              // gris
        'login_blocked' => '#dc3545',       // rouge
        'login_inactive' => '#ffc107',      // jaune
        'book_created' => '#007bff',        // bleu
        'book_updated' => '#17a2b8',        // cyan
        'book_deleted' => '#dc3545',        // rouge
        'book_requested' => '#ffc107',      // jaune
        'borrow_validated' => '#28a745',    // vert
        'borrow_refused' => '#dc3545',      // rouge
        'category_created' => '#007bff',    // bleu
        'category_updated' => '#17a2b8',    // cyan
        'category_deleted' => '#dc3545',    // rouge
        'ebook_read' => '#9b59b6',          // violet
    ];

    return $colors[$action] ?? '#6c757d';
}
?>
