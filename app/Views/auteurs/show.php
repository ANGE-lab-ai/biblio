<?php
/**
 * app/Views/auteurs/show.php
 */
?>
<section class="section">
    <div class="container">
        <header class="catalog-header">
            <div>
                <h1 class="section__title">
                    <?= e($auteur['prenom']) ?>
                    <?= e($auteur['nom']) ?>
                </h1>
                <?php if ($auteur['biographie']): ?>
                    <p class="section__subtitle">
                        <?= e($auteur['biographie']) ?>
                    </p>
                <?php endif; ?>
            </div>
            <a href="<?= APP_URL ?>/auteurs" class="btn btn--outline">Retour aux auteurs</a>
        </header>

        <div class="books-grid mt-12">
            <?php if (empty($livres)): ?>
                <div class="empty-state">
                    <p>Aucun livre trouvé pour cet auteur.</p>
                </div>
            <?php else: ?>
                <?php foreach ($livres as $livre): ?>
                    <article class="book-card">
                        <div class="book-card__cover">
                            <img src="<?= $livre['couverture'] ? APP_URL . $livre['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                alt="<?= e($livre['titre']) ?>">
                        </div>
                        <div class="book-card__body">
                            <h3 class="book-card__title">
                                <a href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>">
                                    <?= e($livre['titre']) ?>
                                </a>
                            </h3>
                            <p class="book-card__author">
                                <?= e($livre['auteurs']) ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>