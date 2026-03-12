<?php
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    header('Location: /Drinks_house/index.php');
    exit;
}

$pdo = getPDO();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Completa correo y contrasena.';
    } elseif (!loginUser($pdo, $email, $password)) {
        $error = 'Credenciales invalidas.';
    } else {
        header('Location: /Drinks_house/index.php');
        exit;
    }
}

$pageTitle = 'Login | Drinks House Burgers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h5 mb-3">Iniciar sesion</h1>
                <p class="text-muted">Usa tu cuenta para acceder al sistema.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form method="post" class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Correo</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Contrasena</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-dark w-100">Entrar</button>
                    </div>
                </form>
                <hr>
                <small class="text-muted">Usuario inicial: admin@drinkshouse.com | Clave: admin123</small>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
