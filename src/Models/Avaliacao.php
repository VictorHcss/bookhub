<?php

class Avaliacao
{
    private $conn;
    private $table_name = "avaliacoes";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /** Avaliação de um leitor específico para um livro específico, se existir. */
    public function buscarPorLivroEUsuario(int $livroId, int $usuarioId)
    {
        $query = "SELECT * FROM " . $this->table_name . "
                  WHERE livro_id = :livro_id AND usuario_id = :usuario_id LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }
        return false;
    }

    /** Todas as avaliações de um livro, com o nome de quem avaliou, mais recentes primeiro. */
    public function listarPorLivro(int $livroId): array
    {
        $query = "SELECT av.*, u.nome AS leitor_nome
                  FROM " . $this->table_name . " av
                  INNER JOIN usuarios u ON av.usuario_id = u.id
                  WHERE av.livro_id = :livro_id
                  ORDER BY av.data_atualizacao DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Registra a avaliação do leitor para o livro ou, se ele já tinha
     * avaliado antes, atualiza a nota e o comentário (uma avaliação por
     * leitor por livro).
     */
    public function registrarOuAtualizar(int $livroId, int $usuarioId, int $nota, ?string $comentario): bool
    {
        $query = "INSERT INTO " . $this->table_name . "
                  SET livro_id = :livro_id, usuario_id = :usuario_id, nota = :nota, comentario = :comentario
                  ON DUPLICATE KEY UPDATE nota = VALUES(nota), comentario = VALUES(comentario)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':nota', $nota, PDO::PARAM_INT);
        $stmt->bindValue(':comentario', empty($comentario) ? null : $comentario);

        return $stmt->execute();
    }
}
