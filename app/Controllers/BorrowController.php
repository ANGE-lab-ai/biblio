<?php
// ============================================================
//  app/Controllers/BorrowController.php
//  Contrôleur pour la gestion des emprunts côté utilisateur
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Controller.php';

class BorrowController extends Controller
{
    private Borrow $borrows;

    public function __construct()
    {
        // Restriction : Utilisateur connecté obligatoire
        $this->requireAuth();
        $this->borrows = new Borrow();
    }

    /**
     * Affiche la liste des emprunts de l'utilisateur connecté
     */
    public function index(): void
    {
        $userId = (int) $_SESSION['user']['id'];
        $allBorrows = $this->borrows->getUserBorrows($userId);

        // Séparation en cours / historique (les demandes refusées sont exclues des actifs)
        $active = array_filter($allBorrows, fn($b) => !in_array($b['statut'], ['rendu', 'refuse']));
        $history = array_filter($allBorrows, fn($b) => in_array($b['statut'], ['rendu', 'refuse']));

        $this->render('borrows/index', [
            'title' => 'Mes emprunts',
            'active' => $active,
            'history' => $history
        ]);
    }

    /**
     * Traite la création d'un emprunt (bouton "Emprunter")
     */
    public function creer(): void
    {
        verifyCsrf();

        $livreId = (int) ($_POST['livre_id'] ?? 0);
        $userId = (int) $_SESSION['user']['id'];

        if ($livreId <= 0) {
            Session::flash('error', 'Livre invalide.');
            $this->redirect('/livres');
        }

        // Vérifier que le livre n'est pas numérique (les eBooks ne peuvent pas être empruntés)
        $livre = new Livre();
        $bookData = $livre->find($livreId);
        if ($bookData && $bookData['est_numerique']) {
            Session::flash('error', 'Les livres numériques ne peuvent pas être empruntés. Utilisez la fonction "Lire" pour les consulter.');
            $this->redirect('/livres/' . $livreId);
        }

        // 🔐 VÉRIFIER QUE L'UTILISATEUR PEUT EMPRUNTER CE LIVRE
        $permissionService = new PermissionService();
        if (!$permissionService->canBorrowBook($userId, $livreId)) {
            Session::flash('error', 'Vous n\'avez pas la permission d\'emprunter ce livre.');
            $this->redirect('/livres/' . $livreId);
        }

        // 🔗 VÉRIFIER SI L'UTILISATEUR A DÉJÀ CE LIVRE (EN COURS OU DEMANDÉ)
        if ($this->borrows->hasActiveBorrow($userId, $livreId)) {
            Session::flash('error', 'Vous avez déjà une demande en cours ou un exemplaire de ce livre à votre disposition.');
            $this->redirect('/livres/' . $livreId);
        }

        // Vérifier la limite d'emprunts simultanés
        $activeBorrows = array_filter(
            $this->borrows->getUserBorrows($userId),
            fn($b) => !in_array($b['statut'], ['rendu', 'refuse'])
        );

        if (count($activeBorrows) >= MAX_EMPRUNTS_SIMULTANES) {
            Session::flash('error', 'Vous avez atteint la limite de ' . MAX_EMPRUNTS_SIMULTANES . ' emprunts simultanés.');
            $this->redirect('/livres/' . $livreId);
        }

        $result = $this->borrows->borrowBook($userId, $livreId);

        if ($result === false) {
            Session::flash('error', 'Ce livre n\'est plus disponible à l\'emprunt.');
            $this->redirect('/livres/' . $livreId);
        }

        Security::logAction('book_requested', "Demande d'emprunt ID: $result, Livre ID: $livreId");
        Session::flash('success', 'Votre demande d\'emprunt a été enregistrée et est en attente de validation par l\'administrateur.');
        $this->redirect('/emprunts');
    }

    /**
     * Traite la demande de retour d'un livre
     * Change le statut à 'retour_demande' en attente de validation par l'admin
     */
    public function retour(string $id): void
    {
        verifyCsrf();
        $borrowId = (int) $id;
        $userId = (int) $_SESSION['user']['id'];

        // Sécurité : Vérifier que l'emprunt appartient bien à l'utilisateur
        $borrow = $this->borrows->find($borrowId);

        if (!$borrow || (int) $borrow['utilisateur_id'] !== $userId) {
            Session::flash('error', "Action non autorisée ou emprunt introuvable.");
            $this->redirect('/emprunts');
        }

        if ($borrow['statut'] === 'rendu') {
            Session::flash('warning', "Ce livre a déjà été retourné.");
            $this->redirect('/emprunts');
        }

        if ($borrow['statut'] === 'retour_demande') {
            Session::flash('warning', "Vous avez déjà demandé le retour de ce livre. L'administrateur doit valider.");
            $this->redirect('/emprunts');
        }

        // ✅ Mettre le statut à 'retour_demande' au lieu de 'rendu' immédiatement
        if ($this->borrows->requestReturn($borrowId)) {
            Security::logAction('book_return_requested', "Demande de retour ID: $borrowId, Livre: {$borrow['titre']}");
            Session::flash('success', "Votre demande de retour a été enregistrée et est en attente de validation par l'administrateur.");
        } else {
            Session::flash('error', "Une erreur est survenue lors de la demande de retour.");
        }

        $this->redirect('/emprunts');
    }
}
