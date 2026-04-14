<?php
// ============================================================
//  app/Models/Reservation.php
//  Gestion des réservations de livres
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Model.php';

class Reservation extends Model
{
    protected string $table = 'reservations';

    /**
     * Crée une nouvelle réservation pour un utilisateur.
     */
    public function creer(int $userId, int $livreId): int|bool
    {
        // 1. Vérifier si l'utilisateur a déjà un emprunt actif pour ce livre
        $sqlEmprunt = "SELECT id FROM emprunts 
                       WHERE utilisateur_id = ? AND livre_id = ? 
                       AND statut IN ('en_attente', 'en_cours', 'en_retard', 'retour_demande')";
        if ($this->db->fetch($sqlEmprunt, [$userId, $livreId])) {
            throw new \Exception("Vous ne pouvez pas réserver un livre que vous avez déjà en cours d'emprunt.");
        }

        // 2. Vérifier si une réservation active existe déjà
        $sql = "SELECT id FROM reservations 
                WHERE utilisateur_id = ? AND livre_id = ? 
                AND statut IN ('en_attente', 'disponible')";
        if ($this->db->fetch($sql, [$userId, $livreId])) {
            throw new \Exception("Vous avez déjà une réservation active pour ce livre.");
        }

        // 2. Créer la réservation
        $data = [
            'utilisateur_id' => $userId,
            'livre_id' => $livreId,
            'statut' => 'en_attente'
        ];

        return $this->db->insert("INSERT INTO reservations (utilisateur_id, livre_id, statut) 
                                 VALUES (:utilisateur_id, :livre_id, :statut)", $data);
    }

    /**
     * Récupère les réservations actives d'un utilisateur avec détails.
     */
    public function getByUser(int $userId): array
    {
        $sql = "SELECT r.*, l.titre, l.couverture,
                       CONCAT(a.prenom, ' ', a.nom) as auteur_nom
                FROM reservations r
                JOIN livres l ON r.livre_id = l.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id AND la.ordre = 1
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE r.utilisateur_id = ? AND r.statut NOT IN ('annulee', 'expiree')
                ORDER BY r.created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Annule une réservation par l'utilisateur.
     */
    public function annuler(int $id, int $userId): bool
    {
        $sql = "UPDATE reservations SET statut = 'annulee' 
                WHERE id = ? AND utilisateur_id = ? AND statut IN ('en_attente', 'disponible')";
        return $this->db->execute($sql, [$id, $userId]) > 0;
    }

    /**
     * Vérifie si un livre est déjà réservé par l'utilisateur.
     */
    public function isReservedByUser(int $userId, int $livreId): bool
    {
        $sql = "SELECT 1 FROM reservations 
                WHERE utilisateur_id = ? AND livre_id = ? 
                AND statut IN ('en_attente', 'disponible')";
        return (bool) $this->db->fetch($sql, [$userId, $livreId]);
    }
    /**
     * Traite la prochaine réservation : crée une demande d'emprunt automatique.
     * Appelée quand un livre est retourné.
     * Peut être appelée dans une transaction existante.
     */
    public function processNextReservation(int $livreId): bool
    {
        // Vérifier si une transaction est déjà en cours
        $hasExistingTransaction = $this->db->inTransaction();
        
        // Si pas de transaction, en créer une
        if (!$hasExistingTransaction) {
            return (bool) $this->transact(function () use ($livreId) {
                return $this->_processReservationLogic($livreId);
            });
        }
        
        // Sinon, exécuter la logique directement dans la transaction existante
        return $this->_processReservationLogic($livreId);
    }

    /**
     * Logique interne de traitement de réservation (sans transaction).
     * Doit être appelée dans une transaction.
     */
    private function _processReservationLogic(int $livreId): bool
    {
        // 1. Récupérer la première réservation en attente
        $sql = "SELECT id, utilisateur_id FROM reservations 
                WHERE livre_id = ? AND statut = 'en_attente' 
                ORDER BY created_at ASC LIMIT 1";
        $reservation = $this->db->fetch($sql, [$livreId]);

        if (!$reservation) {
            return false;
        }

        // 2. Créer une demande d'emprunt automatique avec statut 'en_attente'
        $borrowDuration = DUREE_EMPRUNT_JOURS ?? 14; // Par défaut 14 jours
        $borrowData = [
            'livre_id' => $livreId,
            'utilisateur_id' => (int) $reservation['utilisateur_id'],
            'statut' => 'en_attente',
            'date_retour_prevue' => date('Y-m-d', strtotime('+' . $borrowDuration . ' days'))
        ];

        $insertSql = "INSERT INTO emprunts (livre_id, utilisateur_id, statut, date_retour_prevue) 
                     VALUES (:livre_id, :utilisateur_id, :statut, :date_retour_prevue)";
        $this->db->insert($insertSql, $borrowData);

        // 3. Décrémenter les exemplaires disponibles
        $this->db->execute(
            "UPDATE livres SET exemplaires_dispo = exemplaires_dispo - 1 
             WHERE id = ? AND exemplaires_dispo > 1",
            [$livreId]
        );

        // 4. Marquer la réservation comme confirmée (demande créée)
        $updateSql = "UPDATE reservations 
                     SET statut = 'confirmee', date_disponible = NOW() 
                     WHERE id = ?";
        return $this->db->execute($updateSql, [$reservation['id']]) > 0;
    }
}
