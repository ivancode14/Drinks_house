<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$ticketId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT id, numero_ticket, cliente_nombre, total, fecha FROM tickets WHERE id = :id');
$stmt->execute([':id' => $ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    echo 'Ticket no encontrado';
    exit;
}

$stmtDetail = $pdo->prepare('SELECT producto, cantidad, precio_unitario, subtotal FROM ticket_detalles WHERE ticket_id = :ticket_id ORDER BY id ASC');
$stmtDetail->execute([':ticket_id' => $ticketId]);
$details = $stmtDetail->fetchAll();

$totalItems = count($details);
$totalQty = 0;
foreach ($details as $item) {
    $totalQty += (int) $item['cantidad'];
}

$cashRaw = preg_replace('/[^0-9]/', '', (string) ($_GET['cash'] ?? '')) ?? '';
$cashValue = $cashRaw === '' ? (float) $ticket['total'] : (float) $cashRaw;

$pageTitle = 'Venta Finalizada | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="recibo-page">
    <header class="recibo-topbar">
        <a href="/Drinks_house/modules/ingresos.php" class="recibo-close">&times;</a>
        <span>Editar mi recibo</span>
    </header>

    <article class="recibo-card">
        <div class="recibo-head">
            <h1>Drinks House Burgers</h1>
            <h2>RECIBO#<?php echo (int) $ticket['id']; ?></h2>
        </div>

        <p class="recibo-client">Cliente: <?php echo htmlspecialchars((string) $ticket['cliente_nombre'], ENT_QUOTES, 'UTF-8'); ?></p>

        <p class="recibo-count"><?php echo $totalItems; ?> items (Ctd.: <?php echo $totalQty; ?>)</p>

        <div class="recibo-line"></div>

        <div class="recibo-list">
            <?php foreach ($details as $item): ?>
                <div class="recibo-item">
                    <div class="recibo-item-left">
                        <p><?php echo (int) $item['cantidad']; ?>x</p>
                        <div>
                            <strong><?php echo htmlspecialchars((string) $item['producto'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span><?php echo guarani((float) $item['precio_unitario']); ?></span>
                        </div>
                    </div>
                    <strong class="recibo-item-subtotal"><?php echo guarani((float) $item['subtotal']); ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="recibo-total">
            <p><strong>Total: <?php echo guarani((float) $ticket['total']); ?></strong></p>
            <p>Efectivo: <?php echo guarani($cashValue); ?></p>
        </div>

        <div class="recibo-footer-date"><?php echo date('d \d\e F \d\e Y H:i', strtotime((string) $ticket['fecha'])); ?></div>
    </article>

    <nav class="recibo-actions no-print">
        <button type="button" class="recibo-action" disabled>PDF</button>
        <button type="button" class="recibo-action" disabled>Email</button>
        <button type="button" class="recibo-action" onclick="window.open('/Drinks_house/modules/imprimir_ticket.php?id=<?php echo (int) $ticket['id']; ?>', '_blank');">Imprimir</button>
        <button type="button" class="recibo-action" id="shareReciboBtn">Compartir</button>
    </nav>
</section>

<script>
(function () {
    const shareBtn = document.getElementById('shareReciboBtn');
    if (!shareBtn) {
        return;
    }

    shareBtn.addEventListener('click', async function () {
        const shareData = {
            title: 'Ticket Drinks House',
            text: 'Ticket <?php echo htmlspecialchars((string) $ticket['numero_ticket'], ENT_QUOTES, 'UTF-8'); ?> - Total <?php echo guarani((float) $ticket['total']); ?>',
            url: window.location.href
        };

        if (navigator.share) {
            try {
                await navigator.share(shareData);
            } catch (e) {
                // Usuario cancelo compartir.
            }
            return;
        }

        try {
            await navigator.clipboard.writeText(window.location.href);
            alert('Enlace copiado al portapapeles.');
        } catch (e) {
            alert('No se pudo compartir desde este navegador.');
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
