<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/AvaliacaoController.php";
require_once __DIR__ . "/../src/Helpers/Csrf.php";

$livroId = (int) ($_GET['livro_id'] ?? 0);
$usuarioId = (int) ($_SESSION['user_id'] ?? 0);

$controller = new AvaliacaoController();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $controller->salvar();
}

[$livro, $avaliacaoExistente] = $controller->dadosParaFormulario($livroId, $usuarioId);

if (!$livro) {
    header("Location: portal.php");
    exit();
}

$podeAvaliar = $controller->podeAvaliar($livroId, $usuarioId);
$notaAtual = $avaliacaoExistente ? (int) $avaliacaoExistente['nota'] : 0;
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Avaliar Livro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../public/assets/css/style.css" rel="stylesheet">
    <style>
        /* Widget de estrelas clicável, em CSS puro (sem JS): os radios ficam
           escondidos, e a ordem visual é invertida (row-reverse) para que
           o seletor ~ funcione "de trás pra frente" — marcar a 3ª estrela
           deve pintar a 1ª, 2ª e 3ª, não só ela. */
        .bh-estrelas {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 4px;
        }

        .bh-estrelas input {
            display: none;
        }

        .bh-estrelas label {
            font-size: 2rem;
            color: #dcdcdc;
            cursor: pointer;
            transition: color 0.15s ease-in-out;
        }

        .bh-estrelas input:checked ~ label,
        .bh-estrelas label:hover,
        .bh-estrelas label:hover ~ label {
            color: #f5b301;
        }
    </style>
</head>

<body>

    <?php include __DIR__ . '/../includes/toast.php'; ?>

    <nav class="navbar navbar-expand-lg navbar-dark bh-navbar shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="portal.php">Book<span>Hub</span></a>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav align-items-center">
                    <span class="nav-item text-light me-3 small">
                        Olá, <strong><?php echo htmlspecialchars($_SESSION['user_nome'] ?? ''); ?></strong>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">

                <div class="mb-3">
                    <a href="portal.php" class="text-decoration-none small">
                        <i class="fa-solid fa-arrow-left me-1"></i> Voltar ao catálogo
                    </a>
                </div>

                <div class="card bh-card p-3">
                    <div class="card-body">
                        <div class="d-flex gap-3 mb-4">
                            <?php if (!empty($livro['imagem_capa'])): ?>
                                <img src="../public/uploads/<?php echo htmlspecialchars($livro['imagem_capa']); ?>"
                                    style="width:80px;height:110px;object-fit:cover;border-radius:6px;" alt="Capa">
                            <?php else: ?>
                                <div class="bg-secondary text-white d-flex align-items-center justify-content-center small text-center"
                                    style="width:80px;height:110px;border-radius:6px;">Sem Capa</div>
                            <?php endif; ?>
                            <div>
                                <h5 class="fw-semibold mb-1"><?php echo htmlspecialchars($livro['titulo']); ?></h5>
                                <small class="text-muted d-block mb-1"><?php echo htmlspecialchars($livro['autor_nome']); ?></small>
                                <?php if ((int) $livro['avaliacao_total'] > 0): ?>
                                    <small class="text-muted">
                                        <i class="fa-solid fa-star" style="color:#f5b301;"></i>
                                        <?php echo number_format((float) $livro['avaliacao_media'], 1, ',', '.'); ?>
                                        (<?php echo (int) $livro['avaliacao_total']; ?> avaliação<?php echo (int) $livro['avaliacao_total'] > 1 ? 'ões' : ''; ?>)
                                    </small>
                                <?php else: ?>
                                    <small class="text-muted">Ainda sem avaliações</small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!$podeAvaliar): ?>
                            <p class="text-muted text-center py-3">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                Você só pode avaliar livros que já pegou emprestado.
                            </p>
                        <?php else: ?>
                            <form action="avaliar.php" method="POST">
                                <?php echo Csrf::field(); ?>
                                <input type="hidden" name="livro_id" value="<?php echo (int) $livro['id']; ?>">

                                <label class="form-label d-block mb-2">Sua nota *</label>
                                <div class="bh-estrelas mb-4">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" name="nota" id="nota<?php echo $i; ?>" value="<?php echo $i; ?>"
                                            <?php echo $notaAtual === $i ? 'checked' : ''; ?> required>
                                        <label for="nota<?php echo $i; ?>"><i class="fa-solid fa-star"></i></label>
                                    <?php endfor; ?>
                                </div>

                                <div class="mb-4">
                                    <label for="comentario" class="form-label">Comentário (opcional)</label>
                                    <textarea name="comentario" id="comentario" class="form-control" rows="3"
                                        placeholder="O que você achou do livro?"><?php echo htmlspecialchars($avaliacaoExistente['comentario'] ?? ''); ?></textarea>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-bh-primary fw-semibold">
                                        <i class="fa-solid fa-check me-1"></i>
                                        <?php echo $avaliacaoExistente ? 'Atualizar avaliação' : 'Enviar avaliação'; ?>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($livro['sinopse'])): ?>
                    <p class="text-muted small mt-3"><?php echo nl2br(htmlspecialchars($livro['sinopse'])); ?></p>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
