<?php
require_once ROOT_PATH . '/core/Model.php';

class Livre extends Model
{
    protected string $table = 'livres';

    /** Recherche paginée avec filtres */
    public function rechercher(array $filtres = [], int $page = 1, int $limit = 12): array
    {
        $where = ['l.est_actif = 1'];
        $params = [];

        if (!empty($filtres['q'])) {
            $where[] = '(l.titre LIKE ? OR l.description LIKE ?)';
            $params[] = '%' . $filtres['q'] . '%';
            $params[] = '%' . $filtres['q'] . '%';
        }
        if (!empty($filtres['categorie_id'])) {
            $where[] = 'l.categorie_id = ?';
            $params[] = (int) $filtres['categorie_id'];
        }
        if (isset($filtres['disponible']) && $filtres['disponible']) {
            $where[] = 'l.exemplaires_dispo > 1';
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);
        $offset = ($page - 1) * ITEMS_PER_PAGE;

        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) ORDER BY la.ordre SEPARATOR ', ') AS auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                {$whereClause}
                GROUP BY l.id
                ORDER BY l.titre
                LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    /** Détail complet d'un livre avec ses auteurs */
    public function findWithDetails(int $id): array|false
    {
        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) ORDER BY la.ordre SEPARATOR ', ') AS auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE l.id = ?
                GROUP BY l.id";
        return $this->db->fetch($sql, [$id]);
    }

    /** Compte total pour la pagination */
    public function compter(array $filtres = []): int
    {
        $where = ['est_actif = 1'];
        $params = [];
        if (!empty($filtres['q'])) {
            $where[] = '(titre LIKE ? OR description LIKE ?)';
            $params[] = '%' . $filtres['q'] . '%';
            $params[] = '%' . $filtres['q'] . '%';
        }
        if (!empty($filtres['categorie_id'])) {
            $where[] = 'categorie_id = ?';
            $params[] = (int) $filtres['categorie_id'];
        }
        $sql = 'SELECT COUNT(*) FROM livres WHERE ' . implode(' AND ', $where);
        return (int) $this->db->fetchColumn($sql, $params);
    }

    /** Crée un livre et lie ses auteurs */
    public function creer(array $data, array $auteurIds = []): int
    {
        $sql = "INSERT INTO livres
                    (titre, isbn, isbn13, description, couverture, categorie_id,
                     date_publication, editeur, langue, nombre_pages,
                     exemplaires_total, exemplaires_dispo, est_numerique, fichier_numerique)
                VALUES
                    (:titre,:isbn,:isbn13,:description,:couverture,:categorie_id,
                     :date_publication,:editeur,:langue,:nombre_pages,
                     :exemplaires_total,:exemplaires_dispo,:est_numerique,:fichier_numerique)";
        $livreId = $this->db->insert($sql, $data);

        foreach ($auteurIds as $ordre => $auteurId) {
            $this->db->execute(
                "INSERT INTO livres_auteurs (livre_id, auteur_id, ordre) VALUES (?,?,?)",
                [$livreId, $auteurId, $ordre + 1]
            );
        }

        Cache::clear(); // Invalidation globale simple
        return $livreId;
    }

    /** Décrément des exemplaires disponibles à l'emprunt */
    public function decrementerDispo(int $id): void
    {
        $this->db->execute(
            "UPDATE livres SET exemplaires_dispo = exemplaires_dispo - 1
             WHERE id = ? AND exemplaires_dispo > 1",
            [$id]
        );
    }

    public function incremeterDispo(int $id): void
    {
        $this->db->execute(
            "UPDATE livres SET exemplaires_dispo = exemplaires_dispo + 1
             WHERE id = ? AND exemplaires_dispo < exemplaires_total",
            [$id]
        );
    }

    /** Récupère tous les livres avec détails pour l'admin */
    public function getAllWithAuthors(string $orderBy = 'l.created_at DESC'): array
    {
        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') AS auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                GROUP BY l.id
                ORDER BY {$orderBy}";
        return $this->db->fetchAll($sql);
    }

    /** Récupère des livres similaires (même catégorie) */
    public function getSimilaires(int $livreId, int $categorieId, int $limit = 4): array
    {
        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') AS auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE l.categorie_id = ? AND l.id != ? AND l.est_actif = 1
                GROUP BY l.id
                LIMIT ?";
        return $this->db->fetchAll($sql, [$categorieId, $livreId, $limit]);
    }
    /** Récupère les IDs des auteurs d'un livre */
    public function getAuteurIds(int $livreId): array
    {
        $sql = "SELECT auteur_id FROM livres_auteurs WHERE livre_id = ? ORDER BY ordre";
        $results = $this->db->fetchAll($sql, [$livreId]);
        return array_column($results, 'auteur_id');
    }

    /** Modifie un livre et ses auteurs */
    public function modifier(int $id, array $data, array $auteurIds = []): bool
    {
        return $this->transact(function () use ($id, $data, $auteurIds) {
            // 1. Mise à jour des infos de base
            $this->updateRow($data, $id);

            // 2. Mise à jour des auteurs (on remplace tout)
            $this->db->execute("DELETE FROM livres_auteurs WHERE livre_id = ?", [$id]);
            foreach ($auteurIds as $ordre => $auteurId) {
                $this->db->execute(
                    "INSERT INTO livres_auteurs (livre_id, auteur_id, ordre) VALUES (?,?,?)",
                    [$id, $auteurId, $ordre + 1]
                );
            }
            Cache::clear();
            return true;
        });
    }

    /**
     * Archive un livre (soft delete)
     */
    public function archiver(int $id): bool
    {
        $status = $this->db->execute(
            "UPDATE {$this->table} SET est_actif = 0 WHERE id = ?",
            [$id]
        ) > 0;
        Cache::clear();
        return $status;
    }

    /**
     * Recherche avancée avec filtres combinables et tris.
     */
    public function searchAdvanced(array $filters = []): array
    {
        $where = ['l.est_actif = 1'];
        $params = [];

        // Recherche textuelle (Titre, Auteur, ISBN)
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            // OPTIMISATION : Utilisation de l'index FULL-TEXT pour le titre et la description
            $where[] = '(MATCH(l.titre, l.description) AGAINST(? IN NATURAL LANGUAGE MODE) OR l.isbn LIKE ? OR l.isbn13 LIKE ? OR a.nom LIKE ? OR a.prenom LIKE ?)';
            $search = '%' . $q . '%';
            $params = array_merge($params, [$q, $search, $search, $search, $search]);
        }

        // Filtre Catégorie
        if (!empty($filters['categorie_id'])) {
            $where[] = 'l.categorie_id = ?';
            $params[] = (int) $filters['categorie_id'];
        }

        // Filtre Disponibilité
        if (!empty($filters['disponible']) && $filters['disponible'] === 'true') {
            $where[] = 'l.exemplaires_dispo > 1';
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        // Gestion du Tri
        $orderBy = 'l.titre ASC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'recent':
                    $orderBy = 'l.created_at DESC';
                    break;
                case 'popularite':
                    $orderBy = 'emprunt_count DESC';
                    break;
                case 'titre_desc':
                    $orderBy = 'l.titre DESC';
                    break;
            }
        }

        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) ORDER BY la.ordre SEPARATOR ', ') AS auteurs,
                       (SELECT COUNT(*) FROM emprunts WHERE livre_id = l.id) as emprunt_count
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                {$whereClause}
                GROUP BY l.id
                ORDER BY {$orderBy}
                LIMIT 50"; // Limite généreuse pour AJAX

        $cacheKey = "search_adv_" . md5(serialize($filters));
        $cached = Cache::get($cacheKey);
        if ($cached)
            return $cached;

        $results = $this->db->fetchAll($sql, $params);
        Cache::set($cacheKey, $results, 600); // 10 min cache
        return $results;
    }

    /**
     * Récupère les nouveautés
     */
    public function getNewArrivals(int $limit = 4): array
    {
        $cacheKey = "new_arrivals_$limit";
        $cached = Cache::get($cacheKey);
        if ($cached)
            return $cached;

        $sql = "SELECT l.*, c.nom as categorie_nom, 
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') as auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE l.est_actif = 1
                GROUP BY l.id
                ORDER BY l.created_at DESC
                LIMIT ?";
        $results = $this->db->fetchAll($sql, [$limit]);
        Cache::set($cacheKey, $results, 3600);
        return $results;
    }

    /**
     * Suggestions recommandées pour l'utilisateur
     */
    public function getRecommended(int $userId, int $limit = 4): array
    {
        $cacheKey = "recommended_u{$userId}_l{$limit}";
        $cached = Cache::get($cacheKey);
        if ($cached)
            return $cached;

        // Stratégie simple : livres des catégories déjà empruntées par l'utilisateur
        // Sinon, les livres les plus populaires
        $sql = "SELECT l.*, c.nom as categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') as auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE l.est_actif = 1 
                AND l.categorie_id IN (
                    SELECT DISTINCT b.categorie_id 
                    FROM emprunts e 
                    JOIN livres b ON e.livre_id = b.id 
                    WHERE e.utilisateur_id = ?
                )
                AND l.id NOT IN (
                    SELECT livre_id FROM emprunts WHERE utilisateur_id = ?
                )
                GROUP BY l.id
                ORDER BY RAND()
                LIMIT ?";

        $results = $this->db->fetchAll($sql, [$userId, $userId, $limit]);

        // Si vide, on prend les populaires
        if (empty($results)) {
            $sql = "SELECT l.*, c.nom as categorie_nom,
                           GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') as auteurs
                    FROM livres l
                    LEFT JOIN categories c ON l.categorie_id = c.id
                    LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                    LEFT JOIN auteurs a ON la.auteur_id = a.id
                    LEFT JOIN emprunts e ON l.id = e.livre_id
                    WHERE l.est_actif = 1
                    GROUP BY l.id
                    ORDER BY COUNT(e.id) DESC
                    LIMIT ?";
            $results = $this->db->fetchAll($sql, [$limit]);
        }

        Cache::set($cacheKey, $results, 1800); // 30 min cache
        return $results;
    }

    /**
     * Récupère les catégories les plus populaires (pour Chart.js)
     */
    public function getPopularCategories(int $limit = 5): array
    {
        $cacheKey = "popular_categories_$limit";
        $cached = Cache::get($cacheKey);
        if ($cached)
            return $cached;

        $sql = "SELECT c.nom as label, COUNT(e.id) as value
                FROM categories c
                JOIN livres l ON c.id = l.categorie_id
                JOIN emprunts e ON l.id = e.livre_id
                WHERE e.statut != 'refuse'
                GROUP BY c.id
                ORDER BY value DESC
                LIMIT ?";
        $results = $this->db->fetchAll($sql, [$limit]);
        Cache::set($cacheKey, $results, 86400); // 1 day cache
        return $results;
    }
    /**
     * Récupère tous les livres pour l'export (sans pagination)
     */
    public function getAllForExport(): array
    {
        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) ORDER BY la.ordre SEPARATOR ', ') AS auteurs
                FROM livres l
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE l.est_actif = 1
                GROUP BY l.id
                ORDER BY l.titre";
        return $this->db->fetchAll($sql);
    }
}
