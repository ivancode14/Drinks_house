<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Metodo no permitido.';
    exit;
}

$pdo = getPDO();
$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: /Drinks_house/modules/productos.php?error_delete=1');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM inventario WHERE id = :id');
    $stmt->execute([':id' => $id]);

    header('Location: /Drinks_house/modules/productos.php?deleted=1');
    exit;
} catch (Throwable $e) {
    header('Location: /Drinks_house/modules/productos.php?error_delete=1');
    exit;
}
