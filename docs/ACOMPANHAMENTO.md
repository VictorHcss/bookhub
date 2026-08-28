# BookHub — Acompanhamento do Projeto

> Este documento é atualizado a cada nova implementação. Serve para juntar num
> lugar só: o que já foi feito, as ideias que discutimos, e o que ainda falta
> pro sistema ficar completo. Última atualização: **27/08/2026**.

---

## ✅ O que já está implementado

### Fase 1 — Infraestrutura e Cadastros Base
- [x] Conexão PDO com tratamento de exceções
- [x] CRUDs completos: Categorias, Autores e Livros
- [x] Autenticação, controle de acesso (administrador / bibliotecário / leitor) e sessão
- [x] Proteção CSRF em todos os formulários
- [x] **Tela pública de autocadastro** (`public/cadastro.php`) — leitor cria a própria conta
- [x] **Usuário administrador inicial** via seed (`database/seed_admin.sql`)
  - Login: `admin@bookhub.com` — trocar a senha assim que possível (veja o próprio arquivo)

### Fase 2 — Imagens e Consultas Avançadas
- [x] Upload e tratamento seguro de imagens de capa (validação de MIME real, não só extensão)
- [x] Busca com múltiplos filtros combináveis: título, ISBN, editora, ano, autor, categoria e status
  - No painel administrativo (`views/livros.php`)
  - No portal do leitor (`views/portal.php`) — antes só tinha busca por título

### Fase 3 — Circulação e Automação Operacional
- [x] Empréstimos e devoluções, com trava de exemplar indisponível e trava de duplicata
- [x] Cálculo automático de atraso (prazo padrão: 14 dias)
- [x] **Fila de reservas** (`database/migration_reservas.sql`)
  - Leitor reserva livro esgotado; fila é FIFO
  - Reserva mais antiga vira "disponível" automaticamente quando alguém devolve
  - Tela do leitor (portal) e tela do bibliotecário/admin (`views/reservas.php`)
- [x] **Dashboard com Chart.js**: Top 5 livros mais emprestados (barras), empréstimos dos últimos 6 meses (linha), acervo por categoria (rosca)

### Fase 4 — Portal Público e Experiência do Leitor
- [x] Vitrine/catálogo básico com cards e busca (dentro do portal logado)
- [ ] Avaliação por estrelas + resenhas — **não iniciado**
- [ ] Algoritmo de recomendação — **não iniciado**

### Fase 5 — Ferramentas Avançadas
- [ ] Etiquetas QR Code — **não iniciado**
- [ ] Exportação de relatórios (PDF/Excel) — **não iniciado**
- [ ] Logs de auditoria — **não iniciado**
- [ ] API REST — **não iniciado**

---

## 💡 Ideias discutidas / backlog (ainda não implementado)

Ideias levantadas na conversa de 27/08/2026 sobre deixar o sistema "completo e bonito":

**Funcionalidades que faltam do roadmap original:**
1. Sistema de avaliação (estrelas 1–5 + comentário) por livro, com média calculada
2. Recomendação de leitura baseada em categoria/autor que o leitor já pegou
3. Geração de QR Code por exemplar (etiqueta para colar no livro)
4. Exportação de relatórios em PDF e Excel (empréstimos, acervo, etc.)
5. Log de auditoria (quem fez o quê e quando no sistema)
6. API REST para integração externa/futura

**Melhorias de experiência e acabamento (não estavam no roadmap original, mas fazem o sistema parecer mais "pronto"):**
7. Tela de **"Alterar minha senha"** — hoje só dá pra trocar senha de outra pessoa recriando o hash manualmente
8. Tela de **"Meu perfil"** para o leitor editar nome/e-mail
9. Paginação nas listagens grandes (livros, usuários) — hoje carrega tudo de uma vez
10. Página inicial pública (antes do login) com vitrine dos livros, em vez de cair direto na tela de login
11. Notificação visual mais chamativa quando reserva fica disponível (hoje é só um badge na lista)
12. Página 404 customizada com a identidade visual do BookHub
13. Melhorar responsividade mobile das tabelas grandes (usuários, livros)
14. Estado de carregamento (spinner) ao enviar formulários com upload de imagem
15. Padronizar mensagens de sucesso/erro como toast, em vez de alert Bootstrap que empurra o layout

---

## 🗺️ Próximos passos sugeridos (em ordem de impacto)

1. Tela de alterar senha (item 7) — pequeno, mas resolve uma lacuna de segurança básica
2. Avaliação por estrelas (item 1) — fecha a Fase 4 e é bem visível pro leitor
3. Exportação de relatórios PDF/Excel (item 4) — alto valor pra gestão
4. Página pública inicial (item 10) — melhora bastante a primeira impressão do sistema

---

## 🛠️ Notas técnicas / convenções do projeto

- Arquitetura MVC modificado, PHP 8+, PDO com prepared statements
- Todo formulário POST usa `Csrf::field()` / `Csrf::validate()`
- Toda tela interna verifica `$_SESSION['user_id']` e `$_SESSION['user_perfil']` no topo
- Perfis: `administrador`, `bibliotecario`, `usuario` (leitor)
- Migrações ficam em `database/` como scripts `.sql` avulsos (não há migration runner automatizado)
- Front-end: Bootstrap 5 + FontAwesome 6, sem framework JS — Chart.js foi adicionado só na página que usa (dashboard)
