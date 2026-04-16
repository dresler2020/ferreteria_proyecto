-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 16-04-2026 a las 08:10:07
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `ferreteria_db`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `VenderProductoSimple` (IN `p_id_cliente` INT, IN `p_id_producto` INT, IN `p_cantidad` INT, IN `p_id_usuario` INT)   BEGIN
    DECLARE v_id_venta INT;
    DECLARE v_precio_venta DECIMAL(10, 2);
    DECLARE v_precio_compra DECIMAL(10, 2);
    DECLARE v_stock INT;
    DECLARE v_subtotal DECIMAL(10, 2);  -- Renombrado para claridad
    DECLARE v_utilidad_linea DECIMAL(10, 2);
    
    -- 1. Obtener datos del producto
    SELECT 
        precio_venta, 
        precio_compra, 
        stock
    INTO 
        v_precio_venta, 
        v_precio_compra, 
        v_stock 
    FROM Productos 
    WHERE id_producto = p_id_producto;
    
    -- 2. Verificar Stock
    IF p_cantidad > v_stock THEN
        -- Si hay error de stock, lanza una señal SQL para detener la transacción
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuficiente para el producto seleccionado.';
    ELSE
        -- 3. Calcular valores
        SET v_subtotal = v_precio_venta * p_cantidad;
        SET v_utilidad_linea = (v_precio_venta - v_precio_compra) * p_cantidad;

        -- 4. Iniciar la Venta (Cabecera)
        INSERT INTO Ventas (id_cliente, id_usuario, total_venta)
        VALUES (p_id_cliente, p_id_usuario, v_subtotal); -- Usamos v_subtotal como total de la venta actual
        SET v_id_venta = LAST_INSERT_ID();

        -- 5. Insertar Detalle de Venta - USANDO NOMBRES DE COLUMNA CORRECTOS DE TU TABLA (subtotal, utilidad)
        INSERT INTO detalle_venta ( -- La tabla se llama 'detalle_venta' en minúscula
            id_venta, 
            id_producto, 
            cantidad, 
            precio_unitario, 
            subtotal,         -- <-- NOMBRE DE COLUMNA CORRECTO
            utilidad          -- <-- NOMBRE DE COLUMNA CORRECTO
        ) 
        VALUES (
            v_id_venta, 
            p_id_producto, 
            p_cantidad, 
            v_precio_venta, 
            v_subtotal, 
            v_utilidad_linea
        );

        -- 6. Actualizar el Stock
        UPDATE Productos SET stock = stock - p_cantidad WHERE id_producto = p_id_producto;
        
        -- 7. Mensaje de retorno
        SELECT CONCAT('Venta #', v_id_venta, ' registrada por Usuario ID: ', p_id_usuario, '. Total: $', v_subtotal) AS Mensaje;
        
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_stock`
--

CREATE TABLE `auditoria_stock` (
  `id_auditoria` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `stock_anterior` int(11) DEFAULT NULL,
  `stock_nuevo` int(11) DEFAULT NULL,
  `fecha_cambio` datetime DEFAULT current_timestamp(),
  `usuario` varchar(100) DEFAULT user()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `auditoria_stock`
--

INSERT INTO `auditoria_stock` (`id_auditoria`, `id_producto`, `stock_anterior`, `stock_nuevo`, `fecha_cambio`, `usuario`) VALUES
(2, 2, 118, 116, '2025-12-02 17:48:19', 'root@localhost'),
(3, 6, 295, 290, '2025-12-02 17:48:19', 'root@localhost'),
(4, 2, 116, 114, '2025-12-02 17:53:25', 'root@localhost'),
(5, 6, 290, 285, '2025-12-02 17:53:25', 'root@localhost'),
(6, 6, 285, 284, '2025-12-02 19:11:29', 'root@localhost'),
(7, 6, 284, 285, '2025-12-02 19:16:36', 'root@localhost'),
(8, 6, 285, 286, '2025-12-02 19:51:34', 'root@localhost'),
(15, 2, 114, 113, '2025-12-03 01:53:30', 'root@localhost'),
(16, 3, 200, 300, '2025-12-03 08:10:33', 'root@localhost'),
(18, 6, 286, 300, '2025-12-03 08:15:18', 'root@localhost'),
(19, 6, 300, 200, '2025-12-03 08:48:32', 'root@localhost'),
(23, 6, 200, 195, '2025-12-03 09:01:56', 'root@localhost'),
(25, 6, 195, 200, '2025-12-03 17:15:51', 'root@localhost'),
(26, 2, 113, 111, '2025-12-03 18:28:30', 'root@localhost'),
(27, 6, 200, 199, '2025-12-03 18:43:56', 'root@localhost'),
(28, 6, 199, 198, '2025-12-03 19:10:03', 'root@localhost'),
(29, 6, 198, 197, '2025-12-03 19:21:17', 'root@localhost'),
(30, 6, 197, 185, '2025-12-03 20:00:37', 'root@localhost'),
(31, 6, 185, 200, '2025-12-03 20:17:17', 'root@localhost'),
(32, 2, 111, 99, '2025-12-03 20:18:49', 'root@localhost'),
(33, 3, 300, 297, '2025-12-03 21:30:19', 'root@localhost'),
(34, 2, 99, 97, '2025-12-04 09:18:58', 'root@localhost'),
(35, 2, 97, 96, '2025-12-04 11:21:55', 'root@localhost'),
(36, 6, 200, 201, '2025-12-04 11:26:55', 'root@localhost'),
(39, 6, 201, 186, '2025-12-04 11:30:37', 'root@localhost'),
(40, 6, 186, 0, '2025-12-04 11:31:16', 'root@localhost'),
(41, 6, 0, -1, '2025-12-04 11:31:33', 'root@localhost'),
(42, 2, 96, 93, '2025-12-04 12:09:34', 'root@localhost'),
(43, 2, 93, 90, '2025-12-04 12:37:32', 'root@localhost'),
(44, 2, 90, 88, '2025-12-04 13:25:25', 'root@localhost'),
(45, 2, 88, 87, '2025-12-04 13:37:35', 'root@localhost'),
(48, 2, 87, 86, '2025-12-04 20:38:19', 'root@localhost'),
(49, 14, 50, 46, '2025-12-04 20:41:30', 'root@localhost'),
(50, 3, 297, 287, '2025-12-04 20:41:30', 'root@localhost'),
(51, 14, 46, 34, '2025-12-04 20:44:48', 'root@localhost'),
(52, 3, 287, 279, '2025-12-04 20:44:48', 'root@localhost'),
(53, 3, 279, 249, '2025-12-04 20:55:22', 'root@localhost'),
(54, 2, 86, 82, '2025-12-04 20:55:22', 'root@localhost'),
(55, 14, 34, 32, '2025-12-05 08:17:48', 'root@localhost'),
(56, 6, -1, 20, '2025-12-05 08:19:25', 'root@localhost'),
(57, 3, 249, 229, '2025-12-05 08:34:05', 'root@localhost'),
(58, 2, 82, 79, '2025-12-05 08:34:05', 'root@localhost'),
(59, 14, 32, 31, '2025-12-05 08:34:05', 'root@localhost'),
(60, 6, 20, 15, '2025-12-05 08:57:58', 'root@localhost'),
(61, 14, 31, 21, '2025-12-05 08:57:58', 'root@localhost'),
(62, 2, 79, 90, '2025-12-05 09:14:19', 'root@localhost'),
(63, 16, 4, 3, '2025-12-05 09:17:32', 'root@localhost'),
(64, 6, 15, 13, '2025-12-05 09:17:32', 'root@localhost'),
(65, 16, 3, 0, '2025-12-05 10:05:14', 'root@localhost'),
(66, 6, 13, 0, '2025-12-05 10:07:04', 'root@localhost'),
(67, 2, 90, 50, '2025-12-05 13:00:59', 'root@localhost'),
(68, 14, 21, 11, '2025-12-05 13:00:59', 'root@localhost'),
(69, 16, 0, 50, '2025-12-07 14:13:42', 'root@localhost'),
(70, 6, 0, 500, '2025-12-07 14:15:23', 'root@localhost'),
(71, 3, 229, 199, '2025-12-07 14:17:31', 'root@localhost'),
(72, 6, 500, 482, '2025-12-07 14:17:31', 'root@localhost'),
(73, 2, 50, 46, '2025-12-07 14:17:31', 'root@localhost'),
(74, 6, 482, 467, '2025-12-26 07:56:58', 'root@localhost'),
(75, 2, 46, 44, '2025-12-26 07:56:58', 'root@localhost'),
(76, 2, 44, 40, '2026-02-20 08:37:35', 'root@localhost'),
(77, 6, 467, 464, '2026-02-20 08:37:35', 'root@localhost'),
(78, 2, 40, 38, '2026-03-12 09:37:35', 'root@localhost'),
(79, 14, 11, 7, '2026-03-12 09:37:35', 'root@localhost');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id_categoria` int(11) NOT NULL,
  `nombre_categoria` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id_categoria`, `nombre_categoria`, `descripcion`) VALUES
(1, 'Herramientas Manuales', 'Martillos, destornilladores, llaves.'),
(2, 'Ferretería General', 'Tornillos, clavos, tuercas, arandelas.'),
(3, 'Pinturas y Accesorios', 'Latas de pintura, brochas, rodillos.'),
(4, 'Eléctrico', 'Cables, interruptores, tomas de corriente.'),
(5, 'Plomería', 'Tubos, codos, grifos, selladores.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `rfc` varchar(13) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `nombre`, `apellido`, `telefono`, `email`, `rfc`) VALUES
(1, 'Roberto', 'Gómez', '5511223344', 'roberto.g@ejemplo.com', 'GOMR600101XYZ'),
(2, 'Sofía', 'Ramírez', '5599887766', 'sofia.r@ejemplo.com', 'RAMS700202ABC'),
(3, 'Javier', 'Hernández', '5544332211', 'javier.h@ejemplo.com', 'HERJ800303DEF');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_venta`
--

