<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["rol"] !== 'Administrador') {
    header("location: login.php");
    exit;
}
require_once 'conexion.php';

$id_producto = $_GET['id'] ?? null;
$producto = $proveedores = $categorias = [];
$error = $mensaje = "";

// Cargar Proveedores y Categorías para el SELECT
$res_prov = $conexion->query("SELECT id_proveedor, nombre_proveedor FROM Proveedores");
while ($row = $res_prov->fetch_assoc()) { $proveedores[] = $row; }

$res_cat = $conexion->query("SELECT id_categoria, nombre_categoria FROM Categorias");
while ($row = $res_cat->fetch_assoc()) { $categorias[] = $row; }


// 1. PROCESAR EL FORMULARIO (UPDATE)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_producto = $_POST['id_producto'];
    $nombre = trim($_POST['nombre']);
    $stock = (int)$_POST['stock'];
    $pv = (float)$_POST['precio_venta'];
    $pc = (float)$_POST['precio_compra'];
    $id_prov = (int)$_POST['id_proveedor'];
    $id_cat = (int)$_POST['id_categoria'];
    $desc = trim($_POST['descripcion']);
    
    $sql_upd = "UPDATE Productos SET nombre=?, descripcion=?, stock=?, precio_compra=?, precio_venta=?, id_proveedor=?, id_categoria=? WHERE id_producto=?";
    
    if ($stmt = $conexion->prepare($sql_upd)) {
        $stmt->bind_param("ssiiddii", $nombre, $desc, $stock, $pc, $pv, $id_prov, $id_cat, $id_producto);
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "✅ Producto actualizado con éxito.";
            header("location: panel_administrador.php");
            exit;
        } else {
            $error = "❌ Error al actualizar: " . $stmt->error;
        }
    }
}

// 2. CARGAR DATOS ACTUALES DEL PRODUCTO (SELECT)
if ($id_producto) {
    $sql_prod = "SELECT * FROM Productos WHERE id_producto = ?";
    if ($stmt = $conexion->prepare($sql_prod)) {
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $resultado = $stmt->get_result();
        if ($resultado->num_rows == 1) {
            $producto = $resultado->fetch_assoc();
        } else {
            $_SESSION['mensaje'] = "❌ Producto no encontrado.";
            header("location: panel_administrador.php");
            exit;
        }
        $stmt->close();
    }
} else {
     header("location: panel_administrador.php");
     exit;
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Modificar Producto</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="container">
        <h1>⚙️ Modificar Producto: <?php echo htmlspecialchars($producto['nombre']); ?></h1>
        <hr>
        <?php if ($error): ?><div class="mensaje error"><?php echo $error; ?></div><?php endif; ?>

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $id_producto); ?>">
            <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">

            <label for="nombre">Nombre:</label><br>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required><br><br>
            
            <label for="descripcion">Descripción:</label><br>
            <textarea name="descripcion"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea><br><br>

            <label for="stock">Stock:</label><br>
            <input type="number" name="stock" value="<?php echo $producto['stock']; ?>" required><br><br>
            
            <label for="precio_compra">Precio Compra ($):</label><br>
            <input type="number" step="0.01" name="precio_compra" value="<?php echo $producto['precio_compra']; ?>" required><br><br>
            
            <label for="precio_venta">Precio Venta ($):</label><br>
            <input type="number" step="0.01" name="precio_venta" value="<?php echo $producto['precio_venta']; ?>" required><br><br>

            <label for="id_proveedor">Proveedor:</label><br>
            <select name="id_proveedor" required>
                <?php foreach ($proveedores as $p): ?>
                    <option value="<?php echo $p['id_proveedor']; ?>" <?php echo ($p['id_proveedor'] == $producto['id_proveedor']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($p['nombre_proveedor']); ?>
                    </option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="id_categoria">Categoría:</label><br>
            <select name="id_categoria" required>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?php echo $c['id_categoria']; ?>" <?php echo ($c['id_categoria'] == $producto['id_categoria']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['nombre_categoria']); ?>
                    </option>
                <?php endforeach; ?>
            </select><br><br>
            
            <input type="submit" class="btn btn-primary" value="Guardar Cambios">
            <a href="panel_administrador.php" class="btn">Cancelar</a>
        </form>
    </div>
</body>
</html>