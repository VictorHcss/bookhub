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
    $auth->processarLogin();
}

?>

<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookHub - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="assets/css/style.css" rel="stylesheet" />
</head>

<body class="bh-login-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="text-center mb-4">
                    <h1 class="h3 fw-bold text-white">Book<span style="color: var(--bh-accent);">Hub</span></h1>
                    <p class="text-white-50">Sistema de Gerenciamento de Biblioteca</p>
                </div>

                <div class="card bh-login-card p-4">
                    <div class="card-body">
                        <h4 class="card-title text-center mb-4 fw-semibold">
                            Acessar Conta
                        </h4>

                        <?php if (isset($_SESSION['erro_login'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($_SESSION['erro_login']);
                                unset($_SESSION['erro_login']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['sucesso_cadastro'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($_SESSION['sucesso_cadastro']);
                                unset($_SESSION['sucesso_cadastro']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form action="login.php" method="POST">
                            <?php echo Csrf::field(); ?>
                            <div class="mb-3">
                                <label for="email" class="form-label">E-mail</label>
                                <input type="email" name="email" id="email" class="form-control"
                                    placeholder="exemplo@bookhub.com" required />
                            </div>

                            <div class="mb-3">
                                <label for="senha" class="form-label">Senha</label>
                                <input type="password" name="senha" id="senha" class="form-control"
                                    placeholder="••••••••" required />
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-bh-primary p-2 fw-semibold">
                                    Entrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <a href="#" class="text-decoration-none text-muted small">Esqueceu a senha?</a>
                </div>
                <div class="text-center mt-2">
                    <a href="cadastro.php" class="text-decoration-none text-white-50 small">Não tem conta? Criar conta</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>