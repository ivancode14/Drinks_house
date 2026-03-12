<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pdo = getPDO();
$error = null;

$editingId = (int) ($_GET['edit_id'] ?? 0);
$editing = null;

if ($editingId > 0) {
    $sel = $pdo->prepare('SELECT id, fecha, categoria, descripcion, monto FROM egresos WHERE id = :id LIMIT 1');
    $sel->execute([':id' => $editingId]);
    $editing = $sel->fetch() ?: null;
    if (!$editing) {
        $editingId = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $del = $pdo->prepare('DELETE FROM egresos WHERE id = :id');
            $del->execute([':id' => $deleteId]);
        }
        header('Location: egresos.php?deleted=1');
        exit;
    }

    $recordId = (int) ($_POST['id'] ?? 0);
    $fecha = trim((string) ($_POST['fecha'] ?? ''));
    $categoria = trim($_POST['categoria'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $monto = (float) ($_POST['monto'] ?? 0);

    if (strlen($fecha) === 16) {
        $fecha .= ':00';
    }
    $fecha = str_replace('T', ' ', $fecha);

    if ($categoria === '' || $monto <= 0) {
        $error = 'La categoria es obligatoria y el monto debe ser mayor a 0.';
        if ($action === 'update' && $recordId > 0) {
            $editingId = $recordId;
            $editing = [
                'id' => $recordId,
                'fecha' => $fecha,
                'categoria' => $categoria,
                'descripcion' => $descripcion,
                'monto' => $monto,
            ];
        }
    } else {
        if ($action === 'update' && $recordId > 0) {
            $sql = 'UPDATE egresos SET fecha = :fecha, categoria = :categoria, descripcion = :descripcion, monto = :monto WHERE id = :id';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id' => $recordId,
                ':fecha' => $fecha !== '' ? $fecha : date('Y-m-d H:i:s'),
                ':categoria' => $categoria,
                ':descripcion' => $descripcion,
                ':monto' => $monto,
            ]);

            header('Location: egresos.php?updated=1');
            exit;
        }

        $sql = 'INSERT INTO egresos (fecha, categoria, descripcion, monto) VALUES (:fecha, :categoria, :descripcion, :monto)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':fecha' => $fecha !== '' ? $fecha : date('Y-m-d H:i:s'),
            ':categoria' => $categoria,
            ':descripcion' => $descripcion,
            ':monto' => $monto,
        ]);

        header('Location: egresos.php?ok=1');
        exit;
    }
}

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$totalRows = (int) $pdo->query('SELECT COUNT(*) FROM egresos')->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$recentStmt = $pdo->prepare('SELECT id, fecha, categoria, descripcion, monto FROM egresos ORDER BY fecha DESC LIMIT :limit OFFSET :offset');
$recentStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$recentStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$recentStmt->execute();
$recent = $recentStmt->fetchAll();

$isEditing = $editing !== null;
$formFecha = $isEditing
    ? date('Y-m-d\TH:i', strtotime((string) $editing['fecha']))
    : date('Y-m-d H:i:s');
$formCategoria = $isEditing ? (string) $editing['categoria'] : '';
$formDescripcion = $isEditing ? (string) $editing['descripcion'] : '';
$formMonto = $isEditing ? (float) $editing['monto'] : 0;

