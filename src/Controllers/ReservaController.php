<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../Models/Reserva.php";
require_once __DIR__ . "/../Models/Emprestimo.php";
require_once __DIR__ . "/../Helpers/Csrf.php";

class ReservaController
{
    private $db;
    private $reservaModel;
    private $emprestimoModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->reservaModel = new Reserva($this->db);
        $this->emprestimoModel = new Emprestimo($this->db);
    }

    public function listarFilaAtiva(): array
    {
        return $this->reservaModel->listarFilaAtiva();
    }

    public function listarMinhasReservas(int $usuarioId): array
    {
        return $this->reservaModel->listarPorUsuario($usuarioId);
    }

    /**
     * Chamado a partir do Portal do Leitor. Só permite reservar quando o
     * livro está com todos os exemplares emprestados — se ainda há exemplar
     * livre, o leitor deve pegar emprestado direto, não faz sentido reservar.
     */
    public function reservar()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => "Sessão expirada ou inválida. Tente novamente."];
                header("Location: ../views/portal.php");
                exit();
            }

            $livroId = (int) ($_POST['livro_id'] ?? 0);
            $usuarioId = (int) ($_SESSION['user_id'] ?? 0);

            if (empty($livroId) || empty($usuarioId)) {
                $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => "Não foi possível identificar o livro ou o leitor."];
            } elseif ($this->emprestimoModel->exemplaresDisponiveis($livroId) > 0) {
                $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => "Este livro tem exemplar disponível — não é necessário reservar."];
            } else {
                try {
                    if ($this->reservaModel->registrar($livroId, $usuarioId)) {
                        $_SESSION['mensagem_reserva'] = ["tipo" => "success", "texto" => "Reserva registrada! Você será avisado quando um exemplar for devolvido."];
                    } else {
                        $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => "Erro ao registrar a reserva."];
                    }
                } catch (RuntimeException $e) {
                    $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => $e->getMessage()];
                }
            }

            header("Location: ../views/portal.php");
            exit();
        }
    }

    public function cancelar()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => "Sessão expirada ou inválida. Tente novamente."];
                header("Location: ../views/portal.php");
                exit();
            }

            $id = (int) ($_POST['id'] ?? 0);
            $usuarioId = (int) ($_SESSION['user_id'] ?? 0);

            if (!empty($id) && $this->reservaModel->cancelar($id, $usuarioId)) {
                $_SESSION['mensagem_reserva'] = ["tipo" => "success", "texto" => "Reserva cancelada."];
            } else {
                $_SESSION['mensagem_reserva'] = ["tipo" => "danger", "texto" => "Erro ao cancelar a reserva."];
            }

            header("Location: ../views/portal.php");
            exit();
        }
    }
}
