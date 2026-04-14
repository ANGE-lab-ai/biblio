<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">🚨 Actions sensibles</h1>
            <p class="text-muted"><strong><?= htmlspecialchars((string)$total) ?></strong> actions sensibles détectées</p>
        </div>
        <a href="<?= APP_URL ?>/admin/audit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>

    <!-- Alerte Brute Force -->
    <?php if (isset($bruteForceAlert) && $bruteForceAlert): ?>
        <div class="alert alert-danger border-2 border-danger rounded-3 mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill" style="font-size: 1.5rem;"></i>
                <div>
                    <h5 class="alert-heading">⚠️ Tentatives de brute force détectées!</h5>
                    <p class="mb-0">
                        Plus de <strong>10 tentatives de connexion échouées</strong> détectées en peu de temps.
                        Il est recommandé de vérifier les logs IP suspectes ci-dessous.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tableau -->
    <?php if (empty($logs)): ?>
        <div class="alert alert-success border-0 rounded-3">
            <i class="bi bi-check-circle"></i> Aucune action sensible détectée. Excellent! ✅
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Action</th>
                            <th>Utilisateur</th>
                            <th>Contexte</th>
                            <th class="pe-3">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="border-bottom-light">
                                <td class="ps-3 text-muted" nowrap>
                                    <?= date('d/m H:i', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <span class="badge bg-danger">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($log['utilisateur_id']): ?>
                                        <a href="/admin/audit/utilisateur/<?= $log['utilisateur_id'] ?>" class="link-primary text-decoration-none small">
                                            <?= htmlspecialchars($log['nom'] ?? 'Indisponible') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary small">Anonyme</span>
                                    <?php endif; ?>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars(substr($log['contexte'] ?? '', 0, 50)) ?></small></td>
                                <td class="pe-3">
                                    <code class="small <?= isSuspiciousIp($log['ip_address']) ? 'text-danger fw-bold' : '' ?>">
                                        <?= htmlspecialchars($log['ip_address']) ?>
                                    </code>
                                </td>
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
                    <div class="card border-0 shadow-sm rounded-2 border-danger border-2">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-danger">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <?php if ($log['utilisateur_id']): ?>
                                <p class="mb-2 small"><strong><?= htmlspecialchars($log['nom'] ?? 'Indisponible') ?></strong></p>
                            <?php else: ?>
                                <p class="mb-2 small"><span class="badge bg-secondary">Anonyme</span></p>
                            <?php endif; ?>
                            <p class="mb-2 small text-muted"><?= htmlspecialchars($log['contexte'] ?? '') ?></p>
                            <code class="small <?= isSuspiciousIp($log['ip_address']) ? 'text-danger fw-bold' : 'text-secondary' ?>">
                                📍 <?= htmlspecialchars($log['ip_address']) ?>
                            </code>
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
    $failedLogins = array_filter($logs, fn($l) => str_contains($l['action'], 'login') && str_contains($l['contexte'], 'failed'));
    $successLogins = array_filter($logs, fn($l) => str_contains($l['action'], 'login') && !str_contains($l['contexte'], 'failed'));
    $logouts = array_filter($logs, fn($l) => str_contains($l['action'], 'logout'));
    ?>

    <div class="row g-3 mt-4">
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-danger border-2">
                <div class="card-body py-3">
                    <h4 class="text-danger mb-1"><?= count($failedLogins) ?></h4>
                    <small class="text-muted">Échecs</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-success border-2">
                <div class="card-body py-3">
                    <h4 class="text-success mb-1"><?= count($successLogins) ?></h4>
                    <small class="text-muted">Réussites</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card shadow-sm border-0 rounded-3 text-center border-info border-2">
                <div class="card-body py-3">
                    <h4 class="text-info mb-1"><?= count($logouts) ?></h4>
                    <small class="text-muted">Déconnexions</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Analyse des IPs suspectes -->
    <?php
    $ipCountMap = [];
    foreach ($logs as $log) {
        $ip = $log['ip_address'];
        $ipCountMap[$ip] = ($ipCountMap[$ip] ?? 0) + 1;
    }
    arsort($ipCountMap);
    $suspiciousIps = array_filter($ipCountMap, fn($count) => $count >= 3);
    ?>

    <?php if (!empty($suspiciousIps)): ?>
        <div class="card shadow-sm border-0 rounded-3 mt-4">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0"><i class="bi bi-shield-exclamation"></i> Adresses IP Suspectes (3+ actions)</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <?php foreach (array_slice($suspiciousIps, 0, 6) as $ip => $count): ?>
                        <div class="col-12 col-md-6">
                            <div class="d-flex justify-content-between align-items-center p-3 border rounded-2 bg-danger bg-opacity-5">
                                <div>
                                    <code class="d-block fw-bold text-danger"><?= htmlspecialchars($ip) ?></code>
                                    <small class="text-muted"><?= $count ?> événement<?= $count > 1 ? 's' : '' ?></small>
                                </div>
                                <i class="bi bi-exclamation-triangle text-danger" style="font-size: 1.5rem;"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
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
function isSuspiciousIp(string $ip): bool {
    // Cette fonction peut être améliorée avec une base de données d'IPs suspectes
    return false; // À adapter selon votre logique métier
}
?>
