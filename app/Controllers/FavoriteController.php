<?php
/**
 * app/Controllers/FavoriteController.php
 * Contrôleur pour la gestion des favoris
 */
declare(strict_types=1);

class FavoriteController extends Controller
{
    private Favorite $favoriteModel;

    public function __construct()
    {
        $this->requireAuth();
        $this->favoriteModel = new Favorite();
    }

    /**
     * Affiche la liste des favoris de l'utilisateur
     */
    public function index(): void
    {
        $favoris = $this->favoriteModel->getByUser($_SESSION['user']['id']);

        $this->render('favoris/index', [
            'title' => 'Mes favoris',
            'favoris' => $favoris
        ]);
    }

    /**
     * Ajoute ou retire un livre des favoris (via AJAX ou POST)
     */
    public function toggle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/livres');
        }

        $livreId = (int) ($_POST['livre_id'] ?? 0);
        $userId = $_SESSION['user']['id'];

        if ($livreId <= 0) {
            $this->json(['success' => false, 'message' => 'Livre invalide']);
            return;
        }

        $isFavorite = $this->favoriteModel->isFavorite($userId, $livreId);

        if ($isFavorite) {
            $this->favoriteModel->remove($userId, $livreId);
            $action = 'removed';
        } else {
            $this->favoriteModel->add($userId, $livreId);
            $action = 'added';
        }

        // Réponse JSON si AJAX, sinon redirection
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            $this->json([
                'success' => true,
                'action' => $action,
                'count' => $this->favoriteModel->getCountByUser($userId)
            ]);
            return;
        }

        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/livres/' . $livreId);
    }
}
