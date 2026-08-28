<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../config/connect.php";
require_once __DIR__ . "/../src/Models/Livro.php";
require_once __DIR__ . "/../src/Models/Autor.php";
require_once __DIR__ . "/../src/Models/Categoria.php";
require_once __DIR__ . "/../src/Models/Emprestimo.php";
require_once __DIR__ . "/../src/Controllers/ReservaController.php";

$database = new Database();
$db = $database->getConnection();

$livroModel = new Livro($db);
$autorModel = new Autor($db);
$categoriaModel = new Categoria($db);
$emprestimoModel = new Emprestimo($db);
$reservaController = new ReservaController();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $acaoReserva = $_POST['acao'] ?? '';
    if ($acaoReserva === 'reservar') {
        $reservaController->reservar();
    } elseif ($acaoReserva === 'cancelar_reserva') {
        $reservaController->cancelar();
    }
}

$filtros = [
    'titulo' => trim($_GET['titulo'] ?? ''),
    'autor_id' => $_GET['autor_id'] ?? '',
    'categoria_id' => $_GET['categoria_id'] ?? '',
    'status' => $_GET['status'] ?? '',
];

$livros = $livroModel->listarTudo($filtros);
$autores = $autorModel->listarTudo();
$categorias = $categoriaModel->listarTudo();
$meusEmprestimos = $emprestimoModel->listarHistorico((int) $_SESSION['user_id']);
$minhasReservas = $reservaController->listarMinhasReservas((int) $_SESSION['user_id']);

require_once __DIR__ . "/../src/Helpers/Csrf.php";
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Portal do Leitor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../public/assets/css/style.css" rel="stylesheet">
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bh-navbar shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="portal.php">Book<span>Hub</span></a>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav align-items-center">
                    <span class="nav-item text-light me-3 small">
                        Olá, <strong><?php echo htmlspecialchars($_SESSION['user_nome']); ?></strong>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">

        <div class="row mb-4">
            <div class="col">
                <h1 class="h3 bh-page-title">Catálogo do Acervo</h1>
                <p class="bh-page-subtitle">Consulte os livros disponíveis na biblioteca.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['mensagem_reserva'])): ?>
            <div class="alert alert-<?php echo htmlspecialchars($_SESSION['mensagem_reserva']['tipo']); ?> alert-dismissible fade show" role="alert">
                <?php
                echo htmlspecialchars($_SESSION['mensagem_reserva']['texto']);
                unset($_SESSION['mensagem_reserva']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="portal.php" method="GET" class="row g-2 mb-4 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted">Título</label>
                <input type="text" name="titulo" class="form-control" placeholder="Buscar por título..."
                    value="<?php echo htmlspecialchars($filtros['titulo']); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Autor</label>
                <select name="autor_id" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($autores as $aut): ?>
                        <option value="<?php echo (int) $aut['id']; ?>" <?php echo ((string) $filtros['autor_id'] === (string) $aut['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($aut['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Categoria</label>
                <select name="categoria_id" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((string) $filtros['categoria_id'] === (string) $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Status</label>
                <select name="status" class="form-select">
                    <option value="">Todos</option>
                    <option value="disponivel" <?php echo $filtros['status'] === 'disponivel' ? 'selected' : ''; ?>>Disponível</option>
                    <option value="emprestado" <?php echo $filtros['status'] === 'emprestado' ? 'selected' : ''; ?>>Emprestado</option>
                </select>
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-bh-primary">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Buscar
                </button>
                <a href="portal.php" class="btn btn-outline-secondary btn-sm">Limpar filtros</a>
            </div>
        </form>

        <?php
            $livrosJaReservados = array_column($minhasReservas, 'livro_id');
        ?>
        <?php if (empty($livros)): ?>
            <p class="text-muted text-center py-4">Nenhum livro encontrado.</p>
        <?php else: ?>
            <div class="row">
                <?php foreach ($livros as $livro): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card bh-card h-100">
                            <?php if (!empty($livro['imagem_capa'])): ?>
                                <img src="../public/uploads/<?php echo htmlspecialchars($livro['imagem_capa']); ?>"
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
                                <div class="mt-auto">
                                    <?php if ((int) $livro['exemplares_disponiveis'] > 0): ?>
                                        <span class="badge" style="background-color: var(--bh-success);">Disponível</span>
                                    <?php elseif (in_array((int) $livro['id'], $livrosJaReservados, true)): ?>
                                        <span class="badge bg-secondary">Você está na fila</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger d-block mb-2">Emprestado</span>
                                        <form action="portal.php" method="POST">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="acao" value="reservar">
                                            <input type="hidden" name="livro_id" value="<?php echo (int) $livro['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary w-100">
                                                <i class="fa-regular fa-bookmark me-1"></i> Reservar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <hr class="my-5">

        <div class="row mb-3">
            <div class="col">
                <h2 class="h4 bh-page-title">Minhas Reservas</h2>
                <p class="bh-page-subtitle">Livros esgotados que você está aguardando na fila.</p>
            </div>
        </div>

        <?php if (empty($minhasReservas)): ?>
            <p class="text-muted text-center py-4">Você não tem nenhuma reserva ativa no momento.</p>
        <?php else: ?>
            <div class="card bh-card p-3 mb-5">
                <div class="table-responsive">
                    <table class="table table-hover table-bh align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Livro</th>
                                <th>Reservado em</th>
                                <th class="text-center">Situação</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($minhasReservas as $res): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($res['livro_titulo']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($res['data_reserva'])); ?></td>
                                    <td class="text-center">
                                        <?php if ($res['status'] === 'disponivel'): ?>
                                            <span class="badge" style="background-color: var(--bh-success);">
                                                <i class="fa-solid fa-bell me-1"></i>Disponível — retire na biblioteca!
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?php echo (int) $res['posicao_fila']; ?>º na fila</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <form action="portal.php" method="POST" onsubmit="return confirm('Cancelar esta reserva?');">
                                            <?php echo Csrf::field(); ?>
                                            <input type="hidden" name="acao" value="cancelar_reserva">
                                            <input type="hidden" name="id" value="<?php echo (int) $res['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fa-regular fa-trash-can"></i> Cancelar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <hr class="my-5">

        <div class="row mb-3">
            <div class="col">
                <h2 class="h4 bh-page-title">Meus Empréstimos</h2>
                <p class="bh-page-subtitle">Histórico de livros que você já pegou emprestado.</p>
            </div>
        </div>

        <?php if (empty($meusEmprestimos)): ?>
            <p class="text-muted text-center py-4">Você ainda não realizou nenhum empréstimo.</p>
        <?php else: ?>
            <div class="card bh-card p-3">
                <div class="table-responsive">
                    <table class="table table-hover table-bh align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Livro</th>
                                <th>Emprestado em</th>
                                <th>Devolução prevista</th>
                                <th class="text-center">Situação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($meusEmprestimos as $emp): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($emp['livro_titulo']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($emp['data_emprestimo'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($emp['data_prevista_devolucao'])); ?></td>
                                    <td class="text-center">
                                        <?php if ($emp['status'] === 'devolvido'): ?>
                                            <span class="badge bg-secondary">Devolvido</span>
                                        <?php elseif ($emp['atrasado']): ?>
                                            <span class="badge bg-danger">Atrasado</span>
                                        <?php else: ?>
                                            <span class="badge" style="background-color: var(--bh-success);">Em dia</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
