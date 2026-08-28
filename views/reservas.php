<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_perfil'] === 'usuario') {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/ReservaController.php";
$controller = new ReservaController();
$fila = $controller->listarFilaAtiva();

$pageTitle = 'Fila de Reservas';
$activePage = 'reservas';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title">
            <i class="fa-solid fa-bookmark me-2" style="color: var(--bh-primary);"></i>
            Fila de Reservas
        </h1>
        <p class="bh-page-subtitle">Leitores aguardando a devolução de livros esgotados, em ordem de chegada.</p>
    </div>
</div>

<div class="card bh-card p-4">
    <?php if (empty($fila)): ?>
        <p class="text-muted text-center py-4">Nenhuma reserva ativa no momento.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-bh align-middle">
                <thead>
                    <tr>
                        <th>Livro</th>
                        <th>Leitor</th>
                        <th>E-mail</th>
                        <th>Reservado em</th>
                        <th class="text-center">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fila as $res): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($res['livro_titulo']); ?></strong></td>
                            <td><?php echo htmlspecialchars($res['leitor_nome']); ?></td>
                            <td><?php echo htmlspecialchars($res['leitor_email']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($res['data_reserva'])); ?></td>
                            <td class="text-center">
                                <?php if ($res['status'] === 'disponivel'): ?>
                                    <span class="badge" style="background-color: var(--bh-success);">
                                        <i class="fa-solid fa-bell me-1"></i>Pronto para retirar
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Aguardando na fila</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <small class="text-muted d-block mt-2">
            Quando um livro é devolvido em <a href="emprestimos.php">Empréstimos</a>, a reserva mais antiga da fila
            para aquele livro passa automaticamente para "Pronto para retirar".
        </small>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
