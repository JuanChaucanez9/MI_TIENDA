<?php
//
// Archivo: includes/db.php
// Descripcion: Configuracion y conexion a la base de datos PostgreSQL.
//

// --- CONFIGURACION DE LA BASE DE DATOS ---
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'mi_tienda_db');
define('DB_USER', 'tienda_user'); // Cambiar por tu usuario real
define('DB_PASSWORD', 'tu_password_segura'); // Cambiar por tu contraseña real

/**
 * Establece y retorna la conexion a la base de datos PostgreSQL.
 * @return resource|false Retorna el objeto de conexion de PostgreSQL o false si falla.
 */
function db_connect() {
    // String de conexion
    $conn_string = "host=" . DB_HOST . " port=" . DB_PORT . " dbname=" . DB_NAME . " user=" . DB_USER . " password=" . DB_PASSWORD;
    
    // Conectar a PostgreSQL
    $conn = pg_connect($conn_string);

    if (!$conn) {
        // En un entorno de produccion, solo deberias loguear el error, no mostrarlo al usuario.
        error_log("Error de conexion a la base de datos: " . pg_last_error());
        // Muestra un error amigable al usuario
        die("<h1>Error de Conexión</h1><p>No se pudo conectar a la base de datos. Por favor, intente mas tarde.</p>");
    }

    return $conn;
}

// Iniciar sesion
session_start();

// Conectar inmediatamente. La variable $db_conn estará disponible globalmente.
$db_conn = db_connect();

// Inicializar el array de mensajes (para mensajes de exito/error)
$_SESSION['messages'] = $_SESSION['messages'] ?? [];