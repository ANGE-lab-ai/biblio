<?php
/**
 * app/Views/admin/categories/index.php
 */
?>
<div class="admin-container">
    <header class="admin-header">
        <h1 class="admin-title">Gestion des Catégories</h1>
    </header>

    <div class="admin-grid" style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem;">
        <div class="card overflow-x-auto">
            <table class="table w-full data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Slug</th>
                        <th>Livres</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong>
                                    <?= e($cat['nom']) ?>
                                </strong></td>
                            <td><code><?= e($cat['slug']) ?></code></td>
                            <td>
                                <?= $cat['livres_count'] ?>
                            </td>
                            <td class="admin-actions-cell">
                                <form action="<?= APP_URL ?>/admin/categories/<?= $cat['id'] ?>/delete" method="POST"
                                    onsubmit="return confirm('Supprimer cette catégorie ?')">
                                    <?= csrfField() ?>
                                    <button type="submit" class="btn btn--icon btn--danger">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Ajouter une catégorie</h3>
            <form action="<?= APP_URL ?>/admin/categories" method="POST" class="mt-4">
                <?= csrfField() ?>
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Slug (optionnel)</label>
                    <input type="text" name="slug" class="form-control">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn--primary btn--block">Enregistrer</button>
            </form>
        </div>
    </div>
</div>