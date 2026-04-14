<?php
/**
 * app/Models/Review.php
 * Gestion des avis et notations
 */
declare(strict_types=1);

class Review extends Model
{
    /**
     * Ajoute un nouvel avis
     */
    public function create(array $data): int|string
    {
        $sql = "INSERT INTO avis (livre_id, utilisateur_id, note, commentaire, statut) 
                VALUES (?, ?, ?, ?, 'en_attente')";
        return $this->db->insert($sql, [
            $data['livre_id'],
            $data['utilisateur_id'],
            $data['note'],
            $data['commentaire']
        ]);
    }

    /**
     * Récupère les avis approuvés pour un livre spécifique
     */
    public function getApprovedByLivre(int $livreId): array
    {
        $sql = "SELECT a.*, u.nom, u.prenom 
                FROM avis a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.livre_id = ? AND a.statut = 'approuve'
                ORDER BY a.created_at DESC";
        return $this->db->fetchAll($sql, [$livreId]);
    }

    /**
     * Récupère la note moyenne pour un livre
     */
    public function getAverageNote(int $livreId): float
    {
        $sql = "SELECT AVG(note) as moyenne FROM avis WHERE livre_id = ? AND statut = 'approuve'";
        $result = $this->db->fetch($sql, [$livreId]);
        return $result ? (float) ($result['moyenne'] ?? 0) : 0.0;
    }

    /**
     * Récupère les avis en attente de modération
     */
    public function getPending(): array
    {
        $sql = "SELECT a.*, l.titre as livre_titre, u.nom as user_nom, u.prenom as user_prenom
                FROM avis a
                JOIN livres l ON a.livre_id = l.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.statut = 'en_attente'
                ORDER BY a.created_at ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Met à jour le statut d'un avis
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = "UPDATE avis SET statut = ? WHERE id = ?";
        return (bool) $this->db->execute($sql, [$status, $id]);
    }

    /**
     * Supprime un avis
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM avis WHERE id = ?";
        return (bool) $this->db->execute($sql, [$id]);
    }
}
