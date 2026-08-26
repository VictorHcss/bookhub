<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_perfil'] !== 'administrador') {
    header("Location: dashboard.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/UsuarioController.php";
$controller = new UsuarioController();
$controller->gerenciarRequisicao();
$usuarios = $controller->listar();

$pageTitle = 'Gerenciar Usuários';
$activePage = 'usuarios';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title"><i class="fa-solid fa-users me-2" style="color: var(--bh-primary);"></i>Gestão de Usuários</h1>
        <p class="bh-page-subtitle">Cadastre administradores, bibliotecários e leitores do BookHub.</p>
    </div>
</div>

<?php if (isset($_SESSION['mensagem_usuario'])): ?>
    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['mensagem_usuario']['tipo']); ?> alert-dismissible fade show" role="alert">
        <?php
        echo htmlspecialchars($_SESSION['mensagem_usuario']['texto']);
        unset($_SESSION['mensagem_usuario']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card bh-card p-3">
            <div class="card-body">
                <h5 class="card-title mb-4 fw-semibold">Novo Usuário</h5>
                <form action="usuarios.php" method="POST">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="acao" value="cadastrar">

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome Completo *</label>
                        <input type="text" name="nome" id="nome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail *</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha *</label>
                        <input type="password" name="senha" id="senha" class="form-control" minlength="6" required>
                        <small class="text-muted">Mínimo de 6 caracteres.</small>
                    </div>
                    <div class="mb-3">
                        <label for="perfil" class="form-label">Perfil *</label>
                        <select name="perfil" id="perfil" class="form-select" required>
                            <option value="usuario">Leitor</option>
                            <option value="bibliotecario">Bibliotecário</option>
                            <option value="administrador">Administrador</option>
                        </select>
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
                <h5 class="card-title mb-4 fw-semibold">Usuários Cadastrados</h5>

                <?php if (empty($usuarios)): ?>
                    <p class="text-muted text-center py-4">Nenhum usuário cadastrado ainda.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-bh align-middle">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>E-mail</th>
                                    <th>Perfil</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $u): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($u['nome']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><span class="badge bg-secondary text-capitalize"><?php echo htmlspecialchars($u['perfil']); ?></span></td>
                                        <td class="text-center">
                                            <?php if ($u['status'] === 'ativo'): ?>
                                                <span class="badge" style="background-color: var(--bh-success);">Ativo</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inativo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                                                <form action="usuarios.php" method="POST" style="display:inline;">
                                                    <?php echo Csrf::field(); ?>
                                                    <input type="hidden" name="acao" value="alternar_status">
                                                    <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Ativar/Inativar">
                                                        <i class="fa-solid fa-toggle-on"></i>
                                                    </button>
                                                </form>
                                                <form action="usuarios.php" method="POST" style="display:inline;" onsubmit="return confirm('Tem certeza que deseja excluir este usuário?');">
                                                    <?php echo Csrf::field(); ?>
                                                    <input type="hidden" name="acao" value="excluir">
                                                    <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir">
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted small">Você</span>
                                            <?php endif; ?>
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
