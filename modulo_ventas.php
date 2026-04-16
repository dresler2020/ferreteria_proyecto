<?php
// Iniciar sesión
session_start();

// 1. VERIFICACIÓN DE SEGURIDAD
$rol_permitido = 'Vendedor';
$rol_usuario = $_SESSION["rol"] ?? '';
$id_usuario = $_SESSION["id_usuario"] ?? 0; // **Clave: Obtener el ID del usuario logueado**

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $rol_usuario != $rol_permitido) {
    header("location: login.php");
    exit;
}

// Incluir la conexión a la base de datos
require_once 'conexion.php';

// Variables de estado
$productos_inventario = [];
$mensaje_venta = "";
$error_venta = "";
$productos_disponibles = [];
$error_stock = "";

// Inicializar el carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// ------------------------------------------------------------------------------------------------
// 2. LÓGICA DEL CARRITO
// ------------------------------------------------------------------------------------------------

// A. AGREGAR PRODUCTO AL CARRITO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_carrito'])) {
    
    $id_producto = (int)$_POST['id_producto_venta'];
    $cantidad_agregada = (int)$_POST['cantidad']; // Cantidad que el usuario quiere añadir AHORA
    
    // 1. Obtener la cantidad que ya está en el carrito
    $cantidad_existente = $_SESSION['carrito'][$id_producto]['cantidad'] ?? 0;
    
    // 2. Calcular la cantidad total que habrá en el carrito
    $cantidad_total_solicitada = $cantidad_existente + $cantidad_agregada;
    
    // Obtener datos del producto para el carrito (y el stock)
    $sql_producto = "SELECT nombre, precio_venta, stock FROM productos WHERE id_producto = ?";
    if ($stmt_prod = $conexion->prepare($sql_producto)) {
        $stmt_prod->bind_param("i", $id_producto);
        $stmt_prod->execute();
        $resultado_prod = $stmt_prod->get_result();
        
        if ($producto = $resultado_prod->fetch_assoc()) {
            
            if ($cantidad_agregada <= 0) {
                $error_venta = "❌ La cantidad a agregar debe ser mayor a cero.";
            } 
            // 3. Revisar el stock contra la CANTIDAD TOTAL solicitada
            elseif ($cantidad_total_solicitada > $producto['stock']) {
                $error_venta = "❌ Stock insuficiente. Solo hay {$producto['stock']} unidades disponibles. Ya tienes {$cantidad_existente} en el carrito.";
            } else {
                // Agregar o actualizar el producto en el carrito
                $precio_total_linea = $producto['precio_venta'] * $cantidad_total_solicitada;
                
                $_SESSION['carrito'][$id_producto] = [
                    'id_producto' => $id_producto,
                    'nombre' => $producto['nombre'],
                    // Usamos la cantidad TOTAL solicitada
                    'cantidad' => $cantidad_total_solicitada, 
                    'precio_unitario' => $producto['precio_venta'],
                    'total_linea' => $precio_total_linea
                ];
                $mensaje_venta = "👍 Producto '{$producto['nombre']}' actualizado en el carrito. Cantidad total: {$cantidad_total_solicitada}.";
            }
        } else {
            $error_venta = "❌ Producto no encontrado.";
        }
        $stmt_prod->close();
        while ($conexion->next_result()) {;} // Limpiar la conexión
    }
}

// B. PROCESAR VENTA FINAL (Desde el carrito)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['procesar_carrito'])) {
    
    if (empty($_SESSION['carrito'])) {
        $error_venta = "❌ El carrito está vacío. Agregue productos para procesar la venta.";
    } else {
        $id_cliente = 1; // Cliente por defecto (puedes cambiar esta lógica)
        $total_final_venta = 0;
        $ventas_exitosas = 0;
        $error_transaccion = false;
        
        // Iniciar transacción para asegurar atomicidad
        $conexion->begin_transaction();
        
        try {
            // Llamada al Procedimiento Almacenado por cada ítem en el carrito
            $sql_venta = "CALL VenderProductoSimple(?, ?, ?, ?)"; // **Ahora espera 4 parámetros**
            
            if ($stmt = $conexion->prepare($sql_venta)) {
                
                foreach ($_SESSION['carrito'] as $id_prod => $item) {
                    
                    // Si el usuario no tiene ID de sesión, usamos ID 1
                    $id_usuario_a_usar = ($id_usuario > 0) ? $id_usuario : 1;
                    
                    $stmt->bind_param("iiii", $id_cliente, $id_prod, $item['cantidad'], $id_usuario_a_usar);
                    
                    if ($stmt->execute()) {
                        // Consumir el resultado del procedimiento
                        $resultado_proc = $stmt->get_result();
                        if ($fila = $resultado_proc->fetch_assoc()) {
                            // Si el procedimiento tuvo éxito, sumamos el total
                            $total_final_venta += $item['total_linea'];
                            $ventas_exitosas++;
                        }
                        
                        // **CLAVE:** Limpiar el resultado para permitir la siguiente consulta (next_result)
                        while ($conexion->next_result()) {;} 
                    } else {
                        // Si falla un execute, marcamos error y salimos
                        $error_venta = "❌ Error al vender {$item['nombre']}: " . $stmt->error;
                        $error_transaccion = true;
                        break;
                    }
                }
                $stmt->close();

                if ($error_transaccion) {
                    $conexion->rollback(); // Revertir todo si hay error
                } else {
                    $conexion->commit(); // Confirmar todas las ventas
                    
                    $mensaje_venta = "✅ Venta múltiple registrada exitosamente. Total Final: **$" . number_format($total_final_venta, 2) . "**";
                    $_SESSION['carrito'] = []; // Vaciar carrito después de la venta
                }
                
            } else {
                throw new Exception("Error al preparar la sentencia de venta.");
            }
        } catch (Exception $e) {
            $conexion->rollback();
            $error_venta = "❌ Transacción fallida: " . $e->getMessage();
        }
    }
}

