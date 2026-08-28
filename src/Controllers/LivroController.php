<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../Models/Livro.php";
require_once __DIR__ . "/../Models/Autor.php";
require_once __DIR__ . "/../Models/Categoria.php";
require_once __DIR__ . "/../Helpers/Csrf.php";
require_once __DIR__ . "/../Helpers/Auditoria.php";

class LivroController
{
    private $db;
    private $livroModel;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->livroModel = new Livro($this->db);
    }

    public function listarLivros(array $filtros = [], ?int $pagina = null, ?int $porPagina = null)
    {
        return $this->livroModel->listarTudo($filtros, $pagina, $porPagina);
    }

    public function contarLivros(array $filtros = []): int
    {
        return $this->livroModel->contarComFiltros($filtros);
    }

    public function listarAutoresAux()
    {
        $autor = new Autor($this->db);
        return $autor->listarTudo();
    }

    public function listarCategoriasAux()
    {
        $categoria = new Categoria($this->db);
        return $categoria->listarTudo();
    }

    public function gerenciarRequisicao()
    {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
                $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Sessão expirada ou inválida. Tente novamente."];
                header("Location: ../views/livros.php");
                exit();
            }

            $acao = $_POST['acao'] ?? '';

            if ($acao === 'cadastrar') {
                $titulo = trim($_POST['titulo'] ?? '');
                $isbn = trim($_POST['isbn'] ?? '');
                $autor_id = $_POST['autor_id'] ?? '';
                $categoria_id = $_POST['categoria_id'] ?? '';
                $qtd = $_POST['quantidade_exemplares'] ?? 1;

                if (empty($titulo) || empty($isbn) || empty($autor_id) || empty($categoria_id)) {
                    $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Preencha todos os campos obrigatórios (*)."];
                } else {
                    $this->livroModel->titulo = $titulo;
                    $this->livroModel->isbn = $isbn;
                    $this->livroModel->autor_id = $autor_id;
                    $this->livroModel->categoria_id = $categoria_id;
                    $this->livroModel->quantidade_exemplares = $qtd;

                    $this->livroModel->subtitulo = $_POST['subtitulo'] ?? '';
                    $this->livroModel->editora = $_POST['editora'] ?? '';
                    $this->livroModel->ano_publicacao = $_POST['ano_publicacao'] ?? '';
                    $this->livroModel->numero_paginas = $_POST['numero_paginas'] ?? '';
                    $this->livroModel->localizacao_fisica = $_POST['localizacao_fisica'] ?? '';
                    $this->livroModel->sinopse = $_POST['sinopse'] ?? '';

                    $nome_imagem = null;
                    if (isset($_FILES['imagem_capa']) && $_FILES['imagem_capa']['error'] === UPLOAD_ERR_OK) {
                        $fileTmpPath = $_FILES['imagem_capa']['tmp_name'];
                        $fileName = $_FILES['imagem_capa']['name'];
                        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                        $extensoes_permitidas = ['jpg', 'jpeg', 'png'];
                        $mimes_permitidos = ['image/jpeg', 'image/png'];

                        // Checamos o MIME real do arquivo (não o nome) usando finfo,
                        // porque alguém poderia renomear um "script.php" para "foto.jpg".
                        // A extensão sozinha não garante que o conteúdo é uma imagem.
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeReal = finfo_file($finfo, $fileTmpPath);
                        finfo_close($finfo);

                        if (in_array($fileExtension, $extensoes_permitidas) && in_array($mimeReal, $mimes_permitidos)) {
                            $nome_imagem = uniqid() . '.' . $fileExtension;
                            $uploadFileDir = __DIR__ . '/../../public/uploads/';
                            $dest_path = $uploadFileDir . $nome_imagem;

                            if (!move_uploaded_file($fileTmpPath, $dest_path)) {
                                $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Erro ao mover a imagem para o servidor."];
                                header("Location: ../views/livros.php");
                                exit();
                            }
                        } else {
                            $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Formato de imagem inválido."];
                            header("Location: ../views/livros.php");
                            exit();
                        }
                    }
                    
                    $this->livroModel->imagem_capa = $nome_imagem;

                    try {
                        if ($this->livroModel->cadastrar()) {
                            $novoId = (int) $this->db->lastInsertId();
                            Auditoria::registrar('cadastrar', 'livros', $novoId, "Cadastrou o livro \"{$titulo}\" (ISBN {$isbn})");
                            $_SESSION['mensagem_livro'] = ["tipo" => "success", "texto" => "Livro cadastrado com sucesso!"];
                        } else {
                            $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Erro ao cadastrar o livro."];
                        }
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Já existe um livro cadastrado com este ISBN."];
                        } else {
                            $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Erro no banco: " . $e->getMessage()];
                        }
                    }
                }
            }

            if ($acao === 'excluir') {
                $id = $_POST['id'] ?? '';
                if (!empty($id)) {
                    $tituloExcluido = null;
                    foreach ($this->livroModel->listarTudo() as $l) {
                        if ((int) $l['id'] === (int) $id) {
                            $tituloExcluido = $l['titulo'];
                            break;
                        }
                    }

                    $this->livroModel->id = $id;
                    if ($this->livroModel->excluir()) {
                        Auditoria::registrar('excluir', 'livros', (int) $id, $tituloExcluido ? "Excluiu o livro \"{$tituloExcluido}\"" : "Excluiu o livro #{$id}");
                        $_SESSION['mensagem_livro'] = ["tipo" => "success", "texto" => "Livro excluído com sucesso!"];
                    } else {
                        $_SESSION['mensagem_livro'] = ["tipo" => "danger", "texto" => "Erro ao excluir o livro."];
                    }
                }
            }

            header("Location: ../views/livros.php");
            exit();
        }
    }
}