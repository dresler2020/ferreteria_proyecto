<?php
session_start();
// Solo Administrador
if (!isset($_SESSION["loggedin"]) || ($_SESSION["id_rol"] ?? 0) != 1) {
    header("location: login.php");
    exit;
}
require_once 'conexion.php';

$proveedores = [];
$error_consulta = "";
$mensaje_exito = "";
$error_nuevo = "";
// CÓDIGO NUEVO PARA MOSTRAR MENSAJES DE ESTADO
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'delete_success') {
        $mensaje_exito = "✅ Proveedor eliminado exitosamente.";
    } elseif ($_GET['status'] == 'delete_error') {
        $error_nuevo = "❌ Error al eliminar proveedor: " . ($_GET['error'] ?? 'Desconocido');
    } elseif ($_GET['status'] == 'update_success') {
        $mensaje_exito = "✅ Proveedor modificado exitosamente.";
    } elseif ($_GET['status'] == 'update_error') {
        $error_nuevo = "❌ Error al modificar proveedor: " . ($_GET['error'] ?? 'Desconocido');
    }
}
// ------------------------------------------------------------------------------------------------
// LÓGICA PARA AGREGAR NUEVO PROVEEDOR
// ------------------------------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_proveedor'])) {
    
    // 1. Obtener y sanitizar los datos del formulario
    $nombre_proveedor = trim($_POST['nombre_proveedor']);
    $contacto = trim($_POST['contacto']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    
    // 2. Validación básica
    if (empty($nombre_proveedor) || empty($contacto) || empty($telefono)) {
        $error_nuevo = "❌ Todos los campos obligatorios (Nombre, Contacto, Teléfono) deben estar llenos.";
    } else {
        // 3. Sentencia SQL preparada para inserción
        $sql_insert = "INSERT INTO Proveedores (nombre_proveedor, contacto, telefono, direccion) 
                       VALUES (?, ?, ?, ?)";
        
        if ($stmt = $conexion->prepare($sql_insert)) {
            // "ssss" indica que los cuatro parámetros son cadenas (string)
            $stmt->bind_param("ssss", $nombre_proveedor, $contacto, $telefono, $direccion);
            
            if ($stmt->execute()) {
                $mensaje_exito = "✅ Proveedor '**" . htmlspecialchars($nombre_proveedor) . "**' agregado exitosamente.";
            } else {
                // Capturar error de MySQL, por ejemplo, si el nombre del proveedor es duplicado.
                $error_nuevo = "❌ Error al agregar proveedor: " . $conexion->error;
            }
            $stmt->close();
        } else {
            $error_nuevo = "❌ Error al preparar la sentencia de inserción: " . $conexion->error;
        }
    }
}

// ------------------------------------------------------------------------------------------------
// CONSULTA PARA LISTAR PROVEEDORES
// ------------------------------------------------------------------------------------------------

// ✅ CONSULTA CORREGIDA usando los nombres reales de la BD
$sql = "SELECT id_proveedor, nombre_proveedor, contacto, telefono, direccion 
        FROM Proveedores 
        ORDER BY nombre_proveedor ASC";

if ($resultado = $conexion->query($sql)) {
    while ($fila = $resultado->fetch_assoc()) {
        $proveedores[] = $fila;
    }
    $resultado->free();
} else {
    // Si hay error en la consulta (por si acaso)
    $error_consulta = "ERROR: No se pudo cargar la lista de proveedores. Detalle: " . $conexion->error;
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Proveedores | Ferretería</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        /* Estilos básicos para el formulario */
        .form-box { margin-bottom: 20px; padding: 15px; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .form-box label { display: block; margin-top: 10px; font-weight: bold; }
        .form-box input[type="text"] { width: 100%; padding: 8px; margin-top: 5px; box-sizing: border-box; border: 1px solid #ddd; border-radius: 4px;}
        .form-box input[type="submit"] { margin-top: 15px; }
        .mensaje.exito { background-color: #d4edda; color: #155724; padding: 10px; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px; }
        .mensaje.error { background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px; }
        /* Estilos para que los botones de acción se vean alineados */
        table td:last-child { 
            white-space: nowrap; /* Evita que los botones se envuelvan */
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="panel_administrador.php" class="btn btn-secondary" style="float: right;">Volver</a>
        <h1>📞 Contacto de Proveedores</h1>
        <p>Información detallada para contactar a los proveedores y registro de nuevos.</p>
        <hr>

        <?php if (!empty($error_consulta)): ?>
            <div class="mensaje error"><?php echo $error_consulta; ?></div>
        <?php endif; ?>
        <?php if (!empty($mensaje_exito)): ?>
            <div class="mensaje exito"><?php echo $mensaje_exito; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_nuevo)): ?>
            <div class="mensaje error"><?php echo $error_nuevo; ?></div>
        <?php endif; ?>

        <div class="form-box">
            <h2>➕ Agregar Nuevo Proveedor</h2>
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <input type="hidden" name="agregar_proveedor" value="1">
                
                <label for="nombre_proveedor">Nombre (Empresa): *</label>
                <input type="text" id="nombre_proveedor" name="nombre_proveedor" required>

                <label for="contacto">Contacto (Persona): *</label>
                <input type="text" id="contacto" name="contacto" required>

                <label for="telefono">Teléfono: *</label>
                <input type="text" id="telefono" name="telefono" required>

                <label for="direccion">Dirección:</label>
                <input type="text" id="direccion" name="direccion">
                
                <input type="submit" class="btn btn-primary" value="Registrar Proveedor">
            </form>
        </div>

        <hr>
        
        <h2>📋 Lista de Proveedores Actual</h2>
        <?php if (!empty($proveedores)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre (Empresa)</th>
                        <th>Contacto</th> 
                        <th>Teléfono</th>
                        <th>Dirección</th>
                        <th>Acciones</th> </tr>
                </thead>
                <tbody>
                    <?php foreach ($proveedores as $p): ?>
                    <tr>
                        <td><?php echo $p['id_proveedor']; ?></td>
                        <td>**<?php echo $p['nombre_proveedor']; ?>**</td> 
                        <td><?php echo $p['contacto']; ?></td> 
                        <td><?php echo $p['telefono']; ?></td>
                        <td><?php echo $p['direccion']; ?></td>
                        <td style="display: flex; gap: 5px;">
                            <a href="modificar_proveedor.php?id=<?php echo $p['id_proveedor']; ?>" class="btn btn-warning" style="padding: 5px 10px;">Modificar</a>
                            
                            <form method="POST" action="eliminar_proveedor.php" onsubmit="return confirm('¿Está seguro de que desea eliminar al proveedor <?php echo addslashes($p['nombre_proveedor']); ?>?');" style="display: inline;">
                                <input type="hidden" name="id_proveedor_eliminar" value="<?php echo $p['id_proveedor']; ?>">
                                <button type="submit" class="btn btn-danger" style="padding: 5px 10px;">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No hay proveedores registrados en la base de datos.</p>
        <?php endif; ?>
    </div>
</body>
</html>