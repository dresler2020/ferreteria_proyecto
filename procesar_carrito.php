<?php
session_start();
require_once 'conexion.php';

// Chequeo de seguridad básico
if (!isset($_SESSION["loggedin"]) || $_SESSION["rol"] !== 'Vendedor' || empty($_SESSION['carrito'])) {
    header("location: modulo_ventas.php?error=" . urlencode("Acceso denegado o carrito vacío."));
    exit;
}

$id_usuario = $_SESSION['id_usuario'] ?? 0;
// Asumiendo cliente genérico ID 1
$id_cliente = 1; 
$exito = true;
$errores = [];

if ($id_usuario > 0 && !empty($_SESSION['carrito'])) {
    
    foreach ($_SESSION['carrito'] as $id_producto => $item) {
        
        $cantidad = $item['cantidad'];

        try {
            // Llama al SP con los 4 parámetros por cada producto del carrito
            $stmt = $conexion->prepare("CALL VenderProductoSimple(?, ?, ?, ?)");
            $stmt->bind_param("iiii", $id_cliente, $id_producto, $cantidad, $id_usuario);
            $stmt->execute();

            // Limpieza y manejo del mensaje del SP
            $resultado_sp = $stmt->get_result();
            $mensaje_sp = 'Venta exitosa.';

            if ($resultado_sp) {
                $fila = $resultado_sp->fetch_assoc();
                $mensaje_sp = $fila['Mensaje'] ?? $mensaje_sp;
            }
            
            // Si el SP devuelve un mensaje de error (ej: stock), guárdalo.
            if (strpos($mensaje_sp, 'Error') !== false || strpos($mensaje_sp, 'insuficiente') !== false) {
                 $errores[] = "Producto " . $item['nombre'] . ": " . $mensaje_sp;
                 $exito = false;
            }

            $stmt->close();

        } catch (mysqli_sql_exception $e) {
            $errores[] = "Error al procesar " . $item['nombre'] . ": " . $e->getMessage();
            $exito = false;
        }
        
        // CORRECCIÓN CRÍTICA: Limpiar resultados pendientes para evitar "Commands out of sync" en la siguiente iteración
        while ($conexion->more_results() && $conexion->next_result()) {
            if ($resultado_limpieza = $conexion->store_result()) {
                $resultado_limpieza->free();
            }
        }
    }
}

$conexion->close();

// 4. Redirección final
if ($exito) {
    // Vaciar carrito solo si todo fue bien (o si se manejan