<?php
namespace Core;

/**
 * Router - Suporta closures e strings Controller@action
 */
class Router
{
    private static array $routes = [];

    public static function get(string $path, string|callable $handler): void
    {
        self::$routes[] = ['GET', $path, $handler];
    }

    public static function post(string $path, string|callable $handler): void
    {
        self::$routes[] = ['POST', $path, $handler];
    }

    public static function any(string $path, string|callable $handler): void
    {
        self::$routes[] = ['GET', $path, $handler];
        self::$routes[] = ['POST', $path, $handler];
    }

    public static function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = rtrim($uri, '/') ?: '/';

        foreach (self::$routes as [$routeMethod, $routePath, $handler]) {
            if ($routeMethod !== $method) continue;

            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $routePath);
            $pattern = "#^{$pattern}$#";

            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Se é closure, executa direto
                if (is_callable($handler)) {
                    call_user_func_array($handler, $params);
                    return;
                }

                // Se é string Controller@action
                [$controllerName, $action] = explode('@', $handler);
                $controllerClass = "Controllers\\{$controllerName}";

                $controllerFile = __DIR__ . "/../controllers/{$controllerName}.php";
                if (file_exists($controllerFile)) {
                    require_once $controllerFile;
                }

                if (!class_exists($controllerClass)) {
                    StorageManager::logError('ROUTER_CTRL_404', "Controller não encontrado: {$controllerClass}");
                    http_response_code(500);
                    echo "Controller não encontrado: {$controllerClass}";
                    return;
                }

                $controller = new $controllerClass();
                if (!method_exists($controller, $action)) {
                    StorageManager::logError('ROUTER_ACTION_404', "Action não encontrada: {$controllerClass}@{$action}");
                    http_response_code(500);
                    echo "Action não encontrada: {$action}";
                    return;
                }

                call_user_func_array([$controller, $action], $params);
                return;
            }
        }

        // 404
        http_response_code(404);
        $errorPage = __DIR__ . '/../views/errors/404.php';
        if (file_exists($errorPage)) {
            require $errorPage;
        } else {
            echo '<h1>404 - Página não encontrada</h1>';
        }
    }
}
