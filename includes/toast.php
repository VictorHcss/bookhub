<?php
/**
 * Toast de feedback (sucesso/erro), reaproveitável em qualquer view.
 *
 * Substitui os alerts fixos que ficavam empurrando o layout pra baixo —
 * esse aqui aparece flutuando no canto superior direito e some sozinho
 * depois de alguns segundos.
 *
 * Lê as mesmas chaves de sessão que os Controllers já usam há tempos
 * (mensagem_* no formato ['tipo' => .., 'texto' => ..]) mais as chaves
 * de string simples do fluxo de login/cadastro — nenhum Controller
 * precisou mudar pra isso funcionar.
 */

$bhToastTipo = null;
$bhToastTexto = null;

$bhChavesArray = [
    'mensagem_livro', 'mensagem_usuario', 'mensagem_emprestimo', 'mensagem_reserva',
    'mensagem_senha', 'mensagem_perfil', 'mensagem_avaliacao', 'mensagem_autor', 'mensagem_categoria',
];

foreach ($bhChavesArray as $bhChave) {
    if (isset($_SESSION[$bhChave])) {
        $bhToastTipo = $_SESSION[$bhChave]['tipo'] ?? 'success';
        $bhToastTexto = $_SESSION[$bhChave]['texto'] ?? '';
        unset($_SESSION[$bhChave]);
        break;
    }
}

if ($bhToastTexto === null) {
    if (isset($_SESSION['erro_login'])) {
        $bhToastTipo = 'danger';
        $bhToastTexto = $_SESSION['erro_login'];
        unset($_SESSION['erro_login']);
    } elseif (isset($_SESSION['erro_cadastro'])) {
        $bhToastTipo = 'danger';
        $bhToastTexto = $_SESSION['erro_cadastro'];
        unset($_SESSION['erro_cadastro']);
    } elseif (isset($_SESSION['sucesso_cadastro'])) {
        $bhToastTipo = 'success';
        $bhToastTexto = $_SESSION['sucesso_cadastro'];
        unset($_SESSION['sucesso_cadastro']);
    }
}

if (!empty($bhToastTexto)):
    $bhToastCor = $bhToastTipo === 'danger' ? 'danger' : ($bhToastTipo === 'success' ? 'success' : 'secondary');
?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="bhToast" class="toast align-items-center text-white bg-<?php echo $bhToastCor; ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"><?php echo htmlspecialchars($bhToastTexto); ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('bhToast');
        if (el && window.bootstrap) {
            new bootstrap.Toast(el, { delay: 5000 }).show();
        }
    });
</script>
<?php endif; ?>
