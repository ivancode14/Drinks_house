<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureInventarioColorColumn($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'plus' && $id > 0) {
        addToCart($id);
    } elseif ($action === 'minus' && $id > 0) {
        decreaseFromCart($id);
    } elseif ($action === 'remove' && $id > 0) {
        removeFromCart($id);
    } elseif ($action === 'clear') {
        clearCart();
    }

    header('Location: /Drinks_house/modules/carrito.php');
    exit;
}

$cart = getCart();
$rows = [];
$total = 0.0;
$totalItems = getCartItemsCount();

if (count($cart) > 0) {
    $ids = array_map('intval', array_keys($cart));
    $ph = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT id, nombre, costo_unitario, stock_actual FROM inventario WHERE id IN ($ph)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $map = [];
    foreach ($products as $p) {
        $map[(string) $p['id']] = $p;
    }

    foreach ($cart as $id => $qty) {
        if (!isset($map[$id])) {
            continue;
        }

        $p = $map[$id];
        $qty = (int) $qty;
        $unit = (float) $p['costo_unitario'];
        $subtotal = $unit * $qty;
        $insufficient = $qty > (float) $p['stock_actual'];

        $rows[] = [
            'id' => (int) $p['id'],
            'nombre' => (string) $p['nombre'],
            'unit' => $unit,
            'qty' => $qty,
            'subtotal' => $subtotal,
            'insufficient' => $insufficient,
        ];

        $total += $subtotal;
    }
}

$pageTitle = 'Carrito | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="carrito-page">
    <header class="carrito-head">
        <a href="/Drinks_house/modules/ingresos.php" class="new-product-back">&larr;</a>
        <h1>Carrito</h1>
        <a href="/Drinks_house/modules/producto_nuevo.php" class="vender-add">+</a>
    </header>

    <div class="carrito-list">
        <?php foreach ($rows as $item): ?>
            <article class="carrito-row">
                <div class="carrito-qty"><?php echo $item['qty']; ?> <span>x</span></div>

                <div class="carrito-detail">
                    <h3><?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo guarani($item['unit']); ?></p>
                    <?php if ($item['insufficient']): ?>
                        <small class="text-danger">Stock insuficiente</small>
                    <?php endif; ?>

                    <div class="carrito-actions">
                        <form method="post"><input type="hidden" name="action" value="minus"><input type="hidden" name="id" value="<?php echo $item['id']; ?>"><button class="btn btn-sm btn-outline-secondary">-</button></form>
                        <form method="post"><input type="hidden" name="action" value="plus"><input type="hidden" name="id" value="<?php echo $item['id']; ?>"><button class="btn btn-sm btn-outline-secondary">+</button></form>
                        <form method="post"><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?php echo $item['id']; ?>"><button class="btn btn-sm btn-outline-danger">Quitar</button></form>
                    </div>
                </div>

                <div class="carrito-subtotal"><?php echo guarani($item['subtotal']); ?></div>
            </article>
        <?php endforeach; ?>

        <?php if (count($rows) === 0): ?>
            <div class="carrito-empty">Tu carrito esta vacio.</div>
        <?php endif; ?>
    </div>

    <div class="carrito-summary">
        <a href="#" class="carrito-discount">Dar descuento</a>
        <p>TOTAL: <strong><?php echo guarani($total); ?></strong></p>
    </div>

    <div class="carrito-bottom-wrap">
        <form method="post" class="m-0">
            <input type="hidden" name="action" value="clear">
            <button class="btn carrito-more" <?php echo $totalItems === 0 ? 'disabled' : ''; ?>>...</button>
        </form>

        <a class="carrito-pay <?php echo $totalItems === 0 ? 'disabled' : ''; ?>" href="/Drinks_house/modules/pagos.php">
            <?php echo $totalItems; ?> items = <?php echo guarani($total); ?>
            <span>&rsaquo;</span>
        </a>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
