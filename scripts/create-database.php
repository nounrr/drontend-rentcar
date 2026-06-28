<?php

$host = '127.0.0.1';
$port = '3307';
$username = 'root';
$password = 'rootroot@';
$database = 'smartlocation';

$pdo = new PDO("mysql:host={$host};port={$port}", $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

echo "DATABASE_READY\n";
