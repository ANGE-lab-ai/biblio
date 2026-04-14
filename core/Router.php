<?php
// ============================================================
//  Routeur HTTP simple
// ============================================================

class Router
{
    private array $routes = [];

    // Enregistrement de routes
    public function get(string $path, string $controller, string $method): void
    {
        $this->routes[] = ['GET', $path, $controller, $method];
    }

    public function post(string $path, string $controller, string $method): void
    {
        $this->routes[] = ['POST', $path, $controller, $method];
    }

    /**
     * Dispatche la requête entrante vers le bon contrôleur.
     */
    public function dispatch(string $uri, string $httpMethod): void
    {
        // Nettoyer l'URI des paramètres GET
        $uri = strtok($uri, '?');

        // Gérer le cas où l'app est lancée depuis un sous-dossier (ex: /biblio/)
        $basePath = parse_url(APP_URL, PHP_URL_PATH) ?: '';
        if ($basePath && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }

        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as [$routeMethod, $routePath, $controllerName, $action]) {
            $pattern = $this->toRegex($routePath);

            if ($httpMethod === $routeMethod && preg_match($pattern, $uri, $matches)) {
                // Paramètres dynamiques capturés ( :id, :slug … )
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                require_once APP_PATH . '/Controllers/' . $controllerName . '.php';
                $controller = new $controllerName();
                $controller->$action(...array_values($params));
                return;
            }
        }

        // Aucune route trouvée → 404
        http_response_code(404);
        $view = 'errors/404';
        $title = 'Page non trouvée';
        require_once APP_PATH . '/Views/errors/layout.php';
    }

    /** Convertit :param en groupe de capture nommé */
    private function toRegex(string $path): string
    {
        $pattern = preg_replace('/:([a-zA-Z_]+)/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
}