CREATE TABLE `detalle_venta` (
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`cantidad` * `precio_unitario`) VIRTUAL,
  `utilidad` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_venta`
--

INSERT INTO `detalle_venta` (`id_venta`, `id_producto`, `cantidad`, `precio_unitario`, `utilidad`) VALUES
(1, 3, 6, 50.00, 0.00),
(3, 2, 2, 35.00, 0.00),
(3, 6, 5, 12.00, 0.00),
(4, 2, 2, 35.00, 0.00),
(4, 6, 5, 12.00, 0.00),
(5, 2, 2, 35.00, 0.00),
(5, 6, 5, 12.00, 0.00),
(6, 6, 1, 12.00, 0.00),
(12, 2, 1, 35.00, 20.00),
(17, 6, 5, 15.00, 50.00),
(19, 2, 2, 35.00, 40.00),
(20, 6, 1, 15.00, 10.00),
(21, 6, 1, 15.00, 10.00),
(22, 6, 1, 15.00, 10.00),
(23, 6, 12, 15.00, 120.00),
(24, 2, 12, 35.00, 240.00),
(25, 3, 3, 50.00, 75.00),
(26, 2, 2, 35.00, 40.00),
(27, 2, 1, 35.00, 20.00),
(30, 6, 15, 15.00, 150.00),
(31, 6, 186, 15.00, 1860.00),
(32, 6, 1, 15.00, 10.00),
(33, 2, 3, 35.00, 60.00),
(37, 2, 3, 35.00, 60.00),
(38, 2, 2, 35.00, 40.00),
(39, 2, 1, 35.00, 20.00),
(41, 2, 1, 35.00, 20.00),
(42, 14, 4, 12.00, 24.00),
(43, 3, 10, 50.00, 250.00),
(44, 14, 12, 12.00, 72.00),
(45, 3, 8, 50.00, 200.00),
(46, 3, 30, 50.00, 750.00),
(47, 2, 4, 35.00, 80.00),
(48, 14, 2, 12.00, 12.00),
(49, 3, 20, 50.00, 500.00),
(50, 2, 3, 35.00, 60.00),
(51, 14, 1, 12.00, 6.00),
(52, 6, 5, 15.00, 50.00),
(53, 14, 10, 12.00, 60.00),
(54, 16, 1, 14.00, 3.00),
(55, 6, 2, 15.00, 20.00),
(56, 16, 3, 14.00, 9.00),
(57, 6, 13, 15.00, 130.00),
(58, 2, 40, 35.00, 800.00),
(59, 14, 10, 12.00, 60.00),
(60, 3, 30, 50.00, 750.00),
(61, 6, 18, 15.00, 180.00),
(62, 2, 4, 35.00, 80.00),
(63, 6, 15, 15.00, 150.00),
(64, 2, 2, 35.00, 40.00),
(65, 2, 4, 35.00, 80.00),
(66, 6, 3, 15.00, 30.00),
(67, 2, 2, 35.00, 40.00),
(68, 14, 4, 12.00, 24.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `precio_compra` decimal(10,2) NOT NULL,
  `precio_venta` decimal(10,2) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id_producto`, `nombre`, `descripcion`, `stock`, `precio_compra`, `precio_venta`, `id_proveedor`, `id_categoria`) VALUES
