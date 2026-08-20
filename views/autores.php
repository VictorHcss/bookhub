<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_perfil'] === 'usuario') {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/AutorController.php";
$controller = new AutorController();
$controller->gerenciarRequisicao();
$autores = $controller->listar();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Gerenciar Autores</title>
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
                <h1 class="h3 text-gray-800"><i class="fa-solid fa-feather me-2 text-primary"></i>Gestão de Autores</h1>
                <p class="text-muted">Cadastre escritores para organizar o acervo de livros do BookHub.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['mensagem_autor'])): ?>
            <div class="alert alert-<?php echo $_SESSION['mensagem_autor']['tipo']; ?> alert-dismissible fade show"
                role="alert">
                <?php
                echo $_SESSION['mensagem_autor']['texto'];
                unset($_SESSION['mensagem_autor']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0 bg-white p-3">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-semibold">Novo Autor</h5>
                        <form action="autores.php" method="POST">
                            <input type="hidden" name="acao" value="cadastrar">

                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome Completo</label>
                                <input type="text" name="nome" id="nome" class="form-control"
                                    placeholder="Ex: J. R. R. Tolkien" required>
                            </div>

                            <div class="mb-3">
                                <label for="nacionalidade" class="form-label">Nacionalidade</label>
                                <input type="text" name="nacionalidade" id="nacionalidade" class="form-control"
                                    placeholder="Ex: Britânica">
                            </div>

                            <div class="mb-3">
                                <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                                <input type="date" name="data_nascimento" id="data_nascimento" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="biografia" class="form-label">Biografia</label>
                                <textarea name="biografia" id="biografia" class="form-control" rows="3"
                                    placeholder="Breve resumo da vida do autor..."></textarea>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary fw-semibold">
                                    <i class="fa-solid fa-plus me-1"></i> Cadastrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm border-0 bg-white p-3">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-semibold">Autores Registrados</h5>

                        <?php if (empty($autores)): ?>
                            <p class="text-muted text-center py-4">Nenhum autor cadastrado ainda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nome</th>
                                            <th>Nacionalidade</th>
                                            <th>Nascimento</th>
                                            <th style="width: 20%;" class="text-center">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($autores as $aut): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($aut['nome']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($aut['nacionalidade'] ?? 'Não informada'); ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    echo !empty($aut['data_nascimento'])
                                                        ? date('d/m/Y', strtotime($aut['data_nascimento']))
                                                        : 'Não informada';
                                                    ?>
                                                </td>
                                                <td class="text-center">
                                                    <form action="autores.php" method="POST"
                                                        onsubmit="return confirm('Tem certeza que deseja remover este autor?');"
                                                        style="display:inline;">
                                                        <input type="hidden" name="acao" value="excluir">
                                                        <input type="hidden" name="id" value="<?php echo $aut['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="fa-regular fa-trash-can"></i> Remover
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