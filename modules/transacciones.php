<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureTicketsStatusColumns($pdo);

$q = trim((string) ($_GET['q'] ?? ''));
$rango = (string) ($_GET['rango'] ?? '30');
if (!in_array($rango, ['hoy', '7', '30'], true)) {
    $rango = '30';
}

$estado = (string) ($_GET['estado'] ?? 'todas');
if (!in_array($estado, ['todas', 'emitidas', 'canceladas'], true)) {
    $estado = 'todas';
}

$hoy = new DateTimeImmutable('today');
if ($rango === 'hoy') {
    $desde = $hoy;
    $hasta = $hoy;
} elseif ($rango === '7') {
    $desde = $hoy->modify('-6 days');
    $hasta = $hoy;
} else {
    $desde = $hoy->modify('-29 days');
    $hasta = $hoy;
}

$where = ['t.fecha BETWEEN :desde AND :hasta'];
$params = [
    ':desde' => $desde->format('Y-m-d') . ' 00:00:00',
    ':hasta' => $hasta->format('Y-m-d') . ' 23:59:59',
];

if ($q !== '') {
    $where[] = '(t.numero_ticket ILIKE :q OR t.cliente_nombre ILIKE :q OR EXISTS (SELECT 1 FROM ticket_detalles td WHERE td.ticket_id = t.id AND td.producto ILIKE :q))';
    $params[':q'] = '%' . $q . '%';
}

if ($estado === 'emitidas') {
    $where[] = "COALESCE(t.estado, 'emitido') <> 'cancelado'";
} elseif ($estado === 'canceladas') {
    $where[] = "COALESCE(t.estado, 'emitido') = 'cancelado'";
}

$sql = "SELECT t.id, t.numero_ticket, t.cliente_nombre, t.total, t.fecha, COALESCE(t.estado, 'emitido') AS estado
        FROM tickets t
    WHERE " . implode(' AND ', $where) . "
    ORDER BY t.fecha DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$previews = [];
if (count($tickets) > 0) {
    $ids = array_map(static fn(array $t): int => (int) $t['id'], $tickets);
    $ph = implode(',', array_fill(0, count($ids), '?'));

    $prevStmt = $pdo->prepare("SELECT ticket_id, STRING_AGG((cantidad::text || 'x ' || producto), ' | ' ORDER BY id) AS detalle FROM ticket_detalles WHERE ticket_id IN ($ph) GROUP BY ticket_id");
    $prevStmt->execute($ids);

    foreach ($prevStmt->fetchAll() as $row) {
        $previews[(int) $row['ticket_id']] = (string) $row['detalle'];
    }
}

$groups = [];
$totalRango = 0.0;
$ventasRango = 0;

$daysMap = [
    'Monday' => 'lunes',
    'Tuesday' => 'martes',
    'Wednesday' => 'miercoles',
    'Thursday' => 'jueves',
    'Friday' => 'viernes',
    'Saturday' => 'sabado',
    'Sunday' => 'domingo',
];

foreach ($tickets as $ticket) {
    $fecha = new DateTimeImmutable((string) $ticket['fecha']);
    $clave = $fecha->format('Y-m-d');

    if ($clave === $hoy->format('Y-m-d')) {
        $label = 'hoy';
    } elseif ($clave === $hoy->modify('-1 day')->format('Y-m-d')) {
        $label = 'ayer';
    } else {
        $dayName = $daysMap[$fecha->format('l')] ?? $fecha->format('l');
        $label = $dayName . ', ' . $fecha->format('d/m/Y');
    }

    if (!isset($groups[$clave])) {
        $groups[$clave] = [
            'label' => $label,
            'total' => 0.0,
            'count' => 0,
            'items' => [],
        ];
    }

    $groups[$clave]['items'][] = $ticket;

    if ((string) $ticket['estado'] !== 'cancelado') {
        $groups[$clave]['total'] += (float) $ticket['total'];
        $groups[$clave]['count']++;
        $totalRango += (float) $ticket['total'];
        $ventasRango++;
    }
}

