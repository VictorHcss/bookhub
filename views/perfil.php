<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/PerfilController.php";
require_once __DIR__ . "/../src/Helpers/Csrf.php";

$perfilController = new PerfilController();
$perfilController->processarAtualizacao();
$usuario = $perfilController->dadosAtuais();

// Leitor volta pro portal; bibliotecário/administrador voltam pro dashboard.
$voltarHref = ($_SESSION['user_perfil'] ?? '') === 'usuario' ? 'portal.php' : 'dashboard.php';
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Meu Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../public/assets/css/style.css" rel="stylesheet">
</head>

<body>

    <?php include __DIR__ . '/../includes/toast.php'; ?>

    <nav class="navbar navbar-expand-lg navbar-dark bh-navbar shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="<?php echo $voltarHref; ?>">Book<span>Hub</span></a>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav align-items-center">
                    <span class="nav-item text-light me-3 small">
                        Olá, <strong><?php echo htmlspecialchars($_SESSION['user_nome'] ?? ''); ?></strong>
                    </span>
                    <a href="senha.php" class="btn btn-outline-light btn-sm me-2" title="Alterar minha senha">
                        <i class="fa-solid fa-key"></i>
                    </a>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">

                <div class="mb-3">
                    <a href="<?php echo $voltarHref; ?>" class="text-decoration-none small">
                        <i class="fa-solid fa-arrow-left me-1"></i> Voltar
                    </a>
                </div>

                <div class="card bh-card p-3">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-semibold">
                            <i class="fa-solid fa-user me-2" style="color: var(--bh-primary);"></i>Meu perfil
                        </h5>

                        <form action="perfil.php" method="POST">
                            <?php echo Csrf::field(); ?>

                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome completo *</label>
                                <input type="text" name="nome" id="nome" class="form-control"
                                       value="<?php echo htmlspecialchars($usuario['nome'] ?? ''); ?>" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">E-mail *</label>
                                <input type="email" name="email" id="email" class="form-control"
                                       value="<?php echo htmlspecialchars($usuario['email'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Perfil</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst($usuario['perfil'] ?? '')); ?>" disabled>
                                <small class="text-muted">O perfil de acesso só pode ser alterado por um administrador.</small>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-bh-primary fw-semibold">
                                    <i class="fa-solid fa-check me-1"></i> Salvar alterações
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="senha.php" class="text-decoration-none small">
                        <i class="fa-solid fa-key me-1"></i> Alterar minha senha
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
