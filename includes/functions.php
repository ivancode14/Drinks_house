<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Formatea montos para moneda local.
 */
function money(float $amount): string
{
    return '$' . number_format($amount, 2, '.', ',');
}

/**
 * Formatea montos en guarani sin decimales.
 */
function guarani(float $amount): string
{
    return 'Gs. ' . number_format($amount, 0, ',', '.');
}

/**
 * Obtiene el total de ingresos registrados.
 */
function getTotalIngresos(PDO $pdo): float
{
    $stmt = $pdo->query('SELECT COALESCE(SUM(monto), 0) AS total FROM ingresos');
    $row = $stmt->fetch();
    return (float) $row['total'];
}

/**
 * Obtiene el total de egresos registrados.
 */
function getTotalEgresos(PDO $pdo): float
{
    $stmt = $pdo->query('SELECT COALESCE(SUM(monto), 0) AS total FROM egresos');
    $row = $stmt->fetch();
    return (float) $row['total'];
}

/**
 * Genera un numero de ticket unico y legible.
 */
function generateTicketNumber(): string
{
    return 'TK-' . date('Ymd-His') . '-' . random_int(100, 999);
}

/**
 * Verifica si existe una sesion activa.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user']);
}

/**
 * Retorna el usuario autenticado o null.
 */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Exige autenticacion para acceder a una pagina.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /Drinks_house/modules/login.php');
        exit;
    }
}

/**
 * Exige un rol especifico (ej: admin).
 */
function requireRole(string $role): void
{
    requireLogin();

    $user = currentUser();
    if (($user['rol'] ?? '') !== $role) {
        http_response_code(403);
        echo 'No tienes permisos para acceder a este modulo.';
        exit;
    }
}

/**
 * Intenta autenticar usuario por email y password.
 */
function loginUser(PDO $pdo, string $email, string $password): bool
{
    $stmt = $pdo->prepare('SELECT id, nombre, email, rol, password_hash, activo FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !(bool) $user['activo']) {
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'nombre' => $user['nombre'],
        'email' => $user['email'],
        'rol' => $user['rol'],
    ];

    return true;
}

/**
 * Cierra sesion actual.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

/**
 * Retorna fechas de filtro con valores por defecto (mes actual).
 */
function getDateFilter(): array
{
    $today = date('Y-m-d');
    $firstDay = date('Y-m-01');

    $desde = $_GET['desde'] ?? $firstDay;
    $hasta = $_GET['hasta'] ?? $today;

    return [
        'desde' => $desde,
        'hasta' => $hasta,
    ];
}

/**
 * Retorna resumen financiero en rango de fechas.
 */
function getResumenByRange(PDO $pdo, string $desde, string $hasta): array
{
    $params = [':desde' => $desde . ' 00:00:00', ':hasta' => $hasta . ' 23:59:59'];

    $in = $pdo->prepare('SELECT COALESCE(SUM(monto),0) AS total FROM ingresos WHERE fecha BETWEEN :desde AND :hasta');
    $in->execute($params);
    $ingresos = (float) $in->fetch()['total'];

    $eg = $pdo->prepare('SELECT COALESCE(SUM(monto),0) AS total FROM egresos WHERE fecha BETWEEN :desde AND :hasta');
    $eg->execute($params);
    $egresos = (float) $eg->fetch()['total'];

    return [
        'ingresos' => $ingresos,
        'egresos' => $egresos,
        'ganancia' => $ingresos - $egresos,
    ];
}

/**
 * Escribe y descarga un CSV compatible con Excel.
 */
function downloadCsv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'wb');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, $headers);

    foreach ($rows as $row) {
        fputcsv($out, $row);
    }

    fclose($out);
    exit;
}

/**
 * Asegura que exista la columna chip_color en inventario.
 */
function ensureInventarioColorColumn(PDO $pdo): void
{
    static $done = false;

    if ($done) {
        return;
    }

    try {
        $pdo->exec("ALTER TABLE inventario ADD COLUMN IF NOT EXISTS chip_color VARCHAR(7) NOT NULL DEFAULT '#5b667a'");
    } catch (Throwable $e) {
        // Si no puede alterar tabla, la app sigue funcionando con color por defecto.
    }

    $done = true;
}

/**
 * Asegura tabla de clientes para ventas.
 */
function ensureClientesTable(PDO $pdo): void
{
    static $done = false;

    if ($done) {
        return;
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS clientes (
            id SERIAL PRIMARY KEY,
            nombre VARCHAR(120) NOT NULL UNIQUE,
            activo BOOLEAN NOT NULL DEFAULT TRUE,
            fecha_creacion TIMESTAMP NOT NULL DEFAULT NOW()
        )");

        $insDefault = $pdo->prepare('INSERT INTO clientes (nombre, activo) VALUES (:nombre, TRUE) ON CONFLICT (nombre) DO NOTHING');
        $insDefault->execute([':nombre' => 'Cliente general']);
    } catch (Throwable $e) {
        // Mantiene la app funcional si no hay permisos de migracion.
    }

    $done = true;
}

