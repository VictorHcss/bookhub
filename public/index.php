<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/connect.php";
require_once __DIR__ . "/../src/Models/Livro.php";
require_once __DIR__ . "/../src/Models/Categoria.php";

$database = new Database();
$db = $database->getConnection();

$livroModel = new Livro($db);
$categoriaModel = new Categoria($db);

$filtros = [
    'titulo' => trim($_GET['titulo'] ?? ''),
    'categoria_id' => $_GET['categoria_id'] ?? '',
];

$porPagina = 12;
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

$livros = $livroModel->listarTudo($filtros, $pagina, $porPagina);
$totalLivrosFiltrados = $livroModel->contarComFiltros($filtros);
$totalPaginas = max(1, (int) ceil($totalLivrosFiltrados / $porPagina));
$categorias = $categoriaModel->listarTudo();
$totalLivros = $livroModel->contar();
$totalCategorias = $categoriaModel->contar();

// Se já está logado, mostramos um atalho pro painel em vez do
// Entrar/Criar conta — mas a vitrine continua acessível a qualquer um.
$logado = isset($_SESSION['user_id']);
$painelHref = ($_SESSION['user_perfil'] ?? '') === 'usuario' ? '../views/portal.php' : '../views/dashboard.php';
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookHub - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet" />
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bh-navbar shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="index.php">Book<span>Hub</span></a>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav align-items-center gap-2">
                    <?php if ($logado): ?>
                        <a href="<?php echo $painelHref; ?>" class="btn btn-outline-light btn-sm">
                            <i class="fa-solid fa-gauge me-1"></i> Ir para meu painel
                        </a>
                    <?php else: ?>
                        <a href="cadastro.php" class="btn btn-outline-light btn-sm">Criar conta</a>
                        <a href="login.php" class="btn btn-bh-accent btn-sm fw-semibold">Entrar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="bh-hero text-white text-center py-5 mb-5">
        <div class="container">
            <h1 class="fw-bold mb-2">Bem-vindo ao Book<span style="color: var(--bh-accent);">Hub</span></h1>
            <p class="text-white-50 mb-4">Explore o acervo da nossa biblioteca — <?php echo (int) $totalLivros; ?> livros em <?php echo (int) $totalCategorias; ?> categorias.</p>

            <form action="index.php" method="GET" class="row g-2 justify-content-center">
                <div class="col-md-5">
                    <input type="text" name="titulo" class="form-control" placeholder="Buscar por título..."
                        value="<?php echo htmlspecialchars($filtros['titulo']); ?>">
                </div>
                <div class="col-md-3">
                    <select name="categoria_id" class="form-select">
                        <option value="">Todas as categorias</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((string) $filtros['categoria_id'] === (string) $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-bh-accent fw-semibold">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Buscar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="container mb-5">

        <?php if (empty($livros)): ?>
            <p class="text-muted text-center py-5">Nenhum livro encontrado.</p>
        <?php else: ?>
            <div class="row">
                <?php foreach ($livros as $livro): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card bh-card h-100">
                            <?php if (!empty($livro['imagem_capa'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($livro['imagem_capa']); ?>"
                                    class="card-img-top" style="height:220px;object-fit:cover;" alt="Capa">
                            <?php else: ?>
                                <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="height:220px;">
                                    Sem Capa
                                </div>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h6 class="fw-semibold mb-1"><?php echo htmlspecialchars($livro['titulo']); ?></h6>
                                <small class="text-muted mb-2"><?php echo htmlspecialchars($livro['autor_nome']); ?></small>
                                <span class="badge bg-secondary align-self-start mb-2"><?php echo htmlspecialchars($livro['categoria_nome']); ?></span>
                                <?php if ((int) $livro['avaliacao_total'] > 0): ?>
                                    <small class="text-muted mb-2">
                                        <i class="fa-solid fa-star" style="color:#f5b301;"></i>
                                        <?php echo number_format((float) $livro['avaliacao_media'], 1, ',', '.'); ?>
                                        <span class="text-muted">(<?php echo (int) $livro['avaliacao_total']; ?>)</span>
                                    </small>
                                <?php endif; ?>
                                <div class="mt-auto">
                                    <?php if ((int) $livro['exemplares_disponiveis'] > 0): ?>
                                        <span class="badge" style="background-color: var(--bh-success);">Disponível</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Emprestado</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php include __DIR__ . '/../includes/paginacao.php'; ?>

            <?php if (!$logado): ?>
                <div class="text-center mt-4">
                    <p class="text-muted mb-2">Quer pegar um livro emprestado ou fazer uma reserva?</p>
                    <a href="cadastro.php" class="btn btn-bh-primary fw-semibold">Criar minha conta</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
