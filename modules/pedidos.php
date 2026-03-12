<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensurePedidosTables($pdo);

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pedidoId = (int) ($_POST['pedido_id'] ?? 0);

    if ($pedidoId > 0 && $action === 'finalizar') {
        try {
            $pdo->beginTransaction();

            $pstmt = $pdo->prepare("SELECT id, estado, cliente_nombre FROM pedidos WHERE id = :id FOR UPDATE");
            $pstmt->execute([':id' => $pedidoId]);
            $pedido = $pstmt->fetch();

            if (!$pedido || $pedido['estado'] !== 'pendiente') {
                throw new RuntimeException('Pedido no disponible para finalizar.');
            }

            $dstmt = $pdo->prepare('SELECT producto_id, producto_nombre AS producto, cantidad, precio_unitario FROM pedido_detalles WHERE pedido_id = :pedido_id ORDER BY id ASC');
            $dstmt->execute([':pedido_id' => $pedidoId]);
            $detalles = $dstmt->fetchAll();

            if (count($detalles) === 0) {
                throw new RuntimeException('El pedido no tiene items.');
            }

            $clientePedido = trim((string) ($pedido['cliente_nombre'] ?? 'Cliente general'));
            if ($clientePedido === '') {
                $clientePedido = 'Cliente general';
            }

            $ticketId = finalizeSale($pdo, $detalles, $clientePedido);

            $up = $pdo->prepare("UPDATE pedidos SET estado = 'finalizado', fecha_actualizacion = NOW() WHERE id = :id");
            $up->execute([':id' => $pedidoId]);

            $pdo->commit();

            header('Location: /Drinks_house/modules/venta_finalizada.php?id=' . $ticketId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'No se pudo finalizar el pedido: ' . $e->getMessage();
        }
    }

    if ($pedidoId > 0 && $action === 'cancelar') {
        $up = $pdo->prepare("UPDATE pedidos SET estado = 'cancelado', fecha_actualizacion = NOW() WHERE id = :id AND estado = 'pendiente'");
        $up->execute([':id' => $pedidoId]);
        header('Location: /Drinks_house/modules/pedidos.php?canceled=1');
        exit;
    }
}

$stmt = $pdo->query("SELECT id, numero_pedido, cliente_nombre, total, estado, fecha_creacion FROM pedidos WHERE estado = 'pendiente' ORDER BY fecha_creacion DESC");
$pedidos = $stmt->fetchAll();

$pageTitle = 'Pedidos | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pedidos-page">
    <header class="pedidos-head">
        <h1>Pedidos pendientes</h1>
        <span class="badge text-bg-secondary"><?php echo count($pedidos); ?></span>
    </header>

    <?php if (isset($_GET['saved'])): ?>
        <div class="alert alert-success m-3 mb-0">Pedido guardado correctamente.</div>
    <?php endif; ?>
    <?php if (isset($_GET['canceled'])): ?>
        <div class="alert alert-warning m-3 mb-0">Pedido cancelado.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger m-3 mb-0"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="pedidos-list">
        <?php foreach ($pedidos as $p): ?>
            <article class="pedido-card">
                <div>
                    <h2><?php echo htmlspecialchars((string) $p['numero_pedido'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p><?php echo htmlspecialchars((string) $p['fecha_creacion'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <div class="pedido-total"><?php echo guarani((float) $p['total']); ?></div>
                <div class="pedido-actions">
                    <form method="post">
                        <input type="hidden" name="action" value="finalizar">
                        <input type="hidden" name="pedido_id" value="<?php echo (int) $p['id']; ?>">
                        <button class="btn btn-success btn-sm">Finalizar</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="action" value="cancelar">
                        <input type="hidden" name="pedido_id" value="<?php echo (int) $p['id']; ?>">
                        <button class="btn btn-outline-danger btn-sm">Cancelar</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>

        <?php if (count($pedidos) === 0): ?>
            <div class="pedidos-empty">No hay pedidos pendientes.</div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
