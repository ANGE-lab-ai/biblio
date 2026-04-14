<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">🔐 Historique de connexion</h1>
            <p class="text-muted"><strong><?= htmlspecialchars((string)$total) ?></strong> événements d'accès</p>
        </div>
        <a href="<?= APP_URL ?>/admin/audit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>

    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucun enregistrement trouvé.
        </div>
    <?php else: ?>
        <!-- Vue Desktop -->
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Utilisateur</th>
                            <th>Status</th>
                            <th>Contexte</th>
                            <th>IP</th>
                            <th class="pe-3">Navigateur</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="border-bottom-light <?= $log['action'] === 'login_failed' ? 'bg-danger bg-opacity-5' : '' ?>">
                                <td class="ps-3 text-muted" nowrap>
                                    <?= date('d/m H:i', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <?php if ($log['utilisateur_id']): ?>
                                        <a href="/admin/audit/utilisateur/<?= $log['utilisateur_id'] ?>" class="link-primary text-decoration-none small fw-600">
                                            <?= htmlspecialchars(substr($log['nom'] ?? '', 0, 15)) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary small">Inconnu</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                        $badge = match($log['action']) {
                                            'login_success' => '<span class="badge bg-success" style="font-size: 0.75rem;">✓ Connecté</span>',
                                            'login_failed' => '<span class="badge bg-danger" style="font-size: 0.75rem;">✗ Échec</span>',
                                            'logout' => '<span class="badge bg-secondary" style="font-size: 0.75rem;">🚪 Déconnecté</span>',
                                            default => '<span class="badge bg-secondary" style="font-size: 0.75rem;">' . htmlspecialchars($log['action']) . '</span>'
                                        };
                                        echo $badge;
                                    ?>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars(substr($log['contexte'] ?? '', 0, 40)) ?></small></td>
                                <td><code class="small"><?= htmlspecialchars($log['ip_address']) ?></code></td>
                                <td class="pe-3"><small class="text-muted"><?= getBrowserName($log['user_agent'] ?? '') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vue Mobile -->
        <div class="d-lg-none mb-4">
            <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($logs, 0, 15) as $log): ?>
                    <div class="card border-0 shadow-sm rounded-2 <?= $log['action'] === 'login_failed' ? 'border-danger border-2' : '' ?>">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <?php 
                                    $badge = match($log['action']) {
                                        'login_success' => '<span class="badge bg-success" style="font-size: 0.75rem;">✓ OK</span>',
                                        'login_failed' => '<span class="badge bg-danger" style="font-size: 0.75rem;">✗ KO</span>',
                                        'logout' => '<span class="badge bg-secondary" style="font-size: 0.75rem;">🚪</span>',
                                        default => ''
                                    };
                                    echo $badge;
                                ?>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <p class="mb-2 small fw-600">
                                <?= htmlspecialchars($log['nom'] ?? 'Inconnu') ?>
                            </p>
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

    <!-- Statistiques -->
    <?php
    $succeeded = array_filter($logs, fn($l) => $l['action'] === 'login_success');
    $failed = array_filter($logs, fn($l) => $l['action'] === 'login_failed');
    $loggedOut = array_filter($logs, fn($l) => $l['action'] === 'logout');
    ?>

    <div class="row g-3 mt-4">
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center">
                <div class="card-body py-3">
                    <h4 class="text-success mb-1"><?= count($succeeded) ?></h4>
                    <small class="text-muted">Connexions</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center">
                <div class="card-body py-3">
                    <h4 class="text-danger mb-1"><?= count($failed) ?></h4>
                    <small class="text-muted">Tentatives échouées</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center">
                <div class="card-body py-3">
                    <h4 class="text-secondary mb-1"><?= count($loggedOut) ?></h4>
                    <small class="text-muted">Déconnexions</small>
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
 * Retourne la classe CSS pour la ligne selon le statut
 */
function getStatusClass(string $action): string
{
    if ($action === 'login_success') {
        return 'table-success';
    } elseif ($action === 'login_failed') {
        return 'table-danger';
    } elseif ($action === 'logout') {
        return 'table-light';
    }
    return '';
}

/**
 * Retourne le nom du navigateur
 */
function getBrowserName(string $userAgent): string
{
    if (strpos($userAgent, 'Firefox') !== false) {
        return '🦊 Firefox';
    } elseif (strpos($userAgent, 'Chrome') !== false) {
        return '🎨 Chrome';
    } elseif (strpos($userAgent, 'Safari') !== false) {
        return '🧭 Safari';
    } elseif (strpos($userAgent, 'Edge') !== false) {
        return '🌀 Edge';
    } elseif (strpos($userAgent, 'Opera') !== false) {
        return '🎭 Opera';
    }
    return '❓ Inconnu';
}

/**
 * Retourne une localisation approximative basée sur l'IP
 * Remarque: Pour une véritable géolocalisation, vous devriez utiliser une API externe
 */
function getLocationFromIP(string $ip): string
{
    // IPs localhost
    if ($ip === '127.0.0.1' || $ip === '::1' || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
        return '🏠 Local';
    }
    
    // Pour une vraie géolocalisation, vous pourriez utiliser maxmind.com ou similar
    // Pour l'instant, on retourne juste l'IP
    return '🌍 ' . htmlspecialchars($ip);
}
?>
