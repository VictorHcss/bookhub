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

    public function cadastrar()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET nome = :nome, email = :email, senha = :senha, perfil = :perfil";

        $stmt = $this->conn->prepare($query);

        $this->nome = htmlspecialchars(strip_tags($this->nome));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->perfil = htmlspecialchars(strip_tags($this->perfil));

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

        $email = htmlspecialchars(strip_tags($email));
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