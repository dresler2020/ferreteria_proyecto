<?php
// Incluir el archivo de conexión a la base de datos y la gestión de sesión
session_start();
require_once 'conexion.php';

// 1. Verificar Sesión y Rol (Solo Administrador puede eliminar)
// Asume que el ID de rol para el Administrador es 1
if (!isset($_SESSION["loggedin"]) || $_SESSION["id_rol"] != 1) {
    header("location: login.php");
    exit;
}

// 2. Procesar la solicitud de eliminación
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    
    $id_producto = trim($_GET["id"]);

    // 3. Sentencia SQL para eliminar (Usando prepared statements por seguridad)
    $sql = "DELETE FROM Productos WHERE id_producto = ?";
    
    if ($stmt = $conexion->prepare($sql)) {
        // Enlazar la variable al parámetro
        $stmt->bind_param("i", $id_producto);
        
        // 4. Ejecutar la sentencia
        if ($stmt->execute()) {
            // Éxito: Redirigir al panel con un mensaje
            $mensaje = "Producto eliminado con éxito.";
            header("location: panel_administrador.php?mensaje=" . urlencode($mensaje));
            exit();
        } else {
            // Error en la ejecución
            $error = "Error al intentar eliminar el producto. Revise las restricciones de llaves foráneas.";
            header("location: panel_administrador.php?error=" . urlencode($error));
            exit();
        }
        $stmt->close();
    } else {
        // Error en la preparación de la sentencia
        $error = "Error de preparación de la consulta SQL.";
        header("location: panel_administrador.php?error=" . urlencode($error));
        exit();
    }
} else {
    // Si no se proporcionó ID, redirigir
    $error = "ID de producto no especificado.";
    header("location: panel_administrador.php?error=" . urlencode($error));
    exit();
}

$conexion->close();
?>