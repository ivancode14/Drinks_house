<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$ticketId = (int) ($_GET['id'] ?? 0);
$paperFromGet = (string) ($_GET['paper'] ?? '');
if ($paperFromGet === '58' || $paperFromGet === '80') {
    $_SESSION['ticket_paper'] = $paperFromGet;
}

$paper = (string) ($_SESSION['ticket_paper'] ?? '80');
$paper = $paper === '58' ? '58' : '80';
$autoPrint = isset($_GET['autoprint']) && $_GET['autoprint'] === '1';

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

$pageTitle = 'Imprimir Ticket | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-3 no-print ticket-toolbar d-flex flex-wrap gap-2 align-items-center">
    <a href="/Drinks_house/modules/ingresos.php" class="btn btn-outline-secondary">Nueva venta</a>
    <a href="/Drinks_house/modules/imprimir_ticket.php?id=<?php echo (int) $ticketId; ?>&paper=80" class="btn btn-sm <?php echo $paper === '80' ? 'btn-dark' : 'btn-outline-dark'; ?>">80mm</a>
    <a href="/Drinks_house/modules/imprimir_ticket.php?id=<?php echo (int) $ticketId; ?>&paper=58" class="btn btn-sm <?php echo $paper === '58' ? 'btn-dark' : 'btn-outline-dark'; ?>">58mm</a>
    <a href="/Drinks_house/modules/imprimir_ticket.php?id=<?php echo (int) $ticketId; ?>&paper=<?php echo htmlspecialchars($paper, ENT_QUOTES, 'UTF-8'); ?>&autoprint=1" class="btn btn-outline-primary">Autoimprimir</a>
    <button class="btn btn-dark" onclick="window.print()">Imprimir</button>
    <small class="text-muted ms-1">Predeterminado: <?php echo htmlspecialchars($paper, ENT_QUOTES, 'UTF-8'); ?>mm</small>
</div>

<div class="ticket-paper ticket-thermal-<?php echo htmlspecialchars($paper, ENT_QUOTES, 'UTF-8'); ?>">
    <h1 class="h6 text-center mb-1">DRINKS HOUSE BURGERS</h1>
    <p class="text-center mb-3">Comidas rapidas y tragos</p>

    <p class="mb-1"><strong>Ticket:</strong> <?php echo htmlspecialchars($ticket['numero_ticket'], ENT_QUOTES, 'UTF-8'); ?></p>
    <p class="mb-1"><strong>Fecha:</strong> <?php echo htmlspecialchars($ticket['fecha'], ENT_QUOTES, 'UTF-8'); ?></p>
    <p class="mb-3"><strong>Cliente:</strong> <?php echo htmlspecialchars($ticket['cliente_nombre'], ENT_QUOTES, 'UTF-8'); ?></p>

    <table class="table table-sm">
        <thead>
        <tr>
            <th>Item</th>
            <th class="text-center">Cant</th>
            <th class="text-end">Subt.</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($details as $item): ?>
            <tr>
                <td>
                    <?php echo htmlspecialchars($item['producto'], ENT_QUOTES, 'UTF-8'); ?><br>
                    <small><?php echo money((float) $item['precio_unitario']); ?> c/u</small>
                </td>
                <td class="text-center"><?php echo (int) $item['cantidad']; ?></td>
                <td class="text-end"><?php echo money((float) $item['subtotal']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <hr>
    <p class="text-end mb-0"><strong>Total: <?php echo money((float) $ticket['total']); ?></strong></p>
    <p class="text-center mt-3 mb-0">Gracias por su compra</p>
</div>

<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', function () {
    setTimeout(function () {
        window.print();
    }, 200);
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
