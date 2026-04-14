<?php
/**
 * app/Views/auth/login.php
 * Formulaire de connexion responsive
 */
?>

<section class="section" style="padding: 2rem 0; min-height: calc(100vh - 160px); display: flex; align-items: center;">
    <div class="container" style="width: 100%;">
        <div class="form-card" style="margin-top: 0; margin-bottom: 0;">
            <header style="text-align: center; margin-bottom: 1rem;">
                <h1 class="form-card__title" style="margin-bottom: 0.25rem;">Connexion</h1>
                <p class="form-card__subtitle" style="margin-bottom: 0;">Accédez à votre espace BiblioNum.</p>
            </header>

            <form action="<?= url('/auth/login') ?>" method="POST">
                <?= csrfField() ?>

                <!-- Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="votre@email.com"
                        required autofocus value="<?= e($_POST['email'] ?? '') ?>">
                </div>

                <!-- Mot de passe -->
                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label for="mot_de_passe" class="form-label">Mot de passe</label>
                        <?php // <a href="#" style="font-size: 0.75rem; color: var(--color-primary);">Oublié ?</a> ?>
                    </div>
                    <div style="position: relative;">
                        <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                            placeholder="••••••••" required style="padding-right: 2.5rem;">
                        <button type="button" id="togglePassword"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--color-text-muted); padding: 0.25rem; outline: none; display: flex; align-items: center; justify-content: center;"
                            aria-label="Afficher le mot de passe">
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg id="eyeSlashIcon" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="20"
                                height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path
                                    d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                                </path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Se souvenir de moi -->
                <div class="form-check" style="margin-bottom: 1rem;">
                    <input type="checkbox" id="remember_me" name="remember_me">
                    <label for="remember_me" class="form-check-label">
                        Se souvenir de moi
                    </label>
                </div>

                <button type="submit" class="btn btn--primary btn--block btn--lg">
                    Se connecter
                </button>

                <!-- Inscription -->
                <div style="margin-top: 1.5rem; text-align: center; border-top: 1px solid var(--color-border); padding-top: 1rem;">
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); margin-bottom: 0.5rem;">
                        Nouveau sur BiblioNum ?
                    </p>
                    <a href="<?= url('/auth/register') ?>" class="btn btn--outline btn--block">
                        Créer un compte
                    </a>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('mot_de_passe');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeSlashIcon = document.getElementById('eyeSlashIcon');

        if (togglePassword && password && eyeIcon && eyeSlashIcon) {
            togglePassword.addEventListener('click', function () {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);

                if (type === 'password') {
                    eyeIcon.style.display = 'block';
                    eyeSlashIcon.style.display = 'none';
                    this.setAttribute('aria-label', 'Afficher le mot de passe');
                } else {
                    eyeIcon.style.display = 'none';
                    eyeSlashIcon.style.display = 'block';
                    this.setAttribute('aria-label', 'Masquer le mot de passe');
                }
            });
        }
    });
</script>