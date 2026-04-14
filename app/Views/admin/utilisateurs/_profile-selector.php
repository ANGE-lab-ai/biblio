<?php
// Partielle vue pour sélectionner le profil d'un utilisateur
// À inclure dans app/Views/admin/utilisateurs/form.php (ou équivalent)

$profile = new Profile();
$profiles = $profile->getActive();
$currentProfileId = isset($user['profile_id']) ? $user['profile_id'] : null;
?>

<div class="mb-3">
    <label for="profile_id" class="form-label">
        <i class="fas fa-user-shield"></i>
        Profil de l'utilisateur *
    </label>
    <select class="form-select" id="profile_id" name="profile_id" required>
        <option value="">-- Sélectionner un profil --</option>
        <?php foreach ($profiles as $prof): ?>
            <option value="<?php echo $prof['id']; ?>" 
                    <?php echo $currentProfileId == $prof['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($prof['nom']); ?>
                <?php if ($prof['description']): ?>
                    - <?php echo htmlspecialchars(substr($prof['description'], 0, 40)); ?>...
                <?php endif; ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small class="form-text text-muted">
        Le profil détermine quels livres l'utilisateur peut voir et emprunter.
        <a href="/admin/profiles" target="_blank">Gérer les profils</a>
    </small>
</div>

<?php if ($currentProfileId): ?>
    <div class="alert alert-info mb-3">
        <?php 
        $selectedProfile = null;
        foreach ($profiles as $prof) {
            if ($prof['id'] == $currentProfileId) {
                $selectedProfile = $prof;
                break;
            }
        }
        
        if ($selectedProfile):
            $permService = new PermissionService();
            // Afficher les permissions du profil
            $permissions = [
                'visiblite' => 'Voir les livres',
                'emprunt' => 'Emprunter les livres physiques',
                'lecture' => 'Lire les ebooks'
            ];
        ?>
            <strong>Permissions du profil "<?php echo htmlspecialchars($selectedProfile['nom']); ?>":</strong>
            <ul class="mb-0">
                <?php foreach ($permissions as $perm => $desc): ?>
                    <li>✓ <?php echo htmlspecialchars($desc); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>
