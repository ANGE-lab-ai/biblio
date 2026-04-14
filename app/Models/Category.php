<?php
// ============================================================
//  app/Models/Category.php
//  Modèle pour la gestion des catégories
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Model.php';

class Category extends Model
{
    protected string $table = 'categories';

    /**
     * Récupère toutes les catégories avec le nombre de livres associés
     */
    public function getAllWithCount(): array
    {
        $sql = "SELECT c.*, COUNT(l.id) as livres_count 
                FROM categories c 
                LEFT JOIN livres l ON c.id = l.categorie_id 
                GROUP BY c.id 
                ORDER BY c.nom ASC";
        return $this->db->fetchAll($sql);
    }

    public function creer(array $data): int
    {
        return $this->insertRow($data);
    }

    public function modifier(int $id, array $data): bool
    {
        return $this->updateRow($data, $id) >= 0;
    }

    /**
     * Récupère une catégorie par son slug
     */
    public function findBySlug(string $slug): array|false
    {
        return $this->findBy('slug', $slug);
    }
}
