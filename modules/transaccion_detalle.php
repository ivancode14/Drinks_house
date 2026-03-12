<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureTicketsStatusColumns($pdo);

$ticketId = (int) ($_GET['id'] ?? $_POST['ticket_id'] ?? 0);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancelar') {
    $motivo = trim((string) ($_POST['motivo'] ?? 'Error de carga'));

    try {
        $user = currentUser();
        cancelTicketSale($pdo, $ticketId, $motivo, (string) ($user['nombre'] ?? 'sistema'));
        header('Location: /Drinks_house/modules/transaccion_detalle.php?id=' . $ticketId . '&canceled=1');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$st = $pdo->prepare("SELECT id, numero_ticket, cliente_nombre, total, fecha, COALESCE(estado, 'emitido') AS estado, motivo_cancelacion FROM tickets WHERE id = :id LIMIT 1");
$st->execute([':id' => $ticketId]);
$ticket = $st->fetch();

if (!$ticket) {
    http_response_code(404);
    echo 'Transaccion no encontrada';
    exit;
}

$det = $pdo->prepare('SELECT producto, cantidad, precio_unitario, subtotal FROM ticket_detalles WHERE ticket_id = :ticket_id ORDER BY id ASC');
$det->execute([':ticket_id' => $ticketId]);
$items = $det->fetchAll();

$pageTitle = 'Detalle Transaccion | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="trx-detail-page">
    <header class="trx-detail-head">
        <a href="/Drinks_house/modules/transacciones.php" class="trx-back">&larr;</a>
        <h1><?php echo date('d/m/Y', strtotime((string) $ticket['fecha'])); ?> a las <?php echo date('H:i', strtotime((string) $ticket['fecha'])); ?></h1>
        <a class="trx-share" href="/Drinks_house/modules/imprimir_ticket.php?id=<?php echo (int) $ticket['id']; ?>" target="_blank">&#8635;</a>
    </header>

    <?php if ($error): ?>
        <div class="alert alert-danger m-3"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['canceled'])): ?>
        <div class="alert alert-warning m-3">Venta cancelada correctamente.</div>
    <?php endif; ?>

    <div class="trx-detail-total-box <?php echo (string) $ticket['estado'] === 'cancelado' ? 'is-canceled' : ''; ?>">
        <div>
            <p class="trx-detail-total"><?php echo guarani((float) $ticket['total']); ?></p>
            <span class="trx-detail-method">Efectivo</span>
        </div>
        <div class="trx-detail-side">
            <strong>#<?php echo (int) $ticket['id']; ?></strong>
            <p><?php echo htmlspecialchars((string) $ticket['cliente_nombre'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php if ((string) $ticket['estado'] === 'cancelado'): ?>
                <small>Cancelada</small>
            <?php endif; ?>
        </div>
    </div>

    <nav class="trx-tabs">
        <button type="button" class="active" data-tab="items">Items</button>
        <button type="button" data-tab="detalles">Detalles</button>
        <button type="button" data-tab="cliente">Cliente</button>
    </nav>

    <div class="trx-tab-panel is-active" data-panel="items">
        <?php foreach ($items as $item): ?>
            <article class="trx-detail-item">
                <div>
                    <strong><?php echo (int) $item['cantidad']; ?> x</strong>
                    <span><?php echo htmlspecialchars((string) $item['producto'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <p><?php echo guarani((float) $item['subtotal']); ?></p>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="trx-tab-panel" data-panel="detalles">
        <p><strong>Numero:</strong> <?php echo htmlspecialchars((string) $ticket['numero_ticket'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Fecha:</strong> <?php echo htmlspecialchars((string) $ticket['fecha'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Estado:</strong> <?php echo htmlspecialchars((string) $ticket['estado'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ((string) $ticket['estado'] === 'cancelado'): ?>
            <p><strong>Motivo:</strong> <?php echo htmlspecialchars((string) $ticket['motivo_cancelacion'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </div>

    <div class="trx-tab-panel" data-panel="cliente">
        <p><?php echo htmlspecialchars((string) $ticket['cliente_nombre'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>

    <footer class="trx-detail-actions no-print">
        <a class="btn btn-outline-secondary" href="/Drinks_house/modules/imprimir_ticket.php?id=<?php echo (int) $ticket['id']; ?>" target="_blank">Volver a imprimir</a>
        <?php if ((string) $ticket['estado'] !== 'cancelado'): ?>
            <button type="button" class="btn btn-outline-danger js-open-cancel-modal">Cancelar venta</button>
        <?php else: ?>
            <button type="button" class="btn btn-outline-secondary" disabled>Venta cancelada</button>
        <?php endif; ?>
    </footer>
</section>

<div class="confirm-modal" id="cancelVentaModal" aria-hidden="true">
    <div class="confirm-modal__backdrop" data-close-cancel-modal></div>
    <div class="confirm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cancelVentaTitle">
        <h3 id="cancelVentaTitle" class="confirm-modal__title">Cancelar venta</h3>
        <p class="confirm-modal__text">Esta accion devolvera stock y registrara un egreso de anulacion.</p>

        <form method="post">
            <input type="hidden" name="action" value="cancelar">
            <input type="hidden" name="ticket_id" value="<?php echo (int) $ticket['id']; ?>">
            <div class="mb-2">
                <label class="form-label">Motivo (opcional)</label>
                <input class="form-control" name="motivo" maxlength="120" placeholder="Error de carga">
            </div>
            <div class="confirm-modal__actions">
                <button type="button" class="btn btn-outline-secondary" data-close-cancel-modal>No cancelar</button>
                <button type="submit" class="btn btn-danger">Si, cancelar venta</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const tabButtons = document.querySelectorAll('.trx-tabs [data-tab]');
    const panels = document.querySelectorAll('.trx-tab-panel[data-panel]');

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tab = btn.getAttribute('data-tab');

            tabButtons.forEach(function (b) { b.classList.remove('active'); });
            panels.forEach(function (p) { p.classList.remove('is-active'); });

            btn.classList.add('active');
            const panel = document.querySelector('.trx-tab-panel[data-panel="' + tab + '"]');
            if (panel) panel.classList.add('is-active');
        });
    });

    const modal = document.getElementById('cancelVentaModal');
    const openBtn = document.querySelector('.js-open-cancel-modal');
    if (!modal || !openBtn) return;

    const closeButtons = modal.querySelectorAll('[data-close-cancel-modal]');

    function openModal() {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    openBtn.addEventListener('click', openModal);
    closeButtons.forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
