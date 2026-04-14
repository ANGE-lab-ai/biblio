<?php
// Vue pour lister les profils - Design responsive et premium
?>

<div class="admin-container">
    <!-- En-tête avec titre et bouton d'action -->
    <header class="admin-header flex justify-between items-center mb-8">
        <div>
            <h1 class="admin-title">🔐 Gestion des profils</h1>
            <p class="text-muted" style="margin-top: 0.5rem; font-size: 0.95rem;">
                Définissez les groupes d'accès et leurs permissions pour contrôler l'accès aux ressources
            </p>
        </div>
        <a href="<?= APP_URL ?>/admin/profiles/create" class="btn btn--primary btn--lg">
            <span style="margin-right: 0.5rem;">➕</span> Créer un profil
        </a>
    </header>

    <?php if (empty($profiles)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
            <h3>Aucun profil créé</h3>
            <p class="text-muted">Commencez par créer votre premier profil pour organiser les accès.</p>
            <a href="<?= APP_URL ?>/admin/profiles/create" class="btn btn--primary" style="margin-top: 1.5rem;">
                Créer le premier profil
            </a>
        </div>
    <?php else: ?>
        <!-- Grille responsive des profils -->
        <div class="profiles-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 2rem;">
            <?php foreach ($profiles as $profile): ?>
                <div class="profile-card card" style="display: flex; flex-direction: column; height: 100%; transition: all 0.3s ease; box-shadow: var(--shadow-sm);">
                    <!-- En-tête de la carte -->
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--color-border);">
                        <div style="display: flex; align-items: start; justify-content: space-between;">
                            <div style="flex: 1;">
                                <h3 style="margin: 0 0 0.5rem 0; font-size: 1.25rem; color: var(--color-dark);">
                                    <?= htmlspecialchars($profile['nom']) ?>
                                </h3>
                                <p style="margin: 0 0 1rem 0; color: var(--color-muted); font-size: 0.9rem; line-height: 1.5;">
                                    <?= htmlspecialchars($profile['description'] ?? 'Pas de description') ?>
                                </p>
                            </div>
                            <!-- Badge statut -->
                            <div style="margin-left: 1rem;">
                                <?php if ($profile['est_actif']): ?>
                                    <span class="badge" style="background-color: #10b981; color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                                        ✓ Actif
                                    </span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: #ef4444; color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600;">
                                        ✕ Inactif
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Permissions -->
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--color-border); flex-grow: 1;">
                        <p style="margin: 0 0 0.8rem 0; font-size: 0.85rem; font-weight: 600; color: var(--color-muted); text-transform: uppercase;">
                            Permissions
                        </p>
                        <?php if (!empty($profile['permissions'])): ?>
                            <div style="display: flex; flex-direction: column; gap: 0.6rem;">
                                <?php 
                                $permissionLabels = [
                                    'visiblite' => '👁️ Voir les livres',
                                    'emprunt' => '📚 Emprunter les livres',
                                    'lecture' => '📖 Lire les ebooks'
                                ];
                                foreach ($profile['permissions'] as $perm): 
                                    $label = $permissionLabels[$perm] ?? htmlspecialchars($perm);
                                ?>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
                                        <span style="color: #10b981; font-weight: bold;">✓</span>
                                        <span><?= $label ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="margin: 0; color: var(--color-muted); font-size: 0.9rem;">Aucune permission définie</p>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div style="padding: 1.5rem; display: flex; gap: 0.8rem; flex-wrap: wrap;">
                        <a href="<?= APP_URL ?>/admin/profiles/<?= $profile['id'] ?>/edit" 
                           class="btn btn--outline" style="flex: 1; text-align: center;">
                            ✏️ Modifier
                        </a>
                        <?php if ($profile['nom'] !== 'public'): ?>
                            <form method="POST" 
                                  action="<?= APP_URL ?>/admin/profiles/<?= $profile['id'] ?>/delete"
                                  style="flex: 1;"
                                  onsubmit="return confirm('⚠️ ATTENTION\n\nVous êtes sur le point de supprimer le profil :\n\n📂 ' + '<?= htmlspecialchars($profile['nom']) ?>' + '\n\nCette action est DÉFINITIVE et ne peut pas être annulée.\n\nVoulez-vous vraiment continuer ?');">
                                <?= csrfField() ?>
                                <button type="submit" 
                                        class="btn btn--outline-danger" 
                                        style="width: 100%; text-align: center;">
                                    🗑️ Supprimer
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
    .profile-card:hover {
        box-shadow: var(--shadow-md);
        transform: translateY(-4px);
    }

    @media (max-width: 768px) {
        .profiles-grid {
            grid-template-columns: 1fr !important;
        }
        
        .admin-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .admin-header > a {
            width: 100%;
            margin-top: 1rem;
        }
    }
</style>
