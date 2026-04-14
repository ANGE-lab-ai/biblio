<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <meta name="description" content="Bibliothèque numérique — catalogue, emprunts et réservations en ligne.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        const savedTheme = localStorage.getItem('theme') || 'light';
        if (savedTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
    <?php if (file_exists(ROOT_PATH . '/public/assets/css/app.min.css')): ?>
        <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.min.css">
    <?php else: ?>
        <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
    <?php endif; ?>

    <style>
        /* Heart icon styles */
        .btn-favorite {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s, background 0.2s, box-shadow 0.2s;
            box-shadow: var(--shadow-sm);
            z-index: 10;
        }

        .btn-favorite svg {
            fill: #ccc;
            transition: fill 0.3s, transform 0.3s;
        }

        .btn-favorite.active svg {
            fill: #e74c3c;
        }

        .btn-favorite:hover {
            transform: scale(1.1);
            background: #fff;
            box-shadow: var(--shadow-md);
        }

        .btn-favorite.btn-favorite--large {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
        }

        .btn-favorite.animating svg {
            animation: heartBeat 0.4s ease;
        }

        @keyframes heartBeat {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.3);
            }

            100% {
                transform: scale(1);
            }
        }

        .btn-favorite.loading {
            opacity: 0.7;
            pointer-events: none;
        }

        /* Notification persistante des emprunts en attente */
        #borrow-notification {
            background: linear-gradient(135deg, #fff3cd 0%, #fffbea 100%);
            border-color: #ffc107;
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.1);
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        #borrow-notification .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            transition: all 0.2s ease;
        }

        #borrow-notification .btn-warning:hover {
            background-color: #ffb300;
            border-color: #ffb300;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 193, 7, 0.3);
        }
        /* CSS for global validation badge in nav */
        .nav-validation-link {
            display: flex !important;
            align-items: center !important;
            gap: 6px;
            position: relative;
        }
        .nav-badge {
            background: #f59e0b;
            color: #fff;
            font-size: 0.73rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>

<body>

    <!-- ══════════════════════════════════
     NOTIFICATIONS PERSISTANTES
══════════════════════════════════════ -->
    <?php if (!empty($pending_validations_count) && $pending_validations_count > 0): ?>
        <div id="borrow-notification" class="alert alert-warning alert-dismissible fade show position-sticky top-0"
            role="alert" style="z-index: 9991; border-radius: 0; margin: 0; background: #fffbeb; border-bottom: 2px solid #f59e0b;">
            <div class="container d-flex align-items-center justify-content-between flex-wrap gap-3 py-2">
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size: 1.5rem;">⚖️</span>
                    <div>
                        <strong><?= $pending_validations_count ?> action<?= $pending_validations_count > 1 ? 's' : '' ?> en attente de validation</strong>
                        <p class="mb-0 small text-muted">Les emprunts, retours ou avis nécessitent votre attention.</p>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= APP_URL ?>/admin/validations"
                        class="btn btn-sm btn-warning text-dark fw-700">
                        📦 Ouvrir le centre de validation
                    </a>
                </div>
            </div>
        </div>
    <?php elseif (!empty($pending_borrows) && is_array($pending_borrows)): ?>
        <!-- On garde l'ancien système pour les cas où pending_validations_count n'est pas setté (compatibilité) -->
        <div id="borrow-notification" class="alert alert-warning alert-dismissible fade show position-sticky top-0"
            role="alert" style="z-index: 9999; border-radius: 0; margin: 0;">
            <div class="container d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill" style="font-size: 1.3rem;"></i>
                    <div>
                        <strong><?= count($pending_borrows) ?> demande<?= count($pending_borrows) > 1 ? 's' : '' ?> d'emprunt en attente</strong>
                        <p class="mb-0 small text-muted">Cliquez ci-dessous pour traiter les demandes</p>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= APP_URL ?>/admin/emprunts?statut=en_attente"
                        class="btn btn-sm btn-warning text-dark fw-600">
                        <i class="bi bi-list-check"></i> Voir les demandes
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════
     NAVBAR
══════════════════════════════════════ -->
    <?php if (empty($hide_header_footer)): ?>
        <header>
            <nav class="navbar" aria-label="Navigation principale">
                <div class="container navbar__inner">

                    <!-- Marque -->
                    <a href="<?= APP_URL ?>/" class="navbar__brand" aria-label="<?= APP_NAME ?> — Accueil">
                        <div class="navbar__brand-icon" aria-hidden="true">📚</div>
                        <div class="navbar__brand-text">
                            Biblio<span>Num</span>
                        </div>
                    </a>

                    <!-- Liens desktop -->
                    <ul class="navbar__links" role="list">
                        <li><a href="<?= APP_URL ?>/">Accueil</a></li>
                        <li><a href="<?= APP_URL ?>/livres">Livres</a></li>
                        <li><a href="<?= APP_URL ?>/livres?categorie=1">Catégories</a></li>

                        <?php if (!empty($_SESSION['user'])): ?>
                            <li><a href="<?= APP_URL ?>/emprunts">Emprunts</a></li>
                            <li><a href="<?= APP_URL ?>/reservations">Réservations</a></li>

                            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                                <li><a href="<?= APP_URL ?>/admin">Admin</a></li>
                                <li>
                                    <a href="<?= APP_URL ?>/admin/validations" class="nav-validation-link">
                                        Validations
                                        <?php if (!empty($pending_validations_count) && $pending_validations_count > 0): ?>
                                            <span class="nav-badge"><?= $pending_validations_count ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <li class="dropdown" style="margin-left: .5rem;">
                            <?php if (!empty($_SESSION['user'])): ?>
                                <button class="profile-toggle" id="profileDropdown" aria-label="Menu profil">
                                    <?php if (!empty($_SESSION['user']['avatar'])): ?>
                                        <div class="profile-avatar" style="padding: 0; overflow: hidden; background: transparent;">
                                            <img src="<?= APP_URL . htmlspecialchars($_SESSION['user']['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                        </div>
                                    <?php else: ?>
                                        <div class="profile-avatar">
                                            <?= strtoupper(substr($_SESSION['user']['prenom'], 0, 1) . substr($_SESSION['user']['nom'] ?? '', 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="profile-name"><?= htmlspecialchars($_SESSION['user']['prenom']) ?></span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity: .6;">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>
                                <div class="dropdown__menu" aria-labelledby="profileDropdown">
                                    <a href="<?= APP_URL ?>/profil" class="dropdown__item">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                            <circle cx="12" cy="7" r="4" />
                                        </svg>
                                        Mon profil
                                    </a>
                                    <div class="dropdown__divider"></div>
                                    <a href="<?= APP_URL ?>/auth/logout" class="dropdown__item"
                                        style="color: var(--color-danger) !important;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                            <polyline points="16 17 21 12 16 7" />
                                            <line x1="21" y1="12" x2="9" y2="12" />
                                        </svg>
                                        Déconnexion
                                    </a>
                                </div>
                            <?php else: ?>
                                <button class="profile-toggle" id="guestDropdown" aria-label="Menu compte">
                                    <div class="profile-avatar" style="background: rgba(255,255,255,.1);">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                            style="color: white;">
                                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                            <circle cx="12" cy="7" r="4" />
                                        </svg>
                                    </div>
                                    <span class="profile-name">Compte</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity: .6;">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>
                                <div class="dropdown__menu" aria-labelledby="guestDropdown">
                                    <a href="<?= APP_URL ?>/auth/login" class="dropdown__item">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h4" />
                                            <polyline points="10 17 15 12 10 7" />
                                            <line x1="15" y1="12" x2="3" y2="12" />
                                        </svg>
                                        Connexion
                                    </a>
                                    <a href="<?= APP_URL ?>/auth/register" class="dropdown__item">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <line x1="19" y1="8" x2="19" y2="14" />
                                            <line x1="22" y1="11" x2="16" y2="11" />
                                        </svg>
                                        Inscription
                                    </a>
                                </div>
                            <?php endif; ?>
                        </li>

                        <li style="margin-left: .5rem; display: flex; align-items: center;">
                            <button class="theme-toggle btn btn--outline-light btn--sm"
                                style="padding: 0.4rem; border-radius: 50%; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;"
                                aria-label="Basculer le thème">
                                <svg class="theme-icon-moon" style="display: none;" xmlns="http://www.w3.org/2000/svg"
                                    width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                </svg>
                                <svg class="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="5"></circle>
                                    <line x1="12" y1="1" x2="12" y2="3"></line>
                                    <line x1="12" y1="21" x2="12" y2="23"></line>
                                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                    <line x1="1" y1="12" x2="3" y2="12"></line>
                                    <line x1="21" y1="12" x2="23" y2="12"></line>
                                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                                </svg>
                            </button>
                        </li>
                    </ul>

                    <!-- Burger mobile -->
                    <button class="navbar__burger" aria-label="Menu" aria-expanded="false" aria-controls="navbar-drawer">
                        <span class="burger-line"></span>
                        <span class="burger-line"></span>
                        <span class="burger-line"></span>
                    </button>
                </div>
            </nav>

            <!-- Overlay mobile -->
            <div class="navbar__overlay" id="navbar-overlay" aria-hidden="true"></div>

            <!-- Drawer mobile -->
            <nav id="navbar-drawer" class="navbar__drawer" aria-label="Menu mobile">
                <div class="drawer-header">
                    <div class="navbar__brand">
                        <div class="navbar__brand-icon">📚</div>
                        <div class="navbar__brand-text">Biblio<span>Num</span></div>
                    </div>
                    <button class="drawer-close" aria-label="Fermer le menu">✕</button>
                </div>

                <div class="drawer-content">
                    <a href="<?= APP_URL ?>/">🏠 Accueil</a>
                    <a href="<?= APP_URL ?>/livres">📖 Livres</a>
                    <a href="<?= APP_URL ?>/livres?categorie=1">🗂️ Catégories</a>

                    <?php if (!empty($_SESSION['user'])): ?>
                        <a href="<?= APP_URL ?>/profil">👤 Mon profil</a>
                        <a href="<?= APP_URL ?>/favoris">❤️ Favoris</a>
                        <a href="<?= APP_URL ?>/emprunts">📋 Emprunts</a>
                        <a href="<?= APP_URL ?>/reservations">🔖 Réservations</a>
                        <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                            <hr class="drawer-divider">
                            <a href="<?= APP_URL ?>/admin">⚙️ Gestion</a>
                            <a href="<?= APP_URL ?>/admin/validations" class="flex justify-between items-center">
                                ⚖️ Centre de validation
                                <?php if (!empty($pending_validations_count) && $pending_validations_count > 0): ?>
                                    <span class="badge badge--warning"><?= $pending_validations_count ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                        <div class="drawer-actions">
                            <a href="<?= APP_URL ?>/auth/logout" class="btn btn--outline btn--full">Déconnexion</a>
                        </div>
                    <?php else: ?>
                        <div class="drawer-actions">
                            <a href="<?= APP_URL ?>/auth/login" class="btn btn--primary btn--full">Connexion</a>
                            <a href="<?= APP_URL ?>/auth/register" class="btn btn--outline btn--full mt-4">Inscription</a>
                        </div>
                    <?php endif; ?>

                    <div class="drawer-actions mt-3" style="text-align: center; margin-top: 1rem;">
                        <button class="theme-toggle btn btn--outline btn--full"
                            style="display: flex; justify-content: center; gap: 0.5rem; border-color: var(--color-border); color: var(--color-text);">
                            <svg class="theme-icon-moon" style="display: none;" xmlns="http://www.w3.org/2000/svg"
                                width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                            <svg class="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="5"></circle>
                                <line x1="12" y1="1" x2="12" y2="3"></line>
                                <line x1="12" y1="21" x2="12" y2="23"></line>
                                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                <line x1="1" y1="12" x2="3" y2="12"></line>
                                <line x1="21" y1="12" x2="23" y2="12"></line>
                                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                            </svg>
                            Changer de thème
                        </button>
                    </div>
                </div>
            </nav>
        </header>
    <?php endif; ?>

    <!-- ══════════════════════════════════
     NOTIFICATIONS & FEEDBACK
══════════════════════════════════════ -->
    <div id="global-loader" class="loader-bar" aria-hidden="true"></div>
    <div id="toast-container" class="toast-container" aria-live="polite"></div>

    <!-- ══════════════════════════════════
     MESSAGES FLASH (Convertis en Toasts via JS)
══════════════════════════════════════ -->
    <div id="php-flash-messages" style="display:none;">
        <?php
        foreach (['success', 'error', 'info', 'warning'] as $type) {
            foreach (Session::getFlash($type) as $msg): ?>
                <div class="php-flash" data-type="<?= $type ?>" data-message="<?= htmlspecialchars($msg) ?>"></div>
            <?php endforeach;
        }
        foreach (Session::getFlash('errors') as $msgs) {
            foreach ((array) $msgs as $msg): ?>
                <div class="php-flash" data-type="error" data-message="<?= htmlspecialchars($msg) ?>"></div>
            <?php endforeach;
        } ?>
    </div>

    <!-- ══════════════════════════════════
     CONTENU PRINCIPAL
══════════════════════════════════════ -->
    <main id="main-content" tabindex="-1">
        <?= $content ?>
    </main>

    <!-- ══════════════════════════════════
     FOOTER
══════════════════════════════════════ -->
    <?php if (empty($hide_header_footer)): ?>
        <footer class="footer">
            <div class="container footer__bottom">
                <p>&copy; <?= date('Y') ?> BiblioNum</p>
            </div>
        </footer>
    <?php endif; ?>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>

    <script>
        // Gestion globale des favoris (Heart Toggle)
        document.addEventListener('DOMContentLoaded', () => {
            const favoriteButtons = document.querySelectorAll('.btn-favorite');

            favoriteButtons.forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();

                    const livreId = btn.dataset.id;
                    const formData = new FormData();
                    formData.append('livre_id', livreId);
                    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?? '' ?>');

                    try {
                        btn.classList.add('loading');
                        const response = await fetch('<?= APP_URL ?>/favoris/toggle', {
                            method: 'POST',
                            body: formData,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await response.json();

                        if (data.success) {
                            btn.classList.add('animating');
                            setTimeout(() => btn.classList.remove('animating'), 400);

                            if (data.action === 'added') {
                                btn.classList.add('active');
                            } else {
                                btn.classList.remove('active');
                            }

                            // Dispatch event for specialized pages (like /favoris)
                            document.dispatchEvent(new CustomEvent('favoriToggled', {
                                detail: { livreId, action: data.action, count: data.count }
                            }));
                        }
                    } catch (error) {
                        console.error('Erreur favoris:', error);
                    } finally {
                        btn.classList.remove('loading');
                    }
                });
            });

            // Gestion de la notification persistante des emprunts en attente
            const borrowNotif = document.getElementById('borrow-notification');
            if (borrowNotif) {
                // Vérifier si la notification a été cachée
                const isHidden = localStorage.getItem('hideBorrowNotif');

                // Si elle était cachée MAIS qu'il y a une demande, la réafficher
                if (isHidden && borrowNotif) {
                    // Effacer le localStorage pour forcer la réaffichage lors du prochain rechargement
                    localStorage.removeItem('hideBorrowNotif');
                }

                // Relancer une vérification toutes les 30 secondes pour voir s'il y a de nouvelles demandes
                if (<?= isset($pending_borrows) && count($pending_borrows) > 0 ? 'true' : 'false' ?>) {
                    setInterval(() => {
                        const notifBtn = document.getElementById('borrow-notification');
                        // Si l'utilisateur a fermé la notif manuellement, on la réaffiche après 30sec
                        if (!notifBtn && !localStorage.getItem('hideBorrowNotif')) {
                            // Note: Cette partie nécessiterait un appel AJAX pour vérifier les demandes,
                            // mais on peut la garder pour une amélioration future
                        }
                    }, 30000);
                }
            }
        });
    </script>
    <script>
        // Gestion du thème
        document.addEventListener('DOMContentLoaded', () => {
            const themeToggles = document.querySelectorAll('.theme-toggle');
            const currentTheme = localStorage.getItem('theme') || 'light';

            function updateIcons(theme) {
                document.querySelectorAll('.theme-icon-sun').forEach(icon => {
                    icon.style.display = theme === 'dark' ? 'none' : 'block';
                });
                document.querySelectorAll('.theme-icon-moon').forEach(icon => {
                    icon.style.display = theme === 'dark' ? 'block' : 'none';
                });
            }

            updateIcons(currentTheme);

            themeToggles.forEach(toggle => {
                toggle.addEventListener('click', () => {
                    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    const newTheme = isDark ? 'light' : 'dark';

                    if (newTheme === 'dark') {
                        document.documentElement.setAttribute('data-theme', 'dark');
                    } else {
                        document.documentElement.removeAttribute('data-theme');
                    }

                    localStorage.setItem('theme', newTheme);
                    updateIcons(newTheme);
                });
            });

            // Gestion des dropdowns
            document.addEventListener('click', (e) => {
                const dropdowns = document.querySelectorAll('.dropdown');

                dropdowns.forEach(dropdown => {
                    const toggle = dropdown.querySelector('.profile-toggle');
                    const menu = dropdown.querySelector('.dropdown__menu');

                    if (toggle && toggle.contains(e.target)) {
                        dropdown.classList.toggle('open');
                    } else if (menu && !menu.contains(e.target)) {
                        dropdown.classList.remove('open');
                    }
                });
            });
        });
    </script>
</body>

</html>