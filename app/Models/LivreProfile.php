<?php
require_once ROOT_PATH . '/core/Model.php';

class LivreProfile extends Model
{
    protected string $table = 'livre_profiles';

    /**
     * Ajoute un profil à un livre
     */
    public function addProfileToLivre(int $livreId, int $profileId): int
    {
        return $this->insertRow([
            'livre_id' => $livreId,
            'profile_id' => $profileId
        ]);
    }

    /**
     * Supprime un profil d'un livre
     */
    public function removeProfileFromLivre(int $livreId, int $profileId): bool
    {
        return $this->db->execute(
            "DELETE FROM livre_profiles WHERE livre_id = ? AND profile_id = ?",
            [$livreId, $profileId]
        ) > 0;
    }

    /**
     * Récupère les profils d'un livre
     */
    public function getProfilesByLivre(int $livreId): array
    {
        return $this->db->fetchAll(
            "SELECT profile_id FROM livre_profiles WHERE livre_id = ? ORDER BY profile_id",
            [$livreId]
        );
    }

    /**
     * Remplace tous les profils d'un livre
     */
    public function setProfilesForLivre(int $livreId, array $profileIds): void
    {
        // Supprimer les anciens
        $this->db->execute("DELETE FROM livre_profiles WHERE livre_id = ?", [$livreId]);

        // Ajouter les nouveaux
        foreach ($profileIds as $profileId) {
            $this->addProfileToLivre($livreId, $profileId);
        }
    }

    /**
     * Vérifie si un livre est accessible par un profil
     */
    public function isAccessible(int $livreId, int $profileId): bool
    {
        $result = $this->db->fetch(
            "SELECT 1 FROM livre_profiles WHERE livre_id = ? AND profile_id = ?",
            [$livreId, $profileId]
        );
        return $result !== false;
    }

    /**
     * Récupère les livres accessibles pour un profil avec une permission spécifique
     */
    public function getLivresAccessibles(int $profileId, string $permissionType = null): array
    {
        $sql = "SELECT l.* FROM livres l
                INNER JOIN livre_profiles lp ON l.id = lp.livre_id
                WHERE lp.profile_id = ? AND l.est_actif = 1";
        $params = [$profileId];

        if ($permissionType) {
            $sql .= " AND EXISTS (
                SELECT 1 FROM profile_permissions pp
                WHERE pp.profile_id = lp.profile_id
                AND pp.permission_type = ?
            )";
            $params[] = $permissionType;
        }

        $sql .= " ORDER BY l.titre ASC";

        return $this->db->fetchAll($sql, $params);
    }
}
