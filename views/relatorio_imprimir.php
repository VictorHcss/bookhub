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

require_once __DIR__ . "/../src/Controllers/RelatorioController.php";

$tipo = $_GET['tipo'] ?? '';
$controller = new RelatorioController();

if (!in_array($tipo, ['emprestimos', 'acervo'], true)) {
    header("Location: relatorios.php");
    exit();
}

$geradoEm = date('d/m/Y H:i');

if ($tipo === 'emprestimos') {
    $filtros = [
        'data_inicio' => $_GET['data_inicio'] ?? '',
        'data_fim' => $_GET['data_fim'] ?? '',
        'status' => $_GET['status'] ?? '',
    ];
    $linhas = $controller->dadosEmprestimos($filtros);
    $titulo = 'Relatório de Empréstimos';

    $subtitulo = [];
    if (!empty($filtros['data_inicio']) || !empty($filtros['data_fim'])) {
        $subtitulo[] = 'Período: ' . ($filtros['data_inicio'] ? date('d/m/Y', strtotime($filtros['data_inicio'])) : '...')
            . ' até ' . ($filtros['data_fim'] ? date('d/m/Y', strtotime($filtros['data_fim'])) : '...');
    }
    if (!empty($filtros['status'])) {
        $subtitulo[] = 'Status: ' . ($filtros['status'] === 'ativo' ? 'Ativo' : 'Devolvido');
    }
} else {
    $filtros = [
        'autor_id' => $_GET['autor_id'] ?? '',
        'categoria_id' => $_GET['categoria_id'] ?? '',
    ];
    $linhas = $controller->dadosAcervo($filtros);
    $titulo = 'Relatório de Acervo';
    $subtitulo = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - <?php echo htmlspecialchars($titulo); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { padding: 32px; font-size: 14px; color: #212529; }
        .bh-relatorio-cabecalho { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #3a4f8a; padding-bottom: 12px; margin-bottom: 20px; }
        .bh-relatorio-marca { font-weight: 700; font-size: 1.3rem; color: #3a4f8a; }
        .bh-relatorio-marca span { color: #212529; }
        table { font-size: 13px; }
        thead th { background-color: #eef0f7; }
        .no-print { }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>

<body>

    <div class="no-print mb-4 d-flex gap-2">
        <button class="btn btn-bh-primary btn-sm" onclick="window.print()" style="background-color:#3a4f8a;color:#fff;border:none;padding:8px 16px;border-radius:6px;">
            <i class="fa-solid fa-print me-1"></i> Imprimir / Salvar como PDF
        </button>
        <button class="btn btn-outline-secondary btn-sm" onclick="window.close()" style="padding:8px 16px;border-radius:6px;border:1px solid #6c757d;background:#fff;">
            Fechar
        </button>
    </div>

    <div class="bh-relatorio-cabecalho">
        <div>
            <div class="bh-relatorio-marca">Book<span>Hub</span></div>
            <h4 class="mt-2 mb-0"><?php echo htmlspecialchars($titulo); ?></h4>
            <?php foreach ($subtitulo as $linha): ?>
                <div class="text-muted small"><?php echo htmlspecialchars($linha); ?></div>
            <?php endforeach; ?>
        </div>
        <div class="text-end text-muted small">
            Gerado em <?php echo $geradoEm; ?><br>
            Por <?php echo htmlspecialchars($_SESSION['user_nome'] ?? ''); ?>
        </div>
    </div>

    <?php if (empty($linhas)): ?>
        <p class="text-muted text-center py-5">Nenhum registro encontrado para os filtros selecionados.</p>
    <?php elseif ($tipo === 'emprestimos'): ?>
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>Livro</th>
                    <th>Leitor</th>
                    <th>Empréstimo</th>
                    <th>Devolução Prevista</th>
                    <th>Devolvido em</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as $l): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($l['livro_titulo']); ?></td>
                        <td><?php echo htmlspecialchars($l['leitor_nome']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($l['data_emprestimo'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($l['data_prevista_devolucao'])); ?></td>
                        <td><?php echo $l['data_devolucao'] ? date('d/m/Y', strtotime($l['data_devolucao'])) : '-'; ?></td>
                        <td>
                            <?php if ($l['status'] === 'devolvido'): ?>
                                Devolvido
                            <?php elseif ($l['atrasado']): ?>
                                Atrasado
                            <?php else: ?>
                                Ativo
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="text-muted small">Total: <?php echo count($linhas); ?> empréstimo(s).</p>
    <?php else: ?>
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Autor</th>
                    <th>Categoria</th>
                    <th>ISBN</th>
                    <th>Exemplares</th>
                    <th>Disponíveis</th>
                    <th>Avaliação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as $l): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($l['titulo']); ?></td>
                        <td><?php echo htmlspecialchars($l['autor_nome']); ?></td>
                        <td><?php echo htmlspecialchars($l['categoria_nome']); ?></td>
                        <td><?php echo htmlspecialchars($l['isbn']); ?></td>
                        <td><?php echo (int) $l['quantidade_exemplares']; ?></td>
                        <td><?php echo (int) $l['exemplares_disponiveis']; ?></td>
                        <td><?php echo (int) $l['avaliacao_total'] > 0 ? number_format((float) $l['avaliacao_media'], 1, ',', '.') . ' ★ (' . (int) $l['avaliacao_total'] . ')' : '-'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="text-muted small">Total: <?php echo count($linhas); ?> livro(s).</p>
    <?php endif; ?>

</body>

</html>
