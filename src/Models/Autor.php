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


    public function contar(): int
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    public function cadastrar()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET nome = :nome, nacionalidade = :nacionalidade, data_nascimento = :data_nascimento, biografia = :biografia";

        $stmt = $this->conn->prepare($query);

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

        $stmt->bindParam(":id", $this->id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}