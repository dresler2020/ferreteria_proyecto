<?php
session_start();
// Solo Administrador
if (!isset($_SESSION["loggedin"]) || ($_SESSION["id_rol"] ?? 0) != 1) {
    header("location: login.php");
    exit;
}

require_once 'conexion.php';

$error_modificacion = "";
$proveedor = null;
$id_proveedor = 0;

// ------------------------------------------------------------------------------------------------
// LÓGICA DE ACTUALIZACIÓN (POST)
// ------------------------------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['modificar_proveedor'])) {
    
    $id_proveedor = (int)$_POST['id_proveedor'];
    $nombre_proveedor = trim($_POST['nombre_proveedor']);
    $contacto = trim($_POST['contacto']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    
    if (empty($nombre_proveedor) || empty($contacto) || empty($telefono) || $id_proveedor <= 0) {
        $error_modificacion = "❌ Error: Faltan datos obligatorios para la modificación.";
    } else {
        $sql_update = "UPDATE Proveedores SET 
                       nombre_proveedor = ?, 
                       contacto = ?, 
                       telefono = ?, 
                       direccion = ? 
                       WHERE id_proveedor = ?";
        
        if ($stmt = $conexion->prepare($sql_update)) {
            // "ssssi" = 4 strings (cadenas) y 1 integer (entero) al final
            $stmt->bind_param("ssssi", $nombre_proveedor, $contacto, $telefono, $direccion, $id_proveedor);
            
            if ($stmt->execute()) {
                // Éxito: Redirigir al listado con mensaje
                header("location: proveedores.php?status=update_success");
                exit;
            } else {
                $error_modificacion = "❌ Error al ejecutar la modificación: " . $conexion->error;
            }
            $stmt->close();
        } else {
            $error_modificacion = "❌ Error al preparar la sentencia de actualización.";
        }
    }
}

// ------------------------------------------------------------------------------------------------
// LÓGICA DE CARGA DE DATOS (GET)
// ------------------------------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['id'])) {
    $id_proveedor = (int)$_GET['id'];
    
    $sql_select = "SELECT id_proveedor, nombre_proveedor, contacto, telefono, direccion 
                   FROM Proveedores 
                   WHERE id_proveedor = ?";
    
    if ($stmt = $conexion->prepare($sql_select)) {
        $stmt->bind_param("i", $id_proveedor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows == 1) {
            $proveedor = $resultado->fetch_assoc();
        } else {
            // Proveedor no encontrado
            header("location: proveedores.php?status=update_error&error=" . urlencode("Proveedor no encontrado."));
            exit;
        }
        $stmt->close();
    } else {
        $error_modificacion = "Error al preparar la sentencia de selección.";
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "GET" && !isset($_GET['id'])) {
    header("location: proveedores.php");
    exit;
}

$conexion->close();

// Si no se pudo cargar el proveedor, terminar la ejecución
if (!$proveedor && empty($error_modificacion)) {
    $error_modificacion = "No se ha especificado un proveedor para modificar.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Modificar Proveedor | Ferretería</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        .form-box { margin-bottom: 20px; padding: 15px; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; }
        .form-box label { display: block; margin-top: 10px; font-weight: bold; }
        .form-box input[type="text"] { width: 100%; padding: 8px; margin-top: 5px; box-sizing: border-box; border: 1px solid #ddd; border-radius: 4px;}
        .form-box input[type="submit"] { margin-top: 15px; }
        .mensaje.error { background-color: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="proveedores.php" class="btn btn-secondary" style="float: right;">Volver a Proveedores</a>
        <h1>✏️ Modificar Proveedor</h1>
        <hr>

        <?php if (!empty($error_modificacion)): ?>
            <div class="mensaje error"><?php echo $error_modificacion; ?></div>
        <?php endif; ?>

        <?php if ($proveedor): ?>
            <div class="form-box">
                <h2>Editando: <?php echo htmlspecialchars($proveedor['nombre_proveedor']); ?></h2>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="modificar_proveedor" value="1">
                    <input type="hidden" name="id_proveedor" value="<?php echo $proveedor['id_proveedor']; ?>">
                    
                    <label for="nombre_proveedor">Nombre (Empresa): *</label>
                    <input type="text" id="nombre_proveedor" name="nombre_proveedor" value="<?php echo htmlspecialchars($proveedor['nombre_proveedor']); ?>" required>

                    <label for="contacto">Contacto (Persona): *</label>
                    <input type="text" id="contacto" name="contacto" value="<?php echo htmlspecialchars($proveedor['contacto']); ?>" required>

                    <label for="telefono">Teléfono: *</label>
                    <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($proveedor['telefono']); ?>" required>

                    <label for="direccion">Dirección:</label>
                    <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($proveedor['direccion']); ?>">
                    
                    <input type="submit" class="btn btn-primary" value="Guardar Cambios">
                </form>
            </div>
        <?php else: ?>
            <p>No se encontró el proveedor o hubo un error de conexión.</p>
        <?php endif; ?>
    </div>
</body>
</html>