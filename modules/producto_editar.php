<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureInventarioColorColumn($pdo);

$allowedColors = ['#5b667a', '#f4c746', '#ff5757', '#24bea5', '#7c3aed', '#f97316'];

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'Producto invalido.';
    exit;
}

$stmt = $pdo->prepare('SELECT id, nombre, unidad, chip_color, costo_unitario, stock_actual, stock_minimo FROM inventario WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    echo 'Producto no encontrado.';
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $precioRaw = trim((string) ($_POST['precio'] ?? '0'));
    $precio = 0;
    $unidad = trim($_POST['categoria'] ?? 'General');
    $stockInicial = (float) ($_POST['stock_inicial'] ?? 0);
    $stockMinimo = (float) ($_POST['stock_minimo'] ?? 0);
    $chipColor = strtolower(trim($_POST['chip_color'] ?? '#5b667a'));

    if (!in_array($chipColor, $allowedColors, true)) {
        $chipColor = '#5b667a';
    }

    if ($nombre === '') {
        $error = 'El nombre del producto es obligatorio.';
    } elseif (!preg_match('/^\d+$/', $precioRaw)) {
        $error = 'El precio debe ser un numero entero en guaranies.';
    } else {
        $precio = (int) $precioRaw;
    }

    if (!$error && $precio < 0) {
        $error = 'El precio no puede ser negativo.';
    }

    if (!$error) {
        try {
            $upd = $pdo->prepare('UPDATE inventario SET nombre = :nombre, unidad = :unidad, chip_color = :chip_color, costo_unitario = :costo_unitario, stock_actual = :stock_actual, stock_minimo = :stock_minimo, fecha_actualizacion = NOW() WHERE id = :id');
            $upd->execute([
                ':nombre' => $nombre,
                ':unidad' => $unidad !== '' ? $unidad : 'General',
                ':chip_color' => $chipColor,
                ':costo_unitario' => $precio,
                ':stock_actual' => max(0, $stockInicial),
                ':stock_minimo' => max(0, $stockMinimo),
                ':id' => $id,
            ]);

            header('Location: /Drinks_house/modules/productos.php?updated=1');
            exit;
        } catch (Throwable $e) {
            $error = 'No se pudo actualizar. Verifica que el nombre no exista ya.';
        }
    }

    $product['nombre'] = $nombre;
    $product['unidad'] = $unidad;
    $product['chip_color'] = $chipColor;
    $product['costo_unitario'] = $precio;
    $product['stock_actual'] = max(0, $stockInicial);
    $product['stock_minimo'] = max(0, $stockMinimo);
}

$selectedColor = strtolower((string) ($product['chip_color'] ?? '#5b667a'));
if (!in_array($selectedColor, $allowedColors, true)) {
    $selectedColor = '#5b667a';
}

$formData = [
    'nombre' => (string) $product['nombre'],
    'precio' => (float) $product['costo_unitario'],
    'categoria' => (string) $product['unidad'],
    'stock_inicial' => (float) $product['stock_actual'],
    'stock_minimo' => (float) $product['stock_minimo'],
];

$pageTitle = 'Editar producto | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<?php
$headerTitle = 'Editar producto';
$submitLabel = 'Guardar cambios';
$backUrl = '/Drinks_house/modules/productos.php';
$previewIcon = '🖊';
$showDeleteButton = true;
$deleteId = $id;

require __DIR__ . '/partials/producto_form.php';
?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
