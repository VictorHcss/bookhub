<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../Models/Usuario.php";
require_once __DIR__ . "/../Helpers/Csrf.php";
require_once __DIR__ . "/../Helpers/Auditoria.php";

class UsuarioController
{
    private $db;
    private $usuarioModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->usuarioModel = new Usuario($this->db);
    }

    public function listar(?int $pagina = null, ?int $porPagina = null): array
    {
        return $this->usuarioModel->listarTudo($pagina, $porPagina);
    }

    public function contarUsuarios(): int
    {
        return $this->usuarioModel->contar();
    }

    public function gerenciarRequisicao()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Sessão expirada ou inválida. Tente novamente."];
                header("Location: ../views/usuarios.php");
                exit();
            }

            $acao = $_POST['acao'] ?? '';

            if ($acao === 'cadastrar') {
                $nome = trim($_POST['nome'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $senha = $_POST['senha'] ?? '';
                $perfil = $_POST['perfil'] ?? '';

                $perfisValidos = ['administrador', 'bibliotecario', 'usuario'];

                if (empty($nome) || empty($email) || empty($senha) || !in_array($perfil, $perfisValidos, true)) {
                    $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Preencha todos os campos corretamente."];
                } elseif (strlen($senha) < 6) {
                    $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "A senha deve ter pelo menos 6 caracteres."];
                } else {
                    $this->usuarioModel->nome = $nome;
                    $this->usuarioModel->email = $email;
                    $this->usuarioModel->senha = $senha;
                    $this->usuarioModel->perfil = $perfil;

                    try {
                        if ($this->usuarioModel->cadastrar()) {
                            $novoId = (int) $this->db->lastInsertId();
                            Auditoria::registrar('cadastrar', 'usuarios', $novoId, "Cadastrou {$nome} ({$email}) como {$perfil}");
                            $_SESSION['mensagem_usuario'] = ["tipo" => "success", "texto" => "Usuário cadastrado com sucesso!"];
                        } else {
                            $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Erro ao cadastrar usuário."];
                        }
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Já existe um usuário com este e-mail."];
                        } else {
                            $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Erro no banco de dados."];
                        }
                    }
                }
            }

            if ($acao === 'alternar_status') {
                $id = (int) ($_POST['id'] ?? 0);
                if (!empty($id) && $id !== (int) $_SESSION['user_id']) {
                    $this->usuarioModel->alternarStatus($id);
                    Auditoria::registrar('alternar_status', 'usuarios', $id, "Ativou/inativou o usuário #{$id}");
                    $_SESSION['mensagem_usuario'] = ["tipo" => "success", "texto" => "Status atualizado com sucesso!"];
                } else {
                    $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Você não pode alterar o próprio status."];
                }
            }

            if ($acao === 'excluir') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id === (int) $_SESSION['user_id']) {
                    $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Você não pode excluir a própria conta."];
                } else {
                    try {
                        if (!empty($id) && $this->usuarioModel->excluir($id)) {
                            Auditoria::registrar('excluir', 'usuarios', $id, "Excluiu o usuário #{$id}");
                            $_SESSION['mensagem_usuario'] = ["tipo" => "success", "texto" => "Usuário excluído com sucesso!"];
                        }
                    } catch (PDOException $e) {
                        $_SESSION['mensagem_usuario'] = ["tipo" => "danger", "texto" => "Não é possível excluir: existem empréstimos vinculados a este usuário."];
                    }
                }
            }

            header("Location: ../views/usuarios.php");
            exit();
        }
    }
}
