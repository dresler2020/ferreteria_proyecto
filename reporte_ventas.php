<?php
session_start();
// Solo Administrador
if (!isset($_SESSION["loggedin"]) || $_SESSION["id_rol"] != 1) {
    header("location: login.php");
    exit;
}
require_once 'conexion.php';

$ventas = [];
$error_consulta = "";
$ganancia_total = 0;

// 1. LÓGICA DE FILTRADO POR MES (Para la Interfaz)
// Se espera que el GET['mes'] venga en formato YYYY-MM (ej: 2025-10)
$mes_seleccionado = isset($_GET['mes']) ? $_GET['mes'] : null;

$sql_condicion = "";
if (!empty($mes_seleccionado)) {
    // Aplica el filtro WHERE a la consulta
    // Usamos LIKE para buscar la coincidencia del año y mes al inicio de la fecha_venta
    $sql_condicion = " WHERE V.fecha_venta LIKE '{$mes_seleccionado}%' "; 
}


// 2. CONSULTA SQL PARA OBTENER EL REPORTE
$sql = "SELECT 
            V.id_venta,
            V.fecha_venta,
            U.nombre_usuario AS Vendedor,  /* Nombre del usuario (empleado) */
            P.nombre AS Producto,
            DV.cantidad,
            DV.precio_unitario,
            DV.utilidad            /* Columna crítica para el reporte */
        FROM Ventas V
        INNER JOIN Detalle_Venta DV ON V.id_venta = DV.id_venta
        INNER JOIN Productos P ON DV.id_producto = P.id_producto
        INNER JOIN Usuarios U ON V.id_usuario = U.id_usuario /* Unión para el nombre del vendedor */
        
        {$sql_condicion} /* Aplicación de la condición WHERE */
        
        ORDER BY V.fecha_venta DESC";

if ($resultado = $conexion->query($sql)) {
    while ($fila = $resultado->fetch_assoc()) {
        $ventas[] = $fila;
        // Acumular la ganancia total
        $ganancia_total += $fila['utilidad'];
    }
    $resultado->free();
} else {
    $error_consulta = "ERROR al cargar el reporte: " . $conexion->error;
}
$conexion->close();


// 3. Preparación de los meses para el dropdown (por simplificación, solo algunos meses)
// En un sistema real, esto se generaría dinámicamente desde la BD
$meses_disponibles = [
    '2025-12' => 'Diciembre 2025',
    '2025-11' => 'Noviembre 2025',
    '2025-10' => 'Octubre 2025',
    '2025-09' => 'Septiembre 2025'
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Ventas | Ferretería</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="container">
        <a href="panel_administrador.php" class="btn btn-secondary" style="float: right;">Volver al Panel</a>
        <h1>📈 Reporte de Utilidades por Venta</h1>
        <p>Vista detallada de las ventas, costos y ganancias registradas en el sistema.</p>
        <hr>

        <form method="GET" action="reporte_ventas.php" style="margin-bottom: 20px;">
            <label for="mes">Filtrar por Mes:</label>
            <select name="mes" id="mes">
                <option value="">Mostrar Todos</option>
                <?php foreach ($meses_disponibles as $valor => $etiqueta): ?>
                    <option value="<?php echo $valor; ?>" <?php echo ($mes_seleccionado == $valor) ? 'selected' : ''; ?>>
                        <?php echo $etiqueta; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Filtrar</button>
            <a href="reporte_ventas.php" class="btn btn-secondary">Mostrar Todos</a>
        </form>

        <?php if (!empty($error_consulta)): ?>
            <p style="color: red;">**Error:** <?php echo $error_consulta; ?></p>
        <?php endif; ?>

        <div class="resumen" style="background-color: #e6ffe6; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            <p>💰 **Ganancia Bruta Total Acumulada:** **$<?php echo number_format($ganancia_total, 2); ?>**</p>
        </div>

        <?php if (!empty($ventas)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID Venta</th>
                        <th>Fecha</th>
                        <th>**Vendedor**</th> 
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>**Utilidad**</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td><?php echo $v['id_venta']; ?></td>
                        <td><?php echo $v['fecha_venta']; ?></td>
                        <td><?php echo $v['Vendedor']; ?></td>
                        <td><?php echo $v['Producto']; ?></td>
                        <td><?php echo $v['cantidad']; ?></td>
                        <td>$<?php echo number_format($v['precio_unitario'], 2); ?></td>
                        <td>$<?php echo number_format($v['utilidad'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aún no hay ventas registradas para generar el reporte (o no hay ventas en el mes seleccionado).</p>
        <?php endif; ?>
    </div>
</body>
</html>