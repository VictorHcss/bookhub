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

    public function listarTudo(?int $pagina = null, ?int $porPagina = null): array
    {
        $query = "SELECT id, nome, email, perfil, status, criado_em
                  FROM " . $this->table_name . " ORDER BY nome ASC";

        if ($pagina !== null && $porPagina !== null) {
            $query .= " LIMIT :limite OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);
        if ($pagina !== null && $porPagina !== null) {
            $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        }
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

    /** Atualiza nome e e-mail do próprio usuário (usado na tela "Meu perfil"). */
    public function atualizarPerfil(int $id, string $nome, string $email): bool
    {
        $query = "UPDATE " . $this->table_name . " SET nome = :nome, email = :email WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":nome", $nome);
        $stmt->bindParam(":email", $email);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** Busca um usuário pelo id, incluindo o hash da senha (uso interno, ex: conferir senha atual). */
    public function buscarPorId(int $id)
    {
        $query = "SELECT id, nome, email, senha, perfil, status
                  FROM " . $this->table_name . " WHERE id = :id LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }
        return false;
    }

    /** Atualiza a senha do usuário (recebe a senha em texto puro e cuida do hash). */
    public function atualizarSenha(int $id, string $novaSenha): bool
    {
        $query = "UPDATE " . $this->table_name . " SET senha = :senha WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        $senha_criptografada = password_hash($novaSenha, PASSWORD_DEFAULT);

        $stmt->bindParam(":senha", $senha_criptografada);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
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