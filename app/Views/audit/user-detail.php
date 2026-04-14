<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">👤 Audit - <?= htmlspecialchars($user['nom']) ?></h1>
            <p class="text-muted"><strong><?= htmlspecialchars((string)$total) ?></strong> actions enregistrées</p>
        </div>
        <a href="/admin/audit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>

    <!-- Informations utilisateur -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <h5 class="mb-3 small text-uppercase text-muted">Informations générales</h5>
                    <dl class="row g-2">
                        <dt class="col-6 col-md-4 small text-muted">ID:</dt>
                        <dd class="col-6 col-md-8"><code><?= $user['id'] ?></code></dd>

                        <dt class="col-6 col-md-4 small text-muted">Nom:</dt>
                        <dd class="col-6 col-md-8"><strong><?= htmlspecialchars($user['nom']) ?></strong></dd>

                        <dt class="col-6 col-md-4 small text-muted">Email:</dt>
                        <dd class="col-6 col-md-8">
                            <a href="mailto:<?= htmlspecialchars($user['email']) ?>" class="link-primary text-decoration-none">
                                <?= htmlspecialchars($user['email']) ?>
                            </a>
                        </dd>

                        <dt class="col-6 col-md-4 small text-muted">Rôle:</dt>
                        <dd class="col-6 col-md-8">
                            <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>">
                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                            </span>
                        </dd>

                        <dt class="col-6 col-md-4 small text-muted">Statut:</dt>
                        <dd class="col-6 col-md-8">
                            <span class="badge <?= $user['est_actif'] ? 'bg-success' : 'bg-danger' ?>">
                                <?= $user['est_actif'] ? '✓ Actif' : '✗ Inactif' ?>
                            </span>
                        </dd>
                    </dl>
                </div>

                <div class="col-12 col-md-6">
                    <h5 class="mb-3 small text-uppercase text-muted">Données de sécurité</h5>
                    <dl class="row g-2">
                        <dt class="col-6 col-md-4 small text-muted">Inscrit:</dt>
                        <dd class="col-6 col-md-8"><small class="text-muted"><?= date('d/m/Y', strtotime($user['created_at'])) ?></small></dd>

                        <dt class="col-6 col-md-4 small text-muted">Dernière connexion:</dt>
                        <dd class="col-6 col-md-8"><small class="text-muted"><?= $user['dernier_connexion'] ? date('d/m/Y H:i', strtotime($user['dernier_connexion'])) : 'Jamais' ?></small></dd>

                        <dt class="col-6 col-md-4 small text-muted">Tentatives échouées:</dt>
                        <dd class="col-6 col-md-8"><strong class="<?= ($user['tentatives_echouees'] ?? 0) > 3 ? 'text-danger' : '' ?>"><?= $user['tentatives_echouees'] ?? 0 ?></strong></dd>

                        <dt class="col-6 col-md-4 small text-muted">Bloqué jusqu'au:</dt>
                        <dd class="col-6 col-md-8">
                            <?php if ($user['bloque_jusqua']): ?>
                                <span class="badge bg-danger"><?= date('d/m H:i', strtotime($user['bloque_jusqua'])) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">Non</span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Historique des actions -->
    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucune action enregistrée pour cet utilisateur.
        </div>
    <?php else: ?>
        <!-- Tableau Desktop -->
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Action</th>
                            <th>Contexte</th>
                            <th>IP / Navigateur</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="border-bottom-light">
                                <td class="ps-3 text-muted" nowrap><?= date('d/m H:i', strtotime($log['created_at'])) ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?= getActionColorUser($log['action']) ?>">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars(substr($log['contexte'] ?? '', 0, 50)) ?></small></td>
                                <td><small class="text-muted"><?= htmlspecialchars($log['ip_address']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Cartes Mobile -->
        <div class="d-lg-none mb-4">
            <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($logs, 0, 20) as $log): ?>
                    <div class="card border-0 shadow-sm rounded-2 border-start border-4" style="border-color: <?= getActionColorUser($log['action']) ?> !important;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge" style="background-color: <?= getActionColorUser($log['action']) ?>; font-size: 0.75rem;">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <p class="mb-2 small text-muted"><?= htmlspecialchars($log['contexte'] ?? '') ?></p>
                            <code class="small text-secondary">📍 <?= htmlspecialchars($log['ip_address']) ?></code>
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

    <!-- Résumé statistique -->
    <?php
    $loginSuccess = array_filter($logs, fn($l) => $l['action'] === 'login_success');
    $loginFailed = array_filter($logs, fn($l) => $l['action'] === 'login_failed');
    $created = array_filter($logs, fn($l) => str_ends_with($l['action'], '_created'));
    $updated = array_filter($logs, fn($l) => str_ends_with($l['action'], '_updated'));
    $deleted = array_filter($logs, fn($l) => str_ends_with($l['action'], '_deleted'));
    ?>

    <div class="row g-3 mt-4">
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-success border-2">
                <div class="card-body py-3">
                    <h4 class="text-success mb-1"><?= count($loginSuccess) ?></h4>
                    <small class="text-muted">Connexions réussies</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-danger border-2">
                <div class="card-body py-3">
                    <h4 class="text-danger mb-1"><?= count($loginFailed) ?></h4>
                    <small class="text-muted">Tentatives échouées</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-info border-2">
                <div class="card-body py-3">
                    <h4 class="text-info mb-1"><?= count($created) + count($updated) + count($deleted) ?></h4>
                    <small class="text-muted">Modifications</small>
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
/**
 * Retourne une couleur selon l'action
 */
function getActionColorUser(string $action): string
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
        'borrow_validated' => '#28a745',
        'borrow_refused' => '#dc3545',
        'category_created' => '#007bff',
        'category_updated' => '#17a2b8',
        'category_deleted' => '#dc3545',
        'review_created' => '#007bff',
        'review_deleted' => '#dc3545',
    ];

    return $colors[$action] ?? '#6c757d';
}
?>
