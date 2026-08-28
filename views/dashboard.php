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
require_once __DIR__ . '/../src/Models/Reserva.php';

$database = new Database();
$db = $database->getConnection();

$totalLivros = (new Livro($db))->contar();
$totalAutores = (new Autor($db))->contar();
$totalCategorias = (new Categoria($db))->contar();
$emprestimoModel = new Emprestimo($db);
$totalEmprestimosAtivos = $emprestimoModel->contarAtivos();
$totalAtrasados = $emprestimoModel->contarAtrasados();
$totalFilaReservas = (new Reserva($db))->contarFilaAtiva();

$topLivros = $emprestimoModel->topLivrosMaisEmprestados(5);
$emprestimosPorMes = $emprestimoModel->contarPorMes(6);
$distribuicaoCategorias = (new Categoria($db))->distribuicaoLivrosPorCategoria();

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
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card bh-card bh-card-counter h-100 py-2" style="border-left-color:#6c757d;">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs fw-bold text-uppercase mb-1 text-secondary">
                            Fila de Reservas
                        </div>
                        <div class="h5 mb-0 fw-bold"><?php echo $totalFilaReservas; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-bookmark fa-2x text-gray-300" style="color: #dddfeb;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-lg-4 mb-4">
        <div class="card bh-card h-100">
            <div class="card-header bg-transparent py-3 border-0">
                <h6 class="m-0 fw-bold" style="color: var(--bh-primary);">Livros Mais Emprestados</h6>
            </div>
            <div class="card-body">
                <?php if (empty($topLivros)): ?>
                    <p class="text-muted text-center py-5 mb-0">Ainda não há empréstimos registrados.</p>
                <?php else: ?>
                    <canvas id="graficoTopLivros" height="220"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="card bh-card h-100">
            <div class="card-header bg-transparent py-3 border-0">
                <h6 class="m-0 fw-bold" style="color: var(--bh-primary);">Empréstimos nos Últimos 6 Meses</h6>
            </div>
            <div class="card-body">
                <canvas id="graficoEmprestimosMes" height="220"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="card bh-card h-100">
            <div class="card-header bg-transparent py-3 border-0">
                <h6 class="m-0 fw-bold" style="color: var(--bh-primary);">Acervo por Categoria</h6>
            </div>
            <div class="card-body">
                <?php if (empty($distribuicaoCategorias)): ?>
                    <p class="text-muted text-center py-5 mb-0">Nenhuma categoria cadastrada ainda.</p>
                <?php else: ?>
                    <canvas id="graficoCategorias" height="220"></canvas>
                <?php endif; ?>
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
                    <a href="reservas.php" class="btn btn-outline-secondary"><i class="fa-solid fa-bookmark me-1"></i> Reservas</a>
                    <?php if (($_SESSION['user_perfil'] ?? '') === 'administrador'): ?>
                        <a href="usuarios.php" class="btn btn-outline-secondary"><i class="fa-solid fa-users me-1"></i> Usuários</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    const bhCoresPaleta = ['#2c3e6b', '#c0463c', '#3aa17e', '#e0a72e', '#5a6b8c', '#8e5ea2', '#3cba9f', '#e8c3b9'];

    <?php if (!empty($topLivros)): ?>
        new Chart(document.getElementById('graficoTopLivros'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($topLivros, 'titulo')); ?>,
                datasets: [{
                    label: 'Empréstimos',
                    data: <?php echo json_encode(array_map('intval', array_column($topLivros, 'total'))); ?>,
                    backgroundColor: '#2c3e6b',
                    borderRadius: 4,
                }]
            },
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: { x: { ticks: { precision: 0 } } }
            }
        });
    <?php endif; ?>

    new Chart(document.getElementById('graficoEmprestimosMes'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($emprestimosPorMes, 'label')); ?>,
            datasets: [{
                label: 'Empréstimos',
                data: <?php echo json_encode(array_map('intval', array_column($emprestimosPorMes, 'total'))); ?>,
                borderColor: '#c0463c',
                backgroundColor: 'rgba(192, 70, 60, 0.15)',
                tension: 0.3,
                fill: true,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { ticks: { precision: 0 }, beginAtZero: true } }
        }
    });

    <?php if (!empty($distribuicaoCategorias)): ?>
        new Chart(document.getElementById('graficoCategorias'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($distribuicaoCategorias, 'categoria')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_map('intval', array_column($distribuicaoCategorias, 'total'))); ?>,
                    backgroundColor: bhCoresPaleta,
                }]
            },
            options: {
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
            }
        });
    <?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
