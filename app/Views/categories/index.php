<?php
/**
 * app/Views/categories/index.php
 */
?>
<section class="section">
    <div class="container">
        <h1 class="section__title">Parcourir par Catégorie</h1>
        <p class="section__subtitle">Explorez notre bibliothèque par thématique.</p>

        <div class="taxonomy-grid mt-12"
            style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem;">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= APP_URL ?>/categories/<?= $cat['id'] ?>" class="taxonomy-card card"
                    style="text-decoration: none; transition: transform 0.2s;">
                    <h3 style="color: var(--color-primary); margin-bottom: 0.5rem;">
                        <?= e($cat['nom']) ?>
                    </h3>
                    <?php if ($cat['description']): ?>
                        <p
                            style="font-size: 0.9rem; color: var(--color-text-muted); line-clamp: 2; display: -webkit-box; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= e($cat['description']) ?>
                        </p>
                    <?php endif; ?>
                    <div style="margin-top: 1rem; font-weight: 600; font-size: 0.85rem; color: var(--color-accent);">
                        <?= $cat['livres_count'] ?> livre(s)
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>