<?php
// Define las constantes de conexión
define('DB_SERVER', 'localhost'); // Servidor MySQL (típico en XAMPP)
define('DB_USERNAME', 'root');    // Usuario de MySQL (típico en XAMPP)
define('DB_PASSWORD', '');        // Contraseña de MySQL (típico en XAMPP, por defecto vacía)
define('DB_NAME', 'Ferreteria_DB'); // Nombre de la BD que creaste

// Intentar establecer la conexión
$conexion = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Verificar la conexión
if($conexion->connect_error){
    die("ERROR: No se pudo conectar a la base de datos. " . $conexion->connect_error);
}

// Opcional: Establecer el conjunto de caracteres a UTF8 para evitar problemas con acentos y eñes
$conexion->set_charset("utf8");

// La conexión se cierra generalmente al final del script o cuando ya no se necesita.
// Por ahora, solo la creamos para que esté disponible en otros archivos.

?>