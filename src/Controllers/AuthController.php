<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connect.php';
require_once __DIR__ . '/../Models/Usuario.php';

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