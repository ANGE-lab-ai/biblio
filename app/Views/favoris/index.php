<?php
/**
 * app/Views/favoris/index.php
 * Liste des favoris de l'utilisateur
 */
?>

<div class="container container--narrow py-8">
    <div class="page-header">
        <h1 class="page-title">Mes favoris</h1>
        <p class="page-subtitle">Retrouvez ici tous les livres que vous avez mis de côté.</p>
    </div>

    <?php if (empty($favoris)): ?>
        <div class="empty-state">
            <div class="empty-state__icon">❤️</div>
            <h2 class="empty-state__title">Aucun favori</h2>
            <p class="empty-state__text">Vous n'avez pas encore ajouté de livres à vos favoris.</p>
            <a href="<?= APP_URL ?>/livres" class="btn btn--primary mt-4">Parcourir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($favoris as $livre): ?>
                <article class="book-card" id="book-<?= $livre['id'] ?>">
                    <div class="book-card__cover">
                        <img src="<?= $livre['couverture'] ? APP_URL . $livre['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                            alt="<?= htmlspecialchars($livre['titre']) ?>" loading="lazy">
                        <button class="btn-favorite active" data-id="<?= $livre['id'] ?>" title="Retirer des favoris">
                            <svg viewBox="0 0 24 24" width="24" height="24">
                                <path
                                    d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                            </svg>
                        </button>
                    </div>
                    <div class="book-card__body">
                        <h3 class="book-card__title">
                            <a href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>">
                                <?= htmlspecialchars($livre['titre']) ?>
                            </a>
                        </h3>
                        <p class="book-card__author">
                            <?= htmlspecialchars($livre['auteurs']) ?>
                        </p>
                        <div class="book-card__footer">
                            <span class="category-badge">
                                <?= htmlspecialchars($livre['categorie_nom']) ?>
                            </span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
    .btn-favorite {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(255, 255, 255, 0.9);
        border: none;
        border-radius: 50%;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.2s, background 0.2s;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        z-index: 10;
    }

    .btn-favorite svg {
        fill: #ccc;
        transition: fill 0.3s;
    }

    .btn-favorite.active svg {
        fill: #e74c3c;
    }

    .btn-favorite:hover {
        transform: scale(1.1);
        background: #fff;
    }

    .btn-favorite.animating {
        animation: heartBeat 0.4s ease;
    }

    @keyframes heartBeat {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.3);
        }

        100% {
            transform: scale(1);
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.btn-favorite').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const livreId = btn.dataset.id;
                const formData = new FormData();
                formData.append('livre_id', livreId);
                formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?? '' ?>');

                try {
                    const response = await fetch('<?= APP_URL ?>/favoris/toggle', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await response.json();

                    if (data.success) {
                        btn.classList.add('animating');
                        setTimeout(() => btn.classList.remove('animating'), 400);

                        if (data.action === 'removed') {
                            btn.classList.remove('active');
                            // Si on est sur la page favoris, on peut masquer la carte
                            if (window.location.pathname.includes('/favoris')) {
                                const card = document.getElementById('book-' + livreId);
                                card.style.opacity = '0';
                                setTimeout(() => card.remove(), 300);
                            }
                        } else {
                            btn.classList.add('active');
                        }
                    }
                } catch (error) {
                    console.error('Erreur favoris:', error);
                }
            });
        });
    });
</script>