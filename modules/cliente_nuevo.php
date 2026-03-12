<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureClientesTable($pdo);

$error = null;
$formData = [
    'nombre' => '',
    'telefono' => '',
    'email' => '',
    'direccion' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = mb_substr(trim((string) ($_POST['nombre'] ?? '')), 0, 120);
    $telefono = mb_substr(trim((string) ($_POST['telefono'] ?? '')), 0, 40);
    $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 120);
    $direccion = mb_substr(trim((string) ($_POST['direccion'] ?? '')), 0, 160);

    $formData = [
        'nombre' => $nombre,
        'telefono' => $telefono,
        'email' => $email,
        'direccion' => $direccion,
    ];

    if ($nombre === '') {
        $error = 'El nombre del cliente es obligatorio.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email no es valido.';
    } else {
        try {
            createAndSelectClient($pdo, $nombre);
            header('Location: /Drinks_house/modules/clientes.php?saved=1');
            exit;
        } catch (Throwable $e) {
            $error = 'No se pudo guardar. Verifica que el nombre no exista ya.';
        }
    }
}

$pageTitle = 'Nuevo cliente | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="new-product-page">
    <header class="new-product-head">
        <a href="/Drinks_house/modules/clientes.php" class="new-product-back">&larr;</a>
        <h1>Nuevo cliente</h1>
    </header>

    <form method="post" class="new-product-form">
        <section class="preview-area">
            <div class="color-selector">
                <div class="preview-color" style="background:#5b667a;"></div>
                <small class="text-muted">Cliente</small>
            </div>

            <div class="preview-card" style="background:#5b667a;">
                <div class="preview-main" id="previewClientName"><?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="preview-footer">
                    <span id="previewClientShort"><?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><?php echo htmlspecialchars((string) $formData['telefono'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <div class="preview-image"><i class="bi bi-person"></i></div>
        </section>

        <section class="tab-pane active" data-pane="registro">
            <div class="field-wrap">
                <label>Nombre del cliente</label>
                <input type="text" name="nombre" id="inputClienteNombre" value="<?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="field-wrap">
                <label>Telefono</label>
                <input type="text" name="telefono" value="<?php echo htmlspecialchars((string) $formData['telefono'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Opcional">
            </div>

            <div class="field-wrap">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars((string) $formData['email'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Opcional">
            </div>

            <div class="field-wrap">
                <label>Direccion</label>
                <input type="text" name="direccion" value="<?php echo htmlspecialchars((string) $formData['direccion'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Opcional">
            </div>
        </section>

        <?php if ($error): ?>
            <div class="alert alert-danger m-3"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="submit-wrap">
            <button class="btn submit-product-btn">Anadir cliente</button>
        </div>
    </form>
</section>

<script>
(function () {
    const inputNombre = document.getElementById('inputClienteNombre');
    const previewName = document.getElementById('previewClientName');
    const previewShort = document.getElementById('previewClientShort');

    if (!inputNombre || !previewName || !previewShort) {
        return;
    }

    const updatePreview = function () {
        const nombre = (inputNombre.value || '').trim();
        const text = nombre.length ? nombre : 'Nombre';
        previewName.textContent = text;
        previewShort.textContent = text;
    };

    inputNombre.addEventListener('input', updatePreview);
    updatePreview();
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
