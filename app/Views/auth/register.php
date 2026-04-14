<?php
/**
 * app/Views/auth/register.php
 * Formulaire d'inscription responsive avec validation JS et PHP
 */
?>

<section class="section" style="padding: 2rem 0; min-height: calc(100vh - 160px); display: flex; align-items: center;">
    <div class="container" style="width: 100%;">
        <div class="form-card" style="margin-top: 0; margin-bottom: 0;">
            <header style="text-align: center; margin-bottom: 2rem;">
                <h1 class="form-card__title">Créer un compte</h1>
                <p class="form-card__subtitle">Rejoignez BiblioNum pour emprunter vos premiers livres.</p>
            </header>

            <form id="register-form" action="<?= url('/auth/register') ?>" method="POST" novalidate>
                <?= csrfField() ?>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <!-- Prénom -->
                    <div class="form-group">
                        <label for="prenom" class="form-label">Prénom <span class="required">*</span></label>
                        <input type="text" id="prenom" name="prenom" class="form-control" placeholder="Jean" required
                            value="<?= e($_POST['prenom'] ?? '') ?>">
                        <div class="form-feedback form-feedback--invalid" id="error-prenom"></div>
                    </div>

                    <!-- Nom -->
                    <div class="form-group">
                        <label for="nom" class="form-label">Nom <span class="required">*</span></label>
                        <input type="text" id="nom" name="nom" class="form-control" placeholder="Dupont" required
                            value="<?= e($_POST['nom'] ?? '') ?>">
                        <div class="form-feedback form-feedback--invalid" id="error-nom"></div>
                    </div>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                        placeholder="jean.dupont@exemple.com" required value="<?= e($_POST['email'] ?? '') ?>">
                    <div class="form-feedback form-feedback--invalid" id="error-email"></div>
                    <small class="form-hint">Votre email servira d'identifiant.</small>
                </div>

                <!-- Mot de passe -->
                <div class="form-group">
                    <label for="mot_de_passe" class="form-label">Mot de passe <span class="required">*</span></label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                        placeholder="••••••••" required>
                    <div class="form-feedback form-feedback--invalid" id="error-mot_de_passe"></div>
                    <small class="form-hint">8 caractères minimum.</small>
                </div>

                <!-- Confirmation -->
                <div class="form-group">
                    <label for="confirmation" class="form-label">Confirmer le mot de passe <span
                            class="required">*</span></label>
                    <input type="password" id="confirmation" name="confirmation" class="form-control"
                        placeholder="••••••••" required>
                    <div class="form-feedback form-feedback--invalid" id="error-confirmation"></div>
                </div>

                <div class="form-check" style="margin-bottom: 1.5rem;">
                    <input type="checkbox" id="tos" name="tos" required>
                    <label for="tos" class="form-check-label">
                        J'accepte les <a href="#"
                            style="color: var(--color-primary); text-decoration: underline;">conditions
                            d'utilisation</a>.
                    </label>
                </div>

                <button type="submit" class="btn btn--primary btn--block btn--lg" id="submit-btn">
                    S'inscrire
                </button>

                <p style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: var(--color-text-muted);">
                    Déjà un compte ? <a href="<?= url('/auth/login') ?>"
                        style="color: var(--color-primary); font-weight: 600;">Se connecter</a>
                </p>
            </form>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('register-form');
        const inputs = {
            prenom: document.getElementById('prenom'),
            nom: document.getElementById('nom'),
            email: document.getElementById('email'),
            mdp: document.getElementById('mot_de_passe'),
            conf: document.getElementById('confirmation'),
            tos: document.getElementById('tos')
        };

        const errors = {
            prenom: document.getElementById('error-prenom'),
            nom: document.getElementById('error-nom'),
            email: document.getElementById('error-email'),
            mdp: document.getElementById('error-mot_de_passe'),
            conf: document.getElementById('error-confirmation')
        };

        /**
         * Affiche ou efface une erreur pour un champ
         */
        const toggleError = (field, message) => {
            const input = inputs[field];
            const errorEl = errors[field];

            if (!input || !errorEl) return;

            if (message) {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
                errorEl.textContent = message;
            } else {
                input.classList.remove('is-invalid');
                input.classList.add('is-valid');
                errorEl.textContent = '';
            }
        };

        /**
         * Validations en temps réel
         */
        inputs.prenom.addEventListener('input', () => {
            toggleError('prenom', inputs.prenom.value.trim().length < 2 ? 'Le prénom est trop court.' : '');
        });

        inputs.nom.addEventListener('input', () => {
            toggleError('nom', inputs.nom.value.trim().length < 2 ? 'Le nom est trop court.' : '');
        });

        inputs.email.addEventListener('input', () => {
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            toggleError('email', !regex.test(inputs.email.value) ? 'Email invalide.' : '');
        });

        inputs.mdp.addEventListener('input', () => {
            toggleError('mdp', inputs.mdp.value.length < 8 ? '8 caractères minimum requis.' : '');
            if (inputs.conf.value) {
                toggleError('conf', inputs.mdp.value !== inputs.conf.value ? 'Les mots de passe ne correspondent pas.' : '');
            }
        });

        inputs.conf.addEventListener('input', () => {
            toggleError('conf', inputs.mdp.value !== inputs.conf.value ? 'Les mots de passe ne correspondent pas.' : '');
        });

        /**
         * Validation à la soumission
         */
        form.addEventListener('submit', (e) => {
            let hasError = false;

            if (inputs.prenom.value.trim().length < 2) { toggleError('prenom', 'Le prénom est requis.'); hasError = true; }
            if (inputs.nom.value.trim().length < 2) { toggleError('nom', 'Le nom est requis.'); hasError = true; }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(inputs.email.value)) { toggleError('email', 'Email requis.'); hasError = true; }
            if (inputs.mdp.value.length < 8) { toggleError('mdp', '8 caractères minimum.'); hasError = true; }
            if (inputs.mdp.value !== inputs.conf.value) { toggleError('conf', 'Confirmation incorrecte.'); hasError = true; }

            if (!inputs.tos.checked) {
                alert('Vous devez accepter les conditions d\'utilisation.');
                hasError = true;
            }

            if (hasError) {
                e.preventDefault();
                // Scroll au premier champ en erreur
                const firstError = document.querySelector('.is-invalid');
                if (firstError) firstError.focus();
            }
        });
    });
</script>
