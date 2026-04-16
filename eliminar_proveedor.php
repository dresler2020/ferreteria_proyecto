<?php
session_start();
// Solo Administrador
if (!isset($_SESSION["loggedin"]) || ($_SESSION["id_rol"] ?? 0) != 1) {
    header("location: login.php");
    exit;
}

// Incluir la conexión a la base de datos
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_proveedor_eliminar'])) {
    
    $id_proveedor = (int)$_POST['id_proveedor_eliminar'];

    // ------------------------------------------------------------------------------------------------
    // PASO 1: VERIFICAR PRODUCTOS ASOCIADOS EN LA TABLA 'productos'
    // ------------------------------------------------------------------------------------------------
    $sql_check = "SELECT COUNT(*) AS total_productos FROM productos WHERE id_proveedor = ?";
    $productos_asociados = 0;
    
    if ($stmt_check = $conexion->prepare($sql_check)) {
        $stmt_check->bind_param("i", $id_proveedor);
        $stmt_check->execute();
        $resultado_check = $stmt_check->get_result();
        
        if ($fila = $resultado_check->fetch_assoc()) {
            $productos_asociados = $fila['total_productos'];
        }
        $stmt_check->close();
    } else {
        // Error al preparar la verificación, retornar error genérico
        $conexion->close();
        header("location: proveedores.php?status=delete_error&error=" . urlencode("Error al verificar dependencias del proveedor."));
        exit;
    }
    
    // Si hay productos asociados, mostrar alerta y detener la eliminación
    if ($productos_asociados > 0) {
        $conexion->close();
        $error_msg = "🛑 No se puede eliminar el proveedor. Hay {$productos_asociados} producto(s) asociado(s) que dependen de él. Por favor, reasigne o elimine esos productos primero.";
        header("location: proveedores.php?status=delete_error&error=" . urlencode($error_msg));
        exit;
    }

    // ------------------------------------------------------------------------------------------------
    // PASO 2: ELIMINAR PROVEEDOR (Solo si no hay productos asociados)
    // ------------------------------------------------------------------------------------------------
    $sql_delete = "DELETE FROM Proveedores WHERE id_proveedor = ?";
    
    if ($stmt_delete = $conexion->prepare($sql_delete)) {
        $stmt_delete->bind_param("i", $id_proveedor); // "i" para entero (integer)
        
        if ($stmt_delete->execute()) {
            // Éxito: Redirigir de vuelta a la lista con mensaje de éxito
            header("location: proveedores.php?status=delete_success");
        } else {
            // Error: Redirigir de vuelta a la lista con mensaje de error
            header("location: proveedores.php?status=delete_error&error=" . urlencode($stmt_delete->error));
        }
        $stmt_delete->close();
    } else {
        header("location: proveedores.php?status=delete_error&error=" . urlencode("Error al preparar la sentencia de eliminación."));
    }
    
    $conexion->close();
    exit;
} else {
    // Si se accede directamente sin el ID
    header("location: proveedores.php");
    exit;
}
?>