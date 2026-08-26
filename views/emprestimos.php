<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_perfil'] === 'usuario') {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/EmprestimoController.php";
$controller = new EmprestimoController();
$controller->gerenciarRequisicao();

$emprestimosAtivos = $controller->listarAtivos();
$livrosDisponiveis = $controller->listarLivrosDisponiveisAux();
$leitores = $controller->listarLeitoresAux();

$pageTitle = 'Empréstimos e Devoluções';
$activePage = 'emprestimos';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title">
            <i class="fa-solid fa-right-left me-2" style="color: var(--bh-primary);"></i>
            Empréstimos e Devoluções
        </h1>
        <p class="bh-page-subtitle">Registre novos empréstimos e controle as devoluções pendentes.</p>
    </div>
</div>

<?php if (isset($_SESSION['mensagem_emprestimo'])): ?>
    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['mensagem_emprestimo']['tipo']); ?> alert-dismissible fade show" role="alert">
        <?php
        echo htmlspecialchars($_SESSION['mensagem_emprestimo']['texto']);
        unset($_SESSION['mensagem_emprestimo']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card bh-card p-4 mb-4">
    <h5 class="card-title mb-4 fw-semibold">Registrar Novo Empréstimo</h5>

    <?php if (empty($leitores)): ?>
        <div class="alert alert-warning mb-0">
            Nenhum leitor ativo cadastrado ainda. Vá em
            <a href="usuarios.php">Usuários</a> e cadastre um leitor antes de registrar um empréstimo.
        </div>
    <?php elseif (empty($livrosDisponiveis)): ?>
        <div class="alert alert-warning mb-0">
            Nenhum livro com exemplares disponíveis no momento.
        </div>
    <?php else: ?>
        <form action="emprestimos.php" method="POST" class="row g-3 align-items-end">
            <?php echo Csrf::field(); ?>
            <input type="hidden" name="acao" value="emprestar">

            <div class="col-md-5">
                <label for="livro_id" class="form-label">Livro *</label>
                <select name="livro_id" id="livro_id" class="form-select" required>
                    <option value="">Selecione o livro...</option>
                    <?php foreach ($livrosDisponiveis as $livro): ?>
                        <option value="<?php echo (int) $livro['id']; ?>">
                            <?php echo htmlspecialchars($livro['titulo']); ?> — <?php echo htmlspecialchars($livro['autor_nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-5">
                <label for="usuario_id" class="form-label">Leitor *</label>
                <select name="usuario_id" id="usuario_id" class="form-select" required>
                    <option value="">Selecione o leitor...</option>
                    <?php foreach ($leitores as $leitor): ?>
                        <option value="<?php echo (int) $leitor['id']; ?>">
                            <?php echo htmlspecialchars($leitor['nome']); ?> (<?php echo htmlspecialchars($leitor['email']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-bh-primary w-100">
                    <i class="fa-solid fa-plus me-1"></i> Emprestar
                </button>
            </div>
        </form>
        <small class="text-muted d-block mt-2">Prazo de devolução: 14 dias corridos a partir de hoje.</small>
    <?php endif; ?>
</div>

<div class="card bh-card p-4">
    <h5 class="card-title mb-4 fw-semibold">Empréstimos em Andamento</h5>

    <?php if (empty($emprestimosAtivos)): ?>
        <p class="text-muted text-center py-4">Nenhum empréstimo em andamento no momento.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-bh align-middle">
                <thead>
                    <tr>
                        <th>Livro</th>
                        <th>Leitor</th>
                        <th>Emprestado em</th>
                        <th>Devolução prevista</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprestimosAtivos as $emp): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($emp['livro_titulo']); ?></td>
                            <td><?php echo htmlspecialchars($emp['leitor_nome']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($emp['data_emprestimo'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($emp['data_prevista_devolucao'])); ?></td>
                            <td class="text-center">
                                <?php if ($emp['atrasado']): ?>
                                    <span class="badge bg-danger">Atrasado</span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: var(--bh-success);">Em dia</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <form action="emprestimos.php" method="POST" style="display:inline;" onsubmit="return confirm('Confirmar devolução deste livro?');">
                                    <?php echo Csrf::field(); ?>
                                    <input type="hidden" name="acao" value="devolver">
                                    <input type="hidden" name="id" value="<?php echo (int) $emp['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-bh-accent">
                                        <i class="fa-solid fa-check"></i> Registrar Devolução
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
