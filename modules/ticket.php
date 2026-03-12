<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$error = null;
$clienteDefault = getCurrentSaleClient();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente = trim($_POST['cliente'] ?? 'Cliente general');
    $productos = $_POST['producto'] ?? [];
    $cantidades = $_POST['cantidad'] ?? [];
    $precios = $_POST['precio'] ?? [];

    $detalles = [];
    $total = 0.0;

    foreach ($productos as $i => $producto) {
        $producto = trim((string) $producto);
        $cantidad = (int) ($cantidades[$i] ?? 0);
        $precio = (float) ($precios[$i] ?? 0);

        // Ignora filas incompletas para evitar guardar basura.
        if ($producto === '' || $cantidad <= 0 || $precio < 0) {
            continue;
        }

        $subtotal = $cantidad * $precio;
        $total += $subtotal;

        $detalles[] = [
            'producto' => $producto,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => $subtotal,
        ];
    }

    if (count($detalles) === 0) {
        $error = 'Debes agregar al menos un producto valido.';
    } else {
        $numeroTicket = generateTicketNumber();

        try {
            $pdo->beginTransaction();

            $stmtTicket = $pdo->prepare('INSERT INTO tickets (numero_ticket, cliente_nombre, total) VALUES (:numero, :cliente, :total) RETURNING id');
            $stmtTicket->execute([
                ':numero' => $numeroTicket,
                ':cliente' => $cliente,
                ':total' => $total,
            ]);
            $ticketId = (int) $stmtTicket->fetchColumn();

            $stmtDetalle = $pdo->prepare('INSERT INTO ticket_detalles (ticket_id, producto, cantidad, precio_unitario, subtotal) VALUES (:ticket_id, :producto, :cantidad, :precio_unitario, :subtotal)');
            foreach ($detalles as $d) {
                $stmtDetalle->execute([
                    ':ticket_id' => $ticketId,
                    ':producto' => $d['producto'],
                    ':cantidad' => $d['cantidad'],
                    ':precio_unitario' => $d['precio_unitario'],
                    ':subtotal' => $d['subtotal'],
                ]);

                // Si el producto existe en inventario, descuenta stock automaticamente.
                $stmtStock = $pdo->prepare('SELECT id, stock_actual FROM inventario WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1');
                $stmtStock->execute([':nombre' => $d['producto']]);
                $inv = $stmtStock->fetch();

                if ($inv) {
                    $nuevoStock = max(0, (float) $inv['stock_actual'] - (float) $d['cantidad']);

                    $upd = $pdo->prepare('UPDATE inventario SET stock_actual = :stock, fecha_actualizacion = NOW() WHERE id = :id');
                    $upd->execute([':stock' => $nuevoStock, ':id' => (int) $inv['id']]);

                    $mov = $pdo->prepare('INSERT INTO inventario_movimientos (inventario_id, tipo, cantidad, motivo) VALUES (:inventario_id, :tipo, :cantidad, :motivo)');
                    $mov->execute([
                        ':inventario_id' => (int) $inv['id'],
                        ':tipo' => 'salida',
                        ':cantidad' => (float) $d['cantidad'],
                        ':motivo' => 'Venta en ticket ' . $numeroTicket,
                    ]);
                }
            }

            // Cada ticket impacta como ingreso para el resumen financiero.
            $stmtIngreso = $pdo->prepare('INSERT INTO ingresos (categoria, descripcion, monto) VALUES (:categoria, :descripcion, :monto)');
            $stmtIngreso->execute([
                ':categoria' => 'Venta ticket',
                ':descripcion' => 'Ticket ' . $numeroTicket . ' - Cliente: ' . $cliente,
                ':monto' => $total,
            ]);

            $pdo->commit();

            header('Location: imprimir_ticket.php?id=' . $ticketId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'No se pudo guardar el ticket: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Generar Ticket | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="h5 mb-3">Generar ticket de venta</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Nombre del cliente</label>
                    <input type="text" name="cliente" class="form-control" placeholder="Cliente general" value="<?php echo htmlspecialchars($clienteDefault, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>

            <p class="fw-semibold mb-2">Productos</p>
            <?php for ($i = 0; $i < 5; $i++): ?>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <input type="text" name="producto[]" class="form-control" placeholder="Producto (ej: Burger clasica)">
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="cantidad[]" class="form-control" min="1" placeholder="Cantidad">
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="precio[]" class="form-control" min="0" step="0.01" placeholder="Precio">
                    </div>
                </div>
            <?php endfor; ?>

            <button class="btn btn-primary">Guardar e imprimir ticket</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
