<div class="container-fluid py-4 py-lg-5">
    <!-- En-tête -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h2 mb-2">👥 Utilisateurs</h1>
            <p class="text-muted"><strong><?= count($utilisateurs) ?></strong> utilisateurs</p>
        </div>
        <a href="<?= APP_URL ?>/admin/audit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Audit
        </a>
    </div>

    <!-- Tableau Desktop -->
    <div class="card shadow-sm border-0 rounded-3 d-none d-lg-block mb-4">
        <div class="table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="table-light border-bottom">
                    <tr>
                        <th class="ps-3">Utilisateur</th>
                        <th>Email</th>
                        <th class="text-center">Rôle</th>
                        <th class="text-center">Actions</th>
                        <th class="text-center">Dernière action</th>
                        <th class="pe-3">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $user): ?>
                        <tr class="border-bottom-light">
                            <td class="ps-3">
                                <strong><?= htmlspecialchars($user['nom']) ?></strong>
                            </td>
                            <td><small class="text-muted"><?= htmlspecialchars($user['email']) ?></small></td>
                            <td class="text-center">
                                <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>">
                                    <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="/admin/audit/utilisateur/<?= $user['id'] ?>" class="badge bg-info text-white text-decoration-none">
                                    <?= $user['total_logs'] ?>
                                </a>
                            </td>
                            <td class="text-center">
                                <small class="text-muted">
                                    <?= $user['last_action']
                                        ? date('d/m H:i', strtotime($user['last_action']['created_at']))
                                        : 'Jamais' ?>
                                </small>
                            </td>
                            <td class="pe-3">
                                <span class="badge <?= $user['est_actif'] ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $user['est_actif'] ? '✓ Actif' : '✗ Inactif' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Cartes Mobile -->
    <div class="d-lg-none">
        <div class="d-flex flex-column gap-2">
            <?php foreach ($utilisateurs as $user): ?>
                <div class="card border-0 shadow-sm rounded-2">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($user['nom']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small>
                            </div>
                            <span class="badge <?= $user['est_actif'] ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $user['est_actif'] ? '✓' : '✗' ?>
                            </span>
                        </div>
                        <div class="d-flex gap-2 mt-2">
                            <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>">
                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                            </span>
                            <a href="/admin/audit/utilisateur/<?= $user['id'] ?>" class="badge bg-info text-white text-decoration-none">
                                <?= $user['total_logs'] ?> actions
                            </a>
                        </div>
                        <small class="text-muted d-block mt-2">
                            Dernière action: <?= $user['last_action']
                                ? date('d/m H:i', strtotime($user['last_action']['created_at']))
                                : 'Jamais' ?>
                        </small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
    .border-bottom-light { border-bottom: 1px solid #f0f0f0 !important; }
    @media (max-width: 576px) {
        h1 { font-size: 1.5rem; }
    }
</style>
