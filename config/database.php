<?php
// Configuracion de conexion a PostgreSQL.
// Ajusta estos valores segun tu entorno local.
const DB_HOST = '127.0.0.1';
const DB_PORT = '5432';
const DB_NAME = 'drinks_house_db';
const DB_USER = 'postgres';
const DB_PASS = 'capcom';

// Zona horaria de la aplicacion (ajusta si corresponde a otra region).
const APP_TIMEZONE = 'America/Asuncion';

if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set(APP_TIMEZONE);
}

// Activa true solo si necesitas ver detalles tecnicos durante desarrollo.
const DB_DEBUG = false;

/**
 * Retorna una conexion PDO reutilizable.
 * Usamos singleton simple para no abrir multiples conexiones por request.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // Alinea NOW() y operaciones de fecha del motor con la hora local del negocio.
            $safeTimezone = str_replace("'", "''", APP_TIMEZONE);
            $pdo->exec("SET TIME ZONE '" . $safeTimezone . "'");
        } catch (PDOException $e) {
            http_response_code(500);

            echo '<h2>Error de conexion a PostgreSQL</h2>';
            echo '<p>Revisa las credenciales en <code>config/database.php</code>:</p>';
            echo '<ul>';
            echo '<li><code>DB_HOST</code></li>';
            echo '<li><code>DB_PORT</code></li>';
            echo '<li><code>DB_NAME</code></li>';
            echo '<li><code>DB_USER</code></li>';
            echo '<li><code>DB_PASS</code></li>';
            echo '</ul>';

            if (DB_DEBUG) {
                echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
            }

            exit;
        }
    }

    return $pdo;
}
