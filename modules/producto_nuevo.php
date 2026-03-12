<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureInventarioColorColumn($pdo);
$error = null;

$allowedColors = ['#5b667a', '#f4c746', '#ff5757', '#24bea5', '#7c3aed', '#f97316'];
$selectedColor = '#5b667a';

$formData = [
    'nombre' => '',
    'precio' => 0,
    'categoria' => 'General',
    'stock_inicial' => 0,
    'stock_minimo' => 0,
];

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

    $selectedColor = $chipColor;
    $formData = [
        'nombre' => $nombre,
        'precio' => $precio,
        'categoria' => $unidad,
        'stock_inicial' => max(0, $stockInicial),
        'stock_minimo' => max(0, $stockMinimo),
    ];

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
            // Guardamos precio en costo_unitario para reutilizar tabla inventario actual.
            $stmt = $pdo->prepare('INSERT INTO inventario (nombre, unidad, chip_color, costo_unitario, stock_actual, stock_minimo) VALUES (:nombre, :unidad, :chip_color, :costo_unitario, :stock_actual, :stock_minimo)');
            $stmt->execute([
                ':nombre' => $nombre,
                ':unidad' => $unidad !== '' ? $unidad : 'General',
                ':chip_color' => $chipColor,
                ':costo_unitario' => $precio,
                ':stock_actual' => max(0, $stockInicial),
                ':stock_minimo' => max(0, $stockMinimo),
            ]);

            header('Location: /Drinks_house/modules/productos.php?ok=1');
            exit;
        } catch (Throwable $e) {
            $error = 'No se pudo guardar. Verifica que el nombre no exista ya.';
        }
    }
}

$pageTitle = 'Nuevo producto | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<?php
$headerTitle = 'Nuevo producto';
$submitLabel = 'Anadir producto';
$backUrl = '/Drinks_house/modules/productos.php';
$previewIcon = '🖼';

require __DIR__ . '/partials/producto_form.php';
?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
