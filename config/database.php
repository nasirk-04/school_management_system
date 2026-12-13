<?php
/**
 * Database configuration + reusable PDO connection.
 * XAMPP defaults: user "root", empty password. Change these for production!
 */
declare(strict_types=1);

const DB_HOST    = '127.0.0.1';
const DB_PORT    = '3306';
const DB_NAME    = 'naz_school';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Set this ONLY if links break (e.g. the site is not at http://localhost/naz-school).
 * Examples: '/naz-school'  or  '' (when the project is the web root).
 * Leave as null to auto-detect.
 */
const BASE_URL_OVERRIDE = null;

/** Returns one shared PDO connection (prepared statements, exceptions on error). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('<h2>Database connection failed.</h2><p>Make sure MySQL is running in XAMPP, '
           . 'the <code>naz_school</code> database is imported, and <code>config/database.php</code> has the right credentials.</p>');
    }
    return $pdo;
}
