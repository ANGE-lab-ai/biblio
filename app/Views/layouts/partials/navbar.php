<nav class="navbar">
    <div class="container navbar__inner">
        <a href="<?= APP_URL ?>/" class="navbar__brand">
            📚
            <?= APP_NAME ?>
        </a>

        <ul class="navbar__links">
            <li><a href="<?= APP_URL ?>/livres">Catalogue</a></li>

            <?php if (!empty($_SESSION['user'])): ?>
                <li><a href="<?= APP_URL ?>/emprunts">Emprunts</a></li>
                <li><a href="<?= APP_URL ?>/reservations">Réservations</a></li>

                <?php if (in_array($_SESSION['user']['role'], ['admin', 'bibliothecaire'])): ?>
                    <li><a href="<?= APP_URL ?>/admin">Gestion</a></li>
                <?php endif; ?>

                <li class="navbar__user">
                    <?= htmlspecialchars($_SESSION['user']['prenom']) ?>
                    <a href="<?= APP_URL ?>/auth/logout" class="btn btn--sm btn--outline">Déconnexion</a>
                </li>
            <?php else: ?>
                <li><a href="<?= APP_URL ?>/auth/login" class="btn btn--sm">Connexion</a></li>
                <li><a href="<?= APP_URL ?>/auth/register" class="btn btn--sm btn--outline">Inscription</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>