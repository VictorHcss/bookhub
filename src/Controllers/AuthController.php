<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connect.php';
require_once __DIR__ . '/../Models/Usuario.php';
require_once __DIR__ . '/../Helpers/Csrf.php';

class AuthController
{
    private $db;
    private $usuarioModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->usuarioModel = new Usuario($this->db);
    }

    public function processarLogin()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['erro_login'] = "Sessão expirada. Tente novamente.";
                header("Location: ../public/login.php");
                exit();
            }

            $email = $_POST['email'] ?? '';
            $senha = $_POST['senha'] ?? '';

            if (empty($email) || empty($senha)) {
                $_SESSION['erro_login'] = "Por favor, preencha todos os campos.";
                header("Location: ../public/login.php");
                exit();
            }

            $resultado = $this->usuarioModel->login($email, $senha);

            if (is_array($resultado)) {
                $_SESSION['user_id'] = $resultado['id'];
                $_SESSION['user_nome'] = $resultado['nome'];
                $_SESSION['user_email'] = $resultado['email'];
                $_SESSION['user_perfil'] = $resultado['perfil'];
                unset($_SESSION['erro_login']);

                if ($resultado['perfil'] === 'administrador' || $resultado['perfil'] === 'bibliotecario') {
                    header("Location: ../views/dashboard.php");
                } else {
                    header("Location: ../views/portal.php");
                }
                exit();
            } elseif ($resultado === "inativo") {
                $_SESSION['erro_login'] = "Sua conta está inativa. Entre em contato com o administrador.";
                header("Location: ../public/login.php");
                exit();
            } else {
                $_SESSION['erro_login'] = "E-mail ou senha incorretos.";
                header("Location: ../public/login.php");
                exit();
            }
        }
    }

    public function processarCadastro()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['erro_cadastro'] = "Sessão expirada. Tente novamente.";
                header("Location: ../public/cadastro.php");
                exit();
            }

            $nome = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $senha = $_POST['senha'] ?? '';
            $confirmarSenha = $_POST['confirmar_senha'] ?? '';

            if (empty($nome) || empty($email) || empty($senha) || empty($confirmarSenha)) {
                $_SESSION['erro_cadastro'] = "Por favor, preencha todos os campos.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['erro_cadastro'] = "Informe um e-mail válido.";
            } elseif (strlen($senha) < 6) {
                $_SESSION['erro_cadastro'] = "A senha deve ter pelo menos 6 caracteres.";
            } elseif ($senha !== $confirmarSenha) {
                $_SESSION['erro_cadastro'] = "As senhas não coincidem.";
            } else {
                // Autocadastro é sempre como leitor ("usuario"). Perfis de
                // administrador/bibliotecário só são criados pelo painel de Usuários.
                $this->usuarioModel->nome = $nome;
                $this->usuarioModel->email = $email;
                $this->usuarioModel->senha = $senha;
                $this->usuarioModel->perfil = 'usuario';

                try {
                    if ($this->usuarioModel->cadastrar()) {
                        $_SESSION['sucesso_cadastro'] = "Conta criada com sucesso! Faça login para continuar.";
                        header("Location: ../public/login.php");
                        exit();
                    } else {
                        $_SESSION['erro_cadastro'] = "Erro ao criar a conta. Tente novamente.";
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        $_SESSION['erro_cadastro'] = "Já existe uma conta com este e-mail.";
                    } else {
                        $_SESSION['erro_cadastro'] = "Erro no banco de dados.";
                    }
                }
            }

            header("Location: ../public/cadastro.php");
            exit();
        }
    }

    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        session_unset();
        session_destroy();

        header("Location: ../public/login.php");
        exit();
    }
}