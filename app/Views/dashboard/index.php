<?php
/**
 * app/Views/dashboard/index.php
 * Tableau de bord utilisateur personnalisé
 */
?>

<div class="container section">
    <header class="mb-12">
        <h1 class="section__title">Bonjour,
            <?= htmlspecialchars($_SESSION['user']['prenom']) ?> 👋
        </h1>
        <p class="section__subtitle">Ravi de vous revoir.</p>
    </header>

    <div class="dashboard-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">

        <!-- Colonne Principale -->
        <div class="dashboard-main">

            <!-- Widget Emprunts en cours -->
            <section class="card mb-8">
                <div class="card__header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="card__title">Mes emprunts actifs</h2>
                    <a href="<?= APP_URL ?>/emprunts" class="btn btn--link btn--sm">Tout voir</a>
                </div>

                <?php
                $actifs = array_filter($empruntsActifs, fn($e) => in_array($e['statut'], ['en_cours', 'en_retard']));
                $enAttente = array_filter($empruntsActifs, fn($e) => $e['statut'] === 'en_attente');
                ?>

                <?php if (empty($actifs)): ?>
                    <div class="empty-state"
                        style="padding: 2rem; border: 2px dashed var(--color-border); border-radius: var(--radius-md); text-align: center;">
                        <p>Vous n'avez aucun emprunt en cours.</p>
                        <a href="<?= APP_URL ?>/livres" class="btn btn--primary btn--sm mt-4">Parcourir le catalogue</a>
                    </div>
                <?php else: ?>
                    <div class="dashboard-list">
                        <?php foreach ($actifs as $e): ?>
                            <div class="dashboard-item"
                                style="display: flex; gap: 1rem; padding: 1rem 0; border-bottom: 1px solid var(--color-border);">
                                <img src="<?= $e['couverture'] ? APP_URL . $e['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                    style="width: 50px; height: 75px; object-fit: cover; border-radius: 4px;">
                                <div style="flex: 1;">
                                    <h4 style="margin: 0;">
                                        <?= htmlspecialchars($e['titre']) ?>
                                    </h4>
                                    <p style="font-size: 0.85rem; color: var(--color-text-muted);">
                                        À rendre avant le : <strong>
                                            <?= date('d/m/Y', strtotime($e['date_fin'])) ?>
                                        </strong>
                                    </p>
                                    <?php if ($e['statut'] === 'en_retard'): ?>
                                        <span class="badge badge--danger">En retard</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Widget Demandes en attente -->
            <?php if (!empty($enAttente)): ?>
                <section class="card mb-8" style="border-left: 4px solid var(--color-warning);">
                    <div class="card__header">
                        <h2 class="card__title">Mes demandes en attente</h2>
                    </div>
                    <div class="dashboard-list">
                        <?php foreach ($enAttente as $e): ?>
                            <div class="dashboard-item"
                                style="display: flex; gap: 1rem; padding: 1rem 0; border-bottom: 1px solid var(--color-border);">
                                <img src="<?= $e['couverture'] ? APP_URL . $e['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                    style="width: 40px; height: 60px; object-fit: cover; border-radius: 4px; opacity: 0.7;">
                                <div style="flex: 1;">
                                    <h4 style="margin: 0; font-size: 0.95rem; color: var(--color-text-muted);">
                                        <?= htmlspecialchars($e['titre']) ?>
                                    </h4>
                                    <p style="font-size: 0.8rem; color: var(--color-text-muted);">
                                        Demande effectuée le : <?= date('d/m/Y', strtotime($e['created_at'])) ?>
                                    </p>
                                    <span class="badge badge--warning" style="font-size: 0.7rem;">En attente de
                                        validation</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Widget pour vous (Recommandations) -->
            <section class="mb-8">
                <h2 class="section__title" style="font-size: 1.5rem; margin-bottom: 1.5rem;">Pour vous</h2>
                <div class="books-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
                    <?php foreach ($recommandations as $livre): ?>
                        <article class="book-card">
                            <div class="book-card__cover">
                                <img src="<?= $livre['couverture'] ? APP_URL . $livre['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                    alt="<?= htmlspecialchars($livre['titre']) ?>">
                            </div>
                            <div class="book-card__body" style="padding: 1rem;">
                                <h4 class="book-card__title" style="font-size: 0.95rem;">
                                    <a href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>">
                                        <?= htmlspecialchars($livre['titre']) ?>
                                    </a>
                                </h4>
                                <p style="font-size: 0.8rem;">
                                    <?= htmlspecialchars($livre['categorie_nom']) ?>
                                </p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Widget nouveautés -->
            <section>
                <h2 class="section__title" style="font-size: 1.5rem; margin-bottom: 1.5rem;">Nouveautés</h2>
                <div class="books-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
                    <?php foreach ($nouveautes as $livre): ?>
                        <article class="book-card">
                            <div class="book-card__cover">
                                <img src="<?= $livre['couverture'] ? APP_URL . $livre['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                    alt="<?= htmlspecialchars($livre['titre']) ?>">
                            </div>
                            <div class="book-card__body" style="padding: 1rem;">
                                <h4 class="book-card__title" style="font-size: 0.95rem;">
                                    <a href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>">
                                        <?= htmlspecialchars($livre['titre']) ?>
                                    </a>
                                </h4>
                                <p style="font-size: 0.8rem;">
                                    <?= htmlspecialchars($livre['categorie_nom']) ?>
                                </p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <!-- Colonne Latérale (Activité) -->
        <aside class="dashboard-sidebar">
            <div class="card">
                <h3 class="card__title" style="margin-bottom: 1.5rem;">Activité récente</h3>
                <div class="activity-feed">
                    <?php if (empty($activites)): ?>
                        <p style="font-size: 0.9rem; color: var(--color-text-muted);">Aucune activité récente.</p>
                    <?php else: ?>
                        <?php foreach ($activites as $act): ?>
                            <div class="activity-item"
                                style="padding-bottom: 1.5rem; border-left: 2px solid var(--color-primary-light); padding-left: 1.5rem; position: relative; margin-bottom: 0.5rem;">
                                <span
                                    style="position: absolute; left: -7px; top: 0; width: 12px; height: 12px; border-radius: 50%; background: var(--color-primary);"></span>
                                <p style="font-size: 0.85rem; margin: 0; font-weight: 600;">
                                    <?= $act['statut'] === 'retourné' ? 'Livre rendu' : 'Nouveau prêt' ?>
                                </p>
                                <p style="font-size: 0.8rem; margin: 0.25rem 0;">
                                    <?= htmlspecialchars($act['livre_titre']) ?>
                                </p>
                                <time style="font-size: 0.75rem; color: var(--color-text-muted);">
                                    <?= date('d/m/Y', strtotime($act['created_at'])) ?>
                                </time>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Widget statistiques rapides -->
            <div class="card mt-8" style="background: var(--color-primary); color: white;">
                <h3 style="color: white; font-size: 1.1rem; margin-bottom: 1rem;">Votre score </h3>
                <div style="font-size: 2rem; font-weight: 700;">
                    <?= count($activites) * 5 ?> pts
                </div>
                <p style="font-size: 0.85rem; opacity: 0.9; margin-top: 0.5rem;">Continuez à lire pour débloquer des
                    badges !</p>
            </div>
        </aside>

    </div>
</div>

<style>
    @media (max-width: 992px) {
        .dashboard-grid {
            grid-template-columns: 1fr !important;
        }
    }

    .dashboard-item:last-child {
        border-bottom: none !important;
    }

    .activity-item:last-child {
        border-left: none !important;
        padding-bottom: 0 !important;
    }
</style>