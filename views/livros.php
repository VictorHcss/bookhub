<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_perfil']) ||
    $_SESSION['user_perfil'] === 'usuario'
) {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/LivroController.php";

$controller = new LivroController();
$controller->gerenciarRequisicao();

$livros = $controller->listarLivros();
$autores = $controller->listarAutoresAux();
$categorias = $controller->listarCategoriasAux();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Gerenciar Livros</title>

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

    <div class="container mt-5 mb-5">

        <div class="row mb-4">
            <div class="col">
                <h1 class="h3 text-gray-800">
                    <i class="fa-solid fa-book me-2 text-primary"></i>
                    Gestão de Livros
                </h1>

                <p class="text-muted">
                    Catalogação e controle de obras do acervo.
                </p>
            </div>
        </div>

        <?php if (isset($_SESSION['mensagem_livro'])): ?>
            <div class="alert alert-<?php echo $_SESSION['mensagem_livro']['tipo']; ?> alert-dismissible fade show"
                role="alert">

                <?php
                echo $_SESSION['mensagem_livro']['texto'];
                unset($_SESSION['mensagem_livro']);
                ?>

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 bg-white p-4 mb-4">

            <h5 class="card-title mb-4 fw-semibold">
                Cadastrar Nova Obra
            </h5>

            <form action="livros.php" method="POST" enctype="multipart/form-data">

                <input type="hidden" name="acao" value="cadastrar">

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label for="imagem_capa" class="form-label">
                            Imagem da Capa (JPG ou PNG)
                        </label>

                        <input type="file" name="imagem_capa" id="imagem_capa" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label for="titulo" class="form-label">Título *</label>

                        <input type="text" name="titulo" id="titulo" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="subtitulo" class="form-label">Subtítulo</label>

                        <input type="text" name="subtitulo" id="subtitulo" class="form-control">
                    </div>

                </div>

                <div class="row">

                    <div class="col-md-3 mb-3">
                        <label for="isbn" class="form-label">ISBN *</label>

                        <input type="text" name="isbn" id="isbn" class="form-control" placeholder="Ex: 9788533613409"
                            required>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="editora" class="form-label">Editora</label>

                        <input type="text" name="editora" id="editora" class="form-control">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="ano_publicacao" class="form-label">
                            Ano de Publicação
                        </label>

                        <input type="number" name="ano_publicacao" id="ano_publicacao" class="form-control" min="1000"
                            max="<?php echo date('Y'); ?>">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="numero_paginas" class="form-label">
                            Nº de Páginas
                        </label>

                        <input type="number" name="numero_paginas" id="numero_paginas" class="form-control" min="1">
                    </div>

                </div>

                <div class="row">

                    <div class="col-md-4 mb-3">
                        <label for="autor_id" class="form-label">
                            Autor *
                        </label>

                        <select name="autor_id" id="autor_id" class="form-select" required>

                            <option value="">Selecione o Autor...</option>

                            <?php foreach ($autores as $aut): ?>
                                <option value="<?php echo $aut['id']; ?>">
                                    <?php echo htmlspecialchars($aut['nome']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="categoria_id" class="form-label">
                            Categoria *
                        </label>

                        <select name="categoria_id" id="categoria_id" class="form-select" required>

                            <option value="">Selecione a Categoria...</option>

                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['nome']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-2 mb-3">
                        <label for="quantidade_exemplares" class="form-label">
                            Exemplares *
                        </label>

                        <input type="number" name="quantidade_exemplares" id="quantidade_exemplares"
                            class="form-control" value="1" min="1" required>
                    </div>

                    <div class="col-md-2 mb-3">
                        <label for="localizacao_fisica" class="form-label">
                            Localização
                        </label>

                        <input type="text" name="localizacao_fisica" id="localizacao_fisica" class="form-control"
                            placeholder="Ex: Estante B3">
                    </div>

                </div>

                <div class="row">
                    <div class="col-12 mb-3">

                        <label for="sinopse" class="form-label">
                            Sinopse / Descrição
                        </label>

                        <textarea name="sinopse" id="sinopse" class="form-control" rows="3"></textarea>

                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    Salvar Livro no Acervo
                </button>

            </form>

        </div>

        <div class="card shadow-sm border-0 bg-white p-4">

            <h5 class="card-title mb-4 fw-semibold">
                Livros Cadastrados
            </h5>

            <?php if (empty($livros)): ?>

                <p class="text-muted text-center py-4">
                    Nenhum livro catalogado no sistema ainda.
                </p>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th style="width:80px;">Capa</th>
                                <th>Título</th>
                                <th>ISBN</th>
                                <th>Autor</th>
                                <th>Categoria</th>
                                <th class="text-center">Qtd</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($livros as $livro): ?>

                                <tr>

                                    <td>
                                        <?php if (!empty($livro['imagem_capa'])): ?>

                                            <img src="../public/uploads/<?php echo htmlspecialchars($livro['imagem_capa']); ?>"
                                                alt="Capa" class="img-thumbnail"
                                                style="max-height:70px; max-width:60px; object-fit:cover;">

                                        <?php else: ?>

                                            <div class="bg-secondary text-white text-center rounded d-flex align-items-center justify-content-center"
                                                style="height:70px;width:55px;font-size:10px;">

                                                Sem Capa

                                            </div>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($livro['titulo']); ?>
                                        </strong>

                                        <?php if (!empty($livro['subtitulo'])): ?>
                                            <br>

                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($livro['subtitulo']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <code class="text-dark">
                                                            <?php echo htmlspecialchars($livro['isbn']); ?>
                                                        </code>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($livro['autor_nome']); ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo htmlspecialchars($livro['categoria_nome']); ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <?php echo (int) $livro['quantidade_exemplares']; ?>
                                    </td>

                                    <td class="text-center">

                                        <form action="livros.php" method="POST" style="display:inline;"
                                            onsubmit="return confirm('Deseja remover esta obra?');">

                                            <input type="hidden" name="acao" value="excluir">

                                            <input type="hidden" name="id" value="<?php echo $livro['id']; ?>">

                                            <button type="submit" class="btn btn-sm btn-outline-danger">

                                                <i class="fa-regular fa-trash-can"></i>
                                                Remover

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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>