/**
 * Retorna lista de clientes activos.
 * @return array<int, array{id:int, nombre:string}>
 */
function getClientes(PDO $pdo): array
{
    ensureClientesTable($pdo);

    $stmt = $pdo->query("SELECT id, nombre FROM clientes WHERE activo = TRUE ORDER BY CASE WHEN LOWER(nombre) = 'cliente general' THEN 0 ELSE 1 END, nombre ASC");
    $rows = $stmt->fetchAll();

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
        ];
    }, $rows);
}

/**
 * Obtiene cliente actual de la venta (persistido en sesion).
 */
function getCurrentSaleClient(): string
{
    $cliente = trim((string) ($_SESSION['sale_cliente'] ?? 'Cliente general'));
    if ($cliente === '') {
        return 'Cliente general';
    }

    return mb_substr($cliente, 0, 120);
}

/**
 * Guarda cliente actual de la venta en sesion.
 */
function setCurrentSaleClient(string $cliente): void
{
    $cliente = trim($cliente);
    if ($cliente === '') {
        $cliente = 'Cliente general';
    }

    $_SESSION['sale_cliente'] = mb_substr($cliente, 0, 120);
}

/**
 * Selecciona cliente de venta por id.
 */
function setCurrentSaleClientById(PDO $pdo, int $clienteId): void
{
    ensureClientesTable($pdo);

    if ($clienteId <= 0) {
        setCurrentSaleClient('Cliente general');
        return;
    }

    $stmt = $pdo->prepare('SELECT nombre FROM clientes WHERE id = :id AND activo = TRUE LIMIT 1');
    $stmt->execute([':id' => $clienteId]);
    $row = $stmt->fetch();

    setCurrentSaleClient($row ? (string) $row['nombre'] : 'Cliente general');
}

/**
 * Crea (si no existe) y selecciona un cliente para la venta actual.
 */
function createAndSelectClient(PDO $pdo, string $nombre): void
{
    ensureClientesTable($pdo);

    $nombre = trim($nombre);
    if ($nombre === '') {
        return;
    }

    $nombre = mb_substr($nombre, 0, 120);

    $ins = $pdo->prepare('INSERT INTO clientes (nombre, activo) VALUES (:nombre, TRUE) ON CONFLICT (nombre) DO NOTHING');
    $ins->execute([':nombre' => $nombre]);

    setCurrentSaleClient($nombre);
}

/**
 * Retorna carrito en sesion.
 */
function getCart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    return $_SESSION['cart'];
}

/**
 * Guarda carrito en sesion.
 */
function setCart(array $cart): void
{
    $_SESSION['cart'] = $cart;
}

/**
 * Agrega una unidad de producto al carrito.
 */
function addToCart(int $productId): void
{
    $cart = getCart();
    $key = (string) $productId;

    if (!isset($cart[$key])) {
        $cart[$key] = 0;
    }

    $cart[$key]++;
    setCart($cart);
}

/**
 * Disminuye una unidad del carrito o lo elimina si llega a cero.
 */
function decreaseFromCart(int $productId): void
{
    $cart = getCart();
    $key = (string) $productId;

    if (!isset($cart[$key])) {
        return;
    }

    $cart[$key]--;
    if ($cart[$key] <= 0) {
        unset($cart[$key]);
    }

    setCart($cart);
}

/**
 * Elimina un producto completo del carrito.
 */
function removeFromCart(int $productId): void
{
    $cart = getCart();
    $key = (string) $productId;
    unset($cart[$key]);
    setCart($cart);
}

/**
 * Limpia todo el carrito actual.
 */
function clearCart(): void
{
    $_SESSION['cart'] = [];
}

/**
 * Retorna total de unidades en carrito.
 */
function getCartItemsCount(): int
{
    return array_sum(getCart());
}

/**
 * Asegura tablas de pedidos pendientes.
 */
