<?php

class Autor
{
    private $conn;
    private $table_name = "autores";

    public $id;
    public $nome;
    public $foto;
    public $nacionalidade;
    public $data_nascimento;
    public $biografia;
    public $criado_em;

    public function __construct($db)
    {
        $this->conn = $db;
    }


    public function listarTudo()
    {
        $query = "SELECT id, nome, nacionalidade, data_nascimento, biografia FROM " . $this->table_name . " ORDER BY nome ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }


    public function cadastrar()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET nome = :nome, nacionalidade = :nacionalidade, data_nascimento = :data_nascimento, biografia = :biografia";

        $stmt = $this->conn->prepare($query);

        $this->nome = htmlspecialchars(strip_tags($this->nome));
        $this->nacionalidade = htmlspecialchars(strip_tags($this->nacionalidade));
        $this->data_nascimento = htmlspecialchars(strip_tags($this->data_nascimento));
        $this->biografia = htmlspecialchars(strip_tags($this->biografia));

        $stmt->bindParam(":nome", $this->nome);
        $stmt->bindValue(":nacionalidade", empty($this->nacionalidade) ? null : $this->nacionalidade);
        $stmt->bindValue(":data_nascimento", empty($this->data_nascimento) ? null : $this->data_nascimento);
        $stmt->bindValue(":biografia", empty($this->biografia) ? null : $this->biografia);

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
        $stmt->bindParam(":id", $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}