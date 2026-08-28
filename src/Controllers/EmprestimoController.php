<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../Models/Emprestimo.php";
require_once __DIR__ . "/../Models/Livro.php";
require_once __DIR__ . "/../Models/Usuario.php";
require_once __DIR__ . "/../Helpers/Csrf.php";
require_once __DIR__ . "/../Helpers/Auditoria.php";

class EmprestimoController
{
    private $db;
    private $emprestimoModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->emprestimoModel = new Emprestimo($this->db);
    }

    public function listarAtivos(): array
    {
        return $this->emprestimoModel->listarAtivos();
    }

    public function listarHistorico(): array
    {
        return $this->emprestimoModel->listarHistorico();
    }

    public function listarLivrosDisponiveisAux(): array
    {
        // Só entram na lista os livros com pelo menos 1 exemplar livre.
        $livroModel = new Livro($this->db);
        $todos = $livroModel->listarTudo();
        return array_values(array_filter($todos, function ($livro) {
            return $this->emprestimoModel->exemplaresDisponiveis((int) $livro['id']) > 0;
        }));
    }

    public function listarLeitoresAux(): array
    {
        $usuarioModel = new Usuario($this->db);
        return $usuarioModel->listarLeitoresAtivos();
    }

    public function gerenciarRequisicao()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_emprestimo'] = ["tipo" => "danger", "texto" => "Sessão expirada ou inválida. Tente novamente."];
                header("Location: ../views/emprestimos.php");
                exit();
            }

            $acao = $_POST['acao'] ?? '';

            if ($acao === 'emprestar') {
                $livroId = (int) ($_POST['livro_id'] ?? 0);
                $usuarioId = (int) ($_POST['usuario_id'] ?? 0);

                if (empty($livroId) || empty($usuarioId)) {
                    $_SESSION['mensagem_emprestimo'] = ["tipo" => "danger", "texto" => "Selecione o livro e o leitor."];
                } else {
                    try {
                        if ($this->emprestimoModel->registrar($livroId, $usuarioId)) {
                            Auditoria::registrar('emprestar', 'emprestimos', $livroId, "Registrou empréstimo do livro #{$livroId} para o leitor #{$usuarioId}");
                            $_SESSION['mensagem_emprestimo'] = ["tipo" => "success", "texto" => "Empréstimo registrado com sucesso! Devolução prevista em 14 dias."];
                        } else {
                            $_SESSION['mensagem_emprestimo'] = ["tipo" => "danger", "texto" => "Erro ao registrar o empréstimo."];
                        }
                    } catch (RuntimeException $e) {
                        $_SESSION['mensagem_emprestimo'] = ["tipo" => "danger", "texto" => $e->getMessage()];
                    }
                }
            }

            if ($acao === 'devolver') {
                $id = (int) ($_POST['id'] ?? 0);
                if (!empty($id) && $this->emprestimoModel->devolver($id)) {
                    Auditoria::registrar('devolver', 'emprestimos', $id, "Registrou devolução do empréstimo #{$id}");
                    $_SESSION['mensagem_emprestimo'] = ["tipo" => "success", "texto" => "Devolução registrada com sucesso!"];
                } else {
                    $_SESSION['mensagem_emprestimo'] = ["tipo" => "danger", "texto" => "Erro ao registrar a devolução."];
                }
            }

            header("Location: ../views/emprestimos.php");
            exit();
        }
    }
}
