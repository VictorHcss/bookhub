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

require_once __DIR__ . "/../src/Models/Autor.php";
require_once __DIR__ . "/../src/Models/Categoria.php";
require_once __DIR__ . "/../config/connect.php";

$database = new Database();
$db = $database->getConnection();
$autorModel = new Autor($db);
$categoriaModel = new Categoria($db);

$autores = $autorModel->listarTudo();
$categorias = $categoriaModel->listarTudo();

$pageTitle = 'Relatórios';
$activePage = 'relatorios';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title"><i class="fa-solid fa-file-export me-2" style="color: var(--bh-primary);"></i>Relatórios</h1>
        <p class="bh-page-subtitle">Exporte os dados do BookHub em CSV (abre direto no Excel) ou em PDF (via impressão do navegador).</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card bh-card p-3 h-100">
            <div class="card-body">
                <h5 class="card-title mb-1 fw-semibold"><i class="fa-solid fa-right-left me-2"></i>Empréstimos</h5>
                <p class="text-muted small mb-4">Histórico de empréstimos, com filtro opcional de período e status.</p>

                <form action="relatorio_imprimir.php" method="GET">
                    <input type="hidden" name="tipo" value="emprestimos">

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted">De</label>
                            <input type="date" name="data_inicio" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Até</label>
                            <input type="date" name="data_fim" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-muted">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                <option value="ativo">Ativo</option>
                                <option value="devolvido">Devolvido</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-sm-flex">
                        <button type="submit" formtarget="_blank" class="btn btn-bh-primary btn-sm flex-fill">
                            <i class="fa-solid fa-file-pdf me-1"></i> Gerar PDF
                        </button>
                        <button type="submit" formaction="exportar_csv.php" class="btn btn-outline-secondary btn-sm flex-fill">
                            <i class="fa-solid fa-file-csv me-1"></i> Exportar CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card bh-card p-3 h-100">
            <div class="card-body">
                <h5 class="card-title mb-1 fw-semibold"><i class="fa-solid fa-book me-2"></i>Acervo</h5>
                <p class="text-muted small mb-4">Lista completa de livros cadastrados, com filtro opcional por autor/categoria.</p>

                <form action="relatorio_imprimir.php" method="GET">
                    <input type="hidden" name="tipo" value="acervo">

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted">Autor</label>
                            <select name="autor_id" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                <?php foreach ($autores as $aut): ?>
                                    <option value="<?php echo (int) $aut['id']; ?>"><?php echo htmlspecialchars($aut['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Categoria</label>
                            <select name="categoria_id" class="form-select form-select-sm">
                                <option value="">Todas</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo (int) $cat['id']; ?>"><?php echo htmlspecialchars($cat['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-sm-flex">
                        <button type="submit" formtarget="_blank" class="btn btn-bh-primary btn-sm flex-fill">
                            <i class="fa-solid fa-file-pdf me-1"></i> Gerar PDF
                        </button>
                        <button type="submit" formaction="exportar_csv.php" class="btn btn-outline-secondary btn-sm flex-fill">
                            <i class="fa-solid fa-file-csv me-1"></i> Exportar CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
