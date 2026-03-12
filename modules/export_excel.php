<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$filter = getDateFilter();
$desde = $filter['desde'];
$hasta = $filter['hasta'];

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
$data = $stmt->fetchAll();

$rows = [];
foreach ($data as $r) {
    $rows[] = [
        $r['tipo'],
        $r['fecha'],
        $r['categoria'],
        (string) $r['descripcion'],
        (float) $r['monto'],
    ];
}

$filename = 'reporte_' . $desde . '_a_' . $hasta . '.csv';
downloadCsv($filename, ['Tipo', 'Fecha', 'Categoria', 'Descripcion', 'Monto'], $rows);
