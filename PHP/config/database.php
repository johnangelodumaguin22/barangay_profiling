<?php
/**
 * Database connection (PDO).
 * Returns one shared connection for the whole request.
 */

const DB_HOST = '127.0.0.1';
const DB_NAME = 'barangay_profiling';
const DB_USER = 'root';   // XAMPP default
const DB_PASS = '';       // XAMPP default (empty)

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on SQL errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
        ]);
        $pdo->exec("SET time_zone = '+08:00'");                     // Philippine time for NOW() / CURRENT_TIMESTAMP
    }

    return $pdo;
}
