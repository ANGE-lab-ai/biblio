<?php
// Vue pour créer/éditer un profil - Design premium et responsive
$isEdit = isset($profile) && $profile;
$action = $isEdit ? (APP_URL . "/admin/profiles/" . $profile['id'] . "/update") : (APP_URL . "/admin/profiles/store");
?>

<div class="admin-container">
    <!-- En-tête -->
    <header class="admin-header mb-8">
        <a href="<?= APP_URL ?>/admin/profiles" class="btn btn--link btn--sm" style="margin-bottom: 1rem; padding: 0;">
            ← Retour aux profils
        </a>
        <h1 class="admin-title">
            <?php echo htmlspecialchars($title); ?>
        </h1>
        <p class="text-muted" style="margin-top: 0.5rem; font-size: 0.95rem;">
            <?php echo $isEdit ? 'Modifiez les paramètres et permissions de ce profil' : 'Créez un nouveau groupe d\'accès avec ses permissions'; ?>
        </p>
    </header>

    <div style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem;">
        <!-- Formulaire principal -->
        <div>
            <form method="POST" action="<?php echo $action; ?>" class="card" style="padding: 2rem;">
                <!-- Nom du profil -->
                <div class="form-group mb-6">
                    <label for="nom" class="form-label" style="font-weight: 600; font-size: 0.95rem;">
                        🏷️ Nom du profil *
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="nom" 
                           name="nom" 
                           required
                           placeholder="Exemple: public, cadre, comptable..."
                           value="<?php echo htmlspecialchars($profile['nom'] ?? ''); ?>"
                           style="padding: 0.75rem; border-radius: 8px; border: 1px solid var(--color-border); font-size: 1rem;">
                    <small class="text-muted" style="display: block; margin-top: 0.5rem;">
                        Utilisé pour identifier le groupe d'accès
                    </small>
                </div>

                <!-- Description -->
                <div class="form-group mb-6">
                    <label for="description" class="form-label" style="font-weight: 600; font-size: 0.95rem;">
                        📝 Description
                    </label>
                    <textarea class="form-control" 
                              id="description" 
                              name="description" 
                              rows="3"
                              placeholder="Décrivez le rôle et l'objectif de ce profil..."
                              style="padding: 0.75rem; border-radius: 8px; border: 1px solid var(--color-border); font-size: 1rem; resize: vertical;">
