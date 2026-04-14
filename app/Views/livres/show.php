<?php
/**
 * app/Views/livres/show.php
 * Détails d'un livre spécifique
 */
?>

<section class="section book-detail">
    <div class="container">

        <!-- Fil d'ariane / Retour -->
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= APP_URL ?>/livres" class="btn btn--link btn--sm">
                &larr; Retour au catalogue
            </a>
        </nav>

        <div class="book-detail__layout">
            <!-- Left: Cover -->
            <aside class="book-detail__aside">
                <div class="book-detail__cover-wrapper">
                    <img src="<?= $livre['couverture'] ? APP_URL . $livre['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                        alt="<?= htmlspecialchars($livre['titre']) ?>" class="book-detail__cover" loading="lazy">

                    <?php if (isset($_SESSION['user'])): ?>
                        <?php
                        $favModel = new Favorite();
                        $isFav = $favModel->isFavorite($_SESSION['user']['id'], $livre['id']);
                        ?>
                        <button class="btn-favorite btn-favorite--large <?= $isFav ? 'active' : '' ?>"
                            data-id="<?= $livre['id'] ?>">
                            <svg viewBox="0 0 24 24" width="32" height="32">
                                <path
                                    d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                            </svg>
                        </button>
                    <?php endif; ?>

                    <?php if (!$livre['est_numerique']): ?>
                    <div
                        class="book-detail__status-badge <?= $livre['exemplaires_dispo'] > 1 ? '' : 'badge--unavailable' ?>">
                        <?php 
                            if ($livre['exemplaires_dispo'] > 1) echo 'Disponible';
                            elseif ($livre['exemplaires_dispo'] == 1) echo 'Lecture sur place';
                            else echo 'Indisponible';
                        ?>
                    </div>
                    <?php else: ?>
                    <div class="book-detail__status-badge" style="background: var(--color-accent);">
                        📱 Livre numérique
                    </div>
                    <?php endif; ?>
                </div>

                <div class="book-detail__actions">
                    <?php if ($livre['est_numerique']): ?>
                    <!-- Livre numérique : lecture en ligne -->  
                    <?php if (isset($_SESSION['user'])): ?>
                        <?php if (!empty($livre['fichier_numerique'])): ?>
                            <a href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>/lire"
                               class="btn btn--primary btn--lg btn--block" target="_blank">
                                📖 Lire ce livre
                            </a>
                            <p class="book-detail__status-info">
                                Ce livre s'ouvre directement dans votre navigateur.
                            </p>
                        <?php else: ?>
                            <button type="button" class="btn btn--secondary btn--lg btn--block" disabled>
                                Fichier non disponible
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?= APP_URL ?>/auth/login" class="btn btn--primary btn--lg btn--block">
                            🔐 Se connecter pour lire
                        </a>
                        <p class="book-detail__status-info">
                            Vous devez être connecté pour accéder aux livres numériques.
                        </p>
                    <?php endif; ?>

                <?php elseif ($livre['exemplaires_dispo'] > 1): ?>
                    <!-- Livre physique disponible -->
                    <form action="<?= APP_URL ?>/emprunts/creer" method="POST">
                        <input type="hidden" name="livre_id" value="<?= $livre['id'] ?>">
                        <?= csrfField() ?>
                        <?php if ($hasActiveBorrow): ?>
                            <button type="button" class="btn btn--secondary btn--lg btn--block" disabled>
                                🕒 Vous avez déjà ce livre
                            </button>
                            <p class="book-detail__status-info" style="color: var(--color-warning);">
                                Vous ne pouvez pas emprunter le même livre plusieurs fois simultanément.
                            </p>
                        <?php else: ?>
                            <button type="submit" class="btn btn--primary btn--lg btn--block">
                                📖 Emprunter ce livre
                            </button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <!-- Livre physique indisponible -->
                    <form action="<?= APP_URL ?>/reservations/creer" method="POST">
                        <input type="hidden" name="livre_id" value="<?= $livre['id'] ?>">
                        <?= csrfField() ?>
                        <?php if ($hasActiveBorrow): ?>
                            <button type="button" class="btn btn--secondary btn--lg btn--block" disabled>
                                🕒 Vous avez déjà ce livre
                            </button>
                            <p class="book-detail__status-info" style="color: var(--color-warning);">
                                Vous ne pouvez pas réserver un livre que vous avez déjà emprunté.
                            </p>
                        <?php elseif ($hasActiveReservation): ?>
                            <button type="button" class="btn btn--secondary btn--lg btn--block" disabled>
                                🔖 Vous avez déjà réservé
                            </button>
                            <p class="book-detail__status-info" style="color: var(--color-success);">
                                Votre demande est bien enregistrée dans votre liste de réservations.
                            </p>
                        <?php else: ?>
                            <button type="submit" class="btn btn--secondary btn--lg btn--block">
                                🔖 Réserver ce livre
                            </button>
                            <p class="book-detail__status-info">
                                <?php if ($livre['exemplaires_dispo'] == 1): ?>
                                    ⚠️ Le dernier exemplaire doit être lu sur place. Vous pouvez réserver le prochain retour.
                                <?php else: ?>
                                    Tous les exemplaires sont actuellement empruntés.
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
                </div>
            </aside>

            <!-- Right: Content -->
            <main class="book-detail__main">
                <p class="book-detail__category">
                    <?= htmlspecialchars($livre['categorie_nom'] ?: 'SANS CATÉGORIE') ?>
                </p>
                <h1 class="book-detail__title">
                    <?= htmlspecialchars($livre['titre']) ?>
                </h1>

                <?php if ($moyenne > 0): ?>
                    <div class="book-detail__rating">
                        <span class="stars-display">
                            <?= str_repeat('★', (int) round($moyenne)) . str_repeat('☆', 5 - (int) round($moyenne)) ?>
                        </span>
                        <span class="rating-value"><?= number_format($moyenne, 1) ?> / 5</span>
                        <span class="reviews-count">(<?= count($avis) ?> avis)</span>
                    </div>
                <?php endif; ?>

                <p class="book-detail__authors">
                    Par <strong>
                        <?= htmlspecialchars($livre['auteurs'] ?: 'Auteur inconnu') ?>
                    </strong>
                </p>

                <div class="book-detail__meta">
                    <div class="meta-item">
                        <span class="meta-label">Éditeur</span>
                        <span class="meta-value">
                            <?= htmlspecialchars($livre['editeur'] ?: 'Non spécifié') ?>
                        </span>
                    </div>
                    <?php if ($livre['date_publication']): ?>
                        <div class="meta-item">
                            <span class="meta-label">Date de publication</span>
                            <span class="meta-value">
                                <?php
                                $moisFR = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
                                $ts = strtotime($livre['date_publication']);
                                echo date('d ', $ts) . $moisFR[(int)date('n', $ts) - 1] . date(' Y', $ts);
                                ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <span class="meta-label">Langue</span>
                        <span class="meta-value">
                            <?= strtoupper($livre['langue']) ?>
                        </span>
                    </div>
                    <?php if ($livre['isbn13'] || $livre['isbn']): ?>
                        <div class="meta-item">
                            <span class="meta-label">ISBN</span>
                            <span class="meta-value">
                                <?= htmlspecialchars($livre['isbn13'] ?: $livre['isbn']) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <?php if ($livre['nombre_pages']): ?>
                        <div class="meta-item">
                            <span class="meta-label">Pages</span>
                            <span class="meta-value">
                                <?= $livre['nombre_pages'] ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="book-detail__description">
                    <h2 class="book-detail__section-title">Résumé</h2>
                    <div class="rich-text">
                        <?= nl2br(htmlspecialchars($livre['description'] ?: 'Aucune description disponible.')) ?>
                    </div>
                </div>

                <div class="book-detail__inventory">
                    <h2 class="book-detail__section-title">Disponibilité</h2>
                    <?php if ($livre['est_numerique']): ?>
                        <p>
                            <strong>Disponible en illimité</strong> — Accès immédiat pour tous les utilisateurs connectés.
                        </p>
                    <?php else: ?>
                        <p>
                            Il reste <strong>
                                <?= $livre['exemplaires_dispo'] ?>
                            </strong> exemplaire(s) disponible(s)
                            sur un total de <strong>
                                <?= $livre['exemplaires_total'] ?>
                            </strong>.
                        </p>
                    <?php endif; ?>
                </div>
            </main>
        </div>

        <!-- Similar Books -->
        <?php if (!empty($similaires)): ?>
            <section class="book-suggestions">
                <h2 class="book-suggestions__title">Dans la même catégorie</h2>
                <div class="books-grid">
                    <?php foreach ($similaires as $s): ?>
                        <article class="book-card">
                            <div class="book-card__cover">
                                <img src="<?= $s['couverture'] ? APP_URL . $s['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                    alt="<?= htmlspecialchars($s['titre']) ?>" loading="lazy">
                            </div>
                            <div class="book-card__body">
                                <h3 class="book-card__title">
                                    <a href="<?= APP_URL ?>/livres/<?= $s['id'] ?>">
                                        <?= htmlspecialchars($s['titre']) ?>
                                    </a>
                                </h3>
                                <p class="book-card__author">
                                    <?= htmlspecialchars($s['auteurs']) ?>
                                </p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Reviews Section -->
        <section class="book-reviews" id="reviews">
            <div class="reviews-header">
                <h2 class="section-title">Avis des lecteurs</h2>
                <?php if (isset($_SESSION['user'])): ?>
                    <button class="btn btn--secondary btn--sm" id="btn-show-review-form">Laisser un avis</button>
                <?php else: ?>
                    <a href="<?= APP_URL ?>/auth/login" class="btn btn--outline btn--sm">Connectez-vous pour noter</a>
                <?php endif; ?>
            </div>

            <!-- Review Form (Hidden by default) -->
            <?php if (isset($_SESSION['user'])): ?>
                <div class="review-form-wrapper" id="review-form" style="display:none;">
                    <form action="<?= APP_URL ?>/avis/creer" method="POST" class="premium-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="livre_id" value="<?= $livre['id'] ?>">

                        <div class="form-group">
                            <label>Votre note</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" id="star<?= $i ?>" name="note" value="<?= $i ?>" required>
                                    <label for="star<?= $i ?>" title="<?= $i ?> étoiles">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="commentaire">Votre commentaire</label>
                            <textarea name="commentaire" id="commentaire" rows="4"
                                placeholder="Qu'avez-vous pensé de ce livre ?" required></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary">Publier mon avis</button>
                            <button type="button" class="btn btn--ghost" id="btn-cancel-review">Annuler</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="reviews-list">
                <?php if (empty($avis)): ?>
                    <p class="empty-reviews">Soyez le premier à donner votre avis sur ce livre !</p>
                <?php else: ?>
                    <?php foreach ($avis as $a): ?>
                        <div class="review-card">
                            <div class="review-card__header">
                                <span class="review-card__author"><?= htmlspecialchars($a['prenom'] . ' ' . $a['nom']) ?></span>
                                <span class="review-card__date"><?php
                                    $moisFR = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
                                    $ts = strtotime($a['created_at']);
                                    echo date('d ', $ts) . $moisFR[(int)date('n', $ts) - 1] . date(' Y', $ts);
                                ?></span>
                            </div>
                            <div class="review-card__rating">
                                <?= str_repeat('★', (int) $a['note']) . str_repeat('☆', 5 - (int) $a['note']) ?>
                            </div>
                            <div class="review-card__content">
                                <?= nl2br(htmlspecialchars($a['commentaire'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btnShow = document.getElementById('btn-show-review-form');
        const btnCancel = document.getElementById('btn-cancel-review');
        const form = document.getElementById('review-form');

        if (btnShow && form) {
            btnShow.addEventListener('click', () => {
                form.style.display = 'block';
                btnShow.style.display = 'none';
            });
        }

        if (btnCancel && form) {
            btnCancel.addEventListener('click', () => {
                form.style.display = 'none';
                btnShow.style.display = 'inline-block';
            });
        }
    });
</script>

<style>
    .book-detail__layout {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 4rem;
        margin-top: 2rem;
        margin-bottom: 5rem;
    }

    .book-detail__cover-wrapper {
        position: relative;
        border-radius: var(--radius-xl);
        overflow: hidden;
        box-shadow: var(--shadow-xl);
        margin-bottom: 2rem;
    }

    .book-detail__cover {
        width: 100%;
        aspect-ratio: 3/4;
        object-fit: cover;
    }

    .book-detail__status-badge {
        position: absolute;
        top: 1rem;
        left: 1rem;
        padding: 0.35rem 0.85rem;
        background: var(--color-success);
        color: white;
        font-weight: 600;
        font-size: 0.85rem;
        border-radius: var(--radius-full);
    }

    .book-detail__status-badge.badge--unavailable {
        background: var(--color-danger);
    }

    .book-detail__actions {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .book-detail__status-info {
        font-size: 0.85rem;
        color: var(--color-text-muted);
        text-align: center;
    }

    .book-detail__category {
        display: inline-block;
        color: var(--color-primary);
        font-weight: 600;
        font-size: 0.85rem;
        background: var(--color-bg-alt);
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-full);
        margin-bottom: 1rem;
    }

    .book-detail__title {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--color-primary);
        line-height: 1.2;
        margin-bottom: 0.5rem;
    }

    .book-detail__authors {
        font-size: 1.15rem;
        color: var(--color-text-muted);
        margin-bottom: 2.5rem;
    }

    .book-detail__meta {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1.5rem;
        padding: 1.5rem;
        background: var(--color-bg-alt);
        border-radius: var(--radius-lg);
        margin-bottom: 3rem;
    }

    .meta-item {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .meta-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        font-weight: 700;
        color: var(--color-text-light);
        letter-spacing: 0.05em;
    }

    .meta-value {
        font-size: 1rem;
        font-weight: 600;
        color: var(--color-text);
    }

    .book-detail__section-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 1rem;
        color: var(--color-primary);
    }

    .book-detail__description {
        margin-bottom: 3rem;
    }

    .rich-text {
        line-height: 1.8;
        color: var(--color-text-muted);
        font-size: 1.05rem;
    }

    .book-suggestions {
        padding-top: 5rem;
        border-top: 1px solid var(--color-border);
    }

    .book-suggestions__title {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 2.5rem;
        text-align: center;
    }

    @media (max-width: 992px) {
        .book-detail__layout {
            grid-template-columns: 1fr;
            gap: 3rem;
        }

        .book-detail__aside {
            max-width: 320px;
            margin-inline: auto;
        }

        .book-detail__title {
            font-size: 2rem;
        }
    }
</style>