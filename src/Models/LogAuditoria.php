<?php

class LogAuditoria
{
    private $conn;
    private $table_name = "log_auditoria";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function registrar(?int $usuarioId, ?string $usuarioNome, string $acao, string $entidade, ?int $entidadeId, ?string $detalhes, ?string $ip): bool
    {
        $query = "INSERT INTO " . $this->table_name . "
                  SET usuario_id = :usuario_id, usuario_nome_snapshot = :usuario_nome,
                      acao = :acao, entidade = :entidade, entidade_id = :entidade_id,
                      detalhes = :detalhes, ip = :ip";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':usuario_nome', $usuarioNome);
        $stmt->bindValue(':acao', $acao);
        $stmt->bindValue(':entidade', $entidade);
        $stmt->bindValue(':entidade_id', $entidadeId, $entidadeId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':detalhes', $detalhes);
        $stmt->bindValue(':ip', $ip);

        return $stmt->execute();
    }

    /**
     * Lista o log, mais recente primeiro, com filtros opcionais combináveis:
     * usuario_id, entidade, acao, data_inicio e data_fim (sobre data_hora).
     */
    public function listar(array $filtros = [], int $limite = 200): array
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE 1 = 1";
        $params = [];

        if (!empty($filtros['usuario_id'])) {
            $query .= " AND usuario_id = :usuario_id";
            $params[':usuario_id'] = (int) $filtros['usuario_id'];
        }

        if (!empty($filtros['entidade'])) {
            $query .= " AND entidade = :entidade";
            $params[':entidade'] = $filtros['entidade'];
        }

        if (!empty($filtros['acao'])) {
            $query .= " AND acao = :acao";
            $params[':acao'] = $filtros['acao'];
        }

        if (!empty($filtros['data_inicio'])) {
            $query .= " AND data_hora >= :data_inicio";
            $params[':data_inicio'] = $filtros['data_inicio'] . ' 00:00:00';
        }

        if (!empty($filtros['data_fim'])) {
            $query .= " AND data_hora <= :data_fim";
            $params[':data_fim'] = $filtros['data_fim'] . ' 23:59:59';
        }

        $query .= " ORDER BY data_hora DESC LIMIT :limite";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $chave => $valor) {
            $stmt->bindValue($chave, $valor);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
