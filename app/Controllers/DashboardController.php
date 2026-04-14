<?php
// ============================================================
//  app/Controllers/DashboardController.php
//  Contrôleur pour le tableau de bord utilisateur
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Controller.php';

class DashboardController extends Controller
{
    private Borrow $borrowModel;
    private Livre $livreModel;

    public function __construct()
    {
        // Seuls les utilisateurs connectés peuvent voir leur dashboard
        if (!Session::get('user')) {
            Session::flash('error', 'Veuillez vous connecter pour accéder à votre tableau de bord.');
            $this->redirect('/auth/login');
        }

        $this->borrowModel = new Borrow();
        $this->livreModel = new Livre();
    }

    public function index(): void
    {
        $userId = (int) Session::get('user')['id'];

        $this->render('dashboard/index', [
            'title' => 'Tableau de bord',
            'empruntsActifs' => $this->borrowModel->getUserBorrows($userId),
            'nouveautes' => $this->livreModel->getNewArrivals(4),
            'recommandations' => $this->livreModel->getRecommended($userId, 4),
            'activites' => $this->borrowModel->getUserActivity($userId, 5)
        ]);
    }
}
