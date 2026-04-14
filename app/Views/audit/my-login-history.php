<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">🔐 Historique de connexion</h1>
            <p class="text-muted">Suivi de vos accès</p>
        </div>
        <a href="/audit/mon-historique" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>

    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucune connexion enregistrée.
        </div>
    <?php else: ?>
        <!-- Vue Desktop: Tableau -->
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Type</th>
                            <th>Détails</th>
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
                                    <?php 
                                        $badge = match($log['action']) {
                                            'login_success' => '<span class="badge bg-success">✓ Connecté</span>',
                                            'login_failed' => '<span class="badge bg-danger">✗ Échec</span>',
                                            'logout' => '<span class="badge bg-secondary">🚪 Déconnecté</span>',
                                            default => '<span class="badge bg-secondary">' . htmlspecialchars($log['action']) . '</span>'
                                        };
                                        echo $badge;
                                    ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($log['contexte'] ?? '') ?>
                                    </small>
                                </td>
                                <td class="pe-3"><code class="small"><?= htmlspecialchars($log['ip_address']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vue Mobile: Cartes -->
        <div class="d-lg-none mb-4">
            <div class="d-flex flex-column gap-2">
                <?php foreach ($logs as $log): ?>
                    <div class="card border-0 shadow-sm rounded-2 <?= $log['action'] === 'login_failed' ? 'border-danger border-2' : '' ?>">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <?php 
                                    $badge = match($log['action']) {
                                        'login_success' => '<span class="badge bg-success">✓ Connecté</span>',
                                        'login_failed' => '<span class="badge bg-danger">✗ Échec</span>',
                                        'logout' => '<span class="badge bg-secondary">🚪 Déconnecté</span>',
                                        default => '<span class="badge bg-secondary">' . htmlspecialchars($log['action']) . '</span>'
                                    };
                                    echo $badge;
                                ?>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <p class="mb-2 small text-muted"><?= htmlspecialchars($log['contexte'] ?? '') ?></p>
                            <code class="small text-secondary">→ <?= htmlspecialchars($log['ip_address']) ?></code>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Statistiques -->
    <?php
    $loginSuccesses = array_filter($logs, fn($l) => $l['action'] === 'login_success');
    $loginFailed = array_filter($logs, fn($l) => $l['action'] === 'login_failed');
    ?>

    <div class="row g-3 mt-3">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 text-center">
                <div class="card-body py-3">
                    <h4 class="text-success mb-1"><?= count($loginSuccesses) ?></h4>
                    <small class="text-muted">Connexions</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 text-center">
                <div class="card-body py-3">
                    <h4 class="text-danger mb-1"><?= count($loginFailed) ?></h4>
                    <small class="text-muted">Tentatives échouées</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 text-center">
                <div class="card-body py-3">
                    <h4 class="text-primary mb-1"><?= date('H:i', strtotime($currentUser['dernier_connexion'] ?? now())) ?></h4>
                    <small class="text-muted">Dernière connexion</small>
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
 * Retourne le nom du navigateur à partir du User-Agent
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
?>
