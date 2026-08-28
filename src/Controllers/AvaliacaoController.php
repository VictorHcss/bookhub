<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connect.php';
require_once __DIR__ . '/../Models/Avaliacao.php';
require_once __DIR__ . '/../Models/Livro.php';
require_once __DIR__ . '/../Models/Emprestimo.php';
require_once __DIR__ . '/../Helpers/Csrf.php';

class AvaliacaoController
{
    private $db;
    private $avaliacaoModel;
    private $livroModel;
    private $emprestimoModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->avaliacaoModel = new Avaliacao($this->db);
        $this->livroModel = new Livro($this->db);
        $this->emprestimoModel = new Emprestimo($this->db);
    }

    /** Dados para montar a tela: o livro (ou null se inválido/não encontrado) e a avaliação já existente, se houver. */
    public function dadosParaFormulario(int $livroId, int $usuarioId): array
    {
        $livro = $this->livroModel->buscarPorId($livroId);
        $avaliacaoExistente = $livro ? $this->avaliacaoModel->buscarPorLivroEUsuario($livroId, $usuarioId) : false;

        return [$livro ?: null, $avaliacaoExistente];
    }

    public function podeAvaliar(int $livroId, int $usuarioId): bool
    {
        return $this->emprestimoModel->leitorJaEmprestouAlgumaVez($livroId, $usuarioId);
    }

    public function salvar()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $livroId = (int) ($_POST['livro_id'] ?? 0);

            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_avaliacao'] = ["tipo" => "danger", "texto" => "Sessão expirada. Tente novamente."];
                header("Location: ../views/avaliar.php?livro_id=" . $livroId);
                exit();
            }

            $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
            $nota = (int) ($_POST['nota'] ?? 0);
            $comentario = trim($_POST['comentario'] ?? '');

            if (empty($livroId) || empty($usuarioId)) {
                $_SESSION['mensagem_avaliacao'] = ["tipo" => "danger", "texto" => "Não foi possível identificar o livro ou o leitor."];
                header("Location: ../views/portal.php");
                exit();
            } elseif (!$this->podeAvaliar($livroId, $usuarioId)) {
                $_SESSION['mensagem_avaliacao'] = ["tipo" => "danger", "texto" => "Você só pode avaliar livros que já pegou emprestado."];
                header("Location: ../views/portal.php");
                exit();
            } elseif ($nota < 1 || $nota > 5) {
                $_SESSION['mensagem_avaliacao'] = ["tipo" => "danger", "texto" => "Escolha uma nota de 1 a 5 estrelas."];
            } else {
                if ($this->avaliacaoModel->registrarOuAtualizar($livroId, $usuarioId, $nota, $comentario)) {
                    $_SESSION['mensagem_avaliacao'] = ["tipo" => "success", "texto" => "Avaliação registrada. Obrigado!"];
                } else {
                    $_SESSION['mensagem_avaliacao'] = ["tipo" => "danger", "texto" => "Erro ao registrar a avaliação. Tente novamente."];
                }
            }

            header("Location: ../views/avaliar.php?livro_id=" . $livroId);
            exit();
        }
    }
}
