<?php
// ============================================================
//  app/Models/Auteur.php
//  Modèle pour la gestion des auteurs
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Model.php';

class Auteur extends Model
{
    protected string $table = 'auteurs';

    /**
     * Récupère tous les auteurs avec le nombre de livres associés
     */
    public function getAllWithCount(): array
    {
        $sql = "SELECT a.*, COUNT(la.livre_id) as livres_count 
                FROM auteurs a 
                LEFT JOIN livres_auteurs la ON a.id = la.auteur_id 
                GROUP BY a.id 
                ORDER BY a.nom ASC, a.prenom ASC";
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
     * Récupère tous les auteurs pour les listes de sélection
     */
    public function getAll(): array
    {
        return $this->all('nom ASC, prenom ASC');
    }
}
