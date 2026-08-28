<?php

class Categoria
{
    private $conn;
    private $table_name = "categorias";

    public $id;
    public $nome;
    public $criado_em;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function listarTudo()
    {
        $query = "SELECT id, nome, criado_em FROM " . $this->table_name . " ORDER BY nome ASC";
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

    /** Quantos livros existem em cada categoria — usado no gráfico do dashboard. */
    public function distribuicaoLivrosPorCategoria(): array
    {
        $query = "SELECT c.nome AS categoria, COUNT(l.id) AS total
                  FROM " . $this->table_name . " c
                  LEFT JOIN livros l ON l.categoria_id = c.id
                  GROUP BY c.id, c.nome
                  ORDER BY total DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function cadastrar()
    {
        $query = "INSERT INTO  " . $this->table_name . " SET nome = :nome";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":nome", $this->nome);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function atualizar()
    {
        $query = "UPDATE " . $this->table_name . " SET nome = :nome WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":nome", $this->nome);
        $stmt->bindParam(":id", $this->id, PDO::PARAM_INT);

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