function ensurePedidosTables(PDO $pdo): void
{
    static $done = false;

    if ($done) {
        return;
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos (
            id SERIAL PRIMARY KEY,
            numero_pedido VARCHAR(40) NOT NULL UNIQUE,
            cliente_nombre VARCHAR(120) NOT NULL DEFAULT 'Cliente general',
            total NUMERIC(12, 2) NOT NULL DEFAULT 0,
            estado VARCHAR(20) NOT NULL DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'finalizado', 'cancelado')),
            fecha_creacion TIMESTAMP NOT NULL DEFAULT NOW(),
            fecha_actualizacion TIMESTAMP NOT NULL DEFAULT NOW()
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pedido_detalles (
            id SERIAL PRIMARY KEY,
            pedido_id INT NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
            producto_id INT REFERENCES inventario(id) ON DELETE SET NULL,
            producto_nombre VARCHAR(150) NOT NULL,
            cantidad INT NOT NULL CHECK (cantidad > 0),
            precio_unitario NUMERIC(12, 2) NOT NULL CHECK (precio_unitario >= 0),
            subtotal NUMERIC(12, 2) NOT NULL CHECK (subtotal >= 0)
        )");
    } catch (Throwable $e) {
        // No interrumpimos la app si hay limitaciones de permisos.
    }

    $done = true;
}

/**
 * Cuenta pedidos pendientes.
 */
function getPendingPedidosCount(PDO $pdo): int
{
    ensurePedidosTables($pdo);

    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM pedidos WHERE estado = 'pendiente'");
    $row = $stmt->fetch();
    return (int) ($row['total'] ?? 0);
}

/**
 * Genera numero de pedido.
 */
function generatePedidoNumber(): string
{
    return 'PD-' . date('Ymd-His') . '-' . random_int(100, 999);
}

/**
 * Finaliza una venta: crea ticket, descuenta stock e ingresa movimiento.
 * @param array<int, array<string, mixed>> $detalles
 */
