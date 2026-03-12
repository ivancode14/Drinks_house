<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureInventarioColorColumn($pdo);
ensureClientesTable($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        addToCart($productId);
    }

    $redirect = '/Drinks_house/modules/ingresos.php';
    $paramsRedirect = [];

    if (isset($_GET['cat']) && trim((string) $_GET['cat']) !== '') {
        $paramsRedirect['cat'] = trim((string) $_GET['cat']);
    }
    if (isset($_GET['q']) && trim((string) $_GET['q']) !== '') {
        $paramsRedirect['q'] = trim((string) $_GET['q']);
    }

    if (count($paramsRedirect) > 0) {
        $redirect .= '?' . http_build_query($paramsRedirect);
    }

    header('Location: ' . $redirect);
    exit;
}

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? 'todos');

$catStmt = $pdo->query("SELECT DISTINCT unidad FROM inventario ORDER BY unidad ASC");
$rawCategories = $catStmt->fetchAll();
$categories = [];
foreach ($rawCategories as $row) {
    $value = trim((string) $row['unidad']);
    if ($value === '') {
        continue;
    }
    $categories[] = $value;
}

$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = 'nombre ILIKE :q';
    $params[':q'] = '%' . $q . '%';
}

if (strtolower($cat) !== 'todos') {
    $where[] = 'LOWER(unidad) = LOWER(:cat)';
    $params[':cat'] = $cat;
}

$sql = "
    SELECT id, nombre, unidad, stock_actual, costo_unitario,
           COALESCE(NULLIF(chip_color, ''), '#5b667a') AS chip_color
    FROM inventario
    WHERE " . implode(' AND ', $where) . "
    ORDER BY nombre ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$cantidadItems = count($items);
$cart = getCart();
$cartCount = getCartItemsCount();
$cartTotal = 0.0;

if (count($cart) > 0) {
    $ids = array_map('intval', array_keys($cart));
    if (count($ids) > 0) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $pricesStmt = $pdo->prepare("SELECT id, costo_unitario FROM inventario WHERE id IN ($ph)");
        $pricesStmt->execute($ids);
        $priceRows = $pricesStmt->fetchAll();

        foreach ($priceRows as $pr) {
            $qty = (int) ($cart[(string) $pr['id']] ?? 0);
            $cartTotal += $qty * (float) $pr['costo_unitario'];
        }
    }
}

$activeCat = $cat === '' ? 'todos' : $cat;
$clienteActual = getCurrentSaleClient();

$pageTitle = 'Vender | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="vender-page">
    <div class="vender-head">
        <h1>Vender</h1>
        <div class="vender-head-actions">
            <a href="/Drinks_house/modules/producto_nuevo.php" class="vender-add">+</a>
            <a href="/Drinks_house/modules/clientes.php" class="vender-cart-btn vender-client-pill" title="Cliente seleccionado: <?php echo htmlspecialchars($clienteActual, ENT_QUOTES, 'UTF-8'); ?>">
                <span><?php echo htmlspecialchars($clienteActual, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-person"></i>
            </a>
            <a href="/Drinks_house/modules/carrito.php" class="vender-cart-btn">Carrito</a>
        </div>
    </div>

    <form method="get" class="vender-search">
        <input type="hidden" name="cat" value="<?php echo htmlspecialchars($activeCat, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="vender-search-icon">⌕</span>
        <input type="text" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar producto">
        <button type="submit" class="vender-multiplier">1X</button>
    </form>

    <nav class="vender-tabs">
        <a class="<?php echo strtolower($activeCat) === 'todos' ? 'active' : ''; ?>" href="?cat=todos&q=<?php echo urlencode($q); ?>">TODOS</a>
        <?php foreach ($categories as $category): ?>
            <a class="<?php echo strtolower($activeCat) === strtolower($category) ? 'active' : ''; ?>" href="?cat=<?php echo urlencode($category); ?>&q=<?php echo urlencode($q); ?>">
                <?php echo strtoupper(htmlspecialchars($category, ENT_QUOTES, 'UTF-8')); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="vender-grid">
        <?php foreach ($items as $item): ?>
            <?php
            $isOut = (float) $item['stock_actual'] <= 0;
            $cardColor = (string) $item['chip_color'];
            $short = explode(' ', trim((string) $item['nombre']));
            $titleTop = implode(' ', array_slice($short, 0, 2));
            ?>
            <form method="post" class="sell-card-form">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo (int) $item['id']; ?>">
                <button type="submit" class="sell-card" style="--card-color: <?php echo htmlspecialchars($cardColor, ENT_QUOTES, 'UTF-8'); ?>;">
                    <?php if ($isOut): ?><span class="sell-dot"></span><?php endif; ?>
                    <div class="sell-card-top"><?php echo htmlspecialchars($titleTop, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="sell-card-bottom">
                        <p><?php echo htmlspecialchars((string) $item['nombre'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <strong><?php echo guarani((float) $item['costo_unitario']); ?></strong>
                    </div>
                </button>
            </form>
        <?php endforeach; ?>
    </div>

    <?php if ($cantidadItems === 0): ?>
        <div class="vender-empty">Ningun item</div>
    <?php endif; ?>

    <div class="vender-bottombar-wrap">
        <a href="/Drinks_house/modules/carrito.php" class="vender-bottombar">
            <span><?php echo $cartCount; ?> items = <?php echo guarani($cartTotal); ?></span>
            <span class="vender-bottom-arrow">&rsaquo;</span>
        </a>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
