<?php

require_once __DIR__ . '/Reserva.php';

class Emprestimo
{
    private $conn;
    private $table_name = "emprestimos";
    private $reservaModel;

    public function __construct($db)
    {
        $this->conn = $db;
        $this->reservaModel = new Reserva($db);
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

    /**
     * Histórico de empréstimos com filtros para relatórios: intervalo de
     * datas (pelo campo data_emprestimo) e status ('ativo' ou 'devolvido').
     */
    public function listarHistoricoComFiltros(array $filtros = []): array
    {
        $query = "SELECT e.*, l.titulo AS livro_titulo, u.nome AS leitor_nome,
                         (e.status = 'ativo' AND e.data_prevista_devolucao < CURDATE()) AS atrasado
                  FROM " . $this->table_name . " e
                  INNER JOIN livros l ON e.livro_id = l.id
                  INNER JOIN usuarios u ON e.usuario_id = u.id
                  WHERE 1 = 1";

        $params = [];

        if (!empty($filtros['data_inicio'])) {
            $query .= " AND e.data_emprestimo >= :data_inicio";
            $params[':data_inicio'] = $filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $query .= " AND e.data_emprestimo <= :data_fim";
            $params[':data_fim'] = $filtros['data_fim'];
        }

        if (!empty($filtros['status'])) {
            $query .= " AND e.status = :status";
            $params[':status'] = $filtros['status'];
        }

        $query .= " ORDER BY e.data_emprestimo DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $chave => $valor) {
            $stmt->bindValue($chave, $valor);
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

    /** Top N livros com mais empréstimos (histórico completo) — para o gráfico do dashboard. */
    public function topLivrosMaisEmprestados(int $limite = 5): array
    {
        $query = "SELECT l.titulo, COUNT(e.id) AS total
                  FROM " . $this->table_name . " e
                  INNER JOIN livros l ON e.livro_id = l.id
                  GROUP BY l.id, l.titulo
                  ORDER BY total DESC
                  LIMIT :limite";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Quantidade de empréstimos registrados por mês, nos últimos $meses meses
     * (incluindo o mês atual) — para o gráfico de tendência do dashboard.
     * Sempre retorna um valor por mês, mesmo que seja zero.
     */
    public function contarPorMes(int $meses = 6): array
    {
        $query = "SELECT DATE_FORMAT(data_emprestimo, '%Y-%m') AS ano_mes, COUNT(*) AS total
                  FROM " . $this->table_name . "
                  WHERE data_emprestimo >= DATE_SUB(CURDATE(), INTERVAL :meses MONTH)
                  GROUP BY ano_mes
                  ORDER BY ano_mes ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':meses', $meses, PDO::PARAM_INT);
        $stmt->execute();
        $porMes = [];
        foreach ($stmt->fetchAll() as $linha) {
            $porMes[$linha['ano_mes']] = (int) $linha['total'];
        }

        // Preenche os meses sem nenhum empréstimo com zero, para o eixo do
        // gráfico ficar completo e não "pular" meses vazios.
        $mesesAbrev = [
            '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Abr',
            '05' => 'Mai', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
            '09' => 'Set', '10' => 'Out', '11' => 'Nov', '12' => 'Dez',
        ];

        $resultado = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $chave = date('Y-m', strtotime("-$i months"));
            [$ano, $mes] = explode('-', $chave);
            $resultado[] = [
                'ano_mes' => $chave,
                'label' => $mesesAbrev[$mes] . '/' . substr($ano, 2),
                'total' => $porMes[$chave] ?? 0,
            ];
        }
        return $resultado;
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
     * Verifica se o leitor já teve, em qualquer momento (ativo ou já
     * devolvido), um empréstimo deste livro — é o critério usado para
     * liberar a avaliação por estrelas: só quem já leu pode avaliar.
     */
    public function leitorJaEmprestouAlgumaVez(int $livroId, int $usuarioId): bool
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name . "
                  WHERE livro_id = :livro_id AND usuario_id = :usuario_id";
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

        $resultado = $stmt->execute();

        if ($resultado) {
            // Se esse leitor estava na fila de reserva desse livro (reserva
            // 'disponivel'), o empréstimo dele consome essa reserva.
            $this->reservaModel->marcarComoAtendida($livroId, $usuarioId);
        }

        return $resultado;
    }

    public function devolver(int $emprestimoId): bool
    {
        $query = "SELECT livro_id FROM " . $this->table_name . " WHERE id = :id AND status = 'ativo'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $emprestimoId, PDO::PARAM_INT);
        $stmt->execute();
        $emprestimo = $stmt->fetch();

        $query = "UPDATE " . $this->table_name . "
                  SET status = 'devolvido', data_devolucao = CURDATE()
                  WHERE id = :id AND status = 'ativo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $emprestimoId, PDO::PARAM_INT);
        $resultado = $stmt->execute();

        if ($resultado && $emprestimo) {
            // Libera a vaga para o próximo leitor da fila de reserva, se houver.
            $this->reservaModel->promoverProximaDaFila((int) $emprestimo['livro_id']);
        }

        return $resultado;
    }
}
