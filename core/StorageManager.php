<?php
namespace Core;

/**
 * StorageManager - Gerenciamento seguro de arquivos e diretórios
 * Previne erros de I/O com verificação, criação automática e retry
 */
class StorageManager
{
    private static array $errors = [];
    private static ?string $logFile = null;

    /**
     * Diretórios obrigatórios do sistema
     */
    private static array $requiredDirs = [
        'public/uploads',
        'public/uploads/logos',
        'public/uploads/attachments',
        'public/uploads/favicons',
        'public/uploads/avatars',
        'storage',
        'storage/logs',
        'storage/cache',
        'storage/sessions',
    ];

    /**
     * Inicializa o StorageManager - deve ser chamado no bootstrap
     */
    public static function init(): void
    {
        $basePath = self::basePath();
        self::$logFile = $basePath . '/storage/logs/app.log';

        // Cria todos os diretórios obrigatórios
        foreach (self::$requiredDirs as $dir) {
            $fullPath = $basePath . '/' . $dir;
            self::ensureDirectory($fullPath);
        }
    }

    /**
     * Retorna o caminho base do projeto
     */
    public static function basePath(): string
    {
        return dirname(__DIR__);
    }

    /**
     * Garante que um diretório existe e é gravável
     */
    public static function ensureDirectory(string $path, int $permissions = 0755): bool
    {
        // Já existe e é gravável
        if (is_dir($path) && is_writable($path)) {
            return true;
        }

        // Tenta criar
        if (!is_dir($path)) {
            $created = @mkdir($path, $permissions, true);
            if (!$created) {
                self::logError("MKDIR_FAIL", "Não foi possível criar diretório: {$path}");
                return false;
            }
        }

        // Tenta ajustar permissões
        if (!is_writable($path)) {
            $changed = @chmod($path, $permissions);
            if (!$changed) {
                self::logError("CHMOD_FAIL", "Não foi possível alterar permissões: {$path}");
                return false;
            }
        }

        return is_dir($path) && is_writable($path);
    }

