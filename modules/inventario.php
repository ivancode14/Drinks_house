<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$periodo = strtolower(trim((string) ($_GET['periodo'] ?? 'mes')));
if (!in_array($periodo, ['dia', 'semana', 'mes', 'ano', 'custom'], true)) {
    $periodo = 'mes';
}

$today = new DateTimeImmutable('today');
$refRaw = trim((string) ($_GET['ref'] ?? ''));
try {
    $ref = $refRaw !== '' ? new DateTimeImmutable($refRaw) : $today;
} catch (Throwable $e) {
    $ref = $today;
}

if ($periodo === 'dia') {
    $desde = $ref;
    $hasta = $ref;
} elseif ($periodo === 'semana') {
    $desde = $ref->modify('monday this week');
    $hasta = $ref->modify('sunday this week');
} elseif ($periodo === 'ano') {
    $desde = $ref->setDate((int) $ref->format('Y'), 1, 1);
    $hasta = $ref->setDate((int) $ref->format('Y'), 12, 31);
} elseif ($periodo === 'custom') {
    $desdeRaw = trim((string) ($_GET['desde'] ?? ''));
    $hastaRaw = trim((string) ($_GET['hasta'] ?? ''));

    try {
        $desde = $desdeRaw !== '' ? new DateTimeImmutable($desdeRaw) : $today;
    } catch (Throwable $e) {
        $desde = $today;
    }

    try {
        $hasta = $hastaRaw !== '' ? new DateTimeImmutable($hastaRaw) : $today;
    } catch (Throwable $e) {
        $hasta = $today;
    }

    if ($hasta < $desde) {
        $tmp = $desde;
        $desde = $hasta;
        $hasta = $tmp;
    }
} else {
    $desde = $ref->modify('first day of this month');
    $hasta = $ref->modify('last day of this month');
}

$prevRef = $ref;
$nextRef = $ref;
if ($periodo === 'dia') {
    $prevRef = $desde->modify('-1 day');
    $nextRef = $desde->modify('+1 day');
} elseif ($periodo === 'semana') {
    $prevRef = $desde->modify('-1 week');
    $nextRef = $desde->modify('+1 week');
} elseif ($periodo === 'mes') {
    $prevRef = $desde->modify('first day of last month');
    $nextRef = $desde->modify('first day of next month');
} elseif ($periodo === 'ano') {
    $prevRef = $desde->modify('-1 year');
    $nextRef = $desde->modify('+1 year');
} elseif ($periodo === 'custom') {
    $prevRef = $ref;
    $nextRef = $ref;
}

$canGoNext = true;
if ($periodo === 'dia') {
    $canGoNext = $nextRef <= $today;
} elseif ($periodo === 'semana') {
    $nextDesde = $nextRef->modify('monday this week');
    $canGoNext = $nextDesde <= $today;
} elseif ($periodo === 'mes') {
    $nextDesde = $nextRef->modify('first day of this month');
    $canGoNext = $nextDesde <= $today;
} elseif ($periodo === 'ano') {
    $nextDesde = $nextRef->setDate((int) $nextRef->format('Y'), 1, 1);
    $canGoNext = $nextDesde <= $today;
} elseif ($periodo === 'custom') {
    $canGoNext = false;
}

$params = [
    ':desde' => $desde->format('Y-m-d') . ' 00:00:00',
    ':hasta' => $hasta->format('Y-m-d') . ' 23:59:59',
];

$factStmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) AS total FROM tickets WHERE fecha BETWEEN :desde AND :hasta AND COALESCE(estado, 'emitido') <> 'cancelado'");
$factStmt->execute($params);
$facturacion = (float) $factStmt->fetchColumn();

$ventasStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM tickets WHERE fecha BETWEEN :desde AND :hasta AND COALESCE(estado, 'emitido') <> 'cancelado'");
$ventasStmt->execute($params);
$cantidadVentas = (int) $ventasStmt->fetchColumn();

$egresosStmt = $pdo->prepare('SELECT COALESCE(SUM(monto), 0) AS total FROM egresos WHERE fecha BETWEEN :desde AND :hasta');
$egresosStmt->execute($params);
$egresosTotal = (float) $egresosStmt->fetchColumn();

