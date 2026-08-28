<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['user_perfil'] ?? '') !== 'administrador'
) {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../config/connect.php";
require_once __DIR__ . "/../src/Models/LogAuditoria.php";

$database = new Database();
$db = $database->getConnection();
$logModel = new LogAuditoria($db);

$filtros = [
    'entidade' => $_GET['entidade'] ?? '',
    'acao' => $_GET['acao'] ?? '',
    'data_inicio' => $_GET['data_inicio'] ?? '',
    'data_fim' => $_GET['data_fim'] ?? '',
];

$logs = $logModel->listar($filtros);

$rotulosAcao = [
    'login' => 'Login',
    'login_falhou' => 'Login falhou',
    'alterar_senha' => 'Alterou senha',
    'cadastrar' => 'Cadastrou',
    'alternar_status' => 'Ativou/inativou',
    'excluir' => 'Excluiu',
    'emprestar' => 'Emprestou',
    'devolver' => 'Devolveu',
];

$rotulosEntidade = [
    'usuarios' => 'Usuários',
    'livros' => 'Livros',
    'emprestimos' => 'Empréstimos',
];

$pageTitle = 'Log de Auditoria';
$activePage = 'auditoria';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title"><i class="fa-solid fa-clipboard-list me-2" style="color: var(--bh-primary);"></i>Log de Auditoria</h1>
        <p class="bh-page-subtitle">Quem fez o quê e quando — logins, cadastros, exclusões, empréstimos e devoluções. Mostrando os últimos 200 registros conforme o filtro.</p>
    </div>
</div>

<form action="auditoria.php" method="GET" class="row g-2 mb-4 align-items-end">
    <div class="col-md-2">
        <label class="form-label small text-muted">De</label>
        <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filtros['data_inicio']); ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label small text-muted">Até</label>
        <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filtros['data_fim']); ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label small text-muted">Entidade</label>
        <select name="entidade" class="form-select form-select-sm">
            <option value="">Todas</option>
            <?php foreach ($rotulosEntidade as $chave => $rotulo): ?>
                <option value="<?php echo $chave; ?>" <?php echo $filtros['entidade'] === $chave ? 'selected' : ''; ?>><?php echo $rotulo; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small text-muted">Ação</label>
        <select name="acao" class="form-select form-select-sm">
            <option value="">Todas</option>
            <?php foreach ($rotulosAcao as $chave => $rotulo): ?>
                <option value="<?php echo $chave; ?>" <?php echo $filtros['acao'] === $chave ? 'selected' : ''; ?>><?php echo $rotulo; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-bh-primary btn-sm flex-fill">
            <i class="fa-solid fa-magnifying-glass"></i> Filtrar
        </button>
        <a href="auditoria.php" class="btn btn-outline-secondary btn-sm">Limpar</a>
    </div>
</form>

<?php if (empty($logs)): ?>
    <p class="text-muted text-center py-5">Nenhum registro encontrado para os filtros selecionados.</p>
<?php else: ?>
    <div class="card bh-card p-3">
        <div class="table-responsive">
            <table class="table table-hover table-bh align-middle mb-0">
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Entidade</th>
                        <th>Detalhes</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-nowrap"><?php echo date('d/m/Y H:i', strtotime($log['data_hora'])); ?></td>
                            <td><?php echo htmlspecialchars($log['usuario_nome_snapshot'] ?? 'Anônimo'); ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo htmlspecialchars($rotulosAcao[$log['acao']] ?? $log['acao']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($rotulosEntidade[$log['entidade']] ?? $log['entidade']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($log['detalhes'] ?? '-'); ?></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($log['ip'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
