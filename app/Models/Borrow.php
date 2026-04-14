<?php
// ============================================================
//  app/Models/Borrow.php
//  Gestion des emprunts (Loans)
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Model.php';

class Borrow extends Model
{
    protected string $table = 'emprunts';

    public function checkAvailability(int $bookId): bool
    {
        $sql = "SELECT exemplaires_dispo FROM livres WHERE id = ? LIMIT 1";
        $dispo = (int) $this->db->fetchColumn($sql, [$bookId]);
        return $dispo > 1;
    }

    /**
     * Vérifie si l'utilisateur a déjà ce livre en cours d'emprunt ou en attente.
     */
    public function hasActiveBorrow(int $userId, int $bookId): bool
    {
        $sql = "SELECT 1 FROM emprunts 
                WHERE utilisateur_id = ? AND livre_id = ? 
                AND statut IN ('en_attente', 'en_cours', 'en_retard', 'retour_demande')";
        $result = $this->db->fetch($sql, [$userId, $bookId]);
        return (bool) $result;
    }

    /**
     * Enregistre un nouvel emprunt (Transaction).
     */
    public function borrowBook(int $userId, int $bookId, ?int $days = null): int|bool
    {
        return $this->transact(function () use ($userId, $bookId, $days) {
            // 1. Double vérification de la disponibilité
            if (!$this->checkAvailability($bookId)) {
                return false;
            }

            $duration = $days ?? DUREE_EMPRUNT_JOURS;

            // 2. Création de l'emprunt
            $data = [
                'livre_id' => $bookId,
                'utilisateur_id' => $userId,
                'statut' => 'en_attente',
                'date_retour_prevue' => date('Y-m-d', strtotime('+' . $duration . ' days'))
            ];

            $sql = "INSERT INTO emprunts (livre_id, utilisateur_id, statut, date_retour_prevue) 
                    VALUES (:livre_id, :utilisateur_id, :statut, :date_retour_prevue)";
            $borrowId = $this->db->insert($sql, $data);

            // 3. Décrémentation du stock
            $this->db->execute(
                "UPDATE livres SET exemplaires_dispo = exemplaires_dispo - 1 WHERE id = ? AND exemplaires_dispo > 1",
                [$bookId]
            );

            return $borrowId;
        });
    }

    /**
     * Enregistre le retour d'un livre.
     */
    public function returnBook(int $borrowId): bool
    {
        return (bool) $this->transact(function () use ($borrowId) {
            $borrow = $this->find($borrowId);
            if (!$borrow || $borrow['statut'] === 'rendu') {
                return false;
            }

            // 1. Mise à jour de l'emprunt
            $this->db->execute(
                "UPDATE emprunts SET statut = 'rendu', date_retour_effective = NOW() WHERE id = ?",
                [$borrowId]
            );

            // 2. Incrémentation du stock
            $this->db->execute(
                "UPDATE livres SET exemplaires_dispo = exemplaires_dispo + 1 
                 WHERE id = ? AND exemplaires_dispo < exemplaires_total",
                [$borrow['livre_id']]
            );

            // 3. Traitement éventuel d'une réservation en attente
            require_once APP_PATH . '/Models/Reservation.php';
            $resModel = new Reservation();
            $resModel->processNextReservation((int) $borrow['livre_id']);

            return true;
        });
    }

    /**
     * Demande le retour d'un livre (passe le statut à 'retour_demande')
     * L'admin devra valider avant que le retour soit effectif
     */
    public function requestReturn(int $borrowId): bool
    {
        $borrow = $this->find($borrowId);
        if (!$borrow || in_array($borrow['statut'], ['rendu', 'retour_demande'])) {
            return false;
        }

        return (bool) $this->db->execute(
            "UPDATE emprunts SET statut = 'retour_demande' WHERE id = ?",
            [$borrowId]
        );
    }

    /**
     * Valide le retour d'un livre (passe le statut à 'rendu')
     * À appeler depuis l'interface admin uniquement
     */
    public function validateReturn(int $borrowId, int $adminId): bool
    {
        return (bool) $this->transact(function () use ($borrowId, $adminId) {
            $borrow = $this->find($borrowId);
            if (!$borrow || $borrow['statut'] !== 'retour_demande') {
                return false;
            }

            // 1. Mise à jour de l'emprunt
            $this->db->execute(
                "UPDATE emprunts SET statut = 'rendu', date_retour_effective = NOW(), traite_par = ? WHERE id = ?",
                [$adminId, $borrowId]
            );

            // 2. Incrémentation du stock
            $this->db->execute(
                "UPDATE livres SET exemplaires_dispo = exemplaires_dispo + 1 
                 WHERE id = ? AND exemplaires_dispo < exemplaires_total",
                [$borrow['livre_id']]
            );

            // 3. Traitement éventuel d'une réservation en attente
            require_once APP_PATH . '/Models/Reservation.php';
            $resModel = new Reservation();
            $resModel->processNextReservation((int) $borrow['livre_id']);

            return true;
        });
    }

