<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$pdo = getPDO();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = trim($_POST['rol'] ?? 'cajero');
    $password = (string) ($_POST['password'] ?? '');

    if ($nombre === '' || $email === '' || $password === '') {
        $error = 'Nombre, correo y contrasena son obligatorios.';
    } else {
        $sql = 'INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (:nombre, :email, :password_hash, :rol)';
        $stmt = $pdo->prepare($sql);

        try {
            $stmt->execute([
                ':nombre' => $nombre,
                ':email' => $email,
                ':password_hash' => password_hash($password, PASSWORD_BCRYPT),
                ':rol' => $rol === 'admin' ? 'admin' : 'cajero',
            ]);
            header('Location: usuarios.php?ok=1');
            exit;
        } catch (Throwable $e) {
            $error = 'No se pudo crear usuario. Verifica que el correo no exista.';
        }
    }
}

$users = $pdo->query('SELECT id, nombre, email, rol, activo, fecha_creacion FROM usuarios ORDER BY id DESC')->fetchAll();

$pageTitle = 'Usuarios | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h5 mb-3">Crear usuario</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if (isset($_GET['ok'])): ?>
                    <div class="alert alert-success">Usuario creado correctamente.</div>
                <?php endif; ?>

                <form method="post" class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Correo</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Contrasena</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Rol</label>
                        <select class="form-select" name="rol">
                            <option value="cajero">Cajero</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary w-100">Guardar usuario</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Usuarios del sistema</h2>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Estado</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo (int) $u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($u['rol'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (bool) $u['activo'] ? 'Activo' : 'Inactivo'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
