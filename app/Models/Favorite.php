<?php
/**
 * app/Models/Favorite.php
 * Gestion des livres favoris
 */
declare(strict_types=1);

class Favorite extends Model
{
    /**
     * Ajoute un livre aux favoris
     */
    public function add(int $userId, int $livreId): bool
    {
        $sql = "INSERT IGNORE INTO favoris (utilisateur_id, livre_id) VALUES (?, ?)";
        return (bool) $this->db->execute($sql, [$userId, $livreId]);
    }

    /**
     * Retire un livre des favoris
     */
    public function remove(int $userId, int $livreId): bool
    {
        $sql = "DELETE FROM favoris WHERE utilisateur_id = ? AND livre_id = ?";
        return (bool) $this->db->execute($sql, [$userId, $livreId]);
    }

    /**
     * Vérifie si un livre est en favori pour l'utilisateur
     */
    public function isFavorite(int $userId, int $livreId): bool
    {
        $sql = "SELECT 1 FROM favoris WHERE utilisateur_id = ? AND livre_id = ?";
        return (bool) $this->db->fetch($sql, [$userId, $livreId]);
    }

    /**
     * Récupère tous les favoris d'un utilisateur
     */
    public function getByUser(int $userId): array
    {
        $sql = "SELECT l.*, c.nom as categorie_nom, 
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') as auteurs
                FROM favoris f
                JOIN livres l ON f.livre_id = l.id
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE f.utilisateur_id = ?
                GROUP BY l.id
                ORDER BY f.created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Compte le nombre de favoris d'un utilisateur
     */
    public function getCountByUser(int $userId): int
    {
        $sql = "SELECT COUNT(*) as total FROM favoris WHERE utilisateur_id = ?";
        $result = $this->db->fetch($sql, [$userId]);
        return (int) ($result['total'] ?? 0);
    }
}