    /**
     * Refuse le retour d'un livre (remet le statut en cours)
     */
    public function rejectReturn(int $borrowId, int $adminId): bool
    {
        $borrow = $this->find($borrowId);
        if (!$borrow || $borrow['statut'] !== 'retour_demande') {
            return false;
        }

        return (bool) $this->db->execute(
            "UPDATE emprunts SET statut = 'en_cours', traite_par = ? WHERE id = ?",
            [$adminId, $borrowId]
        );
    }

    /**
     * Récupère les retours en attente de validation par l'admin
     */
    public function getPendingReturns(): array
    {
        $sql = "SELECT e.*, l.titre, l.couverture, u.nom, u.prenom, u.email,
                       DATEDIFF(CURDATE(), e.date_retour_prevue) as jours_retard
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                WHERE e.statut = 'retour_demande'
                ORDER BY e.updated_at DESC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Récupère les emprunts d'un utilisateur spécifique.
     */
    public function getUserBorrows(int $userId): array
    {
        $sql = "SELECT e.*, l.titre, l.couverture, l.isbn13,
                       DATEDIFF(e.date_retour_prevue, CURDATE()) as jours_restants
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                WHERE e.utilisateur_id = ?
                ORDER BY e.date_emprunt DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Récupère tous les emprunts (pour l'admin).
     */
    public function getAllBorrows(): array
    {
        $sql = "SELECT e.*, l.titre, u.nom, u.prenom, u.email
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                ORDER BY e.date_emprunt DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Récupère les livres en retard.
     */
    public function getOverdueBooks(): array
    {
        $sql = "SELECT e.*, l.titre, u.nom, u.prenom, u.email
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                WHERE e.statut != 'rendu' AND e.date_retour_prevue < CURDATE()
                ORDER BY e.date_retour_prevue ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Recherche avancée d'emprunts avec filtres.
     */
    public function searchBorrows(array $filters = []): array
    {
        $sql = "SELECT e.*, l.titre, u.nom, u.prenom, u.email
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['statut'])) {
            if ($filters['statut'] === 'en_retard') {
                $sql .= " AND e.statut != 'rendu' AND e.date_retour_prevue < CURDATE()";
            } else {
                $sql .= " AND e.statut = ?";
                $params[] = $filters['statut'];
            }
        }

        if (!empty($filters['q'])) {
            $sql .= " AND (l.titre LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
            $search = "%{$filters['q']}%";
            $params = array_merge($params, [$search, $search, $search, $search]);
        }

        $sql .= " ORDER BY e.date_emprunt DESC";
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Valide un emprunt en attente (Admin).
     */
    public function validerEmprunt(int $id, int $adminId): bool
    {
        return (bool) $this->transact(function () use ($id, $adminId) {
            // 1. Récupérer l'emprunt à valider
            $borrow = $this->find($id);
            if (!$borrow || $borrow['statut'] !== 'en_attente') {
                return false;
            }

            // 2. Valider l'emprunt
            $this->db->execute(
                "UPDATE emprunts SET statut = 'en_cours', traite_par = ? WHERE id = ?",
                [$adminId, $id]
            );

            // 3. Supprimer la réservation 'confirmee' associée (emprunt validé, elle est accomplie)
            // On supprime au lieu de mettre 'expiree' pour éviter une violation de contrainte unique
            // (uq_reservation_active) si une entrée 'expiree' existe déjà pour ce couple livre/user.
            $this->db->execute(
                "DELETE FROM reservations WHERE livre_id = ? AND utilisateur_id = ? AND statut = 'confirmee'",
                [$borrow['livre_id'], $borrow['utilisateur_id']]
            );

            // 4. Invalider le cache des statistiques de popularité
            Cache::delete('popular_books_5');
            Cache::delete('global_stats');
            for ($i = 1; $i <= 10; $i++) {
                Cache::delete("popular_categories_$i");
            }
            return true;
        });
    }

    /**
     * Refuse un emprunt en attente (Admin).
     */
    public function refuserEmprunt(int $id, int $adminId): bool
    {
        return (bool) $this->transact(function () use ($id, $adminId) {
            $borrow = $this->find($id);
            if (!$borrow || $borrow['statut'] !== 'en_attente') {
                return false;
            }

            // 1. Marquer comme refusé
            $this->db->execute(
                "UPDATE emprunts SET statut = 'refuse', traite_par = ? WHERE id = ?",
                [$adminId, $id]
            );

            // 2. Remettre le livre en stock
            $this->db->execute(
                "UPDATE livres SET exemplaires_dispo = exemplaires_dispo + 1 WHERE id = ?",
                [$borrow['livre_id']]
            );

            // 3. Gérer la réservation associée
            // Si cette demande venait d'une réservation (statut = 'confirmee'),
            // on la réinitialise à 'en_attente' et on traite la réservation suivante
            $resCheck = $this->db->fetch(
                "SELECT id FROM reservations WHERE livre_id = ? AND utilisateur_id = ? AND statut = 'confirmee'",
                [$borrow['livre_id'], $borrow['utilisateur_id']]
            );
            
            if ($resCheck) {
                // Revenir la réservation à 'en_attente' pour être potentiellement retraitée
                $this->db->execute(
                    "UPDATE reservations SET statut = 'en_attente' WHERE id = ?",
                    [$resCheck['id']]
                );
                
                // Traiter la prochaine réservation
                require_once APP_PATH . '/Models/Reservation.php';
                $resModel = new Reservation();
                $resModel->processNextReservation($borrow['livre_id']);
            }

            // 4. Invalider le cache des statistiques de popularité
            Cache::delete('popular_books_5');
            Cache::delete('global_stats');
            for ($i = 1; $i <= 10; $i++) {
                Cache::delete("popular_categories_$i");
            }

            return true;
        });
    }

    /**
     * Prolonge la date de retour prévue.
     */
    public function extendLoan(int $borrowId, int $days): bool
    {
        $sql = "UPDATE emprunts 
                SET date_retour_prevue = DATE_ADD(date_retour_prevue, INTERVAL ? DAY) 
                WHERE id = ? AND statut != 'rendu'";
        return $this->db->execute($sql, [$days, $borrowId]) > 0;
    }

    /**
     * Récupère les statistiques pour le dashboard.
     */
    public function getStats(): array
    {
        $stats = [];

        // Demandes en attente
        $stats['en_attente'] = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM emprunts WHERE statut = 'en_attente'"
        );

        // Emprunts courants (hors rendus, refusés, attente)
        $stats['actifs'] = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM emprunts WHERE statut = 'en_cours' OR statut = 'en_retard'"
        );

        // Emprunts en retard
        $stats['retards'] = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM emprunts WHERE statut != 'rendu' AND date_retour_prevue < CURDATE()"
        );

        // Livres les plus empruntés (hors refusés et en attente)
        $stats['top_livres'] = $this->db->fetchAll(
            "SELECT l.titre, COUNT(e.id) as total 
             FROM emprunts e 
             JOIN livres l ON e.livre_id = l.id
             WHERE e.statut NOT IN ('refuse', 'en_attente')
             GROUP BY l.id 
             ORDER BY total DESC 
             LIMIT 5"
        );

        return $stats;
    }

    /**
     * Récupère les demandes d'emprunt en attente avec détails
     */
    public function getPendingBorrows(): array
    {
        $sql = "SELECT e.id, e.livre_id, e.utilisateur_id, e.date_emprunt, l.titre, u.nom, u.prenom, u.email
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                WHERE e.statut = 'en_attente'
                ORDER BY e.date_emprunt ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Historique d'activité de l'utilisateur
     */
    public function getUserActivity(int $userId, int $limit = 10): array
    {
        $sql = "SELECT e.*, l.titre as livre_titre, l.couverture 
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                WHERE e.utilisateur_id = ?
                ORDER BY e.created_at DESC
                LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Statistiques globales pour l'admin
     */
    public function getGlobalStats(): array
    {
        $cacheKey = "global_stats";
        $cached = Cache::get($cacheKey);
        if ($cached)
            return $cached;

        $sql = "SELECT 
                    (SELECT COUNT(*) FROM livres) as total_livres,
                    (SELECT COUNT(*) FROM utilisateurs) as total_utilisateurs,
                    (SELECT COUNT(*) FROM emprunts WHERE statut IN ('en_attente', 'en_cours', 'en_retard', 'retour_demande')) as total_emprunts,
                    (SELECT COUNT(*) FROM emprunts WHERE statut != 'rendu' AND date_retour_prevue < CURDATE()) as total_retards";
        $results = $this->db->fetch($sql);
        Cache::set($cacheKey, $results, 3600);
        return $results;
    }

    /**
     * Livres les plus populaires (pour Chart.js)
     */
    public function getPopularBooks(int $limit = 5): array
    {
        $cacheKey = "popular_books_$limit";
        $cached = Cache::get($cacheKey);
        if ($cached)
            return $cached;

        $sql = "SELECT l.titre as label, COUNT(e.id) as value
                FROM livres l
                JOIN emprunts e ON l.id = e.livre_id
                WHERE e.statut != 'refuse'
                GROUP BY l.id
                ORDER BY value DESC
                LIMIT ?";
        $results = $this->db->fetchAll($sql, [$limit]);
        Cache::set($cacheKey, $results, 3600);
        return $results;
    }

    /**
     * Activité récente globale (tous utilisateurs)
     */
    public function getRecentGlobalActivity(int $limit = 5): array
    {
        $sql = "SELECT e.*, l.titre as livre_titre, u.nom as user_nom, u.prenom as user_prenom
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                ORDER BY e.created_at DESC
                LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }
    /**
     * Récupère un emprunt avec détails pour le reçu
     */
    public function findWithDetails(int $id): array|false
    {
        $sql = "SELECT e.*, l.titre AS livre_titre, 
                       u.prenom, u.nom
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                WHERE e.id = ?
                LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Récupère tous les emprunts pour l'export (sans pagination)
     */
    public function getAllForExport(): array
    {
        $sql = "SELECT e.*, l.titre AS livre_titre, 
                       CONCAT(u.prenom, ' ', u.nom) AS utilisateur_nom
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN utilisateurs u ON e.utilisateur_id = u.id
                ORDER BY e.created_at DESC";
        return $this->db->fetchAll($sql);
    }
}
