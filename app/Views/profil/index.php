<main class="container">
    <header class="page-header mt-8 mb-8">
        <h1 class="page-title">Mon profil</h1>
        <p class="text-muted">Gérez vos informations personnelles et votre compte.</p>
    </header>

    <?php require_once APP_PATH . '/Views/layouts/partials/flash.php'; ?>

    <div class="grid" style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem; align-items: start;">

        <!-- Colonne Gauche: Informations du Profil -->
        <div class="card p-6">
            <h2 class="h3 mb-6">Informations personnelles</h2>

            <form action="<?= APP_URL ?>/profil" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group mb-4">
                        <label for="prenom" class="form-label">Prénom</label>
                        <input type="text" id="prenom" name="prenom" class="form-control"
                            value="<?= htmlspecialchars($utilisateur['prenom']) ?>" required>
                    </div>

                    <div class="form-group mb-4">
                        <label for="nom" class="form-label">Nom</label>
                        <input type="text" id="nom" name="nom" class="form-control"
                            value="<?= htmlspecialchars($utilisateur['nom']) ?>" required>
                    </div>
                </div>

                <div class="form-group mb-6">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" id="email" class="form-control bg-gray-100"
                        value="<?= htmlspecialchars($utilisateur['email']) ?>" readonly disabled>
                    <small class="text-muted">L'adresse email ne peut pas être modifiée.</small>
                </div>

                <div class="form-group mb-6">
                    <label for="avatar" class="form-label">Photo de profil (Avatar)</label>
                    <input type="file" id="avatar" name="avatar" class="form-control" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <small class="text-muted">Format recommandé : PNG, JPG. Taille max : 2Mo.</small>
                </div>

                <hr class="mb-6">
                <h3 class="h4 mb-4">Changer le mot de passe</h3>
                <p class="text-sm text-muted mb-4">Laissez ces champs vides si vous ne souhaitez pas modifier votre mot
                    de passe.</p>

                <div class="form-group mb-4">
                    <label for="mot_de_passe_actuel" class="form-label">Mot de passe actuel</label>
                    <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" class="form-control">
                </div>

                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group mb-4">
                        <label for="nouveau_mot_de_passe" class="form-label">Nouveau mot de passe</label>
                        <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe"
                            class="form-control" minlength="6">
                    </div>

                    <div class="form-group mb-6">
                        <label for="confirmer_mot_de_passe" class="form-label">Confirmer le mot de passe</label>
                        <input type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe"
                            class="form-control" minlength="6">
                    </div>
                </div>

                <div class="flex justify-end gap-4 mt-6">
                    <button type="submit" class="btn btn--primary">Enregistrer les modifications</button>
                </div>
            </form>
        </div>

        <!-- Colonne Droite: Résumé & Activité -->
        <div class="flex" style="flex-direction: column; gap: 2rem;">

            <div class="card p-6" style="text-align: center;">
                <?php if (!empty($utilisateur['avatar'])): ?>
                    <div class="avatar mb-4" style="width: 80px; height: 80px; margin: 0 auto; border-radius: 50%; overflow: hidden;">
                        <img src="<?= APP_URL . htmlspecialchars($utilisateur['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                <?php else: ?>
                    <div class="avatar mb-4"
                        style="width: 80px; height: 80px; margin: 0 auto; background: var(--color-primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; border-radius: 50%;">
                        <?= strtoupper(substr($utilisateur['prenom'], 0, 1) . substr($utilisateur['nom'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <h3 class="h4 mb-1">
                    <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
                </h3>
                <p class="text-muted text-sm mb-4">Membre depuis le
                    <?= date('d/m/Y', strtotime($utilisateur['created_at'])) ?>
                </p>
                <span class="badge badge--success">Compte actif</span>
            </div>

            <div class="card p-6">
                <h3 class="h5 mb-4 border-b pb-2">Résumé de l'activité</h3>
                <ul class="list-none m-0 p-0">
                    <li class="flex justify-between items-center py-2 border-b">
                        <span class="text-muted">Emprunts en cours</span>
                        <strong>
                            <?= $activeLoansCount ?>
                        </strong>
                    </li>
                    <li class="flex justify-between items-center py-2">
                        <span class="text-muted">Livres favoris</span>
                        <strong>
                            <?= $favoritesCount ?>
                        </strong>
                    </li>
                </ul>
                <div class="mt-4 text-center">
                    <a href="<?= APP_URL ?>/emprunts" class="btn btn--outline w-full mb-2">Voir mes emprunts</a>
                    <a href="<?= APP_URL ?>/favoris" class="btn btn--outline w-full">Voir mes favoris</a>
                </div>
            </div>

        </div>
    </div>
</main>