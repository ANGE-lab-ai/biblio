<?php
/**
 * app/Views/admin/auteurs/index.php
 */
?>
<div class="admin-container">
    <header class="admin-header">
        <h1 class="admin-title">Gestion des auteurs</h1>
    </header>

    <div class="admin-grid" style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem;">
        <div class="card overflow-x-auto">
            <table class="table w-full data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Livres</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auteurs as $a): ?>
                        <tr>
                            <td><strong>
                                    <?= e($a['nom']) ?>
                                </strong></td>
                            <td>
                                <?= e($a['prenom']) ?>
                            </td>
                            <td>
                                <?= $a['livres_count'] ?>
                            </td>
                            <td class="admin-actions-cell">
                                <form action="<?= APP_URL ?>/admin/auteurs/<?= $a['id'] ?>/delete" method="POST"
                                    onsubmit="return confirm('Supprimer cet auteur ?')">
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
            <h3>Ajouter un auteur</h3>
            <form action="<?= APP_URL ?>/admin/auteurs" method="POST" class="mt-4">
                <?= csrfField() ?>
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" class="form-control">
                </div>
                <div class="form-group">
                    <label>Biographie</label>
                    <textarea name="biographie" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn--primary btn--block">Enregistrer</button>
            </form>
        </div>
    </div>
</div>