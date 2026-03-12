<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();

$periodo = strtolower(trim((string) ($_GET['periodo'] ?? 'mes')));
$periodosValidos = ['hoy', 'semana', 'mes', 'ano', 'custom'];
if (!in_array($periodo, $periodosValidos, true)) {
    $periodo = 'mes';
}

$hoy = new DateTimeImmutable('today');

$refRaw = trim((string) ($_GET['ref'] ?? ''));
try {
    $refDate = $refRaw !== '' ? new DateTimeImmutable($refRaw) : $hoy;
} catch (Throwable $e) {
    $refDate = $hoy;
}

$desdeDate = $refDate;
$hastaDate = $refDate;

if ($periodo === 'hoy') {
    $desdeDate = $refDate;
    $hastaDate = $refDate;
} elseif ($periodo === 'semana') {
    $desdeDate = $refDate->modify('monday this week');
    $hastaDate = $refDate->modify('sunday this week');
} elseif ($periodo === 'mes') {
    $desdeDate = $refDate->modify('first day of this month');
    $hastaDate = $refDate->modify('last day of this month');
} elseif ($periodo === 'ano') {
    $desdeDate = $refDate->setDate((int) $refDate->format('Y'), 1, 1);
    $hastaDate = $refDate->setDate((int) $refDate->format('Y'), 12, 31);
} elseif ($periodo === 'custom') {
    $desdeRaw = trim((string) ($_GET['desde'] ?? ''));
    $hastaRaw = trim((string) ($_GET['hasta'] ?? ''));

    try {
        $desdeDate = $desdeRaw !== '' ? new DateTimeImmutable($desdeRaw) : $hoy->modify('first day of this month');
    } catch (Throwable $e) {
        $desdeDate = $hoy->modify('first day of this month');
    }

    try {
        $hastaDate = $hastaRaw !== '' ? new DateTimeImmutable($hastaRaw) : $hoy;
    } catch (Throwable $e) {
        $hastaDate = $hoy;
    }

    if ($hastaDate < $desdeDate) {
        $tmp = $desdeDate;
        $desdeDate = $hastaDate;
        $hastaDate = $tmp;
    }
}

$desde = $desdeDate->format('Y-m-d');
$hasta = $hastaDate->format('Y-m-d');

$buildUrl = static function (array $params): string {
    return '?' . http_build_query($params);
};

$periodoLabel = 'Este mes';
if ($periodo === 'hoy') {
    $periodoLabel = 'Hoy';
} elseif ($periodo === 'semana') {
    $periodoLabel = 'Esta semana';
} elseif ($periodo === 'ano') {
    $periodoLabel = 'Este año';
} elseif ($periodo === 'custom') {
    $periodoLabel = 'Fechas personalizadas';
}

if ($periodo === 'custom') {
    $rangoDias = (int) $desdeDate->diff($hastaDate)->format('%a') + 1;
    $prevHasta = $desdeDate->modify('-1 day');
    $prevDesde = $prevHasta->modify('-' . max(0, $rangoDias - 1) . ' days');
    $nextDesde = $hastaDate->modify('+1 day');
    $nextHasta = $nextDesde->modify('+' . max(0, $rangoDias - 1) . ' days');

    $prevUrl = $buildUrl([
        'periodo' => 'custom',
        'desde' => $prevDesde->format('Y-m-d'),
        'hasta' => $prevHasta->format('Y-m-d'),
    ]);
    $nextUrl = $buildUrl([
        'periodo' => 'custom',
        'desde' => $nextDesde->format('Y-m-d'),
        'hasta' => $nextHasta->format('Y-m-d'),
    ]);
} else {
    $prevRef = $refDate;
    $nextRef = $refDate;

    if ($periodo === 'hoy') {
        $prevRef = $refDate->modify('-1 day');
        $nextRef = $refDate->modify('+1 day');
    } elseif ($periodo === 'semana') {
        $prevRef = $refDate->modify('-1 week');
        $nextRef = $refDate->modify('+1 week');
    } elseif ($periodo === 'mes') {
        $prevRef = $refDate->modify('-1 month');
        $nextRef = $refDate->modify('+1 month');
    } elseif ($periodo === 'ano') {
        $prevRef = $refDate->modify('-1 year');
        $nextRef = $refDate->modify('+1 year');
    }

    $prevUrl = $buildUrl(['periodo' => $periodo, 'ref' => $prevRef->format('Y-m-d')]);
    $nextUrl = $buildUrl(['periodo' => $periodo, 'ref' => $nextRef->format('Y-m-d')]);
}

$rangeHuman = $desdeDate->format('d/m/Y') . ' - ' . $hastaDate->format('d/m/Y');

$resumen = getResumenByRange($pdo, $desde, $hasta);

$ventasStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM tickets WHERE fecha BETWEEN :desde AND :hasta');
$ventasStmt->execute([':desde' => $desde . ' 00:00:00', ':hasta' => $hasta . ' 23:59:59']);
$cantidadVentas = (int) $ventasStmt->fetchColumn();

$posStmt = $pdo->prepare("SELECT COALESCE(SUM(monto),0) AS total FROM ingresos WHERE categoria = 'Venta ticket' AND fecha BETWEEN :desde AND :hasta");
$posStmt->execute([':desde' => $desde . ' 00:00:00', ':hasta' => $hasta . ' 23:59:59']);
$entradasPuntoVenta = (float) $posStmt->fetchColumn();

