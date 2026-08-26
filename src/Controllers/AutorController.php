<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../Models/Autor.php";
require_once __DIR__ . "/../Helpers/Csrf.php";

class AutorController
{
    private $db;
    private $autorModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->autorModel = new Autor($this->db);
    }

    public function listar()
    {
        return $this->autorModel->listarTudo();
    }

    public function gerenciarRequisicao()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_autor'] = ['tipo' => 'danger', 'texto' => 'Sessão expirada ou inválida. Tente novamente.'];
                header("Location: ../views/autores.php");
                exit();
            }

            $acao = $_POST['acao'] ?? '';

            if ($acao === 'cadastrar') {
                $nome = trim($_POST['nome'] ?? '');

                if (empty($nome)) {
                    $_SESSION['mensagem_autor'] = ['tipo' => 'danger', 'texto' => 'O nome do autor é obrigatório.'];
                } else {
                    $this->autorModel->nome = $nome;
                    $this->autorModel->nacionalidade = $_POST['nacionalidade'] ?? '';
                    $this->autorModel->data_nascimento = $_POST['data_nascimento'] ?? '';
                    $this->autorModel->biografia = $_POST['biografia'] ?? '';

                    if ($this->autorModel->cadastrar()) {
                        $_SESSION['mensagem_autor'] = ['tipo' => 'success', 'texto' => 'Autor cadastrado com sucesso.'];
                    } else {
                        $_SESSION['mensagem_autor'] = ['tipo' => 'danger', 'texto' => 'Erro ao cadastrar autor.'];
                    }
                }
            }

            if ($acao === 'excluir') {
                $id = $_POST['id'] ?? '';
                if (!empty($id)) {
                    $this->autorModel->id = $id;
                    try {
                        if ($this->autorModel->excluir()) {
                            $_SESSION['mensagem_autor'] = ['tipo' => 'success', 'texto' => 'Autor excluído com sucesso.'];
                        }
                    } catch (Exception $e) {
                        $_SESSION['mensagem_autor'] = ['tipo' => 'danger', 'texto' => 'Não é possivel excluir este autor pois existem livros vinculados a ele.'];
                    }
                }
            }
            header("Location: ../views/autores.php");
            exit();
        }
    }
}