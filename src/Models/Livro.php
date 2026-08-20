<?php

class Livro
{
    private $conn;
    private $table_name = "livros";

    public $id;
    public $categoria_id;
    public $autor_id;
    public $titulo;
    public $subtitulo;
    public $isbn;
    public $editora;
    public $ano_publicacao;
    public $numero_paginas;
    public $sinopse;
    public $imagem_capa;
    public $quantidade_exemplares;
    public $localizacao_fisica;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function listarTudo()
    {
        $query = "SELECT l.*, a.nome as autor_nome, c.nome as categoria_nome 
                  FROM " . $this->table_name . " l
                  INNER JOIN autores a ON l.autor_id = a.id
                  INNER JOIN categorias c ON l.categoria_id = c.id
                  ORDER BY l.titulo ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contar()
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function cadastrar()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET categoria_id = :categoria_id, autor_id = :autor_id, titulo = :titulo, 
                      subtitulo = :subtitulo, isbn = :isbn, editora = :editora, 
                      ano_publicacao = :ano_publicacao, numero_paginas = :numero_paginas, 
                      sinopse = :sinopse, quantidade_exemplares = :quantidade_exemplares, 
                      localizacao_fisica = :localizacao_fisica, imagem_capa = :imagem_capa";

        $stmt = $this->conn->prepare($query);

        $this->titulo = htmlspecialchars(strip_tags($this->titulo));
        $this->subtitulo = htmlspecialchars(strip_tags($this->subtitulo));
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $this->editora = htmlspecialchars(strip_tags($this->editora));
        $this->localizacao_fisica = htmlspecialchars(strip_tags($this->localizacao_fisica));
        $this->sinopse = htmlspecialchars(strip_tags($this->sinopse));
        $this->imagem_capa = htmlspecialchars(strip_tags($this->imagem_capa));


        $stmt->bindParam(":categoria_id", $this->categoria_id, PDO::PARAM_INT);
        $stmt->bindParam(":autor_id", $this->autor_id, PDO::PARAM_INT);
        $stmt->bindParam(":titulo", $this->titulo);
        $stmt->bindValue(":subtitulo", empty($this->subtitulo) ? null : $this->subtitulo);
        $stmt->bindParam(":isbn", $this->isbn);
        $stmt->bindValue(":editora", empty($this->editora) ? null : $this->editora);
        $stmt->bindValue(":ano_publicacao", empty($this->ano_publicacao) ? null : $this->ano_publicacao, PDO::PARAM_INT);
        $stmt->bindValue(":numero_paginas", empty($this->numero_paginas) ? null : $this->numero_paginas, PDO::PARAM_INT);
        $stmt->bindValue(":sinopse", empty($this->sinopse) ? null : $this->sinopse);
        $stmt->bindParam(":quantidade_exemplares", $this->quantidade_exemplares, PDO::PARAM_INT);
        $stmt->bindValue(":localizacao_fisica", empty($this->localizacao_fisica) ? null : $this->localizacao_fisica);
        $stmt->bindValue(":imagem_capa", empty($this->imagem_capa) ? null : $this->imagem_capa);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function excluir()
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(":id", $this->id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}