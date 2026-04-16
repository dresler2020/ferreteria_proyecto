<?php
session_start();
// Solo Administrador
if (!isset($_SESSION["loggedin"]) || $_SESSION["id_rol"] != 1) {
    header("location: login.php");
    exit;
}
require_once 'conexion.php';

$mensaje = $error = "";
$proveedores = [];
$categorias = [];
// Inicializar variables para que el formulario no de error de Undefined
$nombre = $descripcion = $precio_venta = $precio_compra = $stock = $id_proveedor = $id_categoria = "";

// 1. Cargar la lista de proveedores para el Dropdown
$sql_proveedores = "SELECT id_proveedor, nombre_proveedor FROM Proveedores ORDER BY nombre_proveedor ASC";
if ($resultado_prov = $conexion->query($sql_proveedores)) {
    while ($fila = $resultado_prov->fetch_assoc()) {
        $proveedores[] = $fila;
    }
    $resultado_prov->free();
} else {
    $error = "Error al cargar proveedores: " . $conexion->error;
}

// 1.b. Cargar la lista de categorías
$sql_categorias = "SELECT id_categoria, nombre_categoria FROM Categorias ORDER BY nombre_categoria ASC";
if ($resultado_cat = $conexion->query($sql_categorias)) {
    while ($fila = $resultado_cat->fetch_assoc()) {
        $categorias[] = $fila;
    }
    $resultado_cat->free();
} else {
    $error = "Error al cargar categorías: " . $conexion->error;
}


// 2. Procesar el formulario de inserción
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Definir variables y sanitizar
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio_venta = trim($_POST['precio_venta']);
    $precio_compra = trim($_POST['precio_compra']);
    $stock = trim($_POST['stock']);
    $id_proveedor = trim($_POST['id_proveedor']);
    $id_categoria = trim($_POST['id_categoria']); // Capturado desde el nuevo campo

    // Validación simple
    if (empty($nombre) || empty($precio_venta) || empty($precio_compra) || empty($stock) || empty($id_proveedor) || empty($id_categoria)) { 
        $error = "Todos los campos (incluyendo Proveedor y Categoría) son obligatorios.";
    } elseif (!is_numeric($precio_venta) || !is_numeric($precio_compra) || !is_numeric($stock) || $stock < 0) {
        $error = "Los precios y el stock deben ser valores numéricos válidos.";
    } else {
        // Preparar la consulta SQL para la inserción
        // Columnas a insertar: (nombre, descripcion, stock, precio_compra, precio_venta, id_proveedor, id_categoria)
        $sql = "INSERT INTO Productos (nombre, descripcion, stock, precio_compra, precio_venta, id_proveedor, id_categoria) 
                VALUES (?, ?, ?, ?, ?, ?, ?)"; 

        if ($stmt = $conexion->prepare($sql)) {
            // Bind variables: s (string), s (string), i (integer), d (double), d (double), i (integer), i (integer)
            $stmt->bind_param("ssiddii", $nombre, $descripcion, $stock, $precio_compra, $precio_venta, $id_proveedor, $id_categoria); 
            
            if ($stmt->execute()) {
                $mensaje = "✅ Producto agregado correctamente.";
                // Limpiar variables después de la inserción exitosa
                $nombre = $descripcion = $precio_venta = $precio_compra = $stock = $id_proveedor = $id_categoria = "";
            } else {
                $error = "Error al ejecutar la inserción: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Error de preparación SQL: " . $conexion->error;
        }
    }
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agregar Producto | Ferretería</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="container">
        <a href="panel_administrador.php" class="btn btn-secondary" style="float: right;">Volver</a>
        <h1>➕ Agregar Nuevo Producto</h1>
        <p>Complete el formulario para añadir un nuevo artículo al inventario.</p>
        <hr>

        <?php if (!empty($mensaje)): ?>
            <div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <div class="form-group">
                <label>Nombre del Producto:</label>
                <input type="text" name="nombre" class="form-control" value="<?php echo htmlspecialchars($nombre ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Descripción:</label>
                <textarea name="descripcion" class="form-control" required><?php echo htmlspecialchars($descripcion ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label>Precio de Venta ($):</label>
                <input type="number" name="precio_venta" step="0.01" class="form-control" value="<?php echo htmlspecialchars($precio_venta ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Precio de Compra (Costo $):</label>
                <input type="number" name="precio_compra" step="0.01" class="form-control" value="<?php echo htmlspecialchars($precio_compra ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Stock Inicial:</label>
                <input type="number" name="stock" class="form-control" value="<?php echo htmlspecialchars($stock ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Proveedor:</label>
                <select name="id_proveedor" class="form-control" required>
                    <option value="">-- Seleccionar Proveedor --</option>
                    <?php foreach ($proveedores as $p): ?>
                        <option value="<?php echo $p['id_proveedor']; ?>" <?php echo ($id_proveedor == $p['id_proveedor']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['nombre_proveedor']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Categoría:</label>
                <select name="id_categoria" class="form-control" required>
                    <option value="">-- Seleccionar Categoría --</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?php echo $c['id_categoria']; ?>" <?php echo ($id_categoria == $c['id_categoria']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['nombre_categoria']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Registrar Producto">
            </div>
        </form>
    </div>
</body>
</html>