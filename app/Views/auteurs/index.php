<?php
/**
 * app/Views/auteurs/index.php
 */
?>
<section class="section">
    <div class="container">
        <h1 class="section__title">Parcourir par Auteur</h1>
        <p class="section__subtitle">Découvrez les œuvres de vos écrivains préférés.</p>

        <div class="taxonomy-grid mt-12"
            style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem;">
            <?php foreach ($auteurs as $a): ?>
                <a href="<?= APP_URL ?>/auteurs/<?= $a['id'] ?>" class="taxonomy-card card" style="text-decoration: none;">
                    <h3 style="color: var(--color-primary); margin-bottom: 0.5rem;">
                        <?= e($a['prenom']) ?>
                        <?= e($a['nom']) ?>
                    </h3>
                    <div style="font-weight: 600; font-size: 0.85rem; color: var(--color-accent);">
                        <?= $a['livres_count'] ?> livre(s)
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>