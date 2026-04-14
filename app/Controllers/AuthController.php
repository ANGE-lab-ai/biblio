<?php
require_once ROOT_PATH . '/core/Controller.php';

class AuthController extends Controller
{
    private Utilisateur $utilisateurs;

    public function __construct()
    {
        $this->utilisateurs = new Utilisateur();
    }

    public function loginForm(): void
    {
        $this->render('auth/login', [
            'title' => 'Connexion',
            'hide_header_footer' => true
        ]);
    }

    public function login(): void
    {
        Security::rateLimit('login', 5, 300); // 5 tentatives max par 5 min
        verifyCsrf();

        $email = trim($_POST['email'] ?? '');
        $mdp = $_POST['mot_de_passe'] ?? '';
        $remember = isset($_POST['remember_me']);

        $user = $this->utilisateurs->findByEmail($email);

        if (!$user) {
            Security::logAction('login_failed', "Email inexistant: $email");
            Session::flash('error', 'Identifiants incorrects.');
            $this->redirect('/auth/login');
        }

        if ($this->utilisateurs->estBloque($user)) {
            Security::logAction('login_blocked', "Compte bloqué: $email");
            $reste = ceil((strtotime($user['bloque_jusqua']) - time()) / 60);
            Session::flash('error', "Compte temporairement bloqué suite à trop d'échecs. Réessayez dans {$reste} min.");
            $this->redirect('/auth/login');
        }

        if (!$this->utilisateurs->verifierMotDePasse($mdp, $user['mot_de_passe'])) {
            $this->utilisateurs->enregistrerEchec($email);
            Security::logAction('login_failed', "Mauvais mot de passe: $email");
            Session::flash('error', 'Identifiants incorrects.');
            $this->redirect('/auth/login');
        }

        if (!$user['est_actif']) {
            Security::logAction('login_inactive', "Compte inactif: $email");
            
            // Si le compte n'a jamais été connecté, il est probablement en attente de validation
            if (empty($user['dernier_connexion'])) {
                Session::flash('info', 'Votre compte est en attente de validation par un administrateur. Vous recevrez un accès dès que nous aurons vérifié vos informations.');
            } else {
                Session::flash('error', 'Ce compte est désactivé. Veuillez contacter l\'administration.');
            }
            $this->redirect('/auth/login');
        }

        $this->performLogin($user);
        Security::logAction('login_success', "Utilisateur connecté: {$user['email']}");

        if ($remember) {
            $this->createRememberMeCookie($user['id']);
        }

        Session::flash('success', 'Bienvenue ' . $user['prenom'] . ' !');
        $this->redirect('/');
    }

    public function registerForm(): void
    {
        $this->render('auth/register', ['title' => 'Inscription']);
    }

