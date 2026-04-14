<?php
/**
 * app/Views/admin/avis/index.php
 * Interface de modération des avis
 */
?>

<div class="admin-container">
    <div class="admin-header">
        <h1 class="admin-title">Modération des Avis</h1>
        <p class="admin-subtitle">Validez ou rejetez les avis soumis par les utilisateurs.</p>
    </div>

    <?php if (empty($pending)): ?>
        <div class="empty-state">
            <div class="empty-state__icon">💬</div>
            <h2 class="empty-state__title">Aucun avis en attente</h2>
            <p class="empty-state__text">Tous les avis ont été modérés. Bon travail !</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper card overflow-x-auto">
            <table class="table w-full data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Livre</th>
                        <th>Note</th>
                        <th>Commentaire</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $a): ?>
                        <tr>
                            <td>
                                <?= date('d/m/Y H:i', strtotime($a['created_at'])) ?>
                            </td>
                            <td>
                                <strong>
                                    <?= htmlspecialchars($a['user_prenom'] . ' ' . $a['user_nom']) ?>
                                </strong>
                            </td>
                            <td>
                                <a href="<?= APP_URL ?>/livres/<?= $a['livre_id'] ?>" target="_blank">
                                    <?= htmlspecialchars($a['livre_titre']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="rating-stars">
                                    <?= str_repeat('★', (int) $a['note']) . str_repeat('☆', 5 - (int) $a['note']) ?>
                                </div>
                            </td>
                            <td class="td-comment">
                                <div class="comment-preview" title="<?= htmlspecialchars($a['commentaire']) ?>">
                                    <?= htmlspecialchars($a['commentaire']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="admin-actions">
                                    <form action="<?= APP_URL ?>/admin/avis/approuver" method="POST" style="display:inline;">
                                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn--success btn--sm">Approuver</button>
                                    </form>
                                    <form action="<?= APP_URL ?>/admin/avis/supprimer" method="POST" style="display:inline;"
                                        data-confirm="Supprimer cet avis ?">
                                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn--danger btn--sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
    .rating-stars {
        color: var(--color-accent);
        font-weight: bold;
    }

    .td-comment {
        max-width: 300px;
    }

    .comment-preview {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 0.9rem;
        color: var(--color-text-muted);
    }

    .admin-actions {
        display: flex;
        gap: 0.5rem;
    }
</style>