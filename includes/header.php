<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Drinks House Burgers';
}

$user = currentUser();
$isSidebarLayout = $user !== null;
$hideMobileTopbar = (bool) ($hideMobileTopbar ?? false);

$pendingPedidos = 0;
if ($isSidebarLayout) {
    try {
        $pdoHeader = getPDO();
        ensurePedidosTables($pdoHeader);
        $pendingPedidos = getPendingPedidosCount($pdoHeader);
    } catch (Throwable $e) {
        $pendingPedidos = 0;
    }
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';

$navItems = [
    ['label' => 'Inicio', 'href' => '/Drinks_house/index.php'],
    ['label' => 'Vender', 'href' => '/Drinks_house/modules/ingresos.php'],
    ['label' => 'Pedidos (' . $pendingPedidos . ')', 'href' => '/Drinks_house/modules/pedidos.php'],
    ['label' => 'Productos', 'href' => '/Drinks_house/modules/productos.php'],
    ['label' => 'Egresos', 'href' => '/Drinks_house/modules/egresos.php'],
    ['label' => 'Movimientos', 'href' => '/Drinks_house/modules/movimientos.php'],
    ['label' => 'Transacciones', 'href' => '/Drinks_house/modules/transacciones.php'],
    ['label' => 'Flujo de caja', 'href' => '/Drinks_house/modules/reportes.php'],
    ['label' => 'Estadisticas', 'href' => '/Drinks_house/modules/inventario.php'],
    ['label' => 'Clientes', 'href' => '/Drinks_house/modules/clientes.php'],
];

if ($user && $user['rol'] === 'admin') {
    $navItems[] = ['label' => 'Usuarios', 'href' => '/Drinks_house/modules/usuarios.php'];
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/Drinks_house/assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if ($isSidebarLayout): ?>
    <?php if (!$hideMobileTopbar): ?>
        <header class="d-lg-none mobile-topbar shadow-sm">
            <button class="btn btn-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">Menu</button>
            <a class="fw-bold text-decoration-none text-dark" href="/Drinks_house/index.php">Drinks House Burgers</a>
        </header>
    <?php endif; ?>

    <div class="offcanvas offcanvas-start app-offcanvas" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="mobileSidebarLabel">Drinks House Burgers</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <p class="small text-muted mb-3"><?php echo htmlspecialchars($user['nombre'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($user['rol'], ENT_QUOTES, 'UTF-8'); ?>)</p>
            <ul class="nav nav-pills flex-column gap-1">
                <?php foreach ($navItems as $item): ?>
                    <?php $active = $requestPath === $item['href']; ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active ? 'active' : 'text-dark'; ?>" href="<?php echo $item['href']; ?>"><?php echo $item['label']; ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a class="btn btn-outline-danger mt-3" href="/Drinks_house/modules/logout.php">Cerrar sesion</a>
        </div>
    </div>

    <div class="app-shell">
        <aside class="app-sidebar d-none d-lg-flex">
            <div>
                <a class="sidebar-brand" href="/Drinks_house/index.php">Drinks House Burgers</a>
                <p class="sidebar-user"><?php echo htmlspecialchars($user['nombre'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($user['rol'], ENT_QUOTES, 'UTF-8'); ?>)</p>
                <ul class="nav nav-pills flex-column gap-1">
                    <?php foreach ($navItems as $item): ?>
                        <?php $active = $requestPath === $item['href']; ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active ? 'active' : ''; ?>" href="<?php echo $item['href']; ?>"><?php echo $item['label']; ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a class="btn btn-outline-light w-100" href="/Drinks_house/modules/logout.php">Cerrar sesion</a>
        </aside>

        <main class="app-content py-4 px-3 px-lg-4">
<?php else: ?>
    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/Drinks_house/index.php">Drinks House Burgers</a>
            <a class="btn btn-sm btn-outline-light" href="/Drinks_house/modules/login.php">Iniciar sesion</a>
        </div>
    </nav>
    <main class="container py-4">
<?php endif; ?>
