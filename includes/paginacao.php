<?php
/**
 * Componente de paginação reaproveitável.
 *
 * Espera, definidos na view antes do include:
 *   $pagina        (int) página atual (1-based)
 *   $totalPaginas  (int) total de páginas
 *
 * Preserva os filtros da querystring atual — só troca o parâmetro "pagina".
 * Não desenha nada se só existe 1 página.
 */

if ($totalPaginas > 1):
    $paramsBase = $_GET;

    // Janela de páginas ao redor da atual, mais a primeira e a última —
    // evita uma barra gigante quando o acervo tem muitas páginas.
    $inicio = max(1, $pagina - 2);
    $fim = min($totalPaginas, $pagina + 2);
?>
<nav aria-label="Paginação" class="mt-4">
    <ul class="pagination justify-content-center mb-0 flex-wrap">
        <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
            <?php $paramsBase['pagina'] = max(1, $pagina - 1); ?>
            <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($paramsBase)); ?>">&laquo; Anterior</a>
        </li>

        <?php if ($inicio > 1): ?>
            <li class="page-item">
                <?php $paramsBase['pagina'] = 1; ?>
                <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($paramsBase)); ?>">1</a>
            </li>
            <?php if ($inicio > 2): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>
        <?php endif; ?>

        <?php for ($p = $inicio; $p <= $fim; $p++): ?>
            <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
                <?php $paramsBase['pagina'] = $p; ?>
                <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($paramsBase)); ?>"><?php echo $p; ?></a>
            </li>
        <?php endfor; ?>

        <?php if ($fim < $totalPaginas): ?>
            <?php if ($fim < $totalPaginas - 1): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>
            <li class="page-item">
                <?php $paramsBase['pagina'] = $totalPaginas; ?>
                <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($paramsBase)); ?>"><?php echo $totalPaginas; ?></a>
            </li>
        <?php endif; ?>

        <li class="page-item <?php echo $pagina >= $totalPaginas ? 'disabled' : ''; ?>">
            <?php $paramsBase['pagina'] = min($totalPaginas, $pagina + 1); ?>
            <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($paramsBase)); ?>">Próxima &raquo;</a>
        </li>
    </ul>
</nav>
<?php endif; ?>
