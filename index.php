<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getPDO();

// Resumen de ventas del dia, ayer y mes usando tickets.
$todaySales = 0.0;
$yesterdaySales = 0.0;
$monthSales = 0.0;
$completedSales = 0;

try {
    $todayStmt = $pdo->query("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS ventas FROM tickets WHERE fecha::date = CURRENT_DATE");
    $todayRow = $todayStmt->fetch();
    $todaySales = (float) ($todayRow['total'] ?? 0);
    $completedSales = (int) ($todayRow['ventas'] ?? 0);

    $yesterdayStmt = $pdo->query("SELECT COALESCE(SUM(total),0) AS total FROM tickets WHERE fecha::date = CURRENT_DATE - INTERVAL '1 day'");
    $yesterdaySales = (float) (($yesterdayStmt->fetch()['total'] ?? 0));

    $monthStmt = $pdo->query("SELECT COALESCE(SUM(total),0) AS total FROM tickets WHERE DATE_TRUNC('month', fecha) = DATE_TRUNC('month', CURRENT_DATE)");
    $monthSales = (float) (($monthStmt->fetch()['total'] ?? 0));
} catch (Throwable $e) {
    // Si las tablas aun no existen o hay datos incompletos, mantenemos 0.
}

// Resumen del inventario para el bloque tipo tarjeta de stock.
$productsCount = 0;
$stockValue = 0.0;
$availableCount = 0;
$minimumCount = 0;
$outCount = 0;
$noControlCount = 0;

try {
    $invStmt = $pdo->query(
        "SELECT
            COUNT(*) AS total_productos,
            COALESCE(SUM(stock_actual * costo_unitario),0) AS valor_stock,
            COUNT(*) FILTER (WHERE stock_actual > stock_minimo AND stock_minimo > 0) AS disponibles,
            COUNT(*) FILTER (WHERE stock_actual > 0 AND stock_minimo > 0 AND stock_actual <= stock_minimo) AS minimo,
            COUNT(*) FILTER (WHERE stock_actual <= 0) AS agotado,
            COUNT(*) FILTER (WHERE stock_minimo = 0) AS sin_control
         FROM inventario"
    );

    $inv = $invStmt->fetch();
    $productsCount = (int) ($inv['total_productos'] ?? 0);
    $stockValue = (float) ($inv['valor_stock'] ?? 0);
    $availableCount = (int) ($inv['disponibles'] ?? 0);
    $minimumCount = (int) ($inv['minimo'] ?? 0);
    $outCount = (int) ($inv['agotado'] ?? 0);
    $noControlCount = (int) ($inv['sin_control'] ?? 0);
} catch (Throwable $e) {
    // Si inventario aun no existe, dejamos datos en 0 para no romper inicio.
}

$totalForPie = max(1, $availableCount + $minimumCount + $outCount + $noControlCount);
$angleAvailable = ($availableCount / $totalForPie) * 360;
$angleMinimum = ($minimumCount / $totalForPie) * 360;
$angleOut = ($outCount / $totalForPie) * 360;

$p1 = $angleAvailable;
$p2 = $angleAvailable + $angleMinimum;
$p3 = $angleAvailable + $angleMinimum + $angleOut;

$pieStyle = sprintf(
    'background: conic-gradient(#32cfb3 0deg %.2fdeg, #f6aa2b %.2fdeg %.2fdeg, #ff5656 %.2fdeg %.2fdeg, #38bdf8 %.2fdeg 360deg);',
    $p1,
    $p1,
    $p2,
    $p2,
    $p3,
    $p3
);

$pageTitle = 'Inicio | Drinks House Burgers';
require_once __DIR__ . '/includes/header.php';
?>

<section class="home-hero-card mb-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="home-title mb-0">Inicio</h1>
        <span class="home-eye">Ver</span>
    </div>

    <div class="text-center">
        <p class="home-kicker mb-1">HOY</p>
        <p class="home-amount mb-1"><?php echo money($todaySales); ?></p>
        <p class="home-sub mb-3">en <?php echo $completedSales; ?> ventas completadas</p>

        <p class="home-meta mb-1"><span>Ayer:</span> <?php echo money($yesterdaySales); ?></p>
        <p class="home-meta mb-4"><span>Este mes:</span> <?php echo money($monthSales); ?></p>

        <a class="btn home-cta-btn w-100" href="/Drinks_house/modules/ingresos.php">Registrar venta</a>
    </div>
</section>

<section class="card stock-card-main shadow-sm border-0">
    <div class="card-body p-4">
        <h2 class="stock-title mb-3">Stock</h2>

        <div class="stock-top-box mb-4">
            <div class="stock-split-left">
                <p class="stock-number mb-0"><?php echo $productsCount; ?></p>
                <p class="stock-label mb-0">PRODUCTOS REGISTRADOS</p>
            </div>
            <div class="stock-split-right">
                <p class="stock-value-caption mb-1">Valor en stock</p>
                <p class="stock-value mb-3"><?php echo money($stockValue); ?></p>
                <a class="btn home-cta-btn w-100" href="/Drinks_house/modules/producto_nuevo.php">+ Producto</a>
            </div>
        </div>

        <div class="row g-3 align-items-center">
            <div class="col-md-5 text-center">
                <div class="stock-pie" style="<?php echo $pieStyle; ?>"></div>
            </div>

            <div class="col-md-7">
                <ul class="stock-legend list-unstyled mb-0">
                    <li><span class="dot dot-ok"></span>Disponibles (<?php echo $availableCount; ?>)</li>
                    <li><span class="dot dot-min"></span>Minimo (<?php echo $minimumCount; ?>)</li>
                    <li><span class="dot dot-out"></span>Agotado (<?php echo $outCount; ?>)</li>
                    <li><span class="dot dot-nc"></span>Sin control de stock (<?php echo $noControlCount; ?>)</li>
                </ul>
            </div>
        </div>

        <a class="btn btn-outline-success w-100 mt-4" href="/Drinks_house/modules/productos.php">Ver stock</a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
