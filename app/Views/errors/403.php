<div class="error-container">
    <div class="error__code">403</div>
    <h1 class="error__title">Accès Interdit</h1>
    <p class="error__message">
        Halte-là ! Vous n'avez pas les autorisations nécessaires pour accéder à cette section secrète de la
        bibliothèque.
    </p>
    <div class="error__actions">
        <?php if (empty($_SESSION['user'])): ?>
            <a href="<?= APP_URL ?>/auth/login" class="btn btn--primary">Se connecter</a>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/" class="btn btn--outline">Retour à l'accueil</a>
    </div>
</div>