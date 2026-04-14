<?php
/**
 * app/Views/reservations/index.php
 * Affichage des réservations de l'utilisateur
 */
?>

<div class="dashboard-header mb-4">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h1 class="text-3xl font-bold">Mes réservations</h1>
            <p class="text-muted">Gérez vos réservations de livres en cours.</p>
        </div>
        <a href="<?= url('/livres') ?>" class="btn btn--outline">
            Parcourir le catalogue
        </a>
    </div>
</div>

<main class="container">
    <?php require_once APP_PATH . '/Views/layouts/partials/flash.php'; ?>

    <?php if (empty($reservations)): ?>
        <div class="empty-state">
            <div class="empty-state__icon">🔖</div>
            <h3 class="empty-state__title">Aucune réservation</h3>
            <p class="empty-state__desc">Vous n'avez actuellement aucun livre réservé. Visitez le catalogue pour faire vos
                choix.</p>
            <a href="<?= APP_URL ?>/livres" class="btn btn--primary mt-4">Découvrir les livres</a>
        </div>
    <?php else: ?>
        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem;">
            <?php foreach ($reservations as $resa): ?>
                <div class="card p-4" style="display: flex; gap: 1.5rem; align-items: flex-start;">
                    <div class="book-card__cover" style="width: 100px; flex-shrink: 0;">
                        <img src="<?= $resa['couverture'] ? APP_URL . $resa['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                            alt="<?= htmlspecialchars($resa['titre']) ?>"
                            style="width: 100%; aspect-ratio: 3/4; object-fit: cover; border-radius: var(--radius-md); shadow: var(--shadow-sm);">
                    </div>

                    <div style="flex: 1;">
                        <span class="badge badge--primary mb-2">
                            <?= ucfirst(str_replace('_', ' ', $resa['statut'])) ?>
                        </span>

                        <h3 class="h5 mb-1">
                            <a href="<?= APP_URL ?>/livres/<?= $resa['livre_id'] ?>" class="text-primary hover:underline">
                                <?= htmlspecialchars($resa['titre']) ?>
                            </a>
                        </h3>
                        <p class="text-sm text-muted mb-4">
                            <?= htmlspecialchars($resa['auteur_nom'] ?? 'Auteur inconnu') ?>
                        </p>

                        <div class="text-xs text-muted mb-6">
                            <p>Réservé le <strong><?= date('d/m/Y', strtotime($resa['created_at'])) ?></strong></p>
                            <?php if ($resa['statut'] === 'disponible'): ?>
                                <p class="text-success font-bold">Disponible ! Venez le chercher.</p>
                            <?php endif; ?>
                        </div>

                        <div class="flex gap-2">
                            <form action="<?= APP_URL ?>/reservations/<?= $resa['id'] ?>/annuler" method="POST"
                                onsubmit="return confirm('Voulez-vous vraiment annuler cette réservation ?');">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <button type="submit" class="btn btn--danger btn--sm btn--outline">
                                    Annuler la réservation
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>