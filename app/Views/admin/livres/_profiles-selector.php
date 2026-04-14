<?php
/**
 * app/Views/admin/livres/_profiles-selector.php
 * Sélection des profils autorisés pour un livre
 */

$livreProfile = isset($livreProfile) ? $livreProfile : new LivreProfile();
$profile = new Profile();
$allProfiles = $profile->getActive();

// Priorité au "old" input après une erreur
$oldProfileIds = Session::get('old')['profile_ids'] ?? null;

if ($oldProfileIds !== null) {
    $livreProfileIds = array_map('intval', $oldProfileIds);
} else {
    $livreProfileIds = !empty($livre) ? array_map(
        fn($p) => (int)$p['profile_id'], 
        $livreProfile->getProfilesByLivre($livre['id'])
    ) : [];
}
?>

<div class="card mt-8">
    <div class="card-header">
        <h3 class="v-section__title" style="border: none; padding: 0; margin: 0;">
            ⚖️ Profils autorisés
        </h3>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-4">
            Sélectionnez les profils d'utilisateurs qui peuvent accéder à ce livre.
            L'utilisateur doit posséder l'un de ces profils pour voir l'ouvrage.
        </p>

        <?php if (empty($allProfiles)): ?>
            <div class="alert alert--warning mb-0">
                Aucun profil actif trouvé. <a href="<?= APP_URL ?>/admin/profiles">Gérer les profils</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($allProfiles as $prof): ?>
                    <div class="form-check">
                        <input 
                            class="form-check-input" 
                            type="checkbox" 
                            name="profile_ids[]" 
                            value="<?= (int)$prof['id'] ?>" 
                            id="profile_<?= (int)$prof['id'] ?>"
                            <?= in_array((int)$prof['id'], $livreProfileIds) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="profile_<?= (int)$prof['id'] ?>">
                            <strong><?= e($prof['nom']) ?></strong>
                            <?php if ($prof['description']): ?>
                                <div class="text-muted smaller"><?= e($prof['description']) ?></div>
                            <?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="alert alert--info mt-6 mb-0">
                <strong>Conseil :</strong> 
                Un livre "public" doit être assigné au profil "Public". 
                Si aucun profil n'est coché, le livre pourrait être invisible pour certains utilisateurs.
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .smaller { font-size: 0.8rem; }
    .grid { display: grid; }
    .grid-cols-1 { grid-template-columns: 1fr; }
    @media (min-width: 768px) {
        .grid-cols-2 { grid-template-columns: 1fr 1fr; }
    }
    .gap-4 { gap: 1rem; }
    .mt-8 { margin-top: 2rem; }
    .mt-6 { margin-top: 1.5rem; }
</style>
