<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'),
            (int) env('DB_PORT', '3306'),
            env('DB_NAME', 'lms'),
        );
        $pdo = new PDO($dsn, env('DB_USER', 'lms'), env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        // Samakan zona waktu database dengan PHP agar CURRENT_TIMESTAMP sesuai jam lokal.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

/** Menjalankan query berparameter dan mengembalikan statement-nya. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_value(string $sql, array $params = []): mixed
{
    $value = q($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

/**
 * Menjalankan $fn di dalam transaksi. Jika sudah berada di dalam transaksi
 * (misalnya saat test), dipakai SAVEPOINT agar tetap bisa dibatalkan sebagian.
 */
function db_tx(callable $fn): mixed
{
    static $depth = 0;
    $pdo = db();
    if ($pdo->inTransaction()) {
        $savepoint = 'sp' . (++$depth);
        $pdo->exec("SAVEPOINT $savepoint");
        try {
            $result = $fn($pdo);
            $pdo->exec("RELEASE SAVEPOINT $savepoint");
            return $result;
        } catch (Throwable $e) {
            $pdo->exec("ROLLBACK TO SAVEPOINT $savepoint");
            throw $e;
        } finally {
            $depth--;
        }
    }
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Membuat placeholder "?, ?, ?" untuk klausa IN. */
function placeholders(array $values): string
{
    return implode(', ', array_fill(0, count($values), '?'));
}

function like(string $term): string
{
    return '%' . addcslashes($term, '%_\\') . '%';
}
