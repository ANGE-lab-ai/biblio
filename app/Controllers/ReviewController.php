<?php
/**
 * app/Controllers/ReviewController.php
 * Contrôleur pour la gestion des avis utilisateurs
 */
declare(strict_types=1);

class ReviewController extends Controller
{
    private Review $reviewModel;

    public function __construct()
    {
        $this->reviewModel = new Review();
    }

    /**
     * Traite la soumission d'un avis
     */
    public function store(): void
    {
        if (!isset($_SESSION['user'])) {
            Session::flash('error', 'Vous devez être connecté pour laisser un avis.');
            $this->redirect('/auth/login');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/livres');
        }

        if (!verifyCsrf()) {
            Session::flash('error', 'Erreur de sécurité (CSRF).');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/livres');
        }

        $livreId = (int) ($_POST['livre_id'] ?? 0);
        $note = (int) ($_POST['note'] ?? 0);
        $commentaire = trim($_POST['commentaire'] ?? '');

        // Validation
        if ($note < 1 || $note > 5) {
            Session::flash('error', 'La note doit être comprise entre 1 et 5.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/livres');
        }

        try {
            $this->reviewModel->create([
                'livre_id' => $livreId,
                'utilisateur_id' => $_SESSION['user']['id'],
                'note' => $note,
                'commentaire' => $commentaire
            ]);

            Security::logAction('review_submitted', "Livre ID: $livreId");
            Session::flash('success', 'Votre avis a été soumis et est en attente de modération.');
        } catch (Exception $e) {
            Session::flash('error', 'Une erreur est survenue lors de l\'enregistrement de votre avis.');
        }

        $this->redirect($_SERVER['HTTP_REFERER'] ?? "/livres/$livreId");
    }
}
