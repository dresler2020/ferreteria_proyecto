<?php
// Iniciar sesión para guardar el estado del usuario y su rol
session_start();

// Incluir el archivo de conexión
require_once 'conexion.php';

// Definir variables e inicializar con valores vacíos
$usuario = $password = "";
$error_login = "";

// Procesamiento del formulario cuando se envía (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Obtener datos del formulario
    $usuario = trim($_POST["usuario"]);
    $password = trim($_POST["password"]);
    
    // 2. Preparar la consulta SQL para verificar credenciales y obtener el rol
    // Nota: Usamos consultas preparadas para mayor seguridad (evitar inyección SQL)
    $sql = "SELECT U.id_usuario, U.password_hash, R.nombre_rol, R.id_rol 
            FROM Usuarios U
            INNER JOIN Roles R ON U.id_rol = R.id_rol
            WHERE U.nombre_usuario = ?";

    if ($stmt = $conexion->prepare($sql)) {
        // Enlazar variable a la consulta preparada
        $stmt->bind_param("s", $param_usuario);
        $param_usuario = $usuario;

        // Ejecutar la consulta
        if ($stmt->execute()) {
            $stmt->store_result();

            // 3. Verificar si el usuario existe
            if ($stmt->num_rows == 1) {
                // Enlazar variables de resultado
                $stmt->bind_result($id_usuario, $password_hash, $nombre_rol, $id_rol);
                
                if ($stmt->fetch()) {
                    // 4. Verificar la contraseña
                    // NOTA: En un sistema real, aquí usarías password_verify() para verificar el hash.
                    // Para tu proyecto simple, usamos la comparación directa:
                    if ($password == $password_hash) {
                        
                        // Contraseña correcta, iniciar la sesión
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id_usuario"] = $id_usuario;
                        $_SESSION["nombre_usuario"] = $usuario;
                        $_SESSION["rol"] = $nombre_rol;
                        $_SESSION["id_rol"] = $id_rol;

                        // 5. Redirigir según el rol
                        if ($nombre_rol == 'Administrador') {
                            header("location: panel_administrador.php");
                        } else if ($nombre_rol == 'Vendedor') {
                            header("location: modulo_ventas.php");
                        }
                        exit;
                        
                    } else {
                        // Contraseña incorrecta
                        $error_login = "La contraseña ingresada no es válida.";
                    }
                }
            } else {
                // Usuario no existe
                $error_login = "No existe una cuenta con ese nombre de usuario.";
            }
        } else {
            $error_login = "Algo salió mal al ejecutar la consulta.";
        }
    }
    // Cerrar la sentencia preparada
    $stmt->close();
}

// Cerrar la conexión a la base de datos al finalizar el script
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración | Ferretería</title>
    <link rel="stylesheet" href="estilos.css"> 
</head>
</head>
<body>
    <h2>🔐 Inicio de Sesión</h2>
    <p>Ingrese sus credenciales para acceder al sistema.</p>
    <body>
    <div class="login-container">
        <h1 class="logo-text">FERRETERÍA LA CENTRAL</h1> 
        <div class="login-box">
            <h2>Iniciar Sesión</h2>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        
        <div class="form-group">
            <label>Usuario:</label>
            <input type="text" name="usuario" value="<?php echo $usuario; ?>" required>
        </div>
        
        <div class="form-group">
            <label>Contraseña:</label>
            <input type="password" name="password" required>
        </div>
        
        <?php if (!empty($error_login)): ?>
            <p style="color: red;"><?php echo $error_login; ?></p>
        <?php endif; ?>
        
        <div class="form-group">
            <input type="submit" value="Ingresar">
        </div>
    </form>
    
    <p>Usuarios de prueba: **admin** / **admin123** (Administrador) | **venta** / **vendedor123** (Vendedor)</p>
</body>
</html>