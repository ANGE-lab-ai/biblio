<?php
// ============================================================
//  core/Cache.php
//  Système de cache simple par fichiers
// ============================================================
declare(strict_types=1);

class Cache
{
    private static string $cachePath = ROOT_PATH . '/storage/cache';

    /**
     * Récupère une valeur du cache
     */
    public static function get(string $key): mixed
    {
        $file = self::getFilePath($key);
        if (!file_exists($file)) {
            return null;
        }

        $data = unserialize(file_get_contents($file));

        // Vérifier l'expiration
        if (time() > $data['expires']) {
            self::delete($key);
            return null;
        }

        return $data['value'];
    }

    /**
     * Stocke une valeur dans le cache
     * @param int $ttl Durée de vie en secondes (default 1h)
     */
    public static function set(string $key, mixed $value, int $ttl = 3600): void
    {
        if (!is_dir(self::$cachePath)) {
            mkdir(self::$cachePath, 0777, true);
        }

        $data = [
            'expires' => time() + $ttl,
            'value' => $value
        ];

        file_put_contents(self::getFilePath($key), serialize($data));
    }

    /**
     * Supprime une clé du cache
     */
    public static function delete(string $key): void
    {
        $file = self::getFilePath($key);
        if (file_exists($file)) {
            unlink($file);
        }
    }

    /**
     * Vide tout le cache
     */
    public static function clear(): void
    {
        if (!is_dir(self::$cachePath))
            return;

        $files = glob(self::$cachePath . '/*.cache');
        foreach ($files as $file) {
            unlink($file);
        }
    }

    private static function getFilePath(string $key): string
    {
        return self::$cachePath . '/' . md5($key) . '.cache';
    }
}
