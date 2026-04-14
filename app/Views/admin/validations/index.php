<?php
/**
 * app/Views/admin/validations/index.php
 * Centre de validation unifié — Redesign Premium & Responsive
 */
?>

<div class="admin-container animate-in">
    <header class="v-header mb-10">
        <div class="v-header__breadcrumb">Administration / Centre de validation</div>
        <h1 class="v-header__title">⚖️ Validation des demandes</h1>
        <p class="v-header__subtitle">
            Gérez les emprunts, retours et avis en attente.
            <?php if ($totalCount > 0): ?>
                <span class="v-header__count"><?= $totalCount ?> action<?= $totalCount > 1 ? 's' : '' ?> urgente<?= $totalCount > 1 ? 's' : '' ?></span>
            <?php endif; ?>
        </p>
    </header>

    <?php if ($totalCount === 0): ?>
        <div class="v-empty-state card py-20 text-center">
            <div class="v-empty-state__icon">✨</div>
            <h2 class="v-empty-state__title">Tout est en ordre</h2>
            <p class="v-empty-state__text">Aucune demande en attente pour le moment. Profitez-en pour lire un livre !</p>
            <a href="<?= APP_URL ?>/admin" class="btn btn--secondary mt-8">Tableau de bord</a>
        </div>
    <?php else: ?>

        <div class="v-content">
            
            <!-- 1. INSCRIPTIONS EN ATTENTE -->
            <?php if (!empty($pendingUsers)): ?>
            <section class="v-section mb-12">
                <h2 class="v-section__title">👤 Nouvelles inscriptions (<?= count($pendingUsers) ?>)</h2>
                <div class="v-grid">
                    <?php foreach ($pendingUsers as $u): ?>
                        <div class="v-card card v-card--user">
                            <div class="v-card__body">
                                <div class="v-card__user-avatar" style="background: var(--color-primary);">
                                    <?= strtoupper(substr($u['prenom'], 0, 1) . substr($u['nom'], 0, 1)) ?>
                                </div>
                                <div class="v-card__info">
                                    <h3 class="v-card__book"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h3>
                                    <p class="v-card__user">Email : <strong><?= htmlspecialchars($u['email']) ?></strong></p>
                                    <div class="v-card__meta">
                                        <span>📅 Inscrit le <?= date('d/m/Y', strtotime($u['created_at'])) ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="v-card__actions">
                                <form action="<?= APP_URL ?>/admin/utilisateurs/<?= $u['id'] ?>/refuser" method="POST" onsubmit="return confirm('Supprimer cette demande d\'inscription ?');">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--outline btn--sm" title="Refuser">Fermer</button>
                                </form>
                                <form action="<?= APP_URL ?>/admin/utilisateurs/<?= $u['id'] ?>/activer" method="POST" onsubmit="return confirm('Activer le compte de cet utilisateur ?');">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--success btn--sm btn--block-mobile">Activer le compte</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- 2. DEMANDES D'EMPRUNT -->
            <?php if (!empty($pendingBorrows)): ?>
            <section class="v-section mb-12">
                <h2 class="v-section__title">📩 Demandes d'emprunt (<?= count($pendingBorrows) ?>)</h2>
                <div class="v-grid">
                    <?php foreach ($pendingBorrows as $b): ?>
                        <div class="v-card card">
                            <div class="v-card__body">
                                <div class="v-card__user-avatar">
                                    <?= strtoupper(substr($b['prenom'], 0, 1) . substr($b['nom'], 0, 1)) ?>
                                </div>
                                <div class="v-card__info">
                                    <h3 class="v-card__book"><?= htmlspecialchars($b['titre']) ?></h3>
                                    <p class="v-card__user">Demandé par <strong><?= htmlspecialchars($b['prenom'] . ' ' . $b['nom']) ?></strong></p>
                                    <div class="v-card__meta">
                                        <span>📅 <?= date('d/m/Y', strtotime($b['date_emprunt'])) ?></span>
                                        <span class="v-card__status badge badge--warning">En attente</span>
                                    </div>
                                </div>
                            </div>
                            <div class="v-card__actions">
                                <form action="<?= APP_URL ?>/admin/emprunts/<?= $b['id'] ?>/refuser" method="POST" onsubmit="return confirm('Refuser cette demande ?');">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--outline btn--sm btn--block-mobile" title="Refuser">Fermer</button>
                                </form>
                                <form action="<?= APP_URL ?>/admin/emprunts/<?= $b['id'] ?>/valider" method="POST" onsubmit="return confirm('Valider cet emprunt ?');">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--success btn--sm btn--block-mobile">Valider l'emprunt</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- 2. DEMANDES DE RETOUR -->
            <?php if (!empty($pendingReturns)): ?>
            <section class="v-section mb-12">
                <h2 class="v-section__title">📦 Retours à réceptionner (<?= count($pendingReturns) ?>)</h2>
                <div class="v-grid">
                    <?php foreach ($pendingReturns as $r): ?>
                        <div class="v-card card v-card--return">
                            <div class="v-card__body">
                                <div class="v-card__user-avatar" style="background: var(--color-info);">
                                    <?= strtoupper(substr($r['prenom'], 0, 1) . substr($r['nom'], 0, 1)) ?>
                                </div>
                                <div class="v-card__info">
                                    <h3 class="v-card__book"><?= htmlspecialchars($r['titre']) ?></h3>
                                    <p class="v-card__user">Retour par <strong><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></strong></p>
                                    <div class="v-card__meta">
                                        <?php 
                                        $isOverdue = strtotime($r['date_retour_prevue']) < time();
                                        ?>
                                        <span class="<?= $isOverdue ? 'text-danger fw-700' : '' ?>">
                                            📅 Prévu le <?= date('d/m/Y', strtotime($r['date_retour_prevue'])) ?>
                                            <?= $isOverdue ? ' (Retard)' : '' ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="v-card__actions">
                                <form action="<?= APP_URL ?>/admin/emprunts/<?= $r['id'] ?>/reject-return" method="POST" onsubmit="return confirm('Signaler un problème ?');">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--outline btn--sm" title="Problème">⚠️</button>
                                </form>
                                <form action="<?= APP_URL ?>/admin/emprunts/<?= $r['id'] ?>/validate-return" method="POST" onsubmit="return confirm('Confirmer la réception ?');">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--primary btn--sm btn--block-mobile">Confirmer la réception</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- 3. MODÉRATION DES AVIS -->
            <?php if (!empty($pendingReviews)): ?>
            <section class="v-section">
                <h2 class="v-section__title">💬 Avis à modérer (<?= count($pendingReviews) ?>)</h2>
                <div class="v-grid">
                    <?php foreach ($pendingReviews as $rev): ?>
                        <div class="v-card card v-card--review">
                            <div class="v-card__body items-start">
                                <div class="v-card__user-avatar" style="background: var(--color-accent);">
                                    <?= strtoupper(substr($rev['user_prenom'], 0, 1) . substr($rev['user_nom'], 0, 1)) ?>
                                </div>
                                <div class="v-card__info">
                                    <h3 class="v-card__book"><?= htmlspecialchars($rev['livre_titre']) ?></h3>
                                    <div class="v-card__user">
                                        <strong><?= htmlspecialchars($rev['user_prenom'] . ' ' . $rev['user_nom']) ?></strong> 
                                        à noté <?= str_repeat('★', $rev['note']) . str_repeat('☆', 5 - $rev['note']) ?>
                                    </div>
                                    <p class="v-card__comment text-muted italic small mt-2">"<?= htmlspecialchars($rev['commentaire']) ?>"</p>
                                </div>
                            </div>
                            <div class="v-card__actions">
                                <form action="<?= APP_URL ?>/admin/avis/supprimer" method="POST" onsubmit="return confirm('Supprimer cet avis ?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= $rev['id'] ?>">
                                    <button type="submit" class="btn btn--ghost btn--sm" title="Supprimer">🗑️</button>
                                </form>
                                <form action="<?= APP_URL ?>/admin/avis/approuver" method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= $rev['id'] ?>">
                                    <button type="submit" class="btn btn--success btn--sm btn--block-mobile">Approuver l'avis</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

        </div>
    <?php endif; ?>
