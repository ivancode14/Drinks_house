<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$filter = getDateFilter();
$desde = $filter['desde'];
$hasta = $filter['hasta'];
$resumen = getResumenByRange($pdo, $desde, $hasta);

$params = [':desde' => $desde . ' 00:00:00', ':hasta' => $hasta . ' 23:59:59'];
$sql = "
    SELECT 'Ingreso' AS tipo, fecha, categoria, descripcion, monto
    FROM ingresos WHERE fecha BETWEEN :desde AND :hasta
    UNION ALL
    SELECT 'Egreso' AS tipo, fecha, categoria, descripcion, monto
    FROM egresos WHERE fecha BETWEEN :desde AND :hasta
    ORDER BY fecha DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte <?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?> a <?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #222; }
        h1 { margin-bottom: 4px; }
        .meta { margin-bottom: 12px; color: #555; }
        .cards { display: flex; gap: 12px; margin-bottom: 16px; }
        .card { border: 1px solid #ccc; padding: 10px; flex: 1; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background: #f3f3f3; }
        .text-right { text-align: right; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">Imprimir / Guardar PDF</button>
</div>
<h1>Drinks House Burgers</h1>
<p class="meta">Reporte desde <?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?> hasta <?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?></p>

<div class="cards">
    <div class="card"><strong>Ingresos</strong><br><?php echo money($resumen['ingresos']); ?></div>
    <div class="card"><strong>Egresos</strong><br><?php echo money($resumen['egresos']); ?></div>
    <div class="card"><strong>Ganancia</strong><br><?php echo money($resumen['ganancia']); ?></div>
</div>

<table>
    <thead>
    <tr><th>Tipo</th><th>Fecha</th><th>Categoria</th><th>Descripcion</th><th class="text-right">Monto</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['tipo'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['fecha'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['categoria'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string) $row['descripcion'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="text-right"><?php echo money((float) $row['monto']); ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
