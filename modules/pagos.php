<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensurePedidosTables($pdo);
ensureClientesTable($pdo);

$cart = getCart();
$error = null;
$total = 0.0;
$totalItems = 0;
$rows = [];
$clienteVenta = getCurrentSaleClient();
$step = ($_GET['step'] ?? 'resumen') === 'cobro' ? 'cobro' : 'resumen';

if (count($cart) > 0) {
    $ids = array_map('intval', array_keys($cart));
    if (count($ids) > 0) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, nombre, costo_unitario, stock_actual FROM inventario WHERE id IN ($ph)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll();

        $map = [];
        foreach ($products as $p) {
            $map[(string) $p['id']] = $p;
        }

        foreach ($cart as $id => $qty) {
            if (!isset($map[$id])) {
                continue;
            }

            $p = $map[$id];
            $qty = (int) $qty;
            $price = (float) $p['costo_unitario'];
            $subtotal = $qty * $price;
            $rows[] = [
                'producto_id' => (int) $p['id'],
                'producto' => (string) $p['nombre'],
                'cantidad' => $qty,
                'precio_unitario' => $price,
                'subtotal' => $subtotal,
            ];
            $total += $subtotal;
            $totalItems += $qty;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (count($rows) === 0) {
        $error = 'No hay items en el carrito.';
    } elseif ($action === 'guardar_pedido') {
        try {
            $pdo->beginTransaction();

            $numeroPedido = generatePedidoNumber();
            $ins = $pdo->prepare("INSERT INTO pedidos (numero_pedido, cliente_nombre, total, estado) VALUES (:numero, :cliente, :total, 'pendiente') RETURNING id");
            $ins->execute([
                ':numero' => $numeroPedido,
                ':cliente' => $clienteVenta,
                ':total' => $total,
            ]);
            $pedidoId = (int) $ins->fetchColumn();

            $det = $pdo->prepare('INSERT INTO pedido_detalles (pedido_id, producto_id, producto_nombre, cantidad, precio_unitario, subtotal) VALUES (:pedido_id, :producto_id, :producto_nombre, :cantidad, :precio_unitario, :subtotal)');
            foreach ($rows as $r) {
                $det->execute([
                    ':pedido_id' => $pedidoId,
                    ':producto_id' => $r['producto_id'],
                    ':producto_nombre' => $r['producto'],
                    ':cantidad' => $r['cantidad'],
                    ':precio_unitario' => $r['precio_unitario'],
                    ':subtotal' => $r['subtotal'],
                ]);
            }

            $pdo->commit();
            clearCart();
            header('Location: /Drinks_house/modules/pedidos.php?saved=1');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'No se pudo guardar el pedido.';
        }
    } elseif ($action === 'finalizar') {
        $step = 'cobro';
        $montoRaw = (string) ($_POST['monto_recibido'] ?? '0');
        $montoRaw = preg_replace('/[^0-9]/', '', $montoRaw) ?? '0';
        $montoRecibido = (float) $montoRaw;

        if ($montoRecibido < $total) {
            $error = 'El valor recibido debe ser igual o mayor al total.';
        } else {
            try {
                $ticketId = finalizeSale($pdo, $rows, $clienteVenta);
                clearCart();
                header('Location: /Drinks_house/modules/venta_finalizada.php?id=' . $ticketId . '&cash=' . $montoRaw);
                exit;
            } catch (Throwable $e) {
                $error = 'No se pudo finalizar la venta: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Pagos | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pagos-page">
    <header class="pagos-head">
        <?php if ($step === 'cobro'): ?>
            <a href="/Drinks_house/modules/pagos.php" class="new-product-back">&larr;</a>
            <h1>Pagos: Efectivo</h1>
        <?php else: ?>
            <a href="/Drinks_house/modules/carrito.php" class="new-product-back">&larr;</a>
            <h1>Pagos</h1>
        <?php endif; ?>
        <span class="vender-add">+</span>
    </header>

    <?php if ($error): ?>
        <div class="alert alert-danger m-3"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if ($step === 'cobro'): ?>
        <div class="pagos-total-wrap pagos-cobro-wrap">
            <p class="pagos-current-client">Cliente: <?php echo htmlspecialchars($clienteVenta, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="pagos-cobro-label">VALOR RECIBIDO</p>
            <p class="pagos-cobro-amount"><span>Gs</span> <strong id="cashDisplay"><?php echo number_format($total, 0, ',', '.'); ?></strong><em>|</em></p>
        </div>

        <form method="post" id="cashForm" class="pagos-cobro-form">
            <input type="hidden" name="action" value="finalizar">
            <input type="hidden" name="monto_recibido" id="cashInput" value="<?php echo (string) (int) round($total); ?>">

            <div class="pagos-keypad">
                <?php foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $num): ?>
                    <button type="button" class="pagos-key" data-key="<?php echo $num; ?>"><?php echo $num; ?></button>
                <?php endforeach; ?>
                <button type="button" class="pagos-key pagos-key-empty" aria-hidden="true"></button>
                <button type="button" class="pagos-key" data-key="0">0</button>
                <button type="button" class="pagos-key" data-action="backspace">⌫</button>
            </div>

            <button class="btn pagos-next pagos-final-btn" <?php echo $totalItems === 0 ? 'disabled' : ''; ?>>Finalizar <?php echo guarani($total); ?></button>
        </form>
    <?php else: ?>
        <div class="pagos-total-wrap">
            <div>
                <p class="pagos-current-client">Cliente: <?php echo htmlspecialchars($clienteVenta, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="pagos-total"><?php echo guarani($total); ?></p>
            </div>
        </div>

        <div class="pagos-buttons">
            <form method="post">
                <input type="hidden" name="action" value="guardar_pedido">
                <button class="btn pagos-save" <?php echo $totalItems === 0 ? 'disabled' : ''; ?>>Guardar pedido</button>
            </form>

            <a class="btn pagos-next <?php echo $totalItems === 0 ? 'disabled' : ''; ?>" href="<?php echo $totalItems === 0 ? '#' : '/Drinks_house/modules/pagos.php?step=cobro'; ?>">Avanzar <span>&rsaquo;</span></a>
        </div>
    <?php endif; ?>
</section>

<?php if ($step === 'cobro'): ?>
<script>
(function () {
    const display = document.getElementById('cashDisplay');
    const input = document.getElementById('cashInput');
    const keys = document.querySelectorAll('.pagos-key');

    if (!display || !input || keys.length === 0) {
        return;
    }

    let raw = input.value.replace(/\D/g, '') || '0';

    const formatGs = function (digits) {
        const number = parseInt(digits, 10) || 0;
        return number.toLocaleString('es-PY');
    };

    const render = function () {
        display.textContent = formatGs(raw);
        input.value = raw;
    };

    keys.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = btn.getAttribute('data-key');
            const action = btn.getAttribute('data-action');

            if (action === 'backspace') {
                raw = raw.length > 1 ? raw.slice(0, -1) : '0';
                render();
                return;
            }

            if (!key) {
                return;
            }

            raw = raw === '0' ? key : (raw + key);
            if (raw.length > 11) {
                raw = raw.slice(0, 11);
            }
            render();
        });
    });

    render();
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