$pageTitle = 'Transacciones | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="trx-page">
    <header class="trx-head">
        <h1>Transacciones</h1>
        <div class="trx-head-actions">
            <a href="?rango=<?php echo urlencode($rango); ?>&estado=<?php echo urlencode($estado); ?>&q=<?php echo urlencode($q); ?>" title="Actualizar">&#8635;</a>
            <a href="#trxFilters" title="Filtrar">&#9661;</a>
            <a class="trx-plus" href="/Drinks_house/modules/ingresos.php">+</a>
        </div>
    </header>

    <form method="get" class="trx-search" id="trxFilters">
        <input type="hidden" name="rango" value="<?php echo htmlspecialchars($rango, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="estado" value="<?php echo htmlspecialchars($estado, ENT_QUOTES, 'UTF-8'); ?>">
        <span>&#128269;</span>
        <input type="text" name="q" placeholder="Item, cliente, precio o codigo" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>">
    </form>

    <div class="trx-pills">
        <a class="<?php echo $rango === 'hoy' ? 'active' : ''; ?>" href="?rango=hoy&estado=<?php echo urlencode($estado); ?>&q=<?php echo urlencode($q); ?>">Hoy</a>
        <a class="<?php echo $rango === '7' ? 'active' : ''; ?>" href="?rango=7&estado=<?php echo urlencode($estado); ?>&q=<?php echo urlencode($q); ?>">7 dias</a>
        <a class="<?php echo $rango === '30' ? 'active' : ''; ?>" href="?rango=30&estado=<?php echo urlencode($estado); ?>&q=<?php echo urlencode($q); ?>">Ultimos 30 dias</a>
    </div>

    <div class="trx-pills trx-state-pills">
        <a class="<?php echo $estado === 'todas' ? 'active' : ''; ?>" href="?rango=<?php echo urlencode($rango); ?>&estado=todas&q=<?php echo urlencode($q); ?>">Todas</a>
        <a class="<?php echo $estado === 'emitidas' ? 'active' : ''; ?>" href="?rango=<?php echo urlencode($rango); ?>&estado=emitidas&q=<?php echo urlencode($q); ?>">Emitidas</a>
        <a class="<?php echo $estado === 'canceladas' ? 'active' : ''; ?>" href="?rango=<?php echo urlencode($rango); ?>&estado=canceladas&q=<?php echo urlencode($q); ?>">Canceladas</a>
    </div>

    <div class="trx-list">
        <?php foreach ($groups as $group): ?>
            <section class="trx-day-group">
                <header class="trx-day-head">
                    <h2><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p><?php echo (int) $group['count']; ?> venta(s), <?php echo guarani((float) $group['total']); ?></p>
                </header>

                <?php foreach ($group['items'] as $item): ?>
                    <?php
                    $id = (int) $item['id'];
                    $isCanceled = (string) $item['estado'] === 'cancelado';
                    ?>
                    <a class="trx-item <?php echo $isCanceled ? 'is-canceled' : ''; ?>" href="/Drinks_house/modules/transaccion_detalle.php?id=<?php echo $id; ?>">
                        <div class="trx-item-main">
                            <h3><?php echo guarani((float) $item['total']); ?></h3>
                            <p><?php echo htmlspecialchars($previews[$id] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                            <small><?php echo htmlspecialchars((string) $item['cliente_nombre'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php if ($isCanceled): ?>
                                <em>Cancelada</em>
                            <?php endif; ?>
                        </div>
                        <div class="trx-item-meta">
                            <span><?php echo date('H:i', strtotime((string) $item['fecha'])); ?></span>
                            <small>#<?php echo (int) $item['id']; ?></small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>

        <?php if (count($groups) === 0): ?>
            <div class="trx-empty">No hay transacciones para este filtro.</div>
        <?php endif; ?>
    </div>

    <footer class="trx-footer">
        <h4><?php echo $rango === 'hoy' ? 'Hoy' : ($rango === '7' ? 'Ultimos 7 dias' : 'Ultimos 30 dias'); ?></h4>
        <p><?php echo guarani($totalRango); ?> de <?php echo $ventasRango; ?> ventas</p>
    </footer>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
