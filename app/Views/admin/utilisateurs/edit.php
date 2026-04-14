<?php
/**
 * app/Views/admin/utilisateurs/edit.php
 * Formulaire d'édition d'utilisateur
 */
?>

<div class="admin-container">
    <header class="admin-header mb-6">
        <a href="<?= APP_URL ?>/admin/utilisateurs" class="btn btn--link btn--sm mb-2">← Retour à la liste</a>
        <h1 class="admin-title">Modifier :
            <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
        </h1>
    </header>

    <?php require_once APP_PATH . '/Views/layouts/partials/flash.php'; ?>

    <div class="card card--form">
        <form action="<?= APP_URL ?>/admin/utilisateurs/<?= $utilisateur['id'] ?>/edit" method="POST">
            <?= csrfField() ?>

            <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label for="prenom" class="form-label">Prénom</label>
                    <input type="text" id="prenom" name="prenom" class="form-control"
                        value="<?= htmlspecialchars($_SESSION['old']['prenom'] ?? $utilisateur['prenom']) ?>" required>
                    <?php if (isset($_SESSION['errors']['prenom'])): ?>
                        <span class="form-error">
                            <?= $_SESSION['errors']['prenom'] ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nom" class="form-label">Nom</label>
                    <input type="text" id="nom" name="nom" class="form-control"
                        value="<?= htmlspecialchars($_SESSION['old']['nom'] ?? $utilisateur['nom']) ?>" required>
                    <?php if (isset($_SESSION['errors']['nom'])): ?>
                        <span class="form-error">
                            <?= $_SESSION['errors']['nom'] ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group mt-4">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                    value="<?= htmlspecialchars($_SESSION['old']['email'] ?? $utilisateur['email']) ?>" required>
                <?php if (isset($_SESSION['errors']['email'])): ?>
                    <span class="form-error">
                        <?= $_SESSION['errors']['email'] ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="form-grid mt-4" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label for="role" class="form-label">Rôle</label>
                    <select id="role" name="role" class="form-control">
                        <option value="utilisateur" <?= ($_SESSION['old']['role'] ?? $utilisateur['role']) === 'utilisateur' ? 'selected' : '' ?>>Utilisateur</option>
                        <option value="bibliothecaire" <?= ($_SESSION['old']['role'] ?? $utilisateur['role']) === 'bibliothecaire' ? 'selected' : '' ?>>Bibliothécaire</option>
                        <option value="admin" <?= ($_SESSION['old']['role'] ?? $utilisateur['role']) === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">&nbsp;</label>
                    <div class="flex items-center gap-2 mt-2">
                        <input type="checkbox" id="est_actif" name="est_actif" value="1"
                            <?= ($_SESSION['old']['est_actif'] ?? $utilisateur['est_actif']) ? 'checked' : '' ?>>
                        <label for="est_actif">Compte actif</label>
                    </div>
                </div>
            </div>

            <div class="alert alert--info mt-6">
                <p>Laissez les champs de mot de passe vides pour conserver le mot de passe actuel.</p>
            </div>

            <div class="form-grid mt-4" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label for="mot_de_passe" class="form-label">Nouveau mot de passe (optionnel)</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control">
                    <?php if (isset($_SESSION['errors']['mot_de_passe'])): ?>
                        <span class="form-error">
                            <?= $_SESSION['errors']['mot_de_passe'] ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="mot_de_passe_confirm" class="form-label">Confirmer le mot de passe</label>
                    <input type="password" id="mot_de_passe_confirm" name="mot_de_passe_confirm" class="form-control">
                    <?php if (isset($_SESSION['errors']['mot_de_passe_confirm'])): ?>
                        <span class="form-error">
                            <?= $_SESSION['errors']['mot_de_passe_confirm'] ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="my-6">

            <?php include ROOT_PATH . '/app/Views/admin/utilisateurs/_profile-selector.php'; ?>

            <div class="form-actions mt-8 flex justify-end gap-3">
                <a href="<?= APP_URL ?>/admin/utilisateurs" class="btn btn--outline">Annuler</a>
                <button type="submit" class="btn btn--primary">Mettre à jour l'utilisateur</button>
            </div>
        </form>
    </div>
</div>

<?php
// Nettoyer les erreurs et l'ancienne saisie après affichage
unset($_SESSION['errors'], $_SESSION['old']);
?>