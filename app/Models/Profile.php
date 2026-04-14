<?php
require_once ROOT_PATH . '/core/Model.php';

class Profile extends Model
{
    protected string $table = 'profiles';

    /**
     * Récupère le nom d'un profil et retourne son ID
     */
    public function getIdByName(string $name): ?int
    {
        $result = $this->db->fetch("SELECT id FROM profiles WHERE nom = ?", [$name]);
        return $result ? (int) $result['id'] : null;
    }

    /**
     * Récupère tous les profils actifs
     */
    public function getActive(): array
    {
        return $this->db->fetchAll("SELECT * FROM profiles WHERE est_actif = 1 ORDER BY nom ASC");
    }

    /**
     * Récupère un profil avec ses permissions
     */
    public function getWithPermissions(int $id): array|false
    {
        $profile = $this->find($id);
        if (!$profile) {
            return false;
        }

        $permissions = $this->db->fetchAll(
            "SELECT permission_type FROM profile_permissions WHERE profile_id = ?",
            [$id]
        );

        $profile['permissions'] = array_map(fn($p) => $p['permission_type'], $permissions);
        return $profile;
    }

    /**
     * Récupère tous les profils avec leurs permissions
     */
    public function getAllWithPermissions(): array
    {
        $profiles = $this->getActive();
        foreach ($profiles as &$profile) {
            $permissions = $this->db->fetchAll(
                "SELECT permission_type FROM profile_permissions WHERE profile_id = ?",
                [$profile['id']]
            );
            $profile['permissions'] = array_map(fn($p) => $p['permission_type'], $permissions);
        }
        return $profiles;
    }

    /**
     * Vérifie si un profil a une permission spécifique
     */
    public function hasPermission(int $profileId, string $permissionType): bool
    {
        $result = $this->db->fetch(
            "SELECT 1 FROM profile_permissions WHERE profile_id = ? AND permission_type = ?",
            [$profileId, $permissionType]
        );
        return $result !== false;
    }

    /**
     * Crée un nouveau profil avec ses permissions
     */
    public function createWithPermissions(array $profileData, array $permissions = []): int
    {
        $profileId = $this->insertRow($profileData);

        // Ajouter les permissions
        foreach ($permissions as $permission) {
            $this->db->execute(
                "INSERT INTO profile_permissions (profile_id, permission_type, description) VALUES (?, ?, ?)",
                [$profileId, $permission, '']
            );
        }

        return $profileId;
    }

    /**
     * Met à jour un profil et ses permissions
     */
    public function update(int $profileId, array $profileData, array $permissions = []): bool
    {
        $this->updateRow($profileData, $profileId);
        $this->updatePermissions($profileId, $permissions);
        return true;
    }

    /**
     * Met à jour les permissions d'un profil
     */
    public function updatePermissions(int $profileId, array $permissions): void
    {
        // Supprimer les anciennes permissions
        $this->db->execute("DELETE FROM profile_permissions WHERE profile_id = ?", [$profileId]);

        // Ajouter les nouvelles
        foreach ($permissions as $permission) {
            $this->db->execute(
                "INSERT INTO profile_permissions (profile_id, permission_type) VALUES (?, ?)",
                [$profileId, $permission]
            );
        }
    }

    /**
     * Récupère tous les profils pour un livre
     */
    public function getByLivre(int $livreId): array
    {
        return $this->db->fetchAll(
            "SELECT p.* FROM profiles p 
             INNER JOIN livre_profiles lp ON p.id = lp.profile_id 
             WHERE lp.livre_id = ? AND p.est_actif = 1",
            [$livreId]
        );
    }
}