<?php echo htmlspecialchars($profile['description'] ?? ''); ?></textarea>
                    <small class="text-muted" style="display: block; margin-top: 0.5rem;">
                        Optionnel - utilisé pour documenter ce profil
                    </small>
                </div>

                <!-- Permissions -->
                <div class="form-group mb-8" style="border-top: 2px solid var(--color-border); padding-top: 2rem;">
                    <label style="font-weight: 600; font-size: 1rem; display: block; margin-bottom: 1.5rem;">
                        ✨ Permissions *
                    </label>

                    <div style="display: grid; gap: 1rem;">
                        <!-- Permission Visibilité -->
                        <div style="padding: 1.5rem; border: 2px solid var(--color-border); border-radius: 12px; cursor: pointer; transition: all 0.3s ease;"
                             onclick="document.getElementById('perm_visiblite').click();">
                            <div style="display: flex; align-items: flex-start;">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       name="permissions[]" 
                                       value="visiblite" 
                                       id="perm_visiblite"
                                       <?php echo isset($profile['permissions']) && in_array('visiblite', $profile['permissions']) ? 'checked' : ''; ?>
                                       style="margin-top: 0.3rem; cursor: pointer;">
                                <div style="margin-left: 1rem; flex: 1;">
                                    <label for="perm_visiblite" style="font-weight: 600; margin: 0; cursor: pointer; font-size: 1rem;">
                                        👁️ Voir les livres
                                    </label>
                                    <p style="color: var(--color-muted); margin: 0.3rem 0 0 0; font-size: 0.9rem; line-height: 1.5;">
                                        Les utilisateurs de ce profil peuvent naviguer et voir le catalogue selon les livres assignés.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Permission Emprunt -->
                        <div style="padding: 1.5rem; border: 2px solid var(--color-border); border-radius: 12px; cursor: pointer; transition: all 0.3s ease;"
                             onclick="document.getElementById('perm_emprunt').click();">
                            <div style="display: flex; align-items: flex-start;">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       name="permissions[]" 
                                       value="emprunt" 
                                       id="perm_emprunt"
                                       <?php echo isset($profile['permissions']) && in_array('emprunt', $profile['permissions']) ? 'checked' : ''; ?>
                                       style="margin-top: 0.3rem; cursor: pointer;">
                                <div style="margin-left: 1rem; flex: 1;">
                                    <label for="perm_emprunt" style="font-weight: 600; margin: 0; cursor: pointer; font-size: 1rem;">
                                        📚 Emprunter les livres physiques
                                    </label>
                                    <p style="color: var(--color-muted); margin: 0.3rem 0 0 0; font-size: 0.9rem; line-height: 1.5;">
                                        Permet d'emprunter les livres en format papier présents dans la bibliothèque (14 jours par défaut).
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Permission Lecture -->
                        <div style="padding: 1.5rem; border: 2px solid var(--color-border); border-radius: 12px; cursor: pointer; transition: all 0.3s ease;"
                             onclick="document.getElementById('perm_lecture').click();">
                            <div style="display: flex; align-items: flex-start;">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       name="permissions[]" 
                                       value="lecture" 
                                       id="perm_lecture"
                                       <?php echo isset($profile['permissions']) && in_array('lecture', $profile['permissions']) ? 'checked' : ''; ?>
                                       style="margin-top: 0.3rem; cursor: pointer;">
                                <div style="margin-left: 1rem; flex: 1;">
                                    <label for="perm_lecture" style="font-weight: 600; margin: 0; cursor: pointer; font-size: 1rem;">
                                        📖 Lire les ebooks
                                    </label>
                                    <p style="color: var(--color-muted); margin: 0.3rem 0 0 0; font-size: 0.9rem; line-height: 1.5;">
                                        Donne accès à la lectrice numérique pour consulter les PDF et ebooks directement en ligne.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statut (seulement en édition) -->
                <?php if ($isEdit): ?>
                    <div class="form-group mb-8" style="border-top: 2px solid var(--color-border); padding-top: 2rem;">
                        <div style="display: flex; align-items: center;">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   id="est_actif" 
                                   name="est_actif"
                                   value="1"
                                   <?php echo ($profile['est_actif'] ?? 0) ? 'checked' : ''; ?>
                                   style="cursor: pointer;">
                            <label for="est_actif" style="margin-left: 0.8rem; cursor: pointer; font-weight: 500;">
                                ✓ Profil actif
                                <br>
                                <small style="color: var(--color-muted); font-weight: 400;">
                                    Les utilisateurs ne peuvent être assignés qu'à des profils actifs
                                </small>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Actions -->
                <div style="display: flex; gap: 1rem; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--color-border);">
                    <button type="submit" class="btn btn--primary btn--lg" style="flex: 1; text-align: center;">
                        <span style="margin-right: 0.5rem;">💾</span>
                        <?php echo $isEdit ? 'Mettre à jour' : 'Créer le profil'; ?>
                    </button>
                    <a href="<?= APP_URL ?>/admin/profiles" class="btn btn--outline btn--lg" style="flex: 1; text-align: center;">
                        Annuler
                    </a>
                </div>
            </form>
        </div>

        <!-- Sidebar - Guide des permissions -->
        <aside style="display: flex; flex-direction: column; gap: 2rem;">
            <!-- Guide des permissions -->
            <div class="card" style="padding: 1.5rem;">
                <h3 style="margin: 0 0 1rem 0; font-size: 1rem; font-weight: 600;">
                    💡 Guide des Permissions
                </h3>
                <div style="font-size: 0.9rem; line-height: 1.6; color: var(--color-muted);">
                    <p style="margin: 0 0 1rem 0;">
                        <strong>Profils</strong> = Groupes d'accès (Public, Cadre, Comptable, etc.)
                    </p>
                    <p style="margin: 0 0 1rem 0;">
                        <strong>Permissions</strong> = Capacités que chaque groupe peut faire
                    </p>
                    <p style="margin: 0;">
                        <strong>Accès livres</strong> = Vous assignez les livres à chaque profil
                    </p>
                </div>
            </div>

            <!-- Exemple -->
            <div class="card" style="padding: 1.5rem; background-color: #f9fafb;">
                <h3 style="margin: 0 0 1rem 0; font-size: 0.95rem; font-weight: 600;">
                    📌 Exemple : Profil "Public"
                </h3>
                <div style="font-size: 0.85rem; color: var(--color-muted); line-height: 1.6;">
                    <p style="margin: 0 0 0.5rem 0;">✓ Voir les livres publics</p>
                    <p style="margin: 0 0 0.5rem 0;">✓ Emprunter les livres</p>
                    <p style="margin: 0;">✓ Lire les ebooks</p>
                </div>
            </div>
        </aside>
    </div>
</div>

<style>
    @media (max-width: 1200px) {
        [style*="display: grid; grid-template-columns: 1fr 350px"] {
            display: block !important;
        }
        
        aside {
            margin-top: 2rem;
        }
    }

    @media (max-width: 768px) {
        .admin-container {
            padding: 1rem;
        }
    }
</style>
