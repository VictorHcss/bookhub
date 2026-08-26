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

$pageTitle = 'Gerenciar Autores';
$activePage = 'autores';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title"><i class="fa-solid fa-feather me-2" style="color: var(--bh-primary);"></i>Gestão de Autores</h1>
        <p class="bh-page-subtitle">Cadastre escritores para organizar o acervo de livros do BookHub.</p>
    </div>
</div>

<?php if (isset($_SESSION['mensagem_autor'])): ?>
    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['mensagem_autor']['tipo']); ?> alert-dismissible fade show" role="alert">
        <?php
        echo htmlspecialchars($_SESSION['mensagem_autor']['texto']);
        unset($_SESSION['mensagem_autor']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card bh-card p-3">
            <div class="card-body">
                <h5 class="card-title mb-4 fw-semibold">Novo Autor</h5>
                <form action="autores.php" method="POST">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="acao" value="cadastrar">

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome Completo</label>
                        <input type="text" name="nome" id="nome" class="form-control" placeholder="Ex: J. R. R. Tolkien" required>
                    </div>
                    <div class="mb-3">
                        <label for="nacionalidade" class="form-label">Nacionalidade</label>
                        <input type="text" name="nacionalidade" id="nacionalidade" class="form-control" placeholder="Ex: Britânica">
                    </div>
                    <div class="mb-3">
                        <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="data_nascimento" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="biografia" class="form-label">Biografia</label>
                        <textarea name="biografia" id="biografia" class="form-control" rows="3" placeholder="Breve resumo da vida do autor..."></textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-bh-primary fw-semibold">
                            <i class="fa-solid fa-plus me-1"></i> Cadastrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card bh-card p-3">
            <div class="card-body">
                <h5 class="card-title mb-4 fw-semibold">Autores Registrados</h5>

                <?php if (empty($autores)): ?>
                    <p class="text-muted text-center py-4">Nenhum autor cadastrado ainda.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-bh align-middle">
                            <thead>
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
                                        <td><?php echo htmlspecialchars($aut['nacionalidade'] ?? 'Não informada'); ?></td>
                                        <td>
                                            <?php
                                            echo !empty($aut['data_nascimento'])
                                                ? date('d/m/Y', strtotime($aut['data_nascimento']))
                                                : 'Não informada';
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <form action="autores.php" method="POST" onsubmit="return confirm('Tem certeza que deseja remover este autor?');" style="display:inline;">
                                                <?php echo Csrf::field(); ?>
                                                <input type="hidden" name="acao" value="excluir">
                                                <input type="hidden" name="id" value="<?php echo (int) $aut['id']; ?>">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
