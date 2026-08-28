<?php

require_once __DIR__ . '/../../config/connect.php';
require_once __DIR__ . '/../Models/LogAuditoria.php';

/**
 * Helper estático de auditoria — chame Auditoria::registrar(...) de dentro
 * de qualquer Controller, sem precisar instanciar nada manualmente.
 * Abre sua própria conexão porque é chamado de vários Controllers que já
 * têm a própria instância de $db, e não vale a pena acoplar a isso.
 */
class Auditoria
{
    public static function registrar(string $acao, string $entidade, ?int $entidadeId = null, ?string $detalhes = null): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        try {
            $database = new Database();
            $db = $database->getConnection();
            $log = new LogAuditoria($db);

            $usuarioId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $usuarioNome = $_SESSION['user_nome'] ?? null;
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            $log->registrar($usuarioId, $usuarioNome, $acao, $entidade, $entidadeId, $detalhes, $ip);
        } catch (Throwable $e) {
            // Falha ao gravar o log nunca deve derrubar a ação principal do
            // usuário (ex: se a tabela ainda não existir porque a migração
            // não rodou) — por isso engolimos o erro aqui silenciosamente.
        }
    }
}
