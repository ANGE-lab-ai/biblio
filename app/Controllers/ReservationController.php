<?php
// ============================================================
//  app/Controllers/ReservationController.php
//  Gestion des réservations utilisateurs
// ============================================================

require_once APP_PATH . '/Controllers/BorrowController.php'; // Ou base
require_once APP_PATH . '/Models/Livre.php';
require_once APP_PATH . '/Models/Reservation.php';

class ReservationController extends Controller
{
    private Reservation $reservations;
    private Livre $livres;

    public function __construct()
    {
        $this->requireAuth();
        $this->reservations = new Reservation();
        $this->livres = new Livre();
    }

    /**
     * Affiche les réservations de l'utilisateur connecté
     */
    public function mesReservations(): void
    {
        $userId = (int) $_SESSION['user']['id'];
        $reservations = $this->reservations->getByUser($userId);

        $this->render('reservations/index', [
            'title' => 'Mes réservations',
            'reservations' => $reservations,
            'csrf_token' => csrfToken()
        ]);
    }

    /**
     * Crée une nouvelle réservation
     */
    public function creer(): void
    {
        verifyCsrf();

        $userId = (int) $_SESSION['user']['id'];
        $livreId = (int) ($_POST['livre_id'] ?? 0);

        if ($livreId <= 0) {
            Session::flash('error', "ID de livre invalide.");
            $this->redirect('/livres');
        }

        // Vérifier si le livre existe et est indisponible
        $livre = $this->livres->find($livreId);
        if (!$livre) {
            Session::flash('error', "Livre introuvable.");
            $this->redirect('/livres');
        }

        if ($livre['exemplaires_dispo'] > 1) {
            Session::flash('info', "Ce livre est disponible, vous pouvez l'emprunter directement.");
            $this->redirect("/livres/{$livreId}");
        }

        try {
            $this->reservations->creer($userId, $livreId);
            Session::flash('success', "Votre réservation pour « {$livre['titre']} » a été enregistrée.");
        } catch (\Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        $this->redirect('/reservations');
    }

    /**
     * Annule une réservation
     */
    public function annuler(string $id): void
    {
        verifyCsrf();

        $userId = (int) $_SESSION['user']['id'];
        $resId = (int) $id;

        if ($this->reservations->annuler($resId, $userId)) {
            Session::flash('success', "Réservation annulée.");
        } else {
            Session::flash('error', "Impossible d'annuler cette réservation.");
        }

        $this->redirect('/reservations');
    }
}
