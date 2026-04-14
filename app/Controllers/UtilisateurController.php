<?php
// ============================================================
//  app/Controllers/UtilisateurController.php
//  Contrôleur pour l'espace utilisateur (Profil, Paramètres)
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Controller.php';

class UtilisateurController extends Controller
{
    private Utilisateur $users;
    private Borrow $borrows;
    private Favorite $favorites;

    public function __construct()
    {
        // L'accès au profil nécessite d'être connecté
        $this->requireAuth();

        $this->users = new Utilisateur();
        $this->borrows = new Borrow();
        $this->favorites = new Favorite();
    }

    /**
     * Affiche la page du profil utilisateur
     */
    public function profil(): void
    {
        $userId = (int) $_SESSION['user']['id'];

        // Rafraîchir les données de l'utilisateur depuis la DB
        $user = $this->users->find($userId);

        if (!$user) {
            $this->redirect('/auth/logout');
        }

        // Activité récente
        $recentActivity = $this->borrows->getUserActivity($userId, 5);
        $favoritesCount = $this->favorites->getCountByUser($userId);
        $activeLoansCount = count($this->borrows->getUserBorrows($userId));

        $this->render('profil/index', [
            'title' => 'Mon profil',
            'utilisateur' => $user,
            'recentActivity' => $recentActivity,
            'favoritesCount' => $favoritesCount,
            'activeLoansCount' => $activeLoansCount,
            'csrf_token' => csrfToken()
        ]);
    }

    /**
     * Traite la mise à jour des informations du profil
     */
    public function updateProfil(): void
    {
        verifyCsrf();

        $userId = (int) $_SESSION['user']['id'];
        $user = $this->users->find($userId);

        if (!$user) {
            $this->redirect('/auth/logout');
        }

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
        ];

        // Changement de mot de passe (optionnel)
        $currentPassword = $_POST['mot_de_passe_actuel'] ?? '';
        $newPassword = $_POST['nouveau_mot_de_passe'] ?? '';
        $confirmPassword = $_POST['confirmer_mot_de_passe'] ?? '';

        $errors = $this->validerUpdate($data);

        // Si l'utilisateur tente de changer de mot de passe
        if (!empty($currentPassword) || !empty($newPassword) || !empty($confirmPassword)) {
            if (empty($currentPassword)) {
                $errors['mot_de_passe_actuel'] = 'Le mot de passe actuel est requis pour changer de mot de passe.';
            } elseif (!password_verify($currentPassword, $user['mot_de_passe'])) {
                $errors['mot_de_passe_actuel'] = 'Le mot de passe actuel est incorrect.';
            }

            if (empty($newPassword)) {
                $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe est obligatoire.';
            } elseif (strlen($newPassword) < 6) {
                $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit faire au moins 6 caractères.';
            }

            if ($newPassword !== $confirmPassword) {
                $errors['confirmer_mot_de_passe'] = 'Les mots de passe ne correspondent pas.';
            }

            if (empty($errors)) {
                $data['mot_de_passe'] = password_hash($newPassword, PASSWORD_BCRYPT);
            }
        }

        // Traitement de l'avatar
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2Mo
            $file = $_FILES['avatar'];

            if (!in_array($file['type'], $allowedTypes)) {
                $errors['avatar'] = "Format d'image non supporté (PNG, JPG, WEBP).";
            } elseif ($file['size'] > $maxSize) {
                $errors['avatar'] = "L'image ne doit pas dépasser 2Mo.";
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                $uploadDir = ROOT_PATH . '/public/uploads/avatars';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $destination = $uploadDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $newAvatarPath = '/uploads/avatars/' . $filename;
                } else {
                    $errors['avatar'] = "Erreur lors de l'enregistrement de l'image.";
                }
            }
        }

        if (!empty($errors)) {
            Session::set('errors', $errors);
            $this->redirect('/profil');
        }

        try {
            // Empêcher la modification de certains champs (email, role, est_actif) via cette méthode
            $safeData = [
                'nom' => $data['nom'],
                'prenom' => $data['prenom']
            ];

            if (isset($data['mot_de_passe'])) {
                $safeData['mot_de_passe'] = $data['mot_de_passe'];
            }

            if (isset($newAvatarPath)) {
                $safeData['avatar'] = $newAvatarPath;
                // Supprimer l'ancien avatar s'il existe
                if (!empty($user['avatar'])) {
                    $oldPath = ROOT_PATH . '/public' . ltrim($user['avatar'], '/');
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            }

            $this->users->modifier($userId, $safeData);

            // Mettre à jour la session avec le nouveau nom/prénom/avatar
            $_SESSION['user']['nom'] = $safeData['nom'];
            $_SESSION['user']['prenom'] = $safeData['prenom'];
            if (isset($newAvatarPath)) {
                $_SESSION['user']['avatar'] = $newAvatarPath;
            }

            Security::logAction('profile_updated', "ID: $userId, Email: {$user['email']}");
            Session::flash('success', 'Votre profil a été mis à jour avec succès.');

        } catch (\Exception $e) {
            Session::flash('error', "Erreur lors de la mise à jour : " . $e->getMessage());
        }

        $this->redirect('/profil');
    }

    private function validerUpdate(array $data): array
    {
        $errors = [];

        if (empty($data['nom'])) {
            $errors['nom'] = 'Le nom est obligatoire.';
        }

        if (empty($data['prenom'])) {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        }

        return $errors;
    }
}
