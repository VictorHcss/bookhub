-- ============================================================
-- BookHub — Migração: Fila de Reservas
-- Rode este script no seu banco `bookhub` ANTES de atualizar
-- os arquivos PHP.
--
-- Regra de negócio: um leitor só pode reservar um livro que
-- está com todos os exemplares emprestados no momento. Quando
-- um exemplar é devolvido, a reserva mais antiga da fila
-- ('pendente') passa automaticamente para 'disponivel' — sinal
-- de que aquele leitor tem prioridade para pegar o livro
-- emprestado.
-- ============================================================

CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    livro_id INT NOT NULL,
    usuario_id INT NOT NULL,
    data_reserva DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pendente', 'disponivel', 'atendida', 'cancelada') NOT NULL DEFAULT 'pendente',
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_reserva_livro FOREIGN KEY (livro_id) REFERENCES livros(id),
    CONSTRAINT fk_reserva_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),

    INDEX idx_reserva_status (status),
    INDEX idx_reserva_livro (livro_id),
    INDEX idx_reserva_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
