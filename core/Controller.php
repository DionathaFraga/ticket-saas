<?php
namespace Core;

class Controller
{
    protected function view(string $name, array $data = []): void
    {
        try {
            $data['auth'] = Auth::user();
            $data['tenant'] = Tenant::current();
            $data['branding'] = Tenant::branding();
            $data['notifications'] = $this->getNotifications();
            $data['notificationCount'] = $this->getNotificationCount();
        } catch (\Throwable $e) {
            StorageManager::logError('VIEW_DATA_FAIL', "Erro carregando dados da view '{$name}': " . $e->getMessage());
            // Continua com dados parciais
        }

        extract($data);
        $viewFile = __DIR__ . "/../views/{$name}.php";

        if (!file_exists($viewFile)) {
            StorageManager::logError('VIEW_NOT_FOUND', "View não encontrada: {$name} ({$viewFile})");
            $this->showError(404, "Página não encontrada", "A view '{$name}' não foi encontrada.");
            return;
        }

        try {
            ob_start();
            require $viewFile;
            $content = ob_get_clean();

            if (!isset($noLayout) || !$noLayout) {
                require __DIR__ . '/../views/layouts/main.php';
            } else {
                echo $content;
            }
        } catch (\Throwable $e) {
            ob_end_clean();
            StorageManager::logError('VIEW_RENDER_FAIL', "Erro renderizando '{$name}': " . $e->getMessage());
            $config = require __DIR__ . '/../config/config.php';
            if ($config['app']['debug']) {
                $this->showError(500, "Erro na view", "View: {$name}\nErro: " . $e->getMessage() . "\nLinha: " . $e->getLine());
            } else {
                $this->showError(500, "Erro interno", "Ocorreu um erro ao carregar a página. Tente novamente.");
            }
        }
    }

    protected function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $url, string $message = '', string $type = 'success'): void
    {
        if ($message) {
            $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        }
        header("Location: {$url}");
        exit;
    }

    protected function input(string $key, $default = null)
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function validate(array $rules): array
    {
        $errors = [];
        $data = [];

        foreach ($rules as $field => $ruleStr) {
            $value = $this->input($field);
            $fieldRules = explode('|', $ruleStr);

            foreach ($fieldRules as $rule) {
                if ($rule === 'required' && (empty($value) && $value !== '0')) {
                    $errors[$field] = "O campo {$field} é obrigatório.";
                }
                if ($rule === 'email' && $value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "Email inválido.";
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (strlen($value) < $min) {
                        $errors[$field] = "O campo {$field} deve ter no mínimo {$min} caracteres.";
                    }
                }
                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (strlen($value) > $max) {
                        $errors[$field] = "O campo {$field} deve ter no máximo {$max} caracteres.";
                    }
                }
            }

            $data[$field] = $value;
        }

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = $data;
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/'));
            exit;
        }

        return $data;
    }

    protected function showError(int $code, string $title, string $message): void
    {
        http_response_code($code);
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>' . htmlspecialchars($title) . '</title>'
            . '<style>body{font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f5f5f5;}'
            . '.box{background:white;border-radius:12px;padding:40px;max-width:500px;text-align:center;box-shadow:0 2px 20px rgba(0,0,0,.1);}'
            . 'h1{color:#DC3545;font-size:24px;} .code{font-size:60px;color:#DDD;font-weight:700;} p{color:#666;line-height:1.6;white-space:pre-wrap;}'
            . '.btn{display:inline-block;margin-top:20px;padding:10px 24px;background:#DC3545;color:white;text-decoration:none;border-radius:8px;}'
            . '</style></head><body><div class="box"><div class="code">' . $code . '</div><h1>' . htmlspecialchars($title) . '</h1>'
            . '<p>' . htmlspecialchars($message) . '</p>'
            . '<a href="/" class="btn">Voltar ao Início</a></div></body></html>';
        exit;
    }

    private function getNotifications(): array
    {
        if (!Auth::check()) return [];
        try {
            return Database::fetchAll(
                "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
                [Auth::id()]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getNotificationCount(): int
    {
        if (!Auth::check()) return 0;
        try {
            return Database::count('notifications', 'user_id = ? AND is_read = 0', [Auth::id()]);
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
