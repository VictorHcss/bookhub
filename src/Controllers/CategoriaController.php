<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../Models/Categoria.php";
require_once __DIR__ . "/../Helpers/Csrf.php";

class CategoriaController
{
    private $db;
    private $categoriaModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->categoriaModel = new Categoria($this->db);
    }

    public function listar()
    {
        return $this->categoriaModel->listarTudo();
    }

    public function gerenciarRequisicao()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_categoria'] = ["tipo" => "danger", "texto" => "Sessão expirada ou inválida. Tente novamente."];
                header("Location: ../views/categorias.php");
                exit();
            }

            $acao = $_POST['acao'] ?? '';

            if ($acao === 'cadastrar') {
                $nome = trim($_POST['nome'] ?? '');

                if (empty($nome)) {
                    $_SESSION['mensagem_categoria'] = ["tipo" => "danger", "texto" => "O nome da categoria não pode estar vazio."];
                } else {
                    $this->categoriaModel->nome = $nome;
                    if ($this->categoriaModel->cadastrar()) {
                        $_SESSION['mensagem_categoria'] = ["tipo" => "success", "texto" => "Categoria cadastrada com sucesso!"];
                    } else {
                        $_SESSION['mensagem_categoria'] = ["tipo" => "danger", "texto" => "Erro ao cadastrar categoria (Nome duplicado?)."];
                    }
                }
            }

            if ($acao === 'excluir') {
                $id = $_POST['id'] ?? '';
                if (!empty($id)) {
                    $this->categoriaModel->id = $id;
                    try {
                        if ($this->categoriaModel->excluir()) {
                            $_SESSION['mensagem_categoria'] = ['tipo' => "danger", "texto" => "Categoria excluída com sucesso!"];
                        }
                    } catch (PDOException $e) {
                        $_SESSION['mensagem_categoria'] = ['tipo' => "danger", "texto" => "Não é possível excluir esta categoria pois existem livros vinculados a ela."];
                    }
                }
            }

            header("Location: ../views/categorias.php");
            exit();
        }
    }
}