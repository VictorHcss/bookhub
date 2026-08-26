<?php

class Emprestimo
{
    private $conn;
    private $table_name = "emprestimos";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Lista os empréstimos em andamento, com dados do livro e do leitor.
     * O campo "atrasado" é calculado na própria query: comparamos a
     * data prevista de devolução com a data de hoje.
     */
    public function listarAtivos(): array
    {
        $query = "SELECT e.*, l.titulo AS livro_titulo, u.nome AS leitor_nome,
                         (e.data_prevista_devolucao < CURDATE()) AS atrasado
                  FROM " . $this->table_name . " e
                  INNER JOIN livros l ON e.livro_id = l.id
                  INNER JOIN usuarios u ON e.usuario_id = u.id
                  WHERE e.status = 'ativo'
                  ORDER BY e.data_prevista_devolucao ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Histórico completo de empréstimos (já devolvidos incluídos).
     * Se $usuarioId for informado, filtra só os empréstimos daquele leitor
     * — é o que o Portal do Leitor usa para mostrar "Meus Empréstimos".
     */
    public function listarHistorico(?int $usuarioId = null): array
    {
        $query = "SELECT e.*, l.titulo AS livro_titulo, u.nome AS leitor_nome,
                         (e.status = 'ativo' AND e.data_prevista_devolucao < CURDATE()) AS atrasado
                  FROM " . $this->table_name . " e
                  INNER JOIN livros l ON e.livro_id = l.id
                  INNER JOIN usuarios u ON e.usuario_id = u.id";

        if ($usuarioId !== null) {
            $query .= " WHERE e.usuario_id = :usuario_id";
        }

        $query .= " ORDER BY e.data_emprestimo DESC";

        $stmt = $this->conn->prepare($query);
        if ($usuarioId !== null) {
            $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contarAtivos(): int
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name . " WHERE status = 'ativo'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    public function contarAtrasados(): int
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name . "
                  WHERE status = 'ativo' AND data_prevista_devolucao < CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Quantos exemplares de um livro ainda estão disponíveis:
     * total de exemplares menos os que estão emprestados agora.
     */
    public function exemplaresDisponiveis(int $livroId): int
    {
        $query = "SELECT
                    l.quantidade_exemplares - (
                        SELECT COUNT(*) FROM " . $this->table_name . "
                        WHERE livro_id = l.id AND status = 'ativo'
                    ) AS disponiveis
                  FROM livros l WHERE l.id = :livro_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? (int) $row['disponiveis'] : 0;
    }

    /**
     * Verifica se o leitor já tem esse mesmo livro emprestado (evita duplicar).
     */
    public function leitorJaTemEsteEmprestimo(int $livroId, int $usuarioId): bool
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name . "
                  WHERE livro_id = :livro_id AND usuario_id = :usuario_id AND status = 'ativo'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetch()['total'] > 0;
    }

    /**
     * Registra um novo empréstimo. Regra de negócio: só permite se houver
     * exemplar disponível E o leitor não tiver esse mesmo livro em aberto.
     * Prazo padrão de devolução: 14 dias corridos.
     */
    public function registrar(int $livroId, int $usuarioId, int $diasParaDevolucao = 14): bool
    {
        if ($this->exemplaresDisponiveis($livroId) <= 0) {
            throw new RuntimeException("Não há exemplares disponíveis para este livro.");
        }

        if ($this->leitorJaTemEsteEmprestimo($livroId, $usuarioId)) {
            throw new RuntimeException("Este leitor já possui um empréstimo em aberto para este livro.");
        }

        $query = "INSERT INTO " . $this->table_name . "
                  SET livro_id = :livro_id, usuario_id = :usuario_id,
                      data_emprestimo = CURDATE(),
                      data_prevista_devolucao = DATE_ADD(CURDATE(), INTERVAL :dias DAY),
                      status = 'ativo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':dias', $diasParaDevolucao, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function devolver(int $emprestimoId): bool
    {
        $query = "UPDATE " . $this->table_name . "
                  SET status = 'devolvido', data_devolucao = CURDATE()
                  WHERE id = :id AND status = 'ativo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $emprestimoId, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
