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

$filtros = [
    'titulo' => trim($_GET['titulo'] ?? ''),
    'isbn' => trim($_GET['isbn'] ?? ''),
    'editora' => trim($_GET['editora'] ?? ''),
    'ano_publicacao' => trim($_GET['ano_publicacao'] ?? ''),
    'autor_id' => $_GET['autor_id'] ?? '',
    'categoria_id' => $_GET['categoria_id'] ?? '',
    'status' => $_GET['status'] ?? '',
];

$porPagina = 12;
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

$livros = $controller->listarLivros($filtros, $pagina, $porPagina);
$totalLivros = $controller->contarLivros($filtros);
$totalPaginas = max(1, (int) ceil($totalLivros / $porPagina));
$autores = $controller->listarAutoresAux();
$categorias = $controller->listarCategoriasAux();

$pageTitle = 'Gerenciar Livros';
$activePage = 'livros';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title">
            <i class="fa-solid fa-book me-2" style="color: var(--bh-primary);"></i>
            Gestão de Livros
        </h1>
        <p class="bh-page-subtitle">Catalogação e controle de obras do acervo.</p>
    </div>
</div>

<div class="card bh-card p-4 mb-4">
    <h5 class="card-title mb-4 fw-semibold">Cadastrar Nova Obra</h5>

    <form action="livros.php" method="POST" enctype="multipart/form-data" id="formCadastrarLivro">
        <?php echo Csrf::field(); ?>
        <input type="hidden" name="acao" value="cadastrar">

        <div class="row">
            <div class="col-md-6 mb-4">
                <label for="imagem_capa" class="form-label">Imagem da Capa (JPG ou PNG)</label>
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
                <input type="text" name="isbn" id="isbn" class="form-control" placeholder="Ex: 9788533613409" required>
            </div>
            <div class="col-md-3 mb-3">
                <label for="editora" class="form-label">Editora</label>
                <input type="text" name="editora" id="editora" class="form-control">
            </div>
            <div class="col-md-3 mb-3">
                <label for="ano_publicacao" class="form-label">Ano de Publicação</label>
                <input type="number" name="ano_publicacao" id="ano_publicacao" class="form-control" min="1000" max="<?php echo date('Y'); ?>">
            </div>
            <div class="col-md-3 mb-3">
                <label for="numero_paginas" class="form-label">Nº de Páginas</label>
                <input type="number" name="numero_paginas" id="numero_paginas" class="form-control" min="1">
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="autor_id" class="form-label">Autor *</label>
                <select name="autor_id" id="autor_id" class="form-select" required>
                    <option value="">Selecione o Autor...</option>
                    <?php foreach ($autores as $aut): ?>
                        <option value="<?php echo (int) $aut['id']; ?>"><?php echo htmlspecialchars($aut['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label for="categoria_id" class="form-label">Categoria *</label>
                <select name="categoria_id" id="categoria_id" class="form-select" required>
                    <option value="">Selecione a Categoria...</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>"><?php echo htmlspecialchars($cat['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 mb-3">
                <label for="quantidade_exemplares" class="form-label">Exemplares *</label>
                <input type="number" name="quantidade_exemplares" id="quantidade_exemplares" class="form-control" value="1" min="1" required>
            </div>
            <div class="col-md-2 mb-3">
                <label for="localizacao_fisica" class="form-label">Localização</label>
                <input type="text" name="localizacao_fisica" id="localizacao_fisica" class="form-control" placeholder="Ex: Estante B3">
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-3">
                <label for="sinopse" class="form-label">Sinopse / Descrição</label>
                <textarea name="sinopse" id="sinopse" class="form-control" rows="3"></textarea>
            </div>
        </div>

        <button type="submit" class="btn btn-bh-primary" id="btnSalvarLivro">
            <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerSalvarLivro" role="status" aria-hidden="true"></span>
            <span id="textoSalvarLivro">Salvar Livro no Acervo</span>
        </button>
    </form>
</div>

<div class="card bh-card p-4">
    <h5 class="card-title mb-4 fw-semibold">Livros Cadastrados</h5>

    <form action="livros.php" method="GET" class="row g-3 align-items-end mb-4">
        <div class="col-md-3">
            <label for="filtro_titulo" class="form-label">Título</label>
            <input type="text" name="titulo" id="filtro_titulo" class="form-control"
                placeholder="Buscar por título..." value="<?php echo htmlspecialchars($filtros['titulo']); ?>">
        </div>
        <div class="col-md-2">
            <label for="filtro_isbn" class="form-label">ISBN</label>
            <input type="text" name="isbn" id="filtro_isbn" class="form-control"
                placeholder="Buscar por ISBN..." value="<?php echo htmlspecialchars($filtros['isbn']); ?>">
        </div>
        <div class="col-md-2">
            <label for="filtro_editora" class="form-label">Editora</label>
            <input type="text" name="editora" id="filtro_editora" class="form-control"
                placeholder="Editora..." value="<?php echo htmlspecialchars($filtros['editora']); ?>">
        </div>
        <div class="col-md-2">
            <label for="filtro_autor" class="form-label">Autor</label>
            <select name="autor_id" id="filtro_autor" class="form-select">
                <option value="">Todos</option>
                <?php foreach ($autores as $aut): ?>
                    <option value="<?php echo (int) $aut['id']; ?>" <?php echo ((string) $filtros['autor_id'] === (string) $aut['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($aut['nome']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label for="filtro_categoria" class="form-label">Categoria</label>
            <select name="categoria_id" id="filtro_categoria" class="form-select">
                <option value="">Todas</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((string) $filtros['categoria_id'] === (string) $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['nome']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="filtro_ano" class="form-label">Ano</label>
            <input type="number" name="ano_publicacao" id="filtro_ano" class="form-control" min="1000"
                max="<?php echo date('Y'); ?>" placeholder="Ex: 2020"
                value="<?php echo htmlspecialchars($filtros['ano_publicacao']); ?>">
        </div>
        <div class="col-md-2">
            <label for="filtro_status" class="form-label">Status</label>
            <select name="status" id="filtro_status" class="form-select">
                <option value="">Todos</option>
                <option value="disponivel" <?php echo $filtros['status'] === 'disponivel' ? 'selected' : ''; ?>>Disponível</option>
                <option value="emprestado" <?php echo $filtros['status'] === 'emprestado' ? 'selected' : ''; ?>>Emprestado</option>
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-bh-primary">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Filtrar
            </button>
            <a href="livros.php" class="btn btn-outline-secondary">Limpar filtros</a>
        </div>
    </form>

    <?php if (empty($livros)): ?>
        <p class="text-muted text-center py-4">Nenhum livro encontrado com os filtros selecionados.</p>
    <?php else: ?>
        <p class="text-muted small mb-3">
            Mostrando <?php echo count($livros); ?> de <?php echo $totalLivros; ?> livro(s) — página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?>
        </p>
        <div class="table-responsive">
            <table class="table table-hover table-bh align-middle bh-table-mobile-cards">
                <thead>
                    <tr>
                        <th style="width:80px;">Capa</th>
                        <th>Título</th>
                        <th>ISBN</th>
                        <th>Autor</th>
                        <th>Categoria</th>
                        <th class="text-center">Disponibilidade</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livros as $livro): ?>
                        <tr>
                            <td data-label="Capa">
                                <?php if (!empty($livro['imagem_capa'])): ?>
                                    <img src="../public/uploads/<?php echo htmlspecialchars($livro['imagem_capa']); ?>"
                                        alt="Capa" class="img-thumbnail" style="max-height:70px; max-width:60px; object-fit:cover;">
                                <?php else: ?>
                                    <div class="bg-secondary text-white text-center rounded d-flex align-items-center justify-content-center" style="height:70px;width:55px;font-size:10px;">
                                        Sem Capa
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Título">
                                <strong><?php echo htmlspecialchars($livro['titulo']); ?></strong>
                                <?php if (!empty($livro['subtitulo'])): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($livro['subtitulo']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td data-label="ISBN"><code class="text-dark"><?php echo htmlspecialchars($livro['isbn']); ?></code></td>
                            <td data-label="Autor"><?php echo htmlspecialchars($livro['autor_nome']); ?></td>
                            <td data-label="Categoria"><span class="badge bg-secondary"><?php echo htmlspecialchars($livro['categoria_nome']); ?></span></td>
                            <td class="text-center" data-label="Disponibilidade">
                                <?php if ((int) $livro['exemplares_disponiveis'] > 0): ?>
                                    <span class="badge" style="background-color: var(--bh-success);">
                                        <?php echo (int) $livro['exemplares_disponiveis']; ?> de <?php echo (int) $livro['quantidade_exemplares']; ?> livres
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Todos emprestados</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" data-label="Ações">
                                <a href="etiquetas_qr.php?livro_id=<?php echo (int) $livro['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Gerar etiquetas QR Code">
                                    <i class="fa-solid fa-qrcode"></i>
                                </a>
                                <form action="livros.php" method="POST" style="display:inline;" onsubmit="return confirm('Deseja remover esta obra?');">
                                    <?php echo Csrf::field(); ?>
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?php echo (int) $livro['id']; ?>">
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
        <?php include __DIR__ . '/../includes/paginacao.php'; ?>
    <?php endif; ?>
</div>

<script>
    // Mostra um spinner e trava o botão durante o envio do formulário de
    // cadastro — o upload da capa pode levar alguns segundos, e sem isso
    // parece que nada está acontecendo (e às vezes a pessoa clica de novo).
    document.getElementById('formCadastrarLivro').addEventListener('submit', function () {
        document.getElementById('btnSalvarLivro').disabled = true;
        document.getElementById('spinnerSalvarLivro').classList.remove('d-none');
        document.getElementById('textoSalvarLivro').textContent = 'Enviando...';
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

