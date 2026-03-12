<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
ensureClientesTable($pdo);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'select_cliente') {
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        setCurrentSaleClientById($pdo, $clienteId);

        header('Location: /Drinks_house/modules/ingresos.php');
        exit;
    }

    if ($action === 'edit_cliente') {
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        $nuevoNombre = mb_substr(trim((string) ($_POST['nuevo_nombre'] ?? '')), 0, 120);

        if ($clienteId <= 0 || $nuevoNombre === '') {
            $error = 'Debes indicar un nombre valido.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT id, nombre FROM clientes WHERE id = :id AND activo = TRUE LIMIT 1');
                $stmt->execute([':id' => $clienteId]);
                $clienteDb = $stmt->fetch();

                if (!$clienteDb) {
                    $error = 'Cliente no encontrado.';
                } elseif (strcasecmp((string) $clienteDb['nombre'], 'Cliente general') === 0) {
                    $error = 'Cliente general no se puede renombrar.';
                } else {
                    $upd = $pdo->prepare('UPDATE clientes SET nombre = :nombre WHERE id = :id');
                    $upd->execute([
                        ':nombre' => $nuevoNombre,
                        ':id' => $clienteId,
                    ]);

                    if (strcasecmp(getCurrentSaleClient(), (string) $clienteDb['nombre']) === 0) {
                        setCurrentSaleClient($nuevoNombre);
                    }

                    header('Location: /Drinks_house/modules/clientes.php?updated=1');
                    exit;
                }
            } catch (Throwable $e) {
                $error = 'No se pudo editar el cliente.';
            }
        }
    }

    if ($action === 'delete_cliente') {
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);

        if ($clienteId <= 0) {
            $error = 'Cliente invalido.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT id, nombre FROM clientes WHERE id = :id AND activo = TRUE LIMIT 1');
                $stmt->execute([':id' => $clienteId]);
                $clienteDb = $stmt->fetch();

                if (!$clienteDb) {
                    $error = 'Cliente no encontrado.';
                } elseif (strcasecmp((string) $clienteDb['nombre'], 'Cliente general') === 0) {
                    $error = 'Cliente general no se puede eliminar.';
                } else {
                    $del = $pdo->prepare('UPDATE clientes SET activo = FALSE WHERE id = :id');
                    $del->execute([':id' => $clienteId]);

                    if (strcasecmp(getCurrentSaleClient(), (string) $clienteDb['nombre']) === 0) {
                        setCurrentSaleClient('Cliente general');
                    }

                    header('Location: /Drinks_house/modules/clientes.php?deleted=1');
                    exit;
                }
            } catch (Throwable $e) {
                $error = 'No se pudo eliminar el cliente.';
            }
        }
    }
}

$q = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT id, nombre FROM clientes WHERE activo = TRUE';
$params = [];

if ($q !== '') {
    $sql .= ' AND nombre ILIKE :q';
    $params[':q'] = '%' . $q . '%';
}

$sql .= " ORDER BY CASE WHEN LOWER(nombre) = 'cliente general' THEN 0 ELSE 1 END, nombre ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clientes = $stmt->fetchAll();

$totalClientes = count($clientes);

