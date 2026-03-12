<?php
/**
 * Variables esperadas:
 * - $headerTitle
 * - $submitLabel
 * - $backUrl
 * - $allowedColors
 * - $selectedColor
 * - $formData (nombre, precio, categoria, stock_inicial, stock_minimo)
 * - $error
 * - $previewIcon
 * - $showDeleteButton (opcional)
 * - $deleteId (opcional)
 */

$showDeleteButton = $showDeleteButton ?? false;
$deleteId = (int) ($deleteId ?? 0);
?>
<section class="new-product-page">
    <header class="new-product-head">
        <a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>" class="new-product-back">&larr;</a>
        <h1><?php echo htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
    </header>

    <form method="post" class="new-product-form" id="productFormShared">
        <section class="preview-area">
            <div class="color-selector">
                <div class="preview-color" id="previewColor"></div>
                <div class="color-palette" role="radiogroup" aria-label="Seleccionar color del producto">
                    <?php foreach ($allowedColors as $color): ?>
                        <label>
                            <input type="radio" name="chip_color" value="<?php echo $color; ?>" <?php echo $selectedColor === $color ? 'checked' : ''; ?>>
                            <span style="background:<?php echo $color; ?>"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="preview-card" id="previewCard">
                <div class="preview-main" id="previewName"><?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="preview-footer">
                    <span id="previewShort"><?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span id="previewPrice"><?php echo guarani((float) $formData['precio']); ?></span>
                </div>
            </div>
            <div class="preview-image"><?php echo htmlspecialchars($previewIcon, ENT_QUOTES, 'UTF-8'); ?></div>
        </section>

        <section class="tab-pane active" data-pane="registro">
            <div class="field-wrap">
                <label>Nombre del producto</label>
                <input type="text" name="nombre" id="inputNombre" value="<?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="field-wrap">
                <label>Precio</label>
                <input type="number" step="1" min="0" inputmode="numeric" name="precio" id="inputPrecio" value="<?php echo (int) round((float) $formData['precio']); ?>">
            </div>

            <div class="field-wrap">
                <label>Categoria</label>
                <input type="text" name="categoria" value="<?php echo htmlspecialchars((string) $formData['categoria'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ej: Cerveza, Gaseosa, Trago">
            </div>

            <div class="field-wrap">
                <label>Stock inicial</label>
                <input type="number" step="0.01" min="0" name="stock_inicial" value="<?php echo (float) $formData['stock_inicial']; ?>">
            </div>

            <div class="field-wrap">
                <label>Stock minimo</label>
                <input type="number" step="0.01" min="0" name="stock_minimo" value="<?php echo (float) $formData['stock_minimo']; ?>">
            </div>
        </section>

        <?php if ($error): ?>
            <div class="alert alert-danger m-3"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="submit-wrap">
            <button class="btn submit-product-btn"><?php echo htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8'); ?></button>

            <?php if ($showDeleteButton && $deleteId > 0): ?>
                <button
                    type="button"
                    class="btn btn-outline-danger w-100 mt-2 js-open-delete-modal"
                    data-id="<?php echo $deleteId; ?>"
                    data-name="<?php echo htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                >
                    Eliminar producto
                </button>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php if ($showDeleteButton && $deleteId > 0): ?>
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
<?php endif; ?>

<script>
(function () {
    const inputNombre = document.getElementById('inputNombre');
    const inputPrecio = document.getElementById('inputPrecio');
    const previewName = document.getElementById('previewName');
    const previewShort = document.getElementById('previewShort');
    const previewPrice = document.getElementById('previewPrice');
    const previewColor = document.getElementById('previewColor');
    const previewCard = document.getElementById('previewCard');
    const colorInputs = document.querySelectorAll('input[name="chip_color"]');

    function updatePreview() {
        const name = (inputNombre.value || 'Nombre').trim();
        const price = Math.max(0, parseInt(inputPrecio.value || '0', 10) || 0);

        previewName.textContent = name.length ? name : 'Nombre';
        previewShort.textContent = name.length ? name : 'Nombre del producto';
        previewPrice.textContent = 'Gs. ' + price.toLocaleString('es-PY');
    }

    function updateColor() {
        const selected = document.querySelector('input[name="chip_color"]:checked');
        const color = selected ? selected.value : '#5b667a';
        previewColor.style.background = color;
        previewCard.style.background = color;
    }

    inputNombre.addEventListener('input', updatePreview);
    inputPrecio.addEventListener('input', updatePreview);
    colorInputs.forEach((input) => input.addEventListener('change', updateColor));

    updatePreview();
    updateColor();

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
