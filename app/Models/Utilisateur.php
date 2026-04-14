<?php
require_once ROOT_PATH . '/core/Model.php';

class Utilisateur extends Model
{
    protected string $table = 'utilisateurs';

    public function findByEmail(string $email): array|false
    {
        return $this->db->fetch("SELECT * FROM utilisateurs WHERE email = ?", [$email]);
    }

    public function getAll(string $orderBy = 'id ASC'): array
    {
        return $this->db->fetchAll("SELECT * FROM utilisateurs ORDER BY {$orderBy}");
    }

    /**
     * Obtient les utilisateurs avec leurs profiles
     */
    public function getAllWithProfiles(string $orderBy = 'id ASC'): array
    {
        $sql = "SELECT u.*, p.nom as profile_nom 
                FROM utilisateurs u 
                LEFT JOIN profiles p ON u.profile_id = p.id 
                ORDER BY {$orderBy}";
        return $this->db->fetchAll($sql);
    }

    /**
     * Récupère un utilisateur avec ses informations de profil
     */
    public function findWithProfile(int $id): array|false
    {
        $sql = "SELECT u.*, p.nom as profile_nom, p.id as profile_id 
                FROM utilisateurs u 
                LEFT JOIN profiles p ON u.profile_id = p.id 
                WHERE u.id = ?";
        return $this->db->fetch($sql, [$id]);
    }

    public function creer(array $data): int
    {
        return $this->insertRow($data);
    }

    public function mettreAJour(int $id, array $data): bool
    {
        return $this->updateRow($data, $id) > 0;
    }

    public function modifier(int $id, array $data): bool
    {
        return $this->mettreAJour($id, $data);
    }

    public function verifierMotDePasse(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public function enregistrerConnexion(int $id): void
    {
        $this->db->execute("UPDATE utilisateurs SET dernier_connexion = NOW(), tentatives_echouees = 0, bloque_jusqua = NULL WHERE id = ?", [$id]);
    }

    // --- Sécurité & Brute-force ---

    public function enregistrerEchec(string $email): void
    {
        $user = $this->findByEmail($email);
        if (!$user)
            return;

        $tentatives = $user['tentatives_echouees'] + 1;
        $bloqueJusqua = null;

        if ($tentatives >= 5) {
            $bloqueJusqua = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        }

        $this->db->execute(
            "UPDATE utilisateurs SET tentatives_echouees = ?, bloque_jusqua = ? WHERE id = ?",
            [$tentatives, $bloqueJusqua, $user['id']]
        );
    }

    public function estBloque(array $user): bool
    {
        if (!$user['bloque_jusqua'])
            return false;
        return strtotime($user['bloque_jusqua']) > time();
    }

    // --- Se souvenir de moi ---

    public function creerTokenRappel(int $userId, string $selector, string $hashedValidator, string $expiry): void
    {
        $this->db->execute(
            "INSERT INTO tokens_rappel (utilisateur_id, selector, hashed_validator, expires_at) VALUES (?, ?, ?, ?)",
            [$userId, $selector, $hashedValidator, $expiry]
        );
    }

    public function findTokenRappel(string $selector): array|false
    {
        return $this->db->fetch(
            "SELECT * FROM tokens_rappel WHERE selector = ? AND expires_at > NOW()",
            [$selector]
        );
    }

    public function supprimerTokensRappel(int $userId): void
    {
        $this->db->execute("DELETE FROM tokens_rappel WHERE utilisateur_id = ?", [$userId]);
    }

    public function supprimerTokenRappelBySelector(string $selector): void
    {
        $this->db->execute("DELETE FROM tokens_rappel WHERE selector = ?", [$selector]);
    }

    /**
     * Récupère les utilisateurs en attente d'activation
     */
    public function getPendingActivations(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM utilisateurs WHERE est_actif = 0 AND role = 'utilisateur' ORDER BY created_at DESC"
        );
    }

    /**
     * Active un compte utilisateur
     */
    public function activer(int $id): bool
    {
        return $this->db->execute(
            "UPDATE utilisateurs SET est_actif = 1 WHERE id = ?",
            [$id]
        );
    }
}