    /**
     * Upload seguro de arquivo com validação completa
     * 
     * @return array{success: bool, path: string|null, filename: string|null, error: string|null}
     */
    public static function uploadFile(
        array $file,
        string $destination,
        array $allowedTypes = [],
        int $maxSize = 10485760,
        ?string $customName = null
    ): array {
        $result = ['success' => false, 'path' => null, 'filename' => null, 'error' => null];

        // Verifica erro de upload do PHP
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            $result['error'] = self::uploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE);
            self::logError("UPLOAD_PHP_ERROR", $result['error'] . " - Arquivo: " . ($file['name'] ?? 'desconhecido'));
            return $result;
        }

        // Verifica se arquivo existe fisicamente
        if (!is_uploaded_file($file['tmp_name'])) {
            $result['error'] = 'Arquivo temporário não encontrado.';
            self::logError("UPLOAD_TMP_MISSING", "tmp_name não existe: " . ($file['tmp_name'] ?? 'null'));
            return $result;
        }

        // Verifica tamanho
        if ($file['size'] > $maxSize) {
            $maxMB = round($maxSize / 1048576, 1);
            $result['error'] = "Arquivo excede o limite de {$maxMB}MB.";
            return $result;
        }

        // Verifica extensão
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!empty($allowedTypes) && !in_array($ext, $allowedTypes)) {
            $result['error'] = "Tipo de arquivo não permitido: .{$ext}";
            return $result;
        }

        // Verifica MIME type real do arquivo (segurança extra)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $dangerousMimes = ['application/x-executable', 'application/x-sharedlib', 'text/x-php', 'application/x-httpd-php'];
        if (in_array($mimeType, $dangerousMimes)) {
            $result['error'] = 'Tipo de arquivo bloqueado por segurança.';
            self::logError("UPLOAD_BLOCKED_MIME", "MIME bloqueado: {$mimeType} - Arquivo: {$file['name']}");
            return $result;
        }

        // Garante que o diretório de destino existe
        $fullDestPath = self::basePath() . '/' . ltrim($destination, '/');
        if (!self::ensureDirectory($fullDestPath)) {
            $result['error'] = 'Erro ao preparar diretório de destino.';
            self::logError("UPLOAD_DIR_FAIL", "Diretório inacessível: {$fullDestPath}");
            return $result;
        }

        // Gera nome seguro do arquivo
        $safeFilename = $customName 
            ? preg_replace('/[^a-zA-Z0-9_\-.]/', '', $customName) . '.' . $ext
            : self::generateSafeFilename($ext);

        $finalPath = $fullDestPath . '/' . $safeFilename;

        // Tenta mover com retry
        $moved = self::retryOperation(function() use ($file, $finalPath) {
            return @move_uploaded_file($file['tmp_name'], $finalPath);
        }, 3, 'UPLOAD_MOVE');

        if (!$moved) {
            // Fallback: tenta copy + delete
            $moved = self::retryOperation(function() use ($file, $finalPath) {
                if (@copy($file['tmp_name'], $finalPath)) {
                    @unlink($file['tmp_name']);
                    return true;
                }
                return false;
            }, 2, 'UPLOAD_COPY_FALLBACK');
        }

        if (!$moved) {
            $result['error'] = 'Falha ao salvar arquivo. Verifique permissões do servidor.';
            self::logError("UPLOAD_FINAL_FAIL", "Todas as tentativas falharam: {$finalPath}");
            return $result;
        }

        // Ajusta permissões do arquivo
        @chmod($finalPath, 0644);

        $result['success'] = true;
        $result['filename'] = $safeFilename;
        $result['path'] = str_replace(self::basePath() . '/public', '', $finalPath);

        return $result;
    }

    /**
     * Remove arquivo com segurança
     */
    public static function deleteFile(string $relativePath): bool
    {
        $fullPath = self::basePath() . '/public' . ltrim($relativePath, '/');

        if (!file_exists($fullPath)) {
            return true; // Já não existe
        }

        // Evita directory traversal
        $realPath = realpath($fullPath);
        $basePath = realpath(self::basePath() . '/public');
        if (!$realPath || !str_starts_with($realPath, $basePath)) {
            self::logError("DELETE_TRAVERSAL", "Tentativa de path traversal: {$relativePath}");
            return false;
        }

        return @unlink($fullPath);
    }

    /**
     * Gera um nome de arquivo seguro e único
     */
    public static function generateSafeFilename(string $ext): string
    {
        return bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    }

    /**
     * Executa operação com retry
     */
    public static function retryOperation(callable $operation, int $maxAttempts = 3, string $context = ''): bool
    {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                if ($operation()) {
                    return true;
                }
            } catch (\Throwable $e) {
                self::logError("RETRY_{$context}", "Tentativa {$attempt}/{$maxAttempts}: " . $e->getMessage());
            }

            if ($attempt < $maxAttempts) {
                usleep(100000 * $attempt); // 100ms, 200ms, 300ms...
            }
        }
        return false;
    }

    /**
     * Verifica a saúde de todos os diretórios do sistema
     * 
     * @return array{ok: bool, checks: array}
     */
    public static function healthCheck(): array
    {
        $checks = [];
        $allOk = true;
        $basePath = self::basePath();

        foreach (self::$requiredDirs as $dir) {
            $fullPath = $basePath . '/' . $dir;
            $exists = is_dir($fullPath);
            $writable = $exists && is_writable($fullPath);

            $status = 'ok';
            if (!$exists) $status = 'missing';
            elseif (!$writable) $status = 'not_writable';

            if ($status !== 'ok') $allOk = false;

            $checks[] = [
                'directory' => $dir,
                'status' => $status,
                'exists' => $exists,
                'writable' => $writable,
            ];
        }

        // Verifica espaço em disco
        $freeSpace = @disk_free_space($basePath);
        $checks[] = [
            'directory' => 'disk_space',
            'status' => ($freeSpace && $freeSpace > 52428800) ? 'ok' : 'low', // 50MB mínimo
            'free_mb' => $freeSpace ? round($freeSpace / 1048576) : 0,
        ];

        // Verifica limites do PHP
        $checks[] = [
            'directory' => 'php_upload',
            'status' => 'info',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_file_uploads' => ini_get('max_file_uploads'),
        ];

        return ['ok' => $allOk, 'checks' => $checks];
    }

    /**
     * Mensagem de erro do PHP para códigos de upload
     */
    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE => 'Arquivo excede o limite do PHP (upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE => 'Arquivo excede o limite do formulário.',
            UPLOAD_ERR_PARTIAL => 'Upload incompleto. Tente novamente.',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado no servidor.',
            UPLOAD_ERR_CANT_WRITE => 'Falha de escrita em disco (I/O Error). Verifique permissões.',
            UPLOAD_ERR_EXTENSION => 'Upload bloqueado por extensão do PHP.',
            default => "Erro desconhecido no upload (código: {$code}).",
        };
    }

    /**
     * Registra erro no log
     */
    public static function logError(string $code, string $message): void
    {
        $entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'code' => $code,
            'message' => $message,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
            'user_id' => $_SESSION['user_id'] ?? null,
        ];

        self::$errors[] = $entry;

        // Escreve no arquivo de log (com retry)
        if (self::$logFile) {
            $logDir = dirname(self::$logFile);
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $line = "[{$entry['timestamp']}] [{$entry['code']}] {$entry['message']} (IP: {$entry['ip']})\n";
            @file_put_contents(self::$logFile, $line, FILE_APPEND | LOCK_EX);
        }
    }

    /**
     * Retorna erros acumulados na sessão
     */
    public static function getErrors(): array
    {
        return self::$errors;
    }

    /**
     * Verifica se o sistema de arquivos está saudável
     */
    public static function isHealthy(): bool
    {
        return self::healthCheck()['ok'];
    }
}
