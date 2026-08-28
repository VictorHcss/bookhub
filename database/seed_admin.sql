-- ============================================================
-- BookHub — Seed: Usuário Administrador Inicial
-- Rode este script no seu banco `bookhub` para ter um login
-- de administrador pronto assim que o sistema for publicado.
--
-- Login:  admin@bookhub.com
-- Senha:  Admin@123
--
-- IMPORTANTE: troque essa senha assim que possível. O sistema
-- ainda não tem uma tela de "alterar senha" (está na lista de
-- melhorias sugeridas) — por enquanto, pra trocar, gere um novo
-- hash com password_hash('sua_nova_senha', PASSWORD_DEFAULT) no
-- PHP e rode um UPDATE manualmente, ou cadastre um novo admin
-- pela tela de Usuários e desative este.
--
-- Esse script é seguro para rodar mais de uma vez: se o e-mail
-- já existir, ele só atualiza a senha/perfil em vez de duplicar.
-- ============================================================

INSERT INTO usuarios (nome, email, senha, perfil, status)
VALUES (
    'Administrador',
    'admin@bookhub.com',
    '$2b$10$DT23rI4l2NlSodbKM2dfG.hx7FWiQ3u43Xs3BHoYcrIgHC0gxodVq',
    'administrador',
    'ativo'
)
ON DUPLICATE KEY UPDATE
    senha = VALUES(senha),
    perfil = VALUES(perfil),
    status = VALUES(status);