    public function register(): void
    {
        verifyCsrf();

        $prenom = trim($_POST['prenom'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mdp = $_POST['mot_de_passe'] ?? '';
        $conf = $_POST['confirmation'] ?? '';

        if (empty($prenom) || empty($nom) || empty($email) || empty($mdp)) {
            Session::flash('error', 'Tous les champs sont requis.');
            $this->redirect('/auth/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Email invalide.');
            $this->redirect('/auth/register');
        }

        if (mb_strlen($mdp) < 8) {
            Session::flash('error', 'Le mot de passe doit faire au moins 8 caractères.');
            $this->redirect('/auth/register');
        }

        if ($mdp !== $conf) {
            Session::flash('error', 'Les mots de passe ne correspondent pas.');
            $this->redirect('/auth/register');
        }

        if ($this->utilisateurs->findByEmail($email)) {
            Session::flash('error', 'Cet email est déjà utilisé.');
            $this->redirect('/auth/register');
        }

        $hash = password_hash($mdp, PASSWORD_DEFAULT);

        $profileModel = new Profile();
        $publicProfileId = $profileModel->getIdByName('public');

        $userId = $this->utilisateurs->creer([
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $email,
            'mot_de_passe' => $hash,
            'role' => 'utilisateur',
            'profile_id' => $publicProfileId,
            'est_actif' => 0
        ]);

        if ($userId) {
            Security::logAction('register_success', "Nouvel utilisateur en attente: $email");
            Session::flash('success', 'Votre compte a été créé avec succès ! Il doit maintenant être validé par un administrateur avant votre première connexion.');
            $this->redirect('/auth/login');
        } else {
            Session::flash('error', "Erreur lors de la création du compte.");
            $this->redirect('/auth/register');
        }
    }

    private function performLogin(array $user): void
    {
        // Régénérer l'ID de session pour prévenir la fixation de session
        session_regenerate_id(true);

        Session::set('user', [
            'id' => (int) $user['id'],
            'nom' => $user['nom'],
            'prenom' => $user['prenom'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);

        $this->utilisateurs->enregistrerConnexion((int) $user['id']);

        // Générer les notifications post-connexion
        $this->generateNotifications($user);
    }

    /**
     * Génère des notifications flash (toasts) après une connexion réussie
     */
    private function generateNotifications(array $user): void
    {
        require_once APP_PATH . '/Models/Borrow.php';
        require_once APP_PATH . '/Models/Review.php';

        $borrowModel = new Borrow();
        $reviewModel = new Review();

        if (in_array($user['role'], ['admin', 'bibliothecaire'])) {
            // ----- ADMINS & BIBLIOTHECAIRES -----

            // 1. Demandes d'emprunt en attente
            $pendingBorrows = $borrowModel->searchBorrows(['statut' => 'en_attente']);
            $countAttente = count($pendingBorrows);

            if ($countAttente > 0) {
                $s = $countAttente > 1 ? 's' : '';
                Session::flash('info', "Il y a {$countAttente} demande{$s} d'emprunt en attente de validation.");
            }

            // 2. Avis en attente de modération (optionnel, si implémenté)
            if (method_exists($reviewModel, 'getPending')) {
                $pendingReviews = count($reviewModel->getPending());
                if ($pendingReviews > 0) {
                    $s = $pendingReviews > 1 ? 's' : '';
                    Session::flash('info', "{$pendingReviews} avis en attente de modération.");
                }
            }

        } else {
            // ----- UTILISATEURS STANDARDS -----

            $borrows = $borrowModel->getUserBorrows((int) $user['id']);
            $countOverdue = 0;
            $countSoon = 0;
            $today = new DateTime();

            foreach ($borrows as $b) {
                if ($b['statut'] === 'en_cours' || $b['statut'] === 'en_retard') {
                    $dueDate = new DateTime($b['date_retour_prevue']);
                    $interval = $today->diff($dueDate);

                    if ($dueDate < $today) {
                        $countOverdue++;
                    } elseif ($interval->invert === 0 && $interval->days <= 3) {
                        $countSoon++;
                    }
                }
            }

            if ($countOverdue > 0) {
                $s = $countOverdue > 1 ? 's' : '';
                Session::flash('error', "Vous avez {$countOverdue} livre{$s} en retard ! Merci de le{$s} retourner rapidement.");
            }
            if ($countSoon > 0) {
                $s = $countSoon > 1 ? 's' : '';
                Session::flash('warning', "Attention, {$countSoon} de vos emprunts arrive{$s} à échéance dans 3 jours ou moins.");
            }
        }
    }

    private function createRememberMeCookie(int $userId): void
    {
        $selector = bin2hex(random_bytes(6)); // 12 chars
        $validator = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', time() + 30 * 24 * 3600); // 30 jours

        $this->utilisateurs->creerTokenRappel($userId, $selector, hash('sha256', $validator), $expiry);

        setcookie(
            'remember_me',
            $selector . ':' . $validator,
            [
                'expires' => time() + 30 * 24 * 3600,
                'path' => '/',
                'domain' => '',
                'secure' => APP_ENV === 'production',
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );
    }

    public function logout(): void
    {
        if (!empty($_SESSION['user']['id'])) {
            $this->utilisateurs->supprimerTokensRappel((int) $_SESSION['user']['id']);
        }

        // Supprimer le cookie
        setcookie('remember_me', '', time() - 3600, '/');

        Session::destroy();
        $this->redirect('/auth/login');
    }
}