// C. QUITAR PRODUCTO DEL CARRITO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['quitar_item'])) {
    $id_producto_quitar = (int)$_POST['quitar_item'];
    if (isset($_SESSION['carrito'][$id_producto_quitar])) {
        $nombre_item = $_SESSION['carrito'][$id_producto_quitar]['nombre'];
        unset($_SESSION['carrito'][$id_producto_quitar]);
        $mensaje_venta = "🗑️ Producto '{$nombre_item}' eliminado del carrito.";
    }
}

// ------------------------------------------------------------------------------------------------
// 3. CONSULTAS INICIALES (Inventario y Ventas para el reporte)
// ------------------------------------------------------------------------------------------------

// CONSULTA PARA OBTENER EL INVENTARIO (Visible para el vendedor)
$sql_inventario = "SELECT 
                        P.id_producto AS ID,
                        P.nombre AS Producto,
                        P.stock AS Existencias,
                        P.precio_venta AS Precio,
                        C.nombre_categoria AS Categoria
                    FROM Productos P
                    INNER JOIN Categorias C ON P.id_categoria = C.id_categoria
                    ORDER BY P.nombre ASC";

if ($resultado = $conexion->query($sql_inventario)) {
    if ($resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $productos_inventario[] = $fila;
        }
        $resultado->free();
    }
}
// Limpiar la conexión después de la consulta de inventario
while ($conexion->next_result()) {;}


// Lógica para FILTRAR VENTAS POR MES
$ventas_filtradas = [];
$mes_seleccionado = $_GET['mes'] ?? date('Y-m'); // Por defecto, el mes actual

$sql_ventas = "SELECT 
                    V.id_venta, 
                    V.fecha_venta, 
                    V.total_venta, 
                    C.nombre AS nombre_cliente,
                    U.nombre_usuario AS vendedor
                FROM Ventas V
                LEFT JOIN Clientes C ON V.id_cliente = C.id_cliente
                LEFT JOIN Usuarios U ON V.id_usuario = U.id_usuario
                WHERE DATE_FORMAT(V.fecha_venta, '%Y-%m') = ?
                ORDER BY V.fecha_venta DESC";

if ($stmt_ventas = $conexion->prepare($sql_ventas)) {
    $stmt_ventas->bind_param("s", $mes_seleccionado);
    $stmt_ventas->execute();
    $resultado_ventas = $stmt_ventas->get_result();
    
    if ($resultado_ventas->num_rows > 0) {
        while ($fila = $resultado_ventas->fetch_assoc()) {
            $ventas_filtradas[] = $fila;
        }
    }
    $stmt_ventas->close();
}

// Cerrar la conexión
$conexion->close();
?>



