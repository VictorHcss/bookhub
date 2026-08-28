-- ============================================================
-- BookHub — Migração: Log de Auditoria
-- Rode este script no seu banco `bookhub` ANTES de atualizar
-- os arquivos PHP.
--
-- Registra quem fez o quê e quando nas ações sensíveis do sistema:
-- login (sucesso/falha), troca de senha, CRUD de usuários e livros,
-- empréstimos e devoluções.
--
-- usuario_id fica NULL em tentativas de login com e-mail que nem
-- existe no sistema (não há usuário pra referenciar ainda).
-- ============================================================

CREATE TABLE IF NOT EXISTS log_auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    usuario_nome_snapshot VARCHAR(150) NULL,
    acao VARCHAR(50) NOT NULL,
    entidade VARCHAR(50) NOT NULL,
    entidade_id INT NULL,
    detalhes VARCHAR(255) NULL,
    ip VARCHAR(45) NULL,
    data_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_log_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,

    INDEX idx_log_usuario (usuario_id),
    INDEX idx_log_entidade (entidade),
    INDEX idx_log_data (data_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