function finalizeSale(PDO $pdo, array $detalles, string $cliente = 'Cliente general'): int
{
    if (count($detalles) === 0) {
        throw new RuntimeException('No hay items para finalizar.');
    }

    $total = 0.0;
    foreach ($detalles as $d) {
        $cantidad = (int) ($d['cantidad'] ?? 0);
        $precio = (float) ($d['precio_unitario'] ?? 0);

        if ($cantidad <= 0 || $precio < 0) {
            throw new RuntimeException('Hay items invalidos en la venta.');
        }

        $total += $cantidad * $precio;
    }

    $numeroTicket = generateTicketNumber();
    $startedTransaction = !$pdo->inTransaction();

    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmtTicket = $pdo->prepare('INSERT INTO tickets (numero_ticket, cliente_nombre, total) VALUES (:numero, :cliente, :total) RETURNING id');
        $stmtTicket->execute([
            ':numero' => $numeroTicket,
            ':cliente' => $cliente,
            ':total' => $total,
        ]);
        $ticketId = (int) $stmtTicket->fetchColumn();

        $stmtDetalle = $pdo->prepare('INSERT INTO ticket_detalles (ticket_id, producto, cantidad, precio_unitario, subtotal) VALUES (:ticket_id, :producto, :cantidad, :precio_unitario, :subtotal)');

        foreach ($detalles as $d) {
            $productoNombre = trim((string) ($d['producto'] ?? ''));
            $productoId = (int) ($d['producto_id'] ?? 0);
            $cantidad = (int) $d['cantidad'];
            $precio = (float) $d['precio_unitario'];
            $subtotal = $cantidad * $precio;

            $stmtDetalle->execute([
                ':ticket_id' => $ticketId,
                ':producto' => $productoNombre,
                ':cantidad' => $cantidad,
                ':precio_unitario' => $precio,
                ':subtotal' => $subtotal,
            ]);

            if ($productoId > 0) {
                $stockStmt = $pdo->prepare('SELECT id, stock_actual FROM inventario WHERE id = :id FOR UPDATE');
                $stockStmt->execute([':id' => $productoId]);
            } else {
                $stockStmt = $pdo->prepare('SELECT id, stock_actual FROM inventario WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1 FOR UPDATE');
                $stockStmt->execute([':nombre' => $productoNombre]);
            }

            $inv = $stockStmt->fetch();
            if (!$inv) {
                throw new RuntimeException('Producto no encontrado en inventario: ' . $productoNombre);
            }

            $stockActual = (float) $inv['stock_actual'];
            // Permite vender aun con stock bajo/cero, sin dejar valores negativos.
            $nuevoStock = max(0, $stockActual - $cantidad);

            $upd = $pdo->prepare('UPDATE inventario SET stock_actual = :stock, fecha_actualizacion = NOW() WHERE id = :id');
            $upd->execute([
                ':stock' => $nuevoStock,
                ':id' => (int) $inv['id'],
            ]);

            $mov = $pdo->prepare('INSERT INTO inventario_movimientos (inventario_id, tipo, cantidad, motivo) VALUES (:inventario_id, :tipo, :cantidad, :motivo)');
            $mov->execute([
                ':inventario_id' => (int) $inv['id'],
                ':tipo' => 'salida',
                ':cantidad' => $cantidad,
                ':motivo' => $stockActual < $cantidad
                    ? 'Venta sin stock suficiente en ticket ' . $numeroTicket
                    : 'Venta en ticket ' . $numeroTicket,
            ]);
        }

        $stmtIngreso = $pdo->prepare('INSERT INTO ingresos (categoria, descripcion, monto) VALUES (:categoria, :descripcion, :monto)');
        $stmtIngreso->execute([
            ':categoria' => 'Venta ticket',
            ':descripcion' => 'Ticket ' . $numeroTicket . ' - Cliente: ' . $cliente,
            ':monto' => $total,
        ]);

        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->commit();
        }
        return $ticketId;
    } catch (Throwable $e) {
        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Asegura columnas de estado para tickets ya existentes.
 */
function ensureTicketsStatusColumns(PDO $pdo): void
{
    static $done = false;

    if ($done) {
        return;
    }

    try {
        $pdo->exec("ALTER TABLE tickets ADD COLUMN IF NOT EXISTS estado VARCHAR(20) NOT NULL DEFAULT 'emitido'");
        $pdo->exec('ALTER TABLE tickets ADD COLUMN IF NOT EXISTS fecha_cancelacion TIMESTAMP NULL');
        $pdo->exec('ALTER TABLE tickets ADD COLUMN IF NOT EXISTS motivo_cancelacion VARCHAR(255) NULL');
    } catch (Throwable $e) {
        // Si no se puede migrar automaticamente, se mantiene compatibilidad parcial.
    }

    $done = true;
}

/**
 * Cancela una venta y revierte stock, registrando egreso por anulacion.
 */
function cancelTicketSale(PDO $pdo, int $ticketId, string $motivo, string $usuario): void
{
    ensureTicketsStatusColumns($pdo);

    $startedTransaction = !$pdo->inTransaction();
    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $st = $pdo->prepare('SELECT id, numero_ticket, cliente_nombre, total, estado FROM tickets WHERE id = :id FOR UPDATE');
        $st->execute([':id' => $ticketId]);
        $ticket = $st->fetch();

        if (!$ticket) {
            throw new RuntimeException('La transaccion no existe.');
        }

        if (($ticket['estado'] ?? 'emitido') === 'cancelado') {
            throw new RuntimeException('La transaccion ya fue cancelada.');
        }

        $det = $pdo->prepare('SELECT producto, cantidad FROM ticket_detalles WHERE ticket_id = :ticket_id ORDER BY id ASC');
        $det->execute([':ticket_id' => $ticketId]);
        $items = $det->fetchAll();

        foreach ($items as $item) {
            $producto = (string) $item['producto'];
            $cantidad = (float) $item['cantidad'];

            $invSel = $pdo->prepare('SELECT id, stock_actual FROM inventario WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1 FOR UPDATE');
            $invSel->execute([':nombre' => $producto]);
            $inv = $invSel->fetch();

            if (!$inv) {
                continue;
            }

            $nuevoStock = (float) $inv['stock_actual'] + $cantidad;

            $upd = $pdo->prepare('UPDATE inventario SET stock_actual = :stock, fecha_actualizacion = NOW() WHERE id = :id');
            $upd->execute([
                ':stock' => $nuevoStock,
                ':id' => (int) $inv['id'],
            ]);

            $mov = $pdo->prepare('INSERT INTO inventario_movimientos (inventario_id, tipo, cantidad, motivo) VALUES (:inventario_id, :tipo, :cantidad, :motivo)');
            $mov->execute([
                ':inventario_id' => (int) $inv['id'],
                ':tipo' => 'entrada',
                ':cantidad' => $cantidad,
                ':motivo' => 'Anulacion ticket ' . $ticket['numero_ticket'],
            ]);
        }

        $upTicket = $pdo->prepare("UPDATE tickets SET estado = 'cancelado', fecha_cancelacion = NOW(), motivo_cancelacion = :motivo WHERE id = :id");
        $upTicket->execute([
            ':motivo' => trim($motivo) !== '' ? trim($motivo) : 'Sin motivo',
            ':id' => $ticketId,
        ]);

        $eg = $pdo->prepare('INSERT INTO egresos (categoria, descripcion, monto) VALUES (:categoria, :descripcion, :monto)');
        $eg->execute([
            ':categoria' => 'Anulacion venta',
            ':descripcion' => 'Anulacion ticket ' . $ticket['numero_ticket'] . ' por ' . $usuario . '. Motivo: ' . (trim($motivo) !== '' ? trim($motivo) : 'Sin motivo'),
            ':monto' => (float) $ticket['total'],
        ]);

        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
