<?php

class Reserva
{
    private $conn;
    private $table_name = "reservas";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Quantas reservas ativas (pendente ou disponivel) esse leitor já tem
     * para este livro — evita reserva duplicada.
     */
    public function leitorJaReservouEsteLivro(int $livroId, int $usuarioId): bool
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name . "
                  WHERE livro_id = :livro_id AND usuario_id = :usuario_id
                    AND status IN ('pendente', 'disponivel')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetch()['total'] > 0;
    }

    /**
     * Registra uma nova reserva na fila. Só faz sentido reservar um livro
     * que não tem exemplar disponível agora — quem chama decide essa regra
     * (EmprestimoModel::exemplaresDisponiveis) antes de invocar este método.
     */
    public function registrar(int $livroId, int $usuarioId): bool
    {
        if ($this->leitorJaReservouEsteLivro($livroId, $usuarioId)) {
            throw new RuntimeException("Você já está na fila de reserva deste livro.");
        }

        $query = "INSERT INTO " . $this->table_name . "
                  SET livro_id = :livro_id, usuario_id = :usuario_id, status = 'pendente'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** Cancela uma reserva — usado pelo próprio leitor no portal. */
    public function cancelar(int $id, int $usuarioId): bool
    {
        $query = "UPDATE " . $this->table_name . "
                  SET status = 'cancelada'
                  WHERE id = :id AND usuario_id = :usuario_id
                    AND status IN ('pendente', 'disponivel')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Chamado pelo EmprestimoModel logo após um exemplar ser devolvido.
     * Promove a reserva mais antiga da fila ('pendente', a mais antiga
     * primeiro — FIFO) para 'disponivel', avisando que chegou a vez
     * daquele leitor pegar o livro.
     */
    public function promoverProximaDaFila(int $livroId): void
    {
        $query = "SELECT id FROM " . $this->table_name . "
                  WHERE livro_id = :livro_id AND status = 'pendente'
                  ORDER BY data_reserva ASC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->execute();
        $proxima = $stmt->fetch();

        if ($proxima) {
            $update = $this->conn->prepare(
                "UPDATE " . $this->table_name . " SET status = 'disponivel' WHERE id = :id"
            );
            $update->bindValue(':id', $proxima['id'], PDO::PARAM_INT);
            $update->execute();
        }
    }

    /**
     * Quando o bibliotecário registra o empréstimo para um leitor que
     * estava com reserva 'disponivel' daquele livro, marcamos a reserva
     * como 'atendida' para ela sair da fila.
     */
    public function marcarComoAtendida(int $livroId, int $usuarioId): void
    {
        $query = "UPDATE " . $this->table_name . "
                  SET status = 'atendida'
                  WHERE livro_id = :livro_id AND usuario_id = :usuario_id
                    AND status = 'disponivel'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':livro_id', $livroId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Fila completa (para o painel do bibliotecário/admin). */
    public function listarFilaAtiva(): array
    {
        $query = "SELECT r.*, l.titulo AS livro_titulo, u.nome AS leitor_nome, u.email AS leitor_email
                  FROM " . $this->table_name . " r
                  INNER JOIN livros l ON r.livro_id = l.id
                  INNER JOIN usuarios u ON r.usuario_id = u.id
                  WHERE r.status IN ('pendente', 'disponivel')
                  ORDER BY (r.status = 'disponivel') DESC, r.data_reserva ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Reservas de um leitor específico — usado no Portal do Leitor. */
    public function listarPorUsuario(int $usuarioId): array
    {
        $query = "SELECT r.*, l.titulo AS livro_titulo, l.imagem_capa,
                    (SELECT COUNT(*) FROM " . $this->table_name . " r2
                     WHERE r2.livro_id = r.livro_id AND r2.status = 'pendente'
                       AND r2.data_reserva <= r.data_reserva) AS posicao_fila
                  FROM " . $this->table_name . " r
                  INNER JOIN livros l ON r.livro_id = l.id
                  WHERE r.usuario_id = :usuario_id AND r.status IN ('pendente', 'disponivel')
                  ORDER BY r.data_reserva ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contarFilaAtiva(): int
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name . " WHERE status IN ('pendente', 'disponivel')";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }
}
