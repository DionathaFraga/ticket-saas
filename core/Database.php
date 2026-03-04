<?php
namespace Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Database - PDO wrapper com retry, reconexão e logging de erros
 */
class Database
{
    private static ?PDO $instance = null;
    private static int $retryAttempts = 3;
    private static int $retryDelayMs = 200;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::connect();
        }

        // Testa se a conexão ainda está viva
        try {
            self::$instance->query('SELECT 1');
        } catch (PDOException $e) {
            self::$instance = null;
            self::connect();
        }

        return self::$instance;
    }

    private static function connect(): void
    {
        $config = require __DIR__ . '/../config/config.php';
        $db = $config['database'];
        $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset={$db['charset']}";
        $lastError = null;

        for ($attempt = 1; $attempt <= self::$retryAttempts; $attempt++) {
            try {
                self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_OBJ,
                    PDO::ATTR_EMULATE_PREPARES    => false,
                    PDO::ATTR_TIMEOUT             => 5,
                    PDO::MYSQL_ATTR_FOUND_ROWS    => true,
                ]);
                return;
            } catch (PDOException $e) {
                $lastError = $e;
                StorageManager::logError('DB_CONNECT_RETRY', "Tentativa {$attempt}/" . self::$retryAttempts . ": " . $e->getMessage());
                if ($attempt < self::$retryAttempts) {
                    usleep(self::$retryDelayMs * 1000 * $attempt);
                }
            }
        }

        StorageManager::logError('DB_CONNECT_FAIL', "Conexão falhou após " . self::$retryAttempts . " tentativas: " . $lastError->getMessage());

        if ($config['app']['debug']) {
            self::showErrorPage("Erro de Banco de Dados", "Não foi possível conectar após " . self::$retryAttempts . " tentativas.\n\nDetalhes: " . $lastError->getMessage());
        }
        self::showErrorPage("Erro de Conexão", "O sistema está temporariamente indisponível. Tente novamente em alguns instantes.");
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $lastError = null;

        for ($attempt = 1; $attempt <= self::$retryAttempts; $attempt++) {
            try {
                $stmt = self::getInstance()->prepare($sql);
                $stmt->execute($params);
                return $stmt;
            } catch (PDOException $e) {
                $lastError = $e;

                if (self::isConnectionError($e)) {
                    StorageManager::logError('DB_QUERY_RETRY', "Reconectando (tentativa {$attempt}): " . $e->getMessage());
                    self::$instance = null;
                    usleep(self::$retryDelayMs * 1000 * $attempt);
                    continue;
                }
                break; // Erro de query, não faz retry
            }
        }

        StorageManager::logError('DB_QUERY_FAIL', "Query falhou: " . substr($sql, 0, 200) . " | Erro: " . $lastError->getMessage());
        throw $lastError;
    }

    public static function fetch(string $sql, array $params = []): ?object
    {
        return self::query($sql, $params)->fetch() ?: null;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_map(fn($c) => "`$c`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO `$table` ($columns) VALUES ($placeholders)";
        
        // Use single PDO handle to avoid health check between INSERT and lastInsertId
        $pdo = self::getInstance();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));
        $id = (int) $pdo->lastInsertId();
        
        // Fallback: if lastInsertId returns 0 but INSERT succeeded, query it directly
        if ($id === 0) {
            try {
                $row = $pdo->query("SELECT LAST_INSERT_ID() as lid")->fetch();
                if ($row && $row->lid) {
                    $id = (int) $row->lid;
                }
            } catch (\Throwable $e) {}
        }
        
        return $id;
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        $sql = "UPDATE `$table` SET $set WHERE $where";
        return self::query($sql, array_merge(array_values($data), $whereParams))->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::query("DELETE FROM `$table` WHERE $where", $params)->rowCount();
    }

    public static function count(string $table, string $where = '1=1', array $params = []): int
    {
        $result = self::fetch("SELECT COUNT(*) as total FROM `$table` WHERE $where", $params);
        return $result ? (int) $result->total : 0;
    }

    public static function beginTransaction(): void { self::getInstance()->beginTransaction(); }
    public static function commit(): void { self::getInstance()->commit(); }
    public static function rollback(): void
    {
        if (self::$instance && self::$instance->inTransaction()) {
            self::$instance->rollBack();
        }
    }

    private static function isConnectionError(PDOException $e): bool
    {
        $msg = strtolower($e->getMessage());
        $errors = ['server has gone away','lost connection','connection refused','connection timed out','broken pipe','no connection','connection reset','can\'t connect'];
        foreach ($errors as $err) {
            if (str_contains($msg, $err)) return true;
        }
        return in_array($e->getCode(), ['HY000', '2002', '2006', '2013']);
    }

    private static function showErrorPage(string $title, string $message): void
    {
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>' . htmlspecialchars($title) . '</title>'
            . '<style>body{font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f5f5f5;}'
            . '.box{background:white;border-radius:12px;padding:40px;max-width:500px;text-align:center;box-shadow:0 2px 20px rgba(0,0,0,.1);}'
            . 'h1{color:#DC3545;font-size:24px;} p{color:#666;line-height:1.6;white-space:pre-wrap;}'
            . '.btn{display:inline-block;margin-top:20px;padding:10px 24px;background:#DC3545;color:white;text-decoration:none;border-radius:8px;}'
            . '</style></head><body><div class="box"><h1>' . htmlspecialchars($title) . '</h1>'
            . '<p>' . htmlspecialchars($message) . '</p>'
            . '<a href="/" class="btn">Tentar Novamente</a></div></body></html>';
        exit;
    }
}
