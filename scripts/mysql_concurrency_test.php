<?php

declare(strict_types=1);

if (getenv('MYSQL_TEST_ALLOW') !== '1') {
    fwrite(STDERR, "Set MYSQL_TEST_ALLOW=1 and use a dedicated empty test database.\n");
    exit(2);
}

$host = getenv('MYSQL_TEST_HOST') ?: '127.0.0.1';
$port = getenv('MYSQL_TEST_PORT') ?: '8889';
$database = getenv('MYSQL_TEST_DATABASE') ?: '';
$user = getenv('MYSQL_TEST_USERNAME') ?: 'root';
$password = getenv('MYSQL_TEST_PASSWORD') ?: 'root';
if ($database === '') { fwrite(STDERR, "MYSQL_TEST_DATABASE is required.\n"); exit(2); }

$dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
$pdo = static fn (): PDO => new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$table = 'zawodozapis_concurrency_probe';
$a = $pdo();
$a->exec("CREATE TABLE {$table} (id BIGINT UNSIGNED PRIMARY KEY, remaining INT NOT NULL) ENGINE=InnoDB");
$a->exec("INSERT INTO {$table} (id, remaining) VALUES (1, 1)");

$child = pcntl_fork();
if ($child === -1) throw new RuntimeException('pcntl_fork failed');
if ($child === 0) {
    $b = $pdo();
    usleep(150000);
    $b->beginTransaction();
    $row = $b->query("SELECT remaining FROM {$table} WHERE id = 1 FOR UPDATE")->fetch();
    if ((int) $row['remaining'] !== 0) $b->exec("UPDATE {$table} SET remaining = remaining - 1 WHERE id = 1");
    $b->commit();
    exit(0);
}

$a->beginTransaction();
$row = $a->query("SELECT remaining FROM {$table} WHERE id = 1 FOR UPDATE")->fetch();
if ((int) $row['remaining'] !== 1) throw new RuntimeException('Initial probe state is invalid.');
$a->exec("UPDATE {$table} SET remaining = remaining - 1 WHERE id = 1");
usleep(350000);
$a->commit();
pcntl_waitpid($child, $status);
$remaining = (int) $a->query("SELECT remaining FROM {$table} WHERE id = 1")->fetchColumn();
$a->exec("DROP TABLE {$table}");
if ($remaining !== 0 || $status !== 0) throw new RuntimeException('InnoDB concurrency probe failed.');
fwrite(STDOUT, "InnoDB row-lock probe passed.\n");
