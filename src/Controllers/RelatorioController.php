<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connect.php';
require_once __DIR__ . '/../Models/Emprestimo.php';
require_once __DIR__ . '/../Models/Livro.php';

/**
 * Relatórios de Empréstimos e Acervo.
 *
 * Exportação em duas frentes:
 * - CSV: nativo do PHP (fputcsv), abre direto no Excel/Sheets, sem
 *   nenhuma biblioteca externa.
 * - PDF: este ambiente não tem acesso ao Composer/Packagist para
 *   instalar TCPDF/DomPDF, então geramos uma página HTML com layout
 *   de impressão (views/relatorio_imprimir.php) e o usuário usa
 *   "Imprimir" do navegador -> "Salvar como PDF". Funciona em
 *   qualquer navegador, sem dependência nenhuma.
 */
class RelatorioController
{
    private $db;
    private $emprestimoModel;
    private $livroModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->emprestimoModel = new Emprestimo($this->db);
        $this->livroModel = new Livro($this->db);
    }

    public function dadosEmprestimos(array $filtros): array
    {
        return $this->emprestimoModel->listarHistoricoComFiltros($filtros);
    }

    public function dadosAcervo(array $filtros): array
    {
        return $this->livroModel->listarTudo($filtros);
    }

    /** Gera e envia o CSV de empréstimos direto para download (encerra o script). */
    public function exportarCsvEmprestimos(array $filtros): void
    {
        $linhas = $this->dadosEmprestimos($filtros);

        $this->iniciarDownloadCsv('relatorio_emprestimos_' . date('Y-m-d') . '.csv');

        $saida = fopen('php://output', 'w');
        $this->escreverBom($saida);
        fputcsv($saida, ['Livro', 'Leitor', 'Data do Empréstimo', 'Devolução Prevista', 'Data de Devolução', 'Status', 'Atrasado'], ';');

        foreach ($linhas as $l) {
            fputcsv($saida, [
                $l['livro_titulo'],
                $l['leitor_nome'],
                date('d/m/Y', strtotime($l['data_emprestimo'])),
                date('d/m/Y', strtotime($l['data_prevista_devolucao'])),
                $l['data_devolucao'] ? date('d/m/Y', strtotime($l['data_devolucao'])) : '-',
                $l['status'] === 'ativo' ? 'Ativo' : 'Devolvido',
                $l['atrasado'] ? 'Sim' : 'Não',
            ], ';');
        }

        fclose($saida);
        exit();
    }

    /** Gera e envia o CSV do acervo direto para download (encerra o script). */
    public function exportarCsvAcervo(array $filtros): void
    {
        $linhas = $this->dadosAcervo($filtros);

        $this->iniciarDownloadCsv('relatorio_acervo_' . date('Y-m-d') . '.csv');

        $saida = fopen('php://output', 'w');
        $this->escreverBom($saida);
        fputcsv($saida, ['Título', 'Autor', 'Categoria', 'ISBN', 'Editora', 'Ano', 'Exemplares', 'Disponíveis', 'Média de Avaliação'], ';');

        foreach ($linhas as $l) {
            fputcsv($saida, [
                $l['titulo'],
                $l['autor_nome'],
                $l['categoria_nome'],
                $l['isbn'],
                $l['editora'] ?: '-',
                $l['ano_publicacao'] ?: '-',
                $l['quantidade_exemplares'],
                $l['exemplares_disponiveis'],
                $l['avaliacao_total'] > 0 ? number_format((float) $l['avaliacao_media'], 1, ',', '.') : '-',
            ], ';');
        }

        fclose($saida);
        exit();
    }

    private function iniciarDownloadCsv(string $nomeArquivo): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nomeArquivo . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    /** BOM UTF-8 no início do arquivo — sem isso o Excel abre acentos quebrados. */
    private function escreverBom($handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
    }
}
