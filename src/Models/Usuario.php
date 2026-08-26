<?php
class Usuario
{
    private $conn;
    private $table_name = "usuarios";

    public $id;
    public $nome;
    public $email;
    public $senha;
    public $perfil;
    public $status;
    public $criado_em;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function listarTudo(): array
    {
        $query = "SELECT id, nome, email, perfil, status, criado_em
                  FROM " . $this->table_name . " ORDER BY nome ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Leitores ativos — usado para popular o select de "quem vai pegar emprestado". */
    public function listarLeitoresAtivos(): array
    {
        $query = "SELECT id, nome, email FROM " . $this->table_name . "
                  WHERE perfil = 'usuario' AND status = 'ativo' ORDER BY nome ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function alternarStatus(int $id): bool
    {
        $query = "UPDATE " . $this->table_name . "
                  SET status = IF(status = 'ativo', 'inativo', 'ativo')
                  WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function excluir(int $id): bool
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function cadastrar()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET nome = :nome, email = :email, senha = :senha, perfil = :perfil";

        $stmt = $this->conn->prepare($query);

        $senha_criptografada = password_hash($this->senha, PASSWORD_DEFAULT);

        $stmt->bindParam(":nome", $this->nome);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":senha", $senha_criptografada);
        $stmt->bindParam(":perfil", $this->perfil);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function login($email, $senha)
    {
        $query = "SELECT id, nome, email, senha, perfil, status 
                  FROM " . $this->table_name . " 
                  WHERE email = :email LIMIT 0,1";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":email", $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch();

            if ($row['status'] !== 'ativo') {
                return "inativo";
            }
            if (password_verify($senha, $row['senha'])) {
                return $row;
            }
        }
        return false;
    }
}