$hideMobileTopbar = true;
$pageTitle = 'Clientes | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="products-page clientes-like-products">
    <div class="products-head">
        <h1>Clientes (<?php echo $totalClientes; ?>)</h1>
        <a class="btn btn-sm btn-outline-secondary" href="/Drinks_house/modules/cliente_nuevo.php" aria-label="Agregar cliente">+</a>
    </div>

    <?php if (isset($_GET['saved'])): ?>
        <div class="alert alert-success m-3 mb-0">Cliente agregado correctamente.</div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success m-3 mb-0">Cliente actualizado correctamente.</div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-warning m-3 mb-0">Cliente eliminado correctamente.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger m-3 mb-0"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form method="get" action="/Drinks_house/modules/clientes.php" class="products-search">
        <input type="text" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar cliente por nombre">
        <button type="submit" class="btn btn-link">Buscar</button>
    </form>

    <div class="products-list">
        <?php foreach ($clientes as $cliente): ?>
            <?php
            $isGeneral = strcasecmp((string) $cliente['nombre'], 'Cliente general') === 0;
            $initials = mb_substr((string) $cliente['nombre'], 0, 2);
            $chipColor = ((int) $cliente['id'] % 2 === 0) ? '#f4c746' : '#5b667a';
            ?>
            <article class="product-row client-product-row">
                <div class="product-chip-wrap">
                    <div class="product-chip client-chip" style="background: <?php echo $chipColor; ?>;">
                        <?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>

                <form method="post" class="product-info client-select-form">
                    <input type="hidden" name="action" value="select_cliente">
                    <input type="hidden" name="cliente_id" value="<?php echo (int) $cliente['id']; ?>">
                    <button type="submit" class="client-select-btn">
                        <h3><?php echo htmlspecialchars((string) $cliente['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p><?php echo $isGeneral ? 'Predeterminado' : 'Cliente'; ?></p>
                    </button>
                </form>

                <div class="product-actions">
                    <div class="product-price"><?php echo $isGeneral ? 'Base' : 'Activo'; ?></div>
                    <?php if (!$isGeneral): ?>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary btn-edit-product"
                            data-open-edit-modal
                            data-id="<?php echo (int) $cliente['id']; ?>"
                            data-name="<?php echo htmlspecialchars((string) $cliente['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                        >Editar</button>

                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger btn-delete-product"
                            data-open-delete-modal
                            data-id="<?php echo (int) $cliente['id']; ?>"
                            data-name="<?php echo htmlspecialchars((string) $cliente['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                        >Eliminar</button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>

        <?php if (count($clientes) === 0): ?>
            <p class="clientes-empty">No se encontraron clientes.</p>
        <?php endif; ?>
    </div>
</section>

<div class="confirm-modal" id="editClientModal" aria-hidden="true">
    <div class="confirm-modal__backdrop" data-close-edit-modal></div>
    <div class="confirm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="editClientTitle">
        <h3 id="editClientTitle" class="confirm-modal__title">Editar cliente</h3>
        <p class="confirm-modal__text">Cambia el nombre para mantener tu lista ordenada.</p>

        <form method="post" id="editClientForm">
            <input type="hidden" name="action" value="edit_cliente">
            <input type="hidden" name="cliente_id" id="editClientId" value="0">

            <div class="field-wrap p-0 border-0">
                <label for="editClientName" class="mb-1">Nombre del cliente</label>
                <input type="text" id="editClientName" name="nuevo_nombre" maxlength="120" required>
            </div>

            <div class="confirm-modal__actions">
                <button type="button" class="btn btn-outline-secondary" data-close-edit-modal>Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<div class="confirm-modal" id="deleteClientModal" aria-hidden="true">
    <div class="confirm-modal__backdrop" data-close-delete-modal></div>
    <div class="confirm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="deleteClientTitle">
        <h3 id="deleteClientTitle" class="confirm-modal__title">Eliminar cliente</h3>
        <p class="confirm-modal__text">Se va a eliminar <strong id="deleteClientName">cliente</strong> de tu lista activa.</p>
        <p class="confirm-modal__text">No se borrara tu historial de ventas, solo se ocultara para nuevas operaciones.</p>

        <form method="post" id="deleteClientForm">
            <input type="hidden" name="action" value="delete_cliente">
            <input type="hidden" name="cliente_id" id="deleteClientId" value="0">

            <div class="confirm-modal__actions">
                <button type="button" class="btn btn-outline-secondary" data-close-delete-modal>Cancelar</button>
                <button type="submit" class="btn btn-danger">Si, eliminar cliente</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const editModal = document.getElementById('editClientModal');
    const deleteModal = document.getElementById('deleteClientModal');

    if (!editModal || !deleteModal) {
        return;
    }

    const editIdInput = document.getElementById('editClientId');
    const editNameInput = document.getElementById('editClientName');
    const deleteIdInput = document.getElementById('deleteClientId');
    const deleteNameTarget = document.getElementById('deleteClientName');

    const openEditButtons = document.querySelectorAll('[data-open-edit-modal]');
    const openDeleteButtons = document.querySelectorAll('[data-open-delete-modal]');
    const closeEditButtons = document.querySelectorAll('[data-close-edit-modal]');
    const closeDeleteButtons = document.querySelectorAll('[data-close-delete-modal]');

    const openModal = function (modal) {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    };

    const closeModal = function (modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');

        if (!editModal.classList.contains('is-open') && !deleteModal.classList.contains('is-open')) {
            document.body.classList.remove('modal-open');
        }
    };

    openEditButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const id = button.getAttribute('data-id') || '0';
            const name = button.getAttribute('data-name') || '';

            editIdInput.value = id;
            editNameInput.value = name;
            openModal(editModal);
            editNameInput.focus();
        });
    });

    openDeleteButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const id = button.getAttribute('data-id') || '0';
            const name = button.getAttribute('data-name') || 'cliente';

            deleteIdInput.value = id;
            deleteNameTarget.textContent = name;
            openModal(deleteModal);
        });
    });

    closeEditButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            closeModal(editModal);
        });
    });

    closeDeleteButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            closeModal(deleteModal);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        closeModal(editModal);
        closeModal(deleteModal);
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