<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Módulo de Ventas | Ferretería</title> 
    <link rel="stylesheet" href="estilos.css">
    <style>
        .venta-box, .carrito-box { margin-bottom: 20px; padding: 15px; border: 1px solid #ccc; border-radius: 5px; }
        .carrito-table { width: 100%; border-collapse: collapse; }
        .carrito-table th, .carrito-table td { padding: 8px; border: 1px solid #ddd; text-align: left; }
        .total-row { font-weight: bold; background-color: #f0f0f0; }
        .mensaje.exito { background-color: #d4edda; color: #155724; padding: 10px; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px; }
        .mensaje.error { background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px; }
        .stock-bajo { background-color: #ffe0e0; }
    </style>
</head>
<body>
    <div class="container">
        
        <div style="float: right; margin-top: -30px;">
            <a href="logout.php" class="btn btn-secondary">Cerrar Sesión</a>
        </div>
        
        <h1>💵 Módulo de Ventas</h1>
        <p>Bienvenido, Vendedor **<?php echo $_SESSION["nombre_usuario"] ?? 'N/A'; ?>** (Rol: <?php echo $_SESSION["rol"] ?? 'N/A'; ?>). Use este módulo para registrar las ventas.</p>
        <hr>

        <?php if (!empty($mensaje_venta)): ?>
            <div class="mensaje exito"><?php echo $mensaje_venta; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_venta)): ?>
            <div class="mensaje error"><?php echo $error_venta; ?></div>
        <?php endif; ?>

        <div class="venta-box">
            <h3>🛒 Agregar al Carrito</h3>
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display: flex; gap: 15px; align-items: flex-end;">
                <input type="hidden" name="agregar_carrito" value="1">

                <div>
                    <label for="id_producto_venta">Producto:</label>
                    <select name="id_producto_venta" id="id_producto_venta" required style="width: 300px;">
                        <option value="">-- Seleccione un Producto --</option>
                        <?php foreach ($productos_inventario as $p): ?>
                            <option value="<?php echo $p['ID']; ?>" data-precio="<?php echo $p['Precio']; ?>" data-stock="<?php echo $p['Existencias']; ?>">
                                <?php echo $p['Producto']; ?> (Stock: <?php echo $p['Existencias']; ?> | $<?php echo number_format($p['Precio'], 2); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="cantidad">Cantidad:</label>
                    <input type="number" name="cantidad" id="cantidad" min="1" required style="width: 80px;">
                </div>
                
                <input type="submit" class="btn btn-primary" value="Agregar al Carrito">
            </form>
        </div>

      <div class="carrito-box">
    <h3>🛍️ Carrito de Compras (<?php echo count($_SESSION['carrito']); ?> Items)</h3>
    <?php if (empty($_SESSION['carrito'])): ?>
        <p>El carrito está vacío.</p>
    <?php else: ?>
        <table class="carrito-table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio Unit.</th>
                    <th>Cantidad</th>
                    <th>Subtotal</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_carrito = 0;
                foreach ($_SESSION['carrito'] as $item): 
                    $total_carrito += $item['total_linea'];
                ?>
                    <tr>
                        <td><?php echo $item['nombre']; ?></td>
                        <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                        <td><?php echo $item['cantidad']; ?></td>
                        <td>$<?php echo number_format($item['total_linea'], 2); ?></td>
                        <td>
                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display: inline;">
                                <button type="submit" name="quitar_item" value="<?php echo $item['id_producto']; ?>" class="btn btn-danger" style="padding: 5px 10px;">Quitar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Total de la Compra:</td>
                    <td colspan="2">$<?php echo number_format($total_carrito, 2); ?></td>
                </tr>
            </tbody>
        </table>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div style="text-align: right; margin-top: 15px;">
                <input type="hidden" name="procesar_carrito" value="1">
                <input type="submit" class="btn btn-success" value="✅ Procesar Compra Total ($<?php echo number_format($total_carrito, 2); ?>)">
            </div>
        </form>

    <?php endif; ?>
</div>

        <hr>

        <h2>📊 Reporte de Ventas Filtrable</h2>
        
        <form method="GET" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="margin-bottom: 20px;">
            <label for="mes">Filtrar por Mes:</label>
            <input type="month" id="mes" name="mes" value="<?php echo $mes_seleccionado; ?>" required>
            <input type="submit" class="btn btn-primary" value="Filtrar">
        </form>

        <?php if (empty($ventas_filtradas)): ?>
            <p>No se encontraron ventas para el mes seleccionado (<?php echo date('F Y', strtotime($mes_seleccionado)); ?>).</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Venta</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th>Cliente</th>
                        <th>Vendedor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_mensual = 0;
                    foreach ($ventas_filtradas as $venta): 
                        $total_mensual += $venta['total_venta'];
                    ?>
                        <tr>
                            <td><?php echo $venta['id_venta']; ?></td>
                            <td><?php echo date('d/M/Y H:i', strtotime($venta['fecha_venta'])); ?></td>
                            <td>$<?php echo number_format($venta['total_venta'], 2); ?></td>
                            <td><?php echo $venta['nombre_cliente'] ?? 'Público General'; ?></td>
                            <td><?php echo $venta['vendedor'] ?? 'Desconocido'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="2" style="text-align: right;">Total de Ventas en <?php echo date('F Y', strtotime($mes_seleccionado)); ?>:</td>
                        <td>$<?php echo number_format($total_mensual, 2); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>
        
        <hr>
        
        <h2>📦 Inventario para Venta</h2>
        <p>Solo tiene acceso de lectura para verificar existencias y precios.</p>

        <?php if (empty($productos_inventario)): ?>
            <p>No hay productos disponibles en el inventario.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Existencias</th>
                        <th>Precio Venta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos_inventario as $producto): ?>
                    <tr>
                        <td><?php echo $producto['ID']; ?></td>
                        <td><?php echo $producto['Producto']; ?></td>
                        <td><?php echo $producto['Categoria']; ?></td>
                        <td class="<?php echo ($producto['Existencias'] < 10) ? 'stock-bajo' : ''; ?>">
                            <?php echo $producto['Existencias']; ?>
                        </td>
                        <td>$<?php echo number_format($producto['Precio'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>