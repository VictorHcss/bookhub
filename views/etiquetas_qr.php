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

require_once __DIR__ . "/../src/Controllers/LivroController.php";

$controller = new LivroController();
$livros = $controller->listarLivros();

$livroSelecionadoId = (int) ($_GET['livro_id'] ?? 0);
$livroSelecionado = null;

foreach ($livros as $l) {
    if ((int) $l['id'] === $livroSelecionadoId) {
        $livroSelecionado = $l;
        break;
    }
}

$pageTitle = 'Etiquetas QR Code';
$activePage = 'livros';
include __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="h3 bh-page-title"><i class="fa-solid fa-qrcode me-2" style="color: var(--bh-primary);"></i>Etiquetas QR Code</h1>
        <p class="bh-page-subtitle">Gere uma etiqueta com QR Code para cada exemplar físico do livro, pronta para imprimir e colar na lombada ou na contracapa.</p>
    </div>
</div>

<div class="card bh-card p-3 mb-4 no-print">
    <div class="card-body">
        <form action="etiquetas_qr.php" method="GET" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label for="livro_id" class="form-label">Livro</label>
                <select name="livro_id" id="livro_id" class="form-select" required>
                    <option value="">Selecione um livro...</option>
                    <?php foreach ($livros as $l): ?>
                        <option value="<?php echo (int) $l['id']; ?>" <?php echo $livroSelecionadoId === (int) $l['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($l['titulo']); ?> — <?php echo (int) $l['quantidade_exemplares']; ?> exemplar(es)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-bh-primary flex-fill">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Gerar Etiquetas
                </button>
                <?php if ($livroSelecionado): ?>
                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                        <i class="fa-solid fa-print"></i>
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($livroSelecionado): ?>
    <div class="bh-etiquetas-grid">
        <?php for ($n = 1; $n <= (int) $livroSelecionado['quantidade_exemplares']; $n++): ?>
            <?php
                $conteudoQr = "BookHub | " . $livroSelecionado['titulo']
                    . " | ISBN: " . $livroSelecionado['isbn']
                    . " | Exemplar " . $n . " de " . (int) $livroSelecionado['quantidade_exemplares']
                    . (!empty($livroSelecionado['localizacao_fisica']) ? " | Local: " . $livroSelecionado['localizacao_fisica'] : "");
            ?>
            <div class="bh-etiqueta">
                <div class="bh-etiqueta-qr" id="qr-<?php echo $n; ?>" data-conteudo="<?php echo htmlspecialchars($conteudoQr); ?>"></div>
                <div class="bh-etiqueta-texto">
                    <strong><?php echo htmlspecialchars($livroSelecionado['titulo']); ?></strong>
                    <span>ISBN <?php echo htmlspecialchars($livroSelecionado['isbn']); ?></span>
                    <span>Exemplar <?php echo $n; ?> de <?php echo (int) $livroSelecionado['quantidade_exemplares']; ?></span>
                    <?php if (!empty($livroSelecionado['localizacao_fisica'])): ?>
                        <span><?php echo htmlspecialchars($livroSelecionado['localizacao_fisica']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endfor; ?>
    </div>

    <p class="text-muted small no-print mt-3">
        <i class="fa-solid fa-circle-info me-1"></i>
        O QR Code guarda o título, o ISBN, o número do exemplar e a localização em texto simples — qualquer leitor de QR (inclusive a câmera do celular) mostra essas informações na hora, sem precisar de internet ou de acesso ao sistema.
    </p>
<?php elseif ($livroSelecionadoId): ?>
    <p class="text-muted text-center py-5">Livro não encontrado.</p>
<?php endif; ?>

<style>
    .bh-etiquetas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 16px;
    }

    .bh-etiqueta {
        border: 1px dashed #adb5bd;
        border-radius: 8px;
        padding: 12px;
        display: flex;
        gap: 12px;
        align-items: center;
        background: #fff;
    }

    .bh-etiqueta-qr {
        flex: 0 0 auto;
        line-height: 0;
    }

    .bh-etiqueta-texto {
        display: flex;
        flex-direction: column;
        font-size: 12px;
        line-height: 1.4;
        overflow: hidden;
    }

    .bh-etiqueta-texto strong {
        font-size: 13px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        .bh-etiquetas-grid {
            grid-template-columns: repeat(3, 1fr);
        }

        .bh-etiqueta {
            break-inside: avoid;
        }
    }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    // Gera cada QR Code no navegador (sem depender de nenhuma biblioteca PHP
    // no servidor) usando a lib qrcodejs, carregada via CDN — mesmo padrão
    // já usado no projeto para Bootstrap e Font Awesome.
    document.querySelectorAll('.bh-etiqueta-qr').forEach(function (elemento) {
        new QRCode(elemento, {
            text: elemento.dataset.conteudo,
            width: 90,
            height: 90,
            correctLevel: QRCode.CorrectLevel.M
        });
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
