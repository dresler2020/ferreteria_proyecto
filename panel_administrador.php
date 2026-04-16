<?php
// Iniciar sesión
session_start();

// 1. VERIFICACIÓN DE SEGURIDAD
// Es fundamental verificar si el índice "rol" existe antes de compararlo
$rol_usuario = $_SESSION["rol"] ?? ''; // Usamos Null Coalescing para evitar Undefined index

// Si el usuario no está logueado O su rol no es Administrador, redirigir al login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $rol_usuario !== 'Administrador') {
    header("location: login.php");
    exit;
}

// Incluir la conexión a la base de datos
require_once 'conexion.php';

// Variables para la vista
$productos = [];
$error_consulta = "";

// 2. CONSULTA PARA OBTENER EL INVENTARIO COMPLETO
// Usamos INNER JOINs para obtener el nombre de la Categoría y el Proveedor.
$sql = "SELECT 
            P.id_producto AS ID,
            P.nombre AS Producto,
            P.stock AS Existencias,
            P.precio_venta AS Precio,
            P.precio_compra AS Costo,
            C.nombre_categoria AS Categoria,
            R.nombre_proveedor AS Proveedor
        FROM productos P
        INNER JOIN categorias C ON P.id_categoria = C.id_categoria
        INNER JOIN proveedores R ON P.id_proveedor = R.id_proveedor
        ORDER BY P.id_producto DESC";

if ($resultado = $conexion->query($sql)) {
    // Almacenar todos los productos en un array
    if ($resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $productos[] = $fila;
        }
        // Liberar el resultado de la consulta
        $resultado->free();
    }
} else {
    // Escapar el error para evitar problemas en el HTML
    $error_consulta = "ERROR: No se pudo ejecutar la consulta. " . htmlspecialchars($conexion->error);
}

// Cerrar la conexión
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración | Ferretería</title> 
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="container"> 

        <div style="margin-bottom: 20px; float: right;">
            <a href="reporte_ventas.php" class="btn btn-success">📊 Ver Reporte de Ganancias</a>
            <a href="proveedores.php" class="btn btn-warning">🤝 Ver Proveedores</a>
            <a href="agregar_producto.php" class="btn btn-success">➕ Agregar Producto</a>
            <a href="logout.php" class="btn btn-secondary">Cerrar Sesión</a>
        </div>
        
        <h1>👋 Bienvenido, Administrador (<?php echo htmlspecialchars($_SESSION["nombre_usuario"] ?? 'Usuario'); ?>)</h1>
        <p>Este es su panel de gestión total del inventario. Aquí puede ver, editar y eliminar productos.</p>
        
        <hr>

        <h2>📦 Inventario de Productos</h2>

        <?php 
        // Mostrar mensajes de éxito o error
        if (isset($_GET['mensaje'])) {
            echo '<div class="mensaje exito">' . htmlspecialchars($_GET['mensaje']) . '</div>';
        }
        if (isset($_GET['error'])) {
            echo '<div class="mensaje error">' . htmlspecialchars($_GET['error']) . '</div>';
        }
        ?>

        <?php if (!empty($error_consulta)): ?>
            <p style="color: red;"><?php echo $error_consulta; ?></p>
        <?php endif; ?>

        <?php if (empty($productos)): ?>
            <p>No hay productos registrados en el inventario.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto</th>
                        <th>Existencias</th>
                        <th>Precio Venta</th>
                        <th>Costo (Admin)</th>
                        <th>Categoría</th>
                        <th>Proveedor</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($producto['ID']); ?></td>
                        <td>**<?php echo htmlspecialchars($producto['Producto']); ?>**</td>
                        <td><?php echo htmlspecialchars($producto['Existencias']); ?></td>
                        <td>$<?php echo number_format($producto['Precio'], 2); ?></td>
                        <td>$<?php echo number_format($producto['Costo'], 2); ?></td>
                        <td><?php echo htmlspecialchars($producto['Categoria']); ?></td>
                        <td><?php echo htmlspecialchars($producto['Proveedor']); ?></td>
                        
                        <td> 
                            <a href="editar_producto.php?id=<?php echo htmlspecialchars($producto['ID']); ?>" class="btn btn-editar">Modificar</a>
                            <a href="eliminar_producto.php?id=<?php echo htmlspecialchars($producto['ID']); ?>" class="btn btn-eliminar" onclick="return confirm('¿Está seguro de eliminar este producto?');">Eliminar</a>
                        </td>
                        
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>