$pageTitle = 'Egresos | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h5 mb-3"><?php echo $isEditing ? 'Editar egreso' : 'Registrar Egreso'; ?></h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if (isset($_GET['ok'])): ?>
                    <div class="alert alert-success">Egreso registrado correctamente.</div>
                <?php endif; ?>
                <?php if (isset($_GET['updated'])): ?>
                    <div class="alert alert-success">Egreso actualizado correctamente.</div>
                <?php endif; ?>
                <?php if (isset($_GET['deleted'])): ?>
                    <div class="alert alert-warning">Egreso eliminado correctamente.</div>
                <?php endif; ?>

                <form method="post" class="row g-3">
                    <input type="hidden" name="action" value="<?php echo $isEditing ? 'update' : 'create'; ?>">
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="id" value="<?php echo (int) $editing['id']; ?>">
                    <?php endif; ?>

                    <div class="col-12">
                        <label class="form-label"><?php echo $isEditing ? 'Fecha y hora' : 'Fecha y hora de la computadora'; ?></label>
                        <?php if ($isEditing): ?>
                            <input type="datetime-local" name="fecha" class="form-control" value="<?php echo htmlspecialchars($formFecha, ENT_QUOTES, 'UTF-8'); ?>" required>
                        <?php else: ?>
                            <input type="text" id="fecha_actual_equipo" class="form-control" readonly>
                            <input type="hidden" name="fecha" id="fecha_actual_hidden" value="<?php echo htmlspecialchars((string) $formFecha, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Categoria</label>
                        <input type="text" name="categoria" class="form-control" placeholder="Ej: Compra insumos" value="<?php echo htmlspecialchars($formCategoria, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Descripcion</label>
                        <textarea name="descripcion" class="form-control" rows="3" placeholder="Detalle del egreso"><?php echo htmlspecialchars($formDescripcion, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Monto</label>
                        <input type="number" step="0.01" min="0.01" name="monto" class="form-control" value="<?php echo $formMonto > 0 ? htmlspecialchars((string) $formMonto, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-danger w-100"><?php echo $isEditing ? 'Actualizar egreso' : 'Guardar egreso'; ?></button>
                    </div>
                    <?php if ($isEditing): ?>
                        <div class="col-12">
                            <a href="/Drinks_house/modules/egresos.php" class="btn btn-outline-secondary w-100">Cancelar edicion</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Ultimos egresos</h2>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Categoria</th>
                            <th>Descripcion</th>
                            <th>Monto</th>
                            <th>Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['fecha'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['categoria'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string) $row['descripcion'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="fw-semibold text-danger"><?php echo money((float) $row['monto']); ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="/Drinks_house/modules/egresos.php?edit_id=<?php echo (int) $row['id']; ?>">Editar</a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger js-open-delete-egreso"
                                            data-id="<?php echo (int) $row['id']; ?>"
                                            data-cat="<?php echo htmlspecialchars((string) $row['categoria'], ENT_QUOTES, 'UTF-8'); ?>"
                                        >Eliminar</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-2">
                    <small class="text-muted">Pagina <?php echo $page; ?> de <?php echo $totalPages; ?> (<?php echo $totalRows; ?> registros)</small>
                    <div class="d-flex gap-2">
                        <?php if ($page > 1): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="/Drinks_house/modules/egresos.php?page=<?php echo $page - 1; ?>">Anterior</a>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-secondary" disabled>Anterior</button>
                        <?php endif; ?>

                        <?php if ($page < $totalPages): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="/Drinks_house/modules/egresos.php?page=<?php echo $page + 1; ?>">Siguiente</a>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-secondary" disabled>Siguiente</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="confirm-modal" id="deleteEgresoModal" aria-hidden="true">
    <div class="confirm-modal__backdrop" data-close-delete-egreso></div>
    <div class="confirm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="deleteEgresoTitle">
        <h3 id="deleteEgresoTitle" class="confirm-modal__title">Eliminar egreso</h3>
        <p class="confirm-modal__text">Se eliminara el egreso de categoria: <strong id="deleteEgresoCat">-</strong>.</p>
        <p class="confirm-modal__text text-danger">Esta accion no se puede deshacer.</p>

        <form method="post" id="deleteEgresoForm">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteEgresoId" value="0">
            <div class="confirm-modal__actions">
                <button type="button" class="btn btn-outline-secondary" data-close-delete-egreso>Cancelar</button>
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const visible = document.getElementById('fecha_actual_equipo');
    const hidden = document.getElementById('fecha_actual_hidden');
    const modal = document.getElementById('deleteEgresoModal');
    const deleteId = document.getElementById('deleteEgresoId');
    const deleteCat = document.getElementById('deleteEgresoCat');
    const openButtons = document.querySelectorAll('.js-open-delete-egreso');
    const closeButtons = document.querySelectorAll('[data-close-delete-egreso]');

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function syncNow() {
        const now = new Date();
        const y = now.getFullYear();
        const m = pad(now.getMonth() + 1);
        const d = pad(now.getDate());
        const h = pad(now.getHours());
        const i = pad(now.getMinutes());
        const s = pad(now.getSeconds());

        visible.value = d + '/' + m + '/' + y + ' ' + h + ':' + i + ':' + s;
        hidden.value = y + '-' + m + '-' + d + ' ' + h + ':' + i + ':' + s;
    }

    if (visible && hidden) {
        syncNow();
        setInterval(syncNow, 1000);
    }

    if (modal && deleteId && deleteCat) {
        function openModal(id, cat) {
            deleteId.value = id;
            deleteCat.textContent = cat;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
        }

        openButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal(btn.getAttribute('data-id') || '0', btn.getAttribute('data-cat') || '-');
            });
        });

        closeButtons.forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
