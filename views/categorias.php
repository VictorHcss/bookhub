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

$pageTitle = 'Gerenciar Categorias';
$activePage = 'categorias';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title"><i class="fa-solid fa-tags me-2" style="color: var(--bh-primary);"></i>Gestão de Categorias</h1>
        <p class="bh-page-subtitle">Adicione ou remova os gêneros literários do acervo do BookHub.</p>
    </div>
</div>

<?php if (isset($_SESSION['mensagem_categoria'])): ?>
    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['mensagem_categoria']['tipo']); ?> alert-dismissible fade show" role="alert">
        <?php
        echo htmlspecialchars($_SESSION['mensagem_categoria']['texto']);
        unset($_SESSION['mensagem_categoria']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card bh-card p-3">
            <div class="card-body">
                <h5 class="card-title mb-4 fw-semibold">Nova Categoria</h5>
                <form action="categorias.php" method="POST">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="acao" value="cadastrar">

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome da Categoria</label>
                        <input type="text" name="nome" id="nome" class="form-control" placeholder="Ex: Fantasia, Romance, TI" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-bh-primary fw-semibold">
                            <i class="fa-solid fa-plus me-1"></i> Adicionar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card bh-card p-3">
            <div class="card-body">
                <h5 class="card-title mb-4 fw-semibold">Categorias Cadastradas</h5>

                <?php if (empty($categorias)): ?>
                    <p class="text-muted text-center py-4">Nenhuma categoria cadastrada ainda.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-bh align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 10%;">ID</th>
                                    <th>Nome</th>
                                    <th style="width: 20%;" class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categorias as $cat): ?>
                                    <tr>
                                        <td><strong>#<?php echo (int) $cat['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($cat['nome']); ?></td>
                                        <td class="text-center">
                                            <form action="categorias.php" method="POST" onsubmit="return confirm('Tem certeza que deseja excluir esta categoria?');" style="display:inline;">
                                                <?php echo Csrf::field(); ?>
                                                <input type="hidden" name="acao" value="excluir">
                                                <input type="hidden" name="id" value="<?php echo (int) $cat['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir Categoria">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