$ganancia = $facturacion - $egresosTotal;
$ticketMedio = $cantidadVentas > 0 ? $facturacion / $cantidadVentas : 0;
$diasEnRango = ((int) $desde->diff($hasta)->format('%a')) + 1;
$tasaVenta = $diasEnRango > 0 ? $cantidadVentas / $diasEnRango : 0;

$dailyTicketStmt = $pdo->prepare("SELECT DATE(fecha) AS dia,
        COALESCE(SUM(total), 0) AS fact,
        COUNT(*) AS ventas,
        COALESCE(AVG(total), 0) AS ticket_medio
    FROM tickets
    WHERE fecha BETWEEN :desde AND :hasta
      AND COALESCE(estado, 'emitido') <> 'cancelado'
    GROUP BY DATE(fecha)
    ORDER BY dia ASC");
$dailyTicketStmt->execute($params);
$dailyTicketRows = $dailyTicketStmt->fetchAll();

$dailyEgresoStmt = $pdo->prepare("SELECT DATE(fecha) AS dia, COALESCE(SUM(monto), 0) AS egreso
    FROM egresos
    WHERE fecha BETWEEN :desde AND :hasta
    GROUP BY DATE(fecha)
    ORDER BY dia ASC");
$dailyEgresoStmt->execute($params);
$dailyEgresoRows = $dailyEgresoStmt->fetchAll();

$ticketsByDay = [];
foreach ($dailyTicketRows as $row) {
    $ticketsByDay[(string) $row['dia']] = [
        'fact' => (float) $row['fact'],
        'ventas' => (int) $row['ventas'],
        'ticket_medio' => (float) $row['ticket_medio'],
    ];
}

$egresosByDay = [];
foreach ($dailyEgresoRows as $row) {
    $egresosByDay[(string) $row['dia']] = (float) $row['egreso'];
}

$bestFactDay = null;
$bestFactVal = -1.0;
$bestVentasDay = null;
$bestVentasVal = -1;
$bestTicketDay = null;
$bestTicketVal = -1.0;
$bestGanDay = null;
$bestGanVal = -999999999.0;

foreach ($ticketsByDay as $dia => $vals) {
    if ($vals['fact'] > $bestFactVal) {
        $bestFactVal = $vals['fact'];
        $bestFactDay = $dia;
    }
    if ($vals['ventas'] > $bestVentasVal) {
        $bestVentasVal = $vals['ventas'];
        $bestVentasDay = $dia;
    }
    if ($vals['ticket_medio'] > $bestTicketVal) {
        $bestTicketVal = $vals['ticket_medio'];
        $bestTicketDay = $dia;
    }

    $ganDia = $vals['fact'] - (float) ($egresosByDay[$dia] ?? 0);
    if ($ganDia > $bestGanVal) {
        $bestGanVal = $ganDia;
        $bestGanDay = $dia;
    }
}

$topStmt = $pdo->prepare("SELECT td.producto,
                COALESCE(SUM(td.subtotal), 0) AS valor_total,
                COALESCE(SUM(td.cantidad), 0) AS cantidad_total
    FROM ticket_detalles td
    INNER JOIN tickets t ON t.id = td.ticket_id
    WHERE t.fecha BETWEEN :desde AND :hasta
      AND COALESCE(t.estado, 'emitido') <> 'cancelado'
    GROUP BY td.producto
        ORDER BY valor_total DESC, cantidad_total DESC, td.producto ASC
    LIMIT 1");
$topStmt->execute($params);
$topProducto = $topStmt->fetch();

$topListStmt = $pdo->prepare("SELECT td.producto,
                COALESCE(SUM(td.subtotal), 0) AS valor_total,
                COALESCE(SUM(td.cantidad), 0) AS cantidad_total
        FROM ticket_detalles td
        INNER JOIN tickets t ON t.id = td.ticket_id
        WHERE t.fecha BETWEEN :desde AND :hasta
            AND COALESCE(t.estado, 'emitido') <> 'cancelado'
        GROUP BY td.producto
        ORDER BY valor_total DESC, cantidad_total DESC, td.producto ASC
        LIMIT 5");
$topListStmt->execute($params);
$topProductos = $topListStmt->fetchAll();

$meses = [
    1 => 'enero',
    2 => 'febrero',
    3 => 'marzo',
    4 => 'abril',
    5 => 'mayo',
    6 => 'junio',
    7 => 'julio',
    8 => 'agosto',
    9 => 'septiembre',
    10 => 'octubre',
    11 => 'noviembre',
    12 => 'diciembre',
];

$formatBestDay = static function (?string $dia) use ($meses): string {
    if ($dia === null || $dia === '') {
        return '--';
    }
    try {
        $d = new DateTimeImmutable($dia);
        $m = (int) $d->format('n');
        $mes = $meses[$m] ?? $d->format('m');
        return $d->format('d') . ' ' . substr($mes, 0, 3) . '.';
    } catch (Throwable $e) {
        return '--';
    }
};

$periodoLabel = 'Mes';
if ($periodo === 'dia') {
    $periodoLabel = 'Dia';
} elseif ($periodo === 'semana') {
    $periodoLabel = 'Semana';
} elseif ($periodo === 'ano') {
    $periodoLabel = 'Ano';
} elseif ($periodo === 'custom') {
    $periodoLabel = 'Rango';
}

$selectorLabel = $ref->format('d') . ' ' . ($meses[(int) $ref->format('n')] ?? $ref->format('m'));
if ($periodo === 'mes') {
    $selectorLabel = ($meses[(int) $ref->format('n')] ?? $ref->format('m')) . ' ' . $ref->format('Y');
}
if ($periodo === 'ano') {
    $selectorLabel = $ref->format('Y');
}
if ($periodo === 'custom') {
    $selectorLabel = $desde->format('d/m/Y') . ' - ' . $hasta->format('d/m/Y');
}

$shareUrl = '/Drinks_house/modules/inventario.php?periodo=' . urlencode($periodo) . '&ref=' . urlencode($ref->format('Y-m-d'));

$pageTitle = 'Estadisticas | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="estad-page">
    <header class="estad-head">
        <h1>Estadisticas</h1>
        <a href="<?php echo htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8'); ?>" title="Compartir">&#8631;</a>
    </header>

    <div class="estad-date-nav">
        <a href="?periodo=<?php echo urlencode($periodo); ?>&ref=<?php echo urlencode($prevRef->format('Y-m-d')); ?>">&lsaquo;</a>
        <strong><?php echo htmlspecialchars($selectorLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
        <?php if ($canGoNext): ?>
            <a href="?periodo=<?php echo urlencode($periodo); ?>&ref=<?php echo urlencode($nextRef->format('Y-m-d')); ?>">&rsaquo;</a>
        <?php else: ?>
            <span class="estad-nav-disabled">&rsaquo;</span>
        <?php endif; ?>
    </div>

    <nav class="estad-filters estad-filters-inline">
        <a class="<?php echo $periodo === 'dia' ? 'active' : ''; ?>" href="?periodo=dia">Dia</a>
        <a class="<?php echo $periodo === 'semana' ? 'active' : ''; ?>" href="?periodo=semana">Semana</a>
        <a class="<?php echo $periodo === 'mes' ? 'active' : ''; ?>" href="?periodo=mes">Mes</a>
        <a class="<?php echo $periodo === 'ano' ? 'active' : ''; ?>" href="?periodo=ano">Ano</a>
        <a class="<?php echo $periodo === 'custom' ? 'active' : ''; ?>" href="?periodo=custom&desde=<?php echo urlencode($desde->format('Y-m-d')); ?>&hasta=<?php echo urlencode($hasta->format('Y-m-d')); ?>">Rango</a>
    </nav>

    <form method="get" class="estad-custom-filter">
        <input type="hidden" name="periodo" value="custom">
        <input type="date" name="desde" value="<?php echo htmlspecialchars($desde->format('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>" required>
        <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta->format('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>" required>
        <button type="submit">Filtrar</button>
    </form>

    <div class="estad-list">
        <article class="estad-metric-card">
            <div>
                <h2>Facturacion</h2>
                <p><?php echo guarani($facturacion); ?></p>
                <small>Mejor dia: <?php echo $formatBestDay($bestFactDay); ?></small>
            </div>
            <div class="estad-metric-side">
                <svg viewBox="0 0 160 46" aria-hidden="true"><path d="M4 9 C 16 40, 24 40, 40 12 S 70 36, 82 26 S 112 28, 126 26 S 148 26, 156 9"/></svg>
                <span>&rsaquo;</span>
            </div>
        </article>

        <article class="estad-metric-card">
            <div>
                <h2>Ventas</h2>
                <p><?php echo $cantidadVentas; ?></p>
                <small>Mejor dia: <?php echo $formatBestDay($bestVentasDay); ?></small>
            </div>
            <div class="estad-metric-side">
                <svg viewBox="0 0 160 46" aria-hidden="true"><path d="M4 11 C 16 39, 24 39, 40 10 S 70 37, 82 28 S 112 28, 126 28 S 148 30, 156 18"/></svg>
                <span>&rsaquo;</span>
            </div>
        </article>

        <article class="estad-metric-card">
            <div>
                <h2>Ticket medio</h2>
                <p><?php echo guarani($ticketMedio); ?></p>
                <small>Mejor dia: <?php echo $formatBestDay($bestTicketDay); ?></small>
            </div>
            <div class="estad-metric-side">
                <svg viewBox="0 0 160 46" aria-hidden="true"><path d="M4 13 C 16 42, 24 42, 40 14 S 70 39, 82 30 S 112 31, 126 30 S 148 30, 156 12"/></svg>
                <span>&rsaquo;</span>
            </div>
        </article>

        <article class="estad-metric-card">
            <div>
                <h2>Ganancia</h2>
                <p><?php echo guarani($ganancia); ?></p>
                <small>Mejor dia: <?php echo $formatBestDay($bestGanDay); ?></small>
            </div>
            <div class="estad-metric-side">
                <svg viewBox="0 0 160 46" aria-hidden="true"><path d="M4 9 C 16 38, 24 38, 40 17 S 70 35, 82 31 S 112 32, 126 31 S 148 31, 156 20"/></svg>
                <span>&rsaquo;</span>
            </div>
        </article>

        <article class="estad-metric-card">
            <div>
                <h2>Tasa de venta</h2>
                <p><?php echo number_format($tasaVenta, 2, ',', '.'); ?></p>
                <small>Promedio ventas por dia (<?php echo htmlspecialchars($periodoLabel, ENT_QUOTES, 'UTF-8'); ?>)</small>
            </div>
            <div class="estad-metric-side">
                <svg viewBox="0 0 160 46" aria-hidden="true"><path d="M4 26 L 156 26"/></svg>
                <span>&rsaquo;</span>
            </div>
        </article>

        <article class="estad-metric-card estad-payment-card">
            <div>
                <h2>Medio de pago</h2>
                <p>100%</p>
                <small>Efectivo</small>
            </div>
            <div class="estad-ring" aria-hidden="true"></div>
        </article>

        <article class="estad-card estad-card-wide">
            <h2>Producto mas vendido por valor</h2>
            <?php if ($topProducto): ?>
                <p><?php echo htmlspecialchars((string) $topProducto['producto'], ENT_QUOTES, 'UTF-8'); ?></p>
                <small><?php echo guarani((float) $topProducto['valor_total']); ?> facturado · <?php echo (int) round((float) $topProducto['cantidad_total']); ?> unidad(es)</small>
            <?php else: ?>
                <p>Sin ventas</p>
                <small>No hay productos vendidos en este periodo.</small>
            <?php endif; ?>
        </article>

        <article class="estad-card estad-card-wide">
            <h2>Top 5 productos por valor</h2>
            <?php if (count($topProductos) > 0): ?>
                <ul class="estad-top-list">
                    <?php foreach ($topProductos as $prod): ?>
                        <li>
                            <span><?php echo htmlspecialchars((string) $prod['producto'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong><?php echo guarani((float) $prod['valor_total']); ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <small>No hay datos para construir el ranking en este periodo.</small>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
