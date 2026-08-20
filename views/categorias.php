<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_perfil'] === 'usuario') {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/CategoriaController.php";
$controller = new CategoriaController();

$controller->gerenciarRequisicao();

$categorias = $controller->listar();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Gerenciar Categorias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="dashboard.php">BookHub Admin</a>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav">
                    <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                        <i class="fa-solid fa-arrow-left"></i> Voltar ao Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row mb-4">
            <div class="col">
                <h1 class="h3 text-gray-800"><i class="fa-solid fa-tags me-2 text-primary"></i>Gestão de Categorias</h1>
                <p class="text-muted">Adicione ou remova os gêneros literários do acervo do BookHub.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['mensagem_categoria'])): ?>
            <div class="alert alert-<?php echo $_SESSION['mensagem_categoria']['tipo']; ?> alert-dismissible fade show"
                role="alert">
                <?php
                echo $_SESSION['mensagem_categoria']['texto'];
                unset($_SESSION['mensagem_categoria']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0 bg-white p-3">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-semibold">Nova Categoria</h5>
                        <form action="categorias.php" method="POST">
                            <input type="hidden" name="acao" value="cadastrar">

                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome da Categoria</label>
                                <input type="text" name="nome" id="nome" class="form-control"
                                    placeholder="Ex: Fantasia, Romance, TI" required>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary fw-semibold">
                                    <i class="fa-solid fa-plus me-1"></i> Adicionar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm border-0 bg-white p-3">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-semibold">Categorias Cadastradas</h5>

                        <?php if (empty($categorias)): ?>
                            <p class="text-muted text-center py-4">Nenhuma categoria cadastrada ainda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 10%;">ID</th>
                                            <th>Nome</th>
                                            <th style="width: 20%;" class="text-center">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categorias as $cat): ?>
                                            <tr>
                                                <td><strong>#<?php echo $cat['id']; ?></strong></td>
                                                <td><?php echo htmlspecialchars($cat['nome']); ?></td>
                                                <td class="text-center">
                                                    <form action="categorias.php" method="POST"
                                                        onsubmit="return confirm('Tem certeza que deseja excluir esta categoria?');"
                                                        style="display:inline;">
                                                        <input type="hidden" name="acao" value="excluir">
                                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            title="Excluir Categoria">
                                                            <i class="fa-regular fa-trash-can"></i> Excluir
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>