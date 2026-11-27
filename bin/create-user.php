#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Bootstrap;
use App\Database;

require_once dirname(__DIR__) . '/src/Bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Ten skrypt można uruchomić wyłącznie z linii poleceń.\n");
}

$config = Bootstrap::init(dirname(__DIR__));

$name = $argv[1] ?? '';
$email = $argv[2] ?? '';
$password = $argv[3] ?? '';

if ($name === '' || $email === '') {
    fwrite(STDERR, "Użycie: php bin/create-user.php \"Imię Nazwisko\" \"email@example.com\" [hasło]\n");
    exit(1);
}

$normalizedEmail = mb_strtolower(trim($email));
if (filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Błąd: nieprawidłowy adres e-mail.\n");
    exit(1);
}

if ($password === '') {
    fwrite(STDOUT, 'Podaj hasło (min. 8 znaków): ');
    $input = fgets(STDIN);
    $password = is_string($input) ? trim($input) : '';
}

if (mb_strlen($password) < 8) {
    fwrite(STDERR, "Błąd: hasło musi mieć co najmniej 8 znaków.\n");
    exit(1);
}

/** @var array{host: string, port: int, database: string, username: string, password: string} $dbConfig */
$dbConfig = $config['db'];
$pdo = (new Database($dbConfig))->pdo();

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, notify_hour)
     VALUES (:name, :email, :password_hash, 10)'
);

try {
    $stmt->execute([
        'name' => trim($name),
        'email' => $normalizedEmail,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, 'Błąd zapisu użytkownika: ' . $e->getMessage() . "\n");
    exit(1);
}

fwrite(STDOUT, sprintf("Utworzono konto: %s (%s), domyślna godzina powiadomień: 10:00.\n", trim($name), $normalizedEmail));
