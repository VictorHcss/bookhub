<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connect.php';
require_once __DIR__ . '/../Models/Usuario.php';
require_once __DIR__ . '/../Helpers/Csrf.php';

/**
 * Controller da tela "Meu perfil" — o próprio usuário logado edita
 * nome e e-mail. Diferente do UsuarioController, que é exclusivo do
 * administrador gerenciando as contas de terceiros.
 */
class PerfilController
{
    private $db;
    private $usuarioModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->usuarioModel = new Usuario($this->db);
    }

    public function dadosAtuais()
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        return $userId ? $this->usuarioModel->buscarPorId($userId) : false;
    }

    public function processarAtualizacao()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_perfil'] = ["tipo" => "danger", "texto" => "Sessão expirada. Tente novamente."];
                header("Location: ../views/perfil.php");
                exit();
            }

            $userId = (int) ($_SESSION['user_id'] ?? 0);
            $nome = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($nome) || empty($email)) {
                $_SESSION['mensagem_perfil'] = ["tipo" => "danger", "texto" => "Preencha todos os campos."];
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['mensagem_perfil'] = ["tipo" => "danger", "texto" => "Informe um e-mail válido."];
            } else {
                try {
                    if ($this->usuarioModel->atualizarPerfil($userId, $nome, $email)) {
                        // Mantém a sessão em dia com o nome/e-mail novos, sem precisar relogar.
                        $_SESSION['user_nome'] = $nome;
                        $_SESSION['user_email'] = $email;
                        $_SESSION['mensagem_perfil'] = ["tipo" => "success", "texto" => "Perfil atualizado com sucesso!"];
                    } else {
                        $_SESSION['mensagem_perfil'] = ["tipo" => "danger", "texto" => "Erro ao atualizar o perfil. Tente novamente."];
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        $_SESSION['mensagem_perfil'] = ["tipo" => "danger", "texto" => "Já existe uma conta com este e-mail."];
                    } else {
                        $_SESSION['mensagem_perfil'] = ["tipo" => "danger", "texto" => "Erro no banco de dados."];
                    }
                }
            }

            header("Location: ../views/perfil.php");
            exit();
        }
    }
}
