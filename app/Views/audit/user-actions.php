<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">✏️ Mes Modifications</h1>
            <p class="text-muted">Actions CRUD personnelles</p>
        </div>
        <a href="/audit/mon-historique" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>

    <?php if (empty($logs)): ?>
        <div class="alert alert-info border-0 rounded-3">
            <i class="bi bi-info-circle"></i> Aucune action CRUD enregistrée.
        </div>
    <?php else: ?>
        <!-- Vue Desktop: Tableau -->
        <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Type</th>
                            <th>Ressource</th>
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
                                        <?= getActionLabel($log['action']) ?>
                                    </span>
                                </td>
                                <td><strong><?= htmlspecialchars(getResourceName($log['action'])) ?></strong></td>
                                <td><small class="text-muted"><?= htmlspecialchars(substr($log['contexte'] ?? '', 0, 60)) ?></small></td>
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
                    <div class="card border-0 shadow-sm rounded-2 <?= getCardBg($log['action']) ?>">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge" style="background-color: <?= getActionColorCrud($log['action']) ?>; font-size: 0.75rem;">
                                    <?= getActionLabel($log['action']) ?>
                                </span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                            <p class="mb-2 small"><strong><?= htmlspecialchars(getResourceName($log['action'])) ?></strong></p>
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
    $created = array_filter($logs, fn($l) => str_ends_with($l['action'], '_created'));
    $updated = array_filter($logs, fn($l) => str_ends_with($l['action'], '_updated'));
    $deleted = array_filter($logs, fn($l) => str_ends_with($l['action'], '_deleted'));
    ?>

    <div class="row g-3 mt-3">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 text-center border-success border-2">
                <div class="card-body py-3">
                    <h4 class="text-success mb-1"><?= count($created) ?></h4>
                    <small class="text-muted">Créations</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 text-center border-info border-2">
                <div class="card-body py-3">
                    <h4 class="text-info mb-1"><?= count($updated) ?></h4>
                    <small class="text-muted">Modifications</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 text-center border-danger border-2">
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
function getCardBg(string $action): string {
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
function getRowClass(string $action): string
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
function getActionLabel(string $action): string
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
function getResourceName(string $action): string
{
    $parts = explode('_', $action);
    $resource = ucfirst(str_replace(['_created', '_updated', '_deleted'], '', $action));
    
    $names = [
        'Book' => 'Livre',
        'Category' => 'Catégorie',
        'Auteur' => 'Auteur',
        'Utilisateur' => 'Utilisateur',
        'Review' => 'Avis',
        'Borrow' => 'Emprunt',
        'Reservation' => 'Réservation',
        'Favorite' => 'Favori',
    ];

    foreach ($names as $en => $fr) {
        if (str_contains($action, strtolower($en))) {
            return $fr;
        }
    }

    return $resource;
}
?>
