<?php
/**
 * app/Views/admin/emprunts/pending-returns.php
 * Validation des retours en attente de confirmation
 */
?>

<div class="admin-container">
    <header class="admin-header">
        <div>
            <h1 class="admin-title">📋 Validations de retours</h1>
            <p class="admin-subtitle">Retours de livres en attente de votre confirmation.</p>
        </div>
        <div class="admin-header__actions">
            <a href="<?= APP_URL ?>/admin/emprunts" class="btn btn--outline btn--sm">
                ← Retour à la gestion des emprunts
            </a>
        </div>
    </header>

    <!-- Notification -->
    <?php if ($count > 0): ?>
        <div class="alert alert--info card mb-6 flex items-center gap-3" style="background: #dbeafe; border-color: #93c5fd; padding: 16px;">
            <span style="font-size: 24px;">ℹ️</span>
            <div>
                <strong>
                    <?= $count ?> retour<?= $count > 1 ? 's' : '' ?> à valider
                </strong>
                <p style="margin: 4px 0 0 0; font-size: 14px; color: #1e40af;">
                    Les utilisateurs ont demandé le retour de ces livres. Veuillez vérifier la réception et valider les retours.
                </p>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert--success card mb-6 flex items-center gap-3" style="background: #dcfce7; border-color: #86efac; padding: 16px;">
            <span style="font-size: 24px;">✓</span>
            <div>
                <strong>Aucun retour en attente</strong>
                <p style="margin: 4px 0 0 0; font-size: 14px; color: #15803d;">
                    Tous les retours demandés ont été validés.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Liste des retours en attente -->
    <?php if (!empty($pendingReturns)): ?>
        <div class="table-container card overflow-x-auto">
            <table class="table w-full data-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Livre</th>
                        <th>Date d'emprunt</th>
                        <th>Prévu le</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingReturns as $return): ?>
                        <?php
                            $estEnRetard = $return['jours_retard'] > 0;
                            $statusColor = $estEnRetard ? '#ef4444' : '#3b82f6';
                            $statusBg = $estEnRetard ? 'rgba(239, 68, 68, 0.1)' : 'rgba(59, 130, 246, 0.1)';
                            $statusText = $estEnRetard 
                                ? $return['jours_retard'] . ' jour'. ($return['jours_retard'] > 1 ? 's' : '') . ' de retard'
                                : 'Retour à temps';
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($return['prenom'] . ' ' . $return['nom']) ?></strong>
                                <br>
                                <small style="color: #666;"><?= e($return['email']) ?></small>
                            </td>
                            <td>
                                <strong><?= e($return['titre']) ?></strong>
                            </td>
                            <td>
                                <?= date('d/m/Y', strtotime($return['date_emprunt'])) ?>
                            </td>
                            <td>
                                <?= date('d/m/Y', strtotime($return['date_retour_prevue'])) ?>
                            </td>
                            <td>
                                <span class="badge" style="background: <?= $statusBg ?>; color: <?= $statusColor ?>; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: 500;">
                                    <?= $statusText ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons flex gap-2">
                                    <form method="POST" action="<?= APP_URL ?>/admin/emprunts/<?= $return['id'] ?>/validate-return" style="display: inline;">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn--success btn--sm" 
                                                onclick="return confirm('Confirmer le retour de &quot;<?= e($return['titre']) ?>&quot; ?')">
                                            ✓ Valider
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= APP_URL ?>/admin/emprunts/<?= $return['id'] ?>/reject-return" style="display: inline;">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn--outline btn--sm" 
                                                onclick="return confirm('Refuser le retour ? Le livre redeviendra en cours.')">
                                            ✗ Refuser
                                        </button>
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
    .action-buttons {
        display: inline-flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .btn--success {
        background: #10b981;
        color: white;
        border: 1px solid #10b981;
    }
    
    .btn--success:hover {
        background: #059669;
        border-color: #059669;
    }
</style>
