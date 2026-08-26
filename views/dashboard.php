<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

if ($_SESSION['user_perfil'] === 'usuario') {
    header("Location: portal.php");
    exit();
}

require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../src/Models/Livro.php';
require_once __DIR__ . '/../src/Models/Autor.php';
require_once __DIR__ . '/../src/Models/Categoria.php';
require_once __DIR__ . '/../src/Models/Emprestimo.php';

$database = new Database();
$db = $database->getConnection();

$totalLivros = (new Livro($db))->contar();
$totalAutores = (new Autor($db))->contar();
$totalCategorias = (new Categoria($db))->contar();
$emprestimoModel = new Emprestimo($db);
$totalEmprestimosAtivos = $emprestimoModel->contarAtivos();
$totalAtrasados = $emprestimoModel->contarAtrasados();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title mb-0">Dashboard Geral</h1>
        <p class="bh-page-subtitle">Bem-vindo ao centro de controle do BookHub.</p>
    </div>
</div>

<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card bh-card bh-card-counter h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs fw-bold text-uppercase mb-1" style="color: var(--bh-primary);">
                            Total de Livros
                        </div>
                        <div class="h5 mb-0 fw-bold"><?php echo $totalLivros; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-book fa-2x text-gray-300" style="color: #dddfeb;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card bh-card bh-card-counter accent h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs fw-bold text-uppercase mb-1" style="color: var(--bh-accent);">
                            Autores Cadastrados
                        </div>
                        <div class="h5 mb-0 fw-bold"><?php echo $totalAutores; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-feather fa-2x text-gray-300" style="color: #dddfeb;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card bh-card bh-card-counter success h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs fw-bold text-uppercase mb-1" style="color: var(--bh-success);">
                            Categorias
                        </div>
                        <div class="h5 mb-0 fw-bold"><?php echo $totalCategorias; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-tags fa-2x text-gray-300" style="color: #dddfeb;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card bh-card bh-card-counter h-100 py-2" style="border-left-color:#c0463c;">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs fw-bold text-uppercase mb-1 text-danger">
                            Empréstimos Ativos
                        </div>
                        <div class="h5 mb-0 fw-bold">
                            <?php echo $totalEmprestimosAtivos; ?>
                            <?php if ($totalAtrasados > 0): ?>
                                <span class="badge bg-danger align-middle" style="font-size:0.6rem;">
                                    <?php echo $totalAtrasados; ?> atrasado<?php echo $totalAtrasados > 1 ? 's' : ''; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clipboard-list fa-2x text-gray-300" style="color: #dddfeb;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-lg-6">
        <div class="card bh-card mb-4">
            <div class="card-header bg-transparent py-3 border-0">
                <h6 class="m-0 fw-bold" style="color: var(--bh-primary);">Gerenciamento do Acervo</h6>
            </div>
            <div class="card-body">
                <p>Utilize os botões abaixo para gerenciar os módulos ativos:</p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="livros.php" class="btn btn-bh-primary"><i class="fa-solid fa-plus me-1"></i> Novo Livro</a>
                    <a href="autores.php" class="btn btn-outline-secondary"><i class="fa-solid fa-feather me-1"></i> Autores</a>
                    <a href="categorias.php" class="btn btn-outline-secondary"><i class="fa-solid fa-tags me-1"></i> Categorias</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card bh-card mb-4">
            <div class="card-header bg-transparent py-3 border-0">
                <h6 class="m-0 fw-bold" style="color: var(--bh-primary);">Circulação</h6>
            </div>
            <div class="card-body">
                <p>Registre novos empréstimos ou controle as devoluções pendentes:</p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="emprestimos.php" class="btn btn-bh-accent"><i class="fa-solid fa-right-left me-1"></i> Empréstimos</a>
                    <?php if (($_SESSION['user_perfil'] ?? '') === 'administrador'): ?>
                        <a href="usuarios.php" class="btn btn-outline-secondary"><i class="fa-solid fa-users me-1"></i> Usuários</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
