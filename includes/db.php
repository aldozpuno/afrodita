<?php
/**
 * db.php — Singleton PDO para Tienda MYPE v2
 */
class DB {
    private static ?DB $instance = null;
    private PDO $pdo;

    private function __construct() {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST, DB_PORT, DB_NAME);
        $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public static function get(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Ejecuta un query con parámetros */
    public function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Retorna todos los registros */
    public function fetchAll(string $sql, array $params = []): array {
        return $this->query($sql, $params)->fetchAll();
    }

    /** Retorna un único registro */
    public function fetchOne(string $sql, array $params = []): ?array {
        $result = $this->query($sql, $params)->fetch();
        return $result ?: null;
    }

    /** Último ID insertado */
    public function lastId(): int {
        return (int)$this->pdo->lastInsertId();
    }

    /** Leer una clave de configuración de la BD */
    public static function config(string $clave, string $default = ''): string {
        try {
            $row = self::get()->fetchOne(
                "SELECT valor FROM configuracion WHERE clave=?", [$clave]
            );
            return $row['valor'] ?? $default;
        } catch (Exception $e) {
            return $default;
        }
    }

    /** Iniciar transacción */
    public function begin(): void  { $this->pdo->beginTransaction(); }
    public function commit(): void { $this->pdo->commit(); }
    public function rollback(): void { $this->pdo->rollBack(); }
}
