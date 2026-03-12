<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureInventarioColorColumn($pdo);

$tab = $_GET['tab'] ?? 'items';
$allowedTabs = ['items', 'stock', 'categorias'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'items';
}

$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT
        id,
        nombre,
        unidad,
        stock_actual,
        stock_minimo,
        costo_unitario,
        COALESCE(NULLIF(chip_color, ''), CASE
            WHEN LOWER(nombre) LIKE '%coca%' OR LOWER(nombre) LIKE '%cola%' THEN '#ff5757'
            WHEN LOWER(nombre) LIKE '%brahma%' OR LOWER(nombre) LIKE '%bud%' THEN '#5b667a'
            WHEN LOWER(nombre) LIKE '%ca%' THEN '#f4c746'
            ELSE '#5b667a'
        END) AS chip_color,
        CASE
            WHEN unidad IS NULL OR unidad = '' THEN 'General'
            ELSE INITCAP(unidad)
        END AS categoria
    FROM inventario
    WHERE (:q = '' OR nombre ILIKE :q_like)
    ORDER BY nombre ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':q' => $q,
    ':q_like' => '%' . $q . '%',
]);
$items = $stmt->fetchAll();

$totalProductos = count($items);
$sinStock = 0;
$enMinimo = 0;
$okStock = 0;
$categorias = [];

foreach ($items as $it) {
    $stock = (float) $it['stock_actual'];
    $min = (float) $it['stock_minimo'];

    if ($stock <= 0) {
        $sinStock++;
    } elseif ($min > 0 && $stock <= $min) {
        $enMinimo++;
    } else {
        $okStock++;
    }

    $cat = (string) $it['categoria'];
    if (!isset($categorias[$cat])) {
        $categorias[$cat] = 0;
    }
    $categorias[$cat]++;
}

$pageTitle = 'Productos | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="products-page">
    <div class="products-head">
        <h1>Productos (<?php echo $totalProductos; ?>)</h1>
        <a class="btn btn-sm btn-outline-secondary" href="/Drinks_house/modules/producto_nuevo.php">+</a>
    </div>

    <nav class="products-tabs">
        <a class="<?php echo $tab === 'items' ? 'active' : ''; ?>" href="?tab=items">Items</a>
        <a class="<?php echo $tab === 'stock' ? 'active' : ''; ?>" href="?tab=stock">Stock</a>
        <a class="<?php echo $tab === 'categorias' ? 'active' : ''; ?>" href="?tab=categorias">Categorias</a>
    </nav>

    <form method="get" class="products-search">
        <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="text" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Item, valor o codigo">
        <button type="submit" class="btn btn-link">Buscar</button>
    </form>

    <?php if ($tab === 'items'): ?>
        <div class="products-list">
            <?php if (isset($_GET['ok'])): ?>
                <div class="alert alert-success m-3 mb-0">Producto agregado correctamente.</div>
            <?php endif; ?>
            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success m-3 mb-0">Producto actualizado correctamente.</div>
            <?php endif; ?>
            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success m-3 mb-0">Producto eliminado correctamente.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error_delete'])): ?>
                <div class="alert alert-danger m-3 mb-0">No se pudo eliminar el producto.</div>
            <?php endif; ?>

            <?php foreach ($items as $it): ?>
                <?php
                $price = (float) $it['costo_unitario'];
                $out = (float) $it['stock_actual'] <= 0;
                ?>
                <article class="product-row">
                    <div class="product-chip-wrap">
                        <div class="product-chip" style="background: <?php echo htmlspecialchars($it['chip_color'], ENT_QUOTES, 'UTF-8'); ?>;">
                            <?php echo htmlspecialchars(substr((string) $it['nombre'], 0, 8), ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <?php if ($out): ?>
                            <span class="dot-alert"></span>
                        <?php endif; ?>
                    </div>

                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($it['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p><?php echo htmlspecialchars((string) $it['categoria'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <div class="product-actions">
                        <div class="product-price"><?php echo guarani($price); ?></div>
                        <a class="btn btn-sm btn-outline-secondary btn-edit-product" href="/Drinks_house/modules/producto_editar.php?id=<?php echo (int) $it['id']; ?>">Editar</a>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger btn-delete-product js-open-delete-modal"
                            data-id="<?php echo (int) $it['id']; ?>"
                            data-name="<?php echo htmlspecialchars((string) $it['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            Eliminar
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'stock'): ?>
        <div class="products-card-grid">
            <div class="products-metric"><span>Total productos</span><strong><?php echo $totalProductos; ?></strong></div>
            <div class="products-metric"><span>Con stock</span><strong><?php echo $okStock; ?></strong></div>
            <div class="products-metric"><span>En minimo</span><strong><?php echo $enMinimo; ?></strong></div>
            <div class="products-metric"><span>Agotados</span><strong><?php echo $sinStock; ?></strong></div>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'categorias'): ?>
        <div class="products-list categories-list">
            <?php foreach ($categorias as $cat => $qty): ?>
                <article class="product-row">
                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p>Cantidad de productos: <?php echo $qty; ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="confirm-modal" id="deleteConfirmModal" aria-hidden="true">
    <div class="confirm-modal__backdrop" data-close-delete-modal></div>
    <div class="confirm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <h3 id="deleteModalTitle" class="confirm-modal__title">Confirmar eliminacion</h3>
        <p class="confirm-modal__text">Vas a eliminar: <strong id="deleteProductName">Producto</strong>.</p>
        <p class="confirm-modal__text text-danger">Esta accion no se puede deshacer.</p>

        <form method="post" action="/Drinks_house/modules/producto_eliminar.php" id="deleteConfirmForm">
            <input type="hidden" name="id" id="deleteProductId" value="0">
            <div class="confirm-modal__actions">
                <button type="button" class="btn btn-outline-secondary" data-close-delete-modal>Cancelar</button>
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('deleteConfirmModal');
    if (!modal) return;

    const idInput = document.getElementById('deleteProductId');
    const nameTarget = document.getElementById('deleteProductName');
    const openButtons = document.querySelectorAll('.js-open-delete-modal');
    const closeButtons = document.querySelectorAll('[data-close-delete-modal]');

    function openModal(id, name) {
        idInput.value = id;
        nameTarget.textContent = name || 'Producto';
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    openButtons.forEach((button) => {
        button.addEventListener('click', () => {
            openModal(button.dataset.id || '0', button.dataset.name || 'Producto');
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeModal();
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
