<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();

$periodo = strtolower(trim((string) ($_GET['periodo'] ?? 'mes')));
if (!in_array($periodo, ['dia', 'semana', 'mes', 'ano'], true)) {
    $periodo = 'mes';
}

$today = new DateTimeImmutable('today');
if ($periodo === 'dia') {
    $desde = $today;
    $hasta = $today;
} elseif ($periodo === 'semana') {
    $desde = $today->modify('monday this week');
    $hasta = $today->modify('sunday this week');
} elseif ($periodo === 'ano') {
    $desde = $today->setDate((int) $today->format('Y'), 1, 1);
    $hasta = $today->setDate((int) $today->format('Y'), 12, 31);
} else {
    $desde = $today->modify('first day of this month');
    $hasta = $today->modify('last day of this month');
}

$params = [
    ':desde' => $desde->format('Y-m-d') . ' 00:00:00',
    ':hasta' => $hasta->format('Y-m-d') . ' 23:59:59',
];

// Unificamos ingresos y egresos para ver el historial en una sola tabla.
$sql = "
    SELECT 'Ingreso' AS tipo, fecha, categoria, descripcion, monto
    FROM ingresos
    WHERE fecha BETWEEN :desde AND :hasta
    UNION ALL
    SELECT 'Egreso' AS tipo, fecha, categoria, descripcion, monto
    FROM egresos
    WHERE fecha BETWEEN :desde AND :hasta
    ORDER BY fecha DESC
    LIMIT 300
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Movimientos | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="h5 mb-3">Movimientos recientes</h1>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-sm <?php echo $periodo === 'dia' ? 'btn-dark' : 'btn-outline-dark'; ?>" href="?periodo=dia">Dia</a>
            <a class="btn btn-sm <?php echo $periodo === 'semana' ? 'btn-dark' : 'btn-outline-dark'; ?>" href="?periodo=semana">Semana</a>
            <a class="btn btn-sm <?php echo $periodo === 'mes' ? 'btn-dark' : 'btn-outline-dark'; ?>" href="?periodo=mes">Mes</a>
            <a class="btn btn-sm <?php echo $periodo === 'ano' ? 'btn-dark' : 'btn-outline-dark'; ?>" href="?periodo=ano">Ano</a>
        </div>

        <p class="text-muted small mb-3">
            Rango aplicado: <?php echo htmlspecialchars($desde->format('d/m/Y'), ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($hasta->format('d/m/Y'), ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Fecha</th>
                    <th>Categoria</th>
                    <th>Descripcion</th>
                    <th>Monto</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <span class="badge <?php echo $row['tipo'] === 'Ingreso' ? 'text-bg-success' : 'text-bg-danger'; ?>">
                                <?php echo htmlspecialchars($row['tipo'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($row['fecha'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['categoria'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['descripcion'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="fw-semibold <?php echo $row['tipo'] === 'Ingreso' ? 'text-success' : 'text-danger'; ?>">
                            <?php echo money((float) $row['monto']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($rows) === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No hay movimientos en este periodo.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
