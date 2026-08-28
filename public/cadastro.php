<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_perfil'] === 'usuario') {
        header("Location: ../views/portal.php");
    } else {
        header("Location: ../views/dashboard.php");
    }
    exit();
}

require_once __DIR__ . "/../src/Helpers/Csrf.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once __DIR__ . "/../src/Controllers/AuthController.php";
    $auth = new AuthController();
    $auth->processarCadastro();
}

?>

<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookHub - Criar Conta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet" />
</head>

<body class="bh-login-wrapper">

    <?php include __DIR__ . '/../includes/toast.php'; ?>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none">
                        <h1 class="h3 fw-bold text-white">Book<span style="color: var(--bh-accent);">Hub</span></h1>
                    </a>
                    <p class="text-white-50">Crie sua conta de leitor</p>
                </div>

                <div class="card bh-login-card p-4">
                    <div class="card-body">
                        <h4 class="card-title text-center mb-4 fw-semibold">
                            Criar Conta
                        </h4>

                        <form action="cadastro.php" method="POST">
                            <?php echo Csrf::field(); ?>
                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome Completo</label>
                                <input type="text" name="nome" id="nome" class="form-control"
                                    placeholder="Seu nome completo"
                                    value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>" required />
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">E-mail</label>
                                <input type="email" name="email" id="email" class="form-control"
                                    placeholder="exemplo@bookhub.com"
                                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required />
                            </div>

                            <div class="mb-3">
                                <label for="senha" class="form-label">Senha</label>
                                <input type="password" name="senha" id="senha" class="form-control"
                                    placeholder="••••••••" minlength="6" required />
                                <small class="text-muted">Mínimo de 6 caracteres.</small>
                            </div>

                            <div class="mb-3">
                                <label for="confirmar_senha" class="form-label">Confirmar Senha</label>
                                <input type="password" name="confirmar_senha" id="confirmar_senha" class="form-control"
                                    placeholder="••••••••" minlength="6" required />
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-bh-primary p-2 fw-semibold">
                                    Criar Conta
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none text-white-50 small">Já tem uma conta? Entrar</a>
                </div>
                <div class="text-center mt-2">
                    <a href="index.php" class="text-decoration-none text-white-50 small">
                        <i class="fa-solid fa-arrow-left me-1"></i> Ver catálogo sem entrar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
