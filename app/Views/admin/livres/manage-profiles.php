<?php
// Vue pour gérer les profils autorisés pour un livre
?>
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <h1>Gérer les profils autorisés</h1>
            <h5 class="text-muted"><?php echo htmlspecialchars($livre['titre']); ?></h5>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5>Sélectionnez les profils autorisés pour ce livre</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/admin/books/<?php echo $livre['id']; ?>/manage-profiles">
                        <?php if (empty($profiles)): ?>
                            <div class="alert alert-warning">Aucun profil disponible. Créez d'abord des profils.</div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($profiles as $profile): ?>
                                    <div class="list-group-item">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="profile_ids[]" 
                                                   value="<?php echo $profile['id']; ?>" 
                                                   id="profile_<?php echo $profile['id']; ?>"
                                                   <?php echo in_array($profile['id'], $livreProfileIds) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="profile_<?php echo $profile['id']; ?>">
                                                <strong><?php echo htmlspecialchars($profile['nom']); ?></strong>
                                                <?php if ($profile['description']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($profile['description']); ?></small>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Enregistrer les modifications
                                </button>
                                <a href="/admin/books/<?php echo $livre['id']; ?>" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>À propos</h5>
                </div>
                <div class="card-body">
                    <p><strong>Type de livre :</strong> 
                        <?php echo $livre['est_numerique'] ? 'Numérique (ebook)' : 'Physique'; ?>
                    </p>
                    <p><strong>Statut :</strong> 
                        <?php echo $livre['est_actif'] ? '<span class="badge bg-success">Actif</span>' : '<span class="badge bg-danger">Inactif</span>'; ?>
                    </p>
                    
                    <?php if (!$livre['est_numerique']): ?>
                        <p><strong>Exemplaires disponibles :</strong> 
                            <?php echo $livre['exemplaires_dispo'] . '/' . $livre['exemplaires_total']; ?>
                        </p>
                    <?php endif; ?>

                    <hr>
                    <p class="text-muted"><small>
                        Les utilisateurs pourront accéder à ce livre uniquement s'ils ont un profil 
                        autorisé ET si leur profil a les permissions nécessaires.
                    </small></p>
                </div>
            </div>
        </div>
    </div>
</div>
