<?php
/**
 * app/Views/admin/livres/edit.php
 * Formulaire de modification d'un livre
 */
$errors = Session::get('errors', []);
Session::delete('errors');
$old = Session::get('old', []);
Session::delete('old');
?>

<section class="section admin-form">
    <div class="container container--sm">
        <header class="section__header">
            <h1 class="section__title">Modifier le livre</h1>
            <p class="section__subtitle">Mettez à jour les informations de "<?= e($livre['titre']) ?>".</p>
        </header>

        <form action="<?= APP_URL ?>/admin/livres/<?= $livre['id'] ?>/edit" method="POST" enctype="multipart/form-data" class="form-card">
            <?= csrfField() ?>

            <div class="form-grid">
                <!-- Titre -->
                <div class="form-group">
                    <label for="titre" class="form-label">Titre du livre <span class="required">*</span></label>
                    <input type="text" name="titre" id="titre"
                        class="form-control <?= isset($errors['titre']) ? 'is-invalid' : '' ?>"
                        value="<?= e($old['titre'] ?? $livre['titre']) ?>" required>
                    <?php if (isset($errors['titre'])): ?>
                        <span class="form-feedback--invalid"><?= $errors['titre'] ?></span>
                    <?php endif; ?>
                </div>

                <!-- Auteurs -->
                <div class="form-group">
                    <label for="auteur_ids" class="form-label">Auteur(s) existant(s)</label>
                    <select name="auteur_ids[]" id="auteur_ids"
                        class="form-control <?= isset($errors['auteur_ids']) ? 'is-invalid' : '' ?>" multiple
                        style="height: 120px;" onchange="toggleAuteurRequired()">
                        <?php 
                        $currentAuteurs = $old['auteur_ids'] ?? $auteurIds;
                        foreach ($auteurs as $auteur): 
                        ?>
                            <option value="<?= $auteur['id'] ?>" <?= in_array($auteur['id'], $currentAuteurs) ? 'selected' : '' ?>>
                                <?= e($auteur['prenom'] . ' ' . $auteur['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint">Maintenez Ctrl (ou Cmd) pour sélectionner plusieurs auteurs existants.</p>
                    
                    <label for="nouvel_auteur" class="form-label mt-3">Ou ajouter un nouvel auteur</label>
                    <input type="text" name="nouvel_auteur" id="nouvel_auteur" 
                           class="form-control <?= isset($errors['nouvel_auteur']) ? 'is-invalid' : '' ?>" 
                           placeholder="Ex: Victor Hugo" value="<?= e($old['nouvel_auteur'] ?? '') ?>" 
                           oninput="toggleAuteurRequired()">
                    <p class="form-hint">Saisissez "Prénom Nom". Cet auteur sera créé et associé au livre.</p>

                    <?php if (isset($errors['auteur_ids'])): ?>
                        <span class="form-feedback--invalid"><?= $errors['auteur_ids'] ?></span>
                    <?php endif; ?>
                </div>

                <!-- Catégorie -->
                <div class="form-group">
                    <label for="categorie_id" class="form-label">Catégorie <span class="required">*</span></label>
                    <select name="categorie_id" id="categorie_id"
                        class="form-control <?= isset($errors['categorie_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Sélectionner --</option>
                        <?php 
                        $currentCat = $old['categorie_id'] ?? $livre['categorie_id'];
                        foreach ($categories as $cat): 
                        ?>
                            <option value="<?= $cat['id'] ?>" <?= $currentCat == $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['categorie_id'])): ?>
                        <span class="form-feedback--invalid"><?= $errors['categorie_id'] ?></span>
                    <?php endif; ?>
                </div>

                <!-- ISBN -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="isbn" class="form-label">ISBN-10</label>
                        <input type="text" name="isbn" id="isbn"
                            class="form-control <?= isset($errors['isbn']) ? 'is-invalid' : '' ?>"
                            value="<?= e($old['isbn'] ?? $livre['isbn'] ?? '') ?>">
                        <?php if (isset($errors['isbn'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['isbn'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="isbn13" class="form-label">ISBN-13</label>
                        <input type="text" name="isbn13" id="isbn13" 
                            class="form-control <?= isset($errors['isbn13']) ? 'is-invalid' : '' ?>"
                            value="<?= e($old['isbn13'] ?? $livre['isbn13'] ?? '') ?>">
                        <?php if (isset($errors['isbn13'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['isbn13'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Édition info -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="editeur" class="form-label">Éditeur</label>
                        <input type="text" name="editeur" id="editeur" 
                            class="form-control <?= isset($errors['editeur']) ? 'is-invalid' : '' ?>"
                            value="<?= e($old['editeur'] ?? $livre['editeur'] ?? '') ?>">
                        <?php if (isset($errors['editeur'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['editeur'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="date_publication" class="form-label">Date de publication</label>
                        <input type="date" name="date_publication" id="date_publication" 
                            class="form-control <?= isset($errors['date_publication']) ? 'is-invalid' : '' ?>"
                            value="<?= e($old['date_publication'] ?? $livre['date_publication'] ?? '') ?>">
                        <?php if (isset($errors['date_publication'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['date_publication'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="langue" class="form-label">Langue</label>
                        <select name="langue" id="langue" 
                            class="form-control <?= isset($errors['langue']) ? 'is-invalid' : '' ?>">
                            <?php $currentLangue = $old['langue'] ?? $livre['langue'] ?? 'fr'; ?>
                            <option value="fr" <?= $currentLangue == 'fr' ? 'selected' : '' ?>>Français</option>
                            <option value="en" <?= $currentLangue == 'en' ? 'selected' : '' ?>>Anglais</option>
                            <option value="es" <?= $currentLangue == 'es' ? 'selected' : '' ?>>Espagnol</option>
                        </select>
                        <?php if (isset($errors['langue'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['langue'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="nombre_pages" class="form-label">Nombre de pages</label>
                        <input type="number" name="nombre_pages" id="nombre_pages" 
                            class="form-control <?= isset($errors['nombre_pages']) ? 'is-invalid' : '' ?>"
                            value="<?= e($old['nombre_pages'] ?? $livre['nombre_pages'] ?? '') ?>" min="0">
                        <?php if (isset($errors['nombre_pages'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['nombre_pages'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" id="exemplaires-group">
                        <label for="exemplaires_total" class="form-label">Nombre d'exemplaires total <span class="required">*</span></label>
                        <input type="number" name="exemplaires_total" id="exemplaires_total" 
                            class="form-control <?= isset($errors['exemplaires_total']) ? 'is-invalid' : '' ?>"
                            value="<?= e($old['exemplaires_total'] ?? $livre['exemplaires_total'] ?? '1') ?>" min="1">
                        <p class="form-hint">Non applicable pour les livres numériques (disponibilité illimitée).</p>
                        <?php if (isset($errors['exemplaires_total'])): ?>
                            <span class="form-feedback--invalid"><?= $errors['exemplaires_total'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group" style="display: flex; flex-direction: column; gap: 0.75rem; padding-bottom: 0.75rem; justify-content: flex-end;">
                        <label class="form-check">
                            <?php $currentActive = isset($old['est_actif']) ? true : (bool) ($livre['est_actif'] ?? true); ?>
                            <input type="checkbox" name="est_actif" id="est_actif_checkbox" <?= $currentActive ? 'checked' : '' ?>>
                            <span class="form-check-label">Livre actif (visible dans le catalogue)</span>
                        </label>
                        <label class="form-check">
                            <?php $currentNumeric = isset($old['est_numerique']) ? true : (bool) ($livre['est_numerique'] ?? false); ?>
                            <input type="checkbox" name="est_numerique" id="est_numerique_checkbox" 
                                <?= $currentNumeric ? 'checked' : '' ?> onchange="toggleEbookField()">
                            <span class="form-check-label">Livre numérique (eBook)</span>
                        </label>
                    </div>
                </div>

                <!-- Upload eBook (Conditionnel) -->
                <div class="form-group" id="ebook-upload-group" style="display: <?= $currentNumeric ? 'block' : 'none' ?>; background: var(--color-bg-alt); padding: 1.5rem; border-radius: var(--radius-md); border: 1px dashed var(--color-border);">
                    <label for="fichier_numerique" class="form-label" style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 1.2rem;">📱</span> Fichier numérique (PDF ou EPUB)
                    </label>
                    <?php if (!empty($livre['fichier_numerique'])): ?>
                        <p class="form-hint mb-2">
                            <strong>Fichier actuel :</strong> <code><?= htmlspecialchars(basename($livre['fichier_numerique'])) ?></code>
                        </p>
                    <?php endif; ?>
                    <input type="file" name="fichier_numerique" id="fichier_numerique" class="form-control <?= isset($errors['fichier_numerique']) ? 'is-invalid' : '' ?>" accept=".pdf,.epub">
                    <p class="form-hint mt-2 mb-0">Max 20Mo. Laissez vide pour conserver le fichier actuel.</p>
                    <?php if (isset($errors['fichier_numerique'])): ?>
                        <span class="form-feedback--invalid"><?= $errors['fichier_numerique'] ?></span>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label for="description" class="form-label">Description / Résumé</label>
                    <textarea name="description" id="description" 
                        class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                        rows="5"><?= e($old['description'] ?? $livre['description'] ?? '') ?></textarea>
                    <?php if (isset($errors['description'])): ?>
                        <span class="form-feedback--invalid"><?= $errors['description'] ?></span>
                    <?php endif; ?>
                </div>

                <!-- Couverture -->
                <div class="form-group">
                    <label for="couverture" class="form-label">Remplacer l'image de couverture</label>
                    <div class="upload-wrapper">
                        <input type="file" name="couverture" id="couverture" 
                            class="form-control <?= isset($errors['couverture']) ? 'is-invalid' : '' ?>" 
                            accept="image/*" onchange="previewImage(this)">
                        <div id="image-preview" class="image-preview mt-3">
                            <img src="<?= $livre['couverture'] ? APP_URL . e($livre['couverture']) : APP_URL . '/assets/img/default-book.webp' ?>"
                                alt="Aperçu">
                        </div>
                    </div>
                    <p class="form-hint">Laissez vide pour conserver l'image actuelle. JPG, PNG ou WEBP. Max 2Mo.</p>
                    <?php if (isset($errors['couverture'])): ?>
                        <span class="form-feedback--invalid"><?= $errors['couverture'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Profils autorisés -->
            <?php include ROOT_PATH . '/app/Views/admin/livres/_profiles-selector.php'; ?>

            <div class="form-actions mt-5">
                <a href="<?= APP_URL ?>/admin/livres" class="btn btn--outline">Annuler</a>
                <button type="submit" class="btn btn--primary">Mettre à jour le livre</button>
            </div>
        </form>
    </div>
</section>

<script>
    function previewImage(input) {
        const preview = document.getElementById('image-preview');
        const previewImg = preview.querySelector('img');

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                previewImg.src = e.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function toggleAuteurRequired() {
        const select = document.getElementById('auteur_ids');
        const input = document.getElementById('nouvel_auteur');
        
        if (input.value.trim() !== '') {
            select.removeAttribute('required');
        } else if (select.selectedOptions.length === 0) {
            select.setAttribute('required', 'required');
        } else {
            select.removeAttribute('required');
        }
    }

    function toggleEbookField() {
        const checkbox = document.getElementById('est_numerique_checkbox');
        const ebookGroup = document.getElementById('ebook-upload-group');
        const exemplairesGroup = document.getElementById('exemplaires-group');
        const exemplairesInput = document.getElementById('exemplaires_total');
        
        if (checkbox.checked) {
            ebookGroup.style.display = 'block';
            exemplairesGroup.style.opacity = '0.6';
            exemplairesGroup.style.pointerEvents = 'none';
            exemplairesInput.value = '999';
        } else {
            ebookGroup.style.display = 'none';
            exemplairesGroup.style.opacity = '1';
            exemplairesGroup.style.pointerEvents = 'auto';
            if (exemplairesInput.value === '999') {
                exemplairesInput.value = '<?= $livre["exemplaires_total"] ?? 1 ?>';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        toggleAuteurRequired();
        toggleEbookField();
    });
</script>

<style>
    .container--sm {
        max-width: 800px;
    }

    .form-card {
        background: var(--color-surface);
        padding: 2.5rem;
        border-radius: var(--radius-xl);
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-lg);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        padding-top: 2rem;
        border-top: 1px solid var(--color-border);
    }

    .image-preview {
        margin-top: 1rem;
        max-width: 200px;
        border-radius: var(--radius-md);
        overflow: hidden;
        border: 2px dashed var(--color-border);
        padding: 0.5rem;
    }

    .image-preview img {
        width: 100%;
        height: auto;
        display: block;
    }

    .mt-3 {
        margin-top: 1rem;
    }

    .mt-5 {
        margin-top: 3rem;
    }

    @media (max-width: 600px) {
        .form-row {
            grid-template-columns: 1fr;
            gap: 0;
        }
    }
</style>