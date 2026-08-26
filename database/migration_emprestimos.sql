-- ============================================================
-- BookHub — Migração: Módulo de Circulação (Empréstimos)
-- Rode este script no seu banco `bookhub` ANTES de atualizar
-- os arquivos PHP, senão a tela de livros vai quebrar (ela passa
-- a fazer JOIN com esta tabela para calcular exemplares disponíveis).
-- ============================================================

CREATE TABLE IF NOT EXISTS emprestimos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    livro_id INT NOT NULL,
    usuario_id INT NOT NULL,
    data_emprestimo DATE NOT NULL,
    data_prevista_devolucao DATE NOT NULL,
    data_devolucao DATE NULL,
    status ENUM('ativo', 'devolvido') NOT NULL DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_emprestimo_livro FOREIGN KEY (livro_id) REFERENCES livros(id),
    CONSTRAINT fk_emprestimo_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),

    INDEX idx_emprestimo_status (status),
    INDEX idx_emprestimo_livro (livro_id),
    INDEX idx_emprestimo_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
