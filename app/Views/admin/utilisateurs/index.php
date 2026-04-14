<?php
/**
 * app/Views/admin/utilisateurs/index.php
 * Liste des utilisateurs pour l'administration
 */
?>

<div class="admin-container">
    <header class="admin-header flex justify-between items-center mb-6">
        <h1 class="admin-title">Gestion des utilisateurs</h1>
        <a href="<?= APP_URL ?>/admin/utilisateurs/creer" class="btn btn--primary">
            <span class="mr-1">➕</span> Ajouter un utilisateur
        </a>
    </header>

    <?php require_once APP_PATH . '/Views/layouts/partials/flash.php'; ?>

    <div class="card overflow-x-auto">
        <table class="table w-full data-table">
            <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Profil utilisateur</th>
                    <th>Statut</th>
                    <th>Inscrit le</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $user): ?>
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <?php if ($user['avatar']): ?>
                                    <img src="<?= APP_URL . $user['avatar'] ?>" alt="" class="avatar avatar--sm">
                                <?php else: ?>
                                    <div class="avatar avatar--sm avatar--placeholder">
                                        <?= strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="font-bold">
                                        <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($user['telephone'] ?? '') ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?= htmlspecialchars($user['email']) ?>
                        </td>
                        <td>
                            <span
                                class="badge badge--<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'bibliothecaire' ? 'primary' : 'secondary') ?>">
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['profile_id']): ?>
                                <?php 
                                    $profile = (new Profile())->find($user['profile_id']);
                                    if ($profile):
                                ?>
                                    <span class="badge badge--info">
                                        <?= htmlspecialchars($profile['nom']) ?>
                                    </span>
                                <?php 
                                    else:
                                ?>
                                    <span class="text-muted">-</span>
                                <?php 
                                    endif;
                                ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['est_actif']): ?>
                                <span class="badge badge--success">Actif</span>
                            <?php else: ?>
                                <span class="badge badge--outline-danger">Bloqué</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td class="text-right">
                            <div class="flex justify-end gap-2">
                                <a href="<?= APP_URL ?>/admin/utilisateurs/<?= $user['id'] ?>/edit"
                                    class="btn btn--sm btn--outline" title="Modifier">
                                    ✏️
                                </a>
                                <?php if ($user['id'] !== $_SESSION['user']['id']): ?>
                                    <form action="<?= APP_URL ?>/admin/utilisateurs/<?= $user['id'] ?>/delete" method="POST"
                                        onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn--sm btn--outline-danger" title="Supprimer">
                                            🗑️
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .avatar--placeholder {
        background: var(--color-primary-light);
        color: var(--color-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.8rem;
    }

    .badge--danger {
        background-color: var(--color-danger);
        color: white;
    }

    .badge--primary {
        background-color: var(--color-primary);
        color: white;
    }

    .badge--secondary {
        background-color: var(--color-secondary);
        color: white;
    }

    .badge--outline-danger {
        border: 1px solid var(--color-danger);
        color: var(--color-danger);
        background: transparent;
    }
</style>