$params = [':desde' => $desde . ' 00:00:00', ':hasta' => $hasta . ' 23:59:59'];
$movSql = "
    SELECT 'Ingreso' AS tipo, fecha, categoria, descripcion, monto
    FROM ingresos WHERE fecha BETWEEN :desde AND :hasta
    UNION ALL
    SELECT 'Egreso' AS tipo, fecha, categoria, descripcion, monto
    FROM egresos WHERE fecha BETWEEN :desde AND :hasta
    ORDER BY fecha DESC
";
$stmt = $pdo->prepare($movSql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$maxScale = max(1, $resumen['ingresos'], $resumen['egresos']);
$ingresoPct = min(100, ($resumen['ingresos'] / $maxScale) * 100);
$egresoPct = min(100, ($resumen['egresos'] / $maxScale) * 100);

$pageTitle = 'Flujo de Caja | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="flujo-page">
    <header class="flujo-head">
        <h1>Flujo de caja</h1>
        <p><?php echo htmlspecialchars($rangeHuman, ENT_QUOTES, 'UTF-8'); ?></p>
    </header>

    <div class="flujo-period-nav">
        <a class="flujo-period-arrow" href="<?php echo htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8'); ?>">&lsaquo;</a>
        <div class="flujo-period-pill"><?php echo htmlspecialchars($periodoLabel, ENT_QUOTES, 'UTF-8'); ?></div>
        <a class="flujo-period-arrow" href="<?php echo htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8'); ?>">&rsaquo;</a>
        <a class="flujo-period-calendar" href="#filtro-fechas" title="Elegir fechas">&#128197;</a>
    </div>

    <div class="flujo-filter-pills">
        <a class="<?php echo $periodo === 'hoy' ? 'active' : ''; ?>" href="?periodo=hoy">Hoy</a>
        <a class="<?php echo $periodo === 'semana' ? 'active' : ''; ?>" href="?periodo=semana">Semana</a>
        <a class="<?php echo $periodo === 'mes' ? 'active' : ''; ?>" href="?periodo=mes">Mes</a>
        <a class="<?php echo $periodo === 'ano' ? 'active' : ''; ?>" href="?periodo=ano">Año</a>
        <a class="<?php echo $periodo === 'custom' ? 'active' : ''; ?>" href="?periodo=custom&desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>">Fechas</a>
    </div>

    <form method="get" class="flujo-custom-form" id="filtro-fechas">
        <input type="hidden" name="periodo" value="custom">
        <div>
            <label>Desde</label>
            <input type="date" name="desde" value="<?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <div>
            <label>Hasta</label>
            <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <button>Aplicar</button>
    </form>

    <div class="flujo-summary-card">
        <h2>Flujo de caja neto</h2>
        <p class="flujo-neto"><?php echo guarani($resumen['ganancia']); ?></p>
        <p class="flujo-sub">Ganancia = Entradas - Salidas</p>

        <div class="flujo-bars">
            <div class="flujo-bar-row">
                <span>Entradas</span>
                <div class="flujo-bar-track"><i style="width: <?php echo number_format($ingresoPct, 2, '.', ''); ?>%"></i></div>
            </div>
            <div class="flujo-bar-row">
                <span>Salidas</span>
                <div class="flujo-bar-track flujo-bar-out"><i style="width: <?php echo number_format($egresoPct, 2, '.', ''); ?>%"></i></div>
            </div>
        </div>
    </div>

    <div class="flujo-kpis">
        <article class="flujo-kpi active-in">
            <h3>Entradas</h3>
            <p><?php echo guarani($resumen['ingresos']); ?></p>
        </article>
        <article class="flujo-kpi">
            <h3>Salidas</h3>
            <p>- <?php echo guarani($resumen['egresos']); ?></p>
        </article>
        <article class="flujo-kpi">
            <h3>Ganancia</h3>
            <p><?php echo guarani($resumen['ganancia']); ?></p>
        </article>
    </div>

    <div class="flujo-section">
        <h4>Entradas en el punto de venta:</h4>
        <div class="flujo-line-item">
            <span>Efectivo (<?php echo $cantidadVentas; ?>)</span>
            <strong><?php echo guarani($entradasPuntoVenta); ?></strong>
        </div>
    </div>

    <div class="flujo-section">
        <div class="d-flex flex-wrap gap-2 mb-2">
            <a class="btn btn-success btn-sm" href="/Drinks_house/modules/export_excel.php?desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>">Exportar Excel (CSV)</a>
            <a class="btn btn-dark btn-sm" href="/Drinks_house/modules/export_pdf.php?desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>" target="_blank">Exportar PDF</a>
        </div>

        <h4>Movimientos del periodo</h4>
        <div class="flujo-mov-list">
            <?php foreach ($rows as $row): ?>
                <article class="flujo-mov-item">
                    <div>
                        <small><?php echo htmlspecialchars((string) $row['fecha'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <p><?php echo htmlspecialchars((string) $row['categoria'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <span><?php echo htmlspecialchars((string) $row['descripcion'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <strong class="<?php echo $row['tipo'] === 'Ingreso' ? 'text-success' : 'text-danger'; ?>">
                        <?php echo $row['tipo'] === 'Ingreso' ? '+' : '-'; ?> <?php echo guarani((float) $row['monto']); ?>
                    </strong>
                </article>
            <?php endforeach; ?>

            <?php if (count($rows) === 0): ?>
                <div class="flujo-empty">Sin movimientos para este rango.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
