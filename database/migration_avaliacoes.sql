-- ============================================================
-- BookHub — Migração: Avaliações por Estrelas
-- Rode este script no seu banco `bookhub` ANTES de atualizar
-- os arquivos PHP.
--
-- Regra de negócio: só pode avaliar quem já teve pelo menos um
-- empréstimo (ativo ou devolvido) daquele livro. Uma avaliação por
-- leitor por livro — avaliar de novo atualiza a nota e o comentário
-- anteriores (chave única livro_id + usuario_id).
-- ============================================================

CREATE TABLE IF NOT EXISTS avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    livro_id INT NOT NULL,
    usuario_id INT NOT NULL,
    nota TINYINT NOT NULL,
    comentario TEXT NULL,
    data_avaliacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_avaliacao_livro FOREIGN KEY (livro_id) REFERENCES livros(id),
    CONSTRAINT fk_avaliacao_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT chk_avaliacao_nota CHECK (nota BETWEEN 1 AND 5),
    CONSTRAINT uq_avaliacao_livro_usuario UNIQUE (livro_id, usuario_id),

    INDEX idx_avaliacao_livro (livro_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