</div>

<style>
    /* Redesign System pour le centre de validation */
    .v-header {
        border-bottom: 1px solid var(--color-border);
        padding-bottom: var(--space-6);
    }
    .v-header__breadcrumb {
        font-size: var(--font-size-xs);
        color: var(--color-text-light);
        letter-spacing: 0.1em;
        margin-bottom: var(--space-2);
    }
    .v-header__title {
        font-size: var(--font-size-3xl);
        font-weight: 800;
        letter-spacing: -0.02em;
        margin-bottom: var(--space-1);
    }
    .v-header__subtitle {
        color: var(--color-text-muted);
        display: flex;
        align-items: center;
        gap: var(--space-3);
    }
    .v-header__count {
        background: var(--color-danger-bg);
        color: var(--color-danger);
        padding: 2px 10px;
        border-radius: var(--radius-full);
        font-size: 0.8rem;
        font-weight: 700;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    .v-section__title {
        font-size: var(--font-size-md);
        font-weight: 700;
        margin-bottom: var(--space-4);
        color: var(--color-text);
        border-left: 4px solid var(--color-accent);
        padding-left: var(--space-3);
    }

    .v-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: var(--space-4);
    }

    .v-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: var(--space-5);
        transition: all var(--transition-base);
        border: 1px solid var(--color-border);
        background: var(--color-surface);
    }
    .v-card:hover {
        transform: translateX(4px);
        border-color: var(--color-accent);
        box-shadow: var(--shadow-lg);
    }

    .v-card__body {
        display: flex;
        gap: var(--space-4);
        align-items: center;
    }
    .v-card__user-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--color-warning);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .v-card__info {
        flex: 1;
        min-width: 0;
    }
    .v-card__book {
        font-size: var(--font-size-base);
        font-weight: 700;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .v-card__user {
        font-size: var(--font-size-sm);
        color: var(--color-text-muted);
        margin-bottom: var(--space-2);
    }
    .v-card__meta {
        display: flex;
        align-items: center;
        gap: var(--space-3);
        font-size: 0.8rem;
    }

    .v-card__actions {
        display: flex;
        gap: var(--space-2);
        margin-top: var(--space-5);
        padding-top: var(--space-4);
        border-top: 1px dashed var(--color-border);
        justify-content: flex-end;
    }

    /* Responsive adjustments */
    @media (min-width: 768px) {
        .v-card {
            flex-direction: row;
            align-items: center;
        }
        .v-card__actions {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }
    }

    @media (max-width: 576px) {
        .btn--block-mobile {
            width: 100%;
        }
        .v-card__actions {
            flex-direction: column-reverse;
        }
    }

    .v-empty-state__icon {
        font-size: 5rem;
        margin-bottom: var(--space-4);
    }
    .v-empty-state__title {
        font-size: var(--font-size-2xl);
        font-weight: 700;
    }
    .v-empty-state__text {
        color: var(--color-text-muted);
        font-size: var(--font-size-lg);
    }
</style>