(2, 'Destornillador Phillips #2', 'Punta magnética', 38, 15.00, 35.00, 1, 1),
(3, 'Tornillo madera 1/4\" x 2\"', 'Caja de 100 unidades', 199, 25.00, 50.00, 2, 2),
(6, 'Codo PVC 1/2\"', 'Para plomería', 464, 5.00, 15.00, 1, 5),
(14, 'Enchufes', 'eléctrico', 7, 6.00, 12.00, 3, 4),
(16, 'rotomartillo', 'herramienta', 50, 500.00, 1000.00, 1, 1);

--
-- Disparadores `productos`
--
DELIMITER $$
CREATE TRIGGER `After_Update_Stock` AFTER UPDATE ON `productos` FOR EACH ROW BEGIN
    -- Solo si el valor del stock ha cambiado
    IF OLD.stock <> NEW.stock THEN
        INSERT INTO Auditoria_Stock (
            id_producto,
            stock_anterior,
            stock_nuevo
        ) VALUES (
            NEW.id_producto,
            OLD.stock,
            NEW.stock
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id_proveedor` int(11) NOT NULL,
  `nombre_proveedor` varchar(100) NOT NULL,
  `contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id_proveedor`, `nombre_proveedor`, `contacto`, `telefono`, `direccion`) VALUES
(1, 'Herramientas Max S.A.', 'Juan Pérez', '5512345678', 'Av. Sur 100, Bodega 5'),
(2, 'El Tornillo de Oro', 'María López', '5598765432', 'Calle Norte 20, Colonia Centro'),
(3, 'Pinturas Colorvida', 'Carlos Sánchez', '5555551212', 'Vía Rápida 301, Nave A'),
(10, 'kciugi', '12334', '536546587', 'jvgkjjkj');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre_rol`) VALUES
(1, 'Administrador'),
(2, 'Vendedor');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `nombre_completo` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `id_rol` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_usuario`, `nombre_completo`, `password_hash`, `id_rol`) VALUES
(1, 'admin', 'Juan Perez', 'admin123', 1),
(2, 'venta', 'Maria Lopez', 'vendedor123', 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL,
  `fecha_venta` datetime NOT NULL DEFAULT current_timestamp(),
  `total_venta` decimal(10,2) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `fecha_venta`, `total_venta`, `id_cliente`, `id_usuario`) VALUES
(1, '2025-12-02 17:03:42', 480.00, 1, 1),
(2, '2025-12-02 17:03:42', 600.00, 2, 1),
(3, '2025-12-02 17:05:27', 130.00, 3, 1),
(4, '2025-12-02 17:48:19', 130.00, 1, 1),
(5, '2025-12-02 17:53:25', 130.00, 1, 1),
(6, '2025-12-02 19:11:29', 12.00, 1, 1),
(7, '2025-12-02 19:52:48', 95.00, 1, 1),
(8, '2025-12-02 21:13:25', 95.00, 1, 1),
(9, '2025-12-02 21:20:34', 190.00, 1, 1),
(10, '2025-12-02 23:13:50', 190.00, 1, 1),
(11, '2025-12-02 23:47:02', 95.00, 1, 1),
(12, '2025-12-03 01:53:30', 35.00, 1, 1),
(13, '2025-12-03 08:14:13', 150.00, 1, 1),
(14, '2025-12-03 08:49:12', 600.00, 1, 1),
(15, '2025-12-03 09:00:45', 750.00, 1, 1),
(16, '2025-12-03 09:01:18', 1200.00, 1, 1),
(17, '2025-12-03 09:01:56', 75.00, 1, 1),
(18, '2025-12-03 11:17:08', 95.00, 1, 1),
(19, '2025-12-03 18:28:30', 70.00, 1, 1),
(20, '2025-12-03 18:43:56', 15.00, 1, 1),
(21, '2025-12-03 19:10:03', 15.00, 1, 1),
(22, '2025-12-03 19:21:17', 15.00, 1, 1),
(23, '2025-12-03 20:00:37', 180.00, 1, 1),
(24, '2025-12-03 20:18:49', 420.00, 1, 1),
(25, '2025-12-03 21:30:19', 150.00, 1, 1),
(26, '2025-12-04 09:18:58', 70.00, 1, 1),
(27, '2025-12-04 11:21:55', 35.00, 1, 1),
(28, '2025-12-04 11:29:33', 24.00, 1, 1),
(29, '2025-12-04 11:29:51', 24.00, 1, 1),
(30, '2025-12-04 11:30:37', 225.00, 1, 1),
(31, '2025-12-04 11:31:16', 2790.00, 1, 1),
(32, '2025-12-04 11:31:33', 15.00, 1, 1),
(33, '2025-12-04 12:09:34', 105.00, 1, 1),
(36, '2025-12-04 12:30:24', 105.00, 1, 2),
(37, '2025-12-04 12:37:32', 105.00, 1, 2),
(38, '2025-12-04 13:25:25', 70.00, 1, 2),
(39, '2025-12-04 13:37:35', 35.00, 1, 2),
(40, '2025-12-04 13:41:40', 36.00, 1, 2),
(41, '2025-12-04 20:38:19', 35.00, 1, 2),
(42, '2025-12-04 20:41:30', 48.00, 1, 2),
(43, '2025-12-04 20:41:30', 500.00, 1, 2),
(44, '2025-12-04 20:44:48', 144.00, 1, 2),
(45, '2025-12-04 20:44:48', 400.00, 1, 2),
(46, '2025-12-04 20:55:22', 1500.00, 1, 2),
(47, '2025-12-04 20:55:22', 140.00, 1, 2),
(48, '2025-12-05 08:17:48', 24.00, 1, 2),
(49, '2025-12-05 08:34:05', 1000.00, 1, 2),
(50, '2025-12-05 08:34:05', 105.00, 1, 2),
(51, '2025-12-05 08:34:05', 12.00, 1, 2),
(52, '2025-12-05 08:57:58', 75.00, 1, 2),
(53, '2025-12-05 08:57:58', 120.00, 1, 2),
(54, '2025-12-05 09:17:32', 14.00, 1, 2),
(55, '2025-12-05 09:17:32', 30.00, 1, 2),
(56, '2025-12-05 10:05:14', 42.00, 1, 2),
(57, '2025-12-05 10:07:04', 195.00, 1, 2),
(58, '2025-12-05 13:00:59', 1400.00, 1, 2),
(59, '2025-12-05 13:00:59', 120.00, 1, 2),
(60, '2025-12-07 14:17:31', 1500.00, 1, 2),
(61, '2025-12-07 14:17:31', 270.00, 1, 2),
(62, '2025-12-07 14:17:31', 140.00, 1, 2),
(63, '2025-12-26 07:56:58', 225.00, 1, 2),
(64, '2025-12-26 07:56:58', 70.00, 1, 2),
(65, '2026-02-20 08:37:35', 140.00, 1, 2),
(66, '2026-02-20 08:37:35', 45.00, 1, 2),
(67, '2026-03-12 09:37:35', 70.00, 1, 2),
(68, '2026-03-12 09:37:35', 48.00, 1, 2);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditoria_stock`
--
ALTER TABLE `auditoria_stock`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `FK_Auditoria_Producto` (`id_producto`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `nombre_categoria` (`nombre_categoria`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `rfc` (`rfc`);

--
-- Indices de la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD PRIMARY KEY (`id_venta`,`id_producto`),
  ADD KEY `FK_Detalle_Producto` (`id_producto`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD KEY `FK_Producto_Proveedor` (`id_proveedor`),
  ADD KEY `FK_Producto_Categoria` (`id_categoria`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id_proveedor`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre_rol` (`nombre_rol`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD KEY `FK_Usuario_Rol` (`id_rol`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `FK_Venta_Cliente` (`id_cliente`),
  ADD KEY `FK_Ventas_Usuario` (`id_usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria_stock`
--
ALTER TABLE `auditoria_stock`
  MODIFY `id_auditoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id_proveedor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria_stock`
--
ALTER TABLE `auditoria_stock`
  ADD CONSTRAINT `FK_Auditoria_Producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

--
-- Filtros para la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD CONSTRAINT `FK_Detalle_Producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_Detalle_Venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `FK_Producto_Categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_Producto_Proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `FK_Usuario_Rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `FK_Venta_Cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_Ventas_Usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
