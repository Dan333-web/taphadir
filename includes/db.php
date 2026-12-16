<?php
declare(strict_types=1);

/** Koneksi PDO tunggal. Semua query memakai prepared statement. */
function db(bool $withDatabase = true): PDO
{
    static $pdo = null;
    if ($pdo && $withDatabase) return $pdo;

    $c = cfg('db');
    if ($c['driver'] === 'sqlite') {
        $conn = new PDO('sqlite:' . $c['sqlite']);
        $conn->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($withDatabase ? ";dbname={$c['name']}" : '');
        $conn = new PDO($dsn, $c['user'], $c['pass']);
        $conn->exec("SET time_zone = '+07:00'");
    }
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    if ($withDatabase) $pdo = $conn;
    return $conn;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function one(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r ?: null; }
function val(string $sql, array $params = []) { $r = q($sql, $params)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }
function run(string $sql, array $params = []): int { return q($sql, $params)->rowCount(); }
function insert(string $sql, array $params = []): int { q($sql, $params); return (int) db()->lastInsertId(); }

/** Potongan "IN (?,?,?)" dari array. */
function in_marks(array $ids): string { return implode(',', array_fill(0, max(1, count($ids)), '?')); }
