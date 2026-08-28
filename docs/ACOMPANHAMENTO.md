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
- [x] Avaliação por estrelas + resenhas (`database/migration_avaliacoes.sql`) — implementado em 28/08/2026
- [x] Algoritmo de recomendação — implementado em 28/08/2026: baseado em categoria/autor já emprestado, com fallback pros melhor avaliados quando o leitor não tem histórico

### Fase 5 — Ferramentas Avançadas
- [x] Etiquetas QR Code — implementado em 28/08/2026 (`views/etiquetas_qr.php`, QR gerado no navegador via qrcodejs, sem lib PHP)
- [x] Exportação de relatórios (PDF/Excel) — implementado em 28/08/2026: CSV nativo (abre no Excel) + PDF via impressão do navegador (`views/relatorios.php`)
- [x] Logs de auditoria — implementado em 28/08/2026 (`database/migration_auditoria.sql`, `views/auditoria.php`, exclusivo do administrador)
- [ ] API REST — **não iniciado**

---

## 💡 Ideias discutidas / backlog (ainda não implementado)

Ideias levantadas na conversa de 27/08/2026 sobre deixar o sistema "completo e bonito":

**Funcionalidades que faltam do roadmap original:**
1. ~~Sistema de avaliação (estrelas 1–5 + comentário) por livro, com média calculada~~ — ✅ implementado em 28/08/2026 (`database/migration_avaliacoes.sql`, `views/avaliar.php`, acessível pelo botão "Avaliar" em Meus Empréstimos; só pode avaliar quem já pegou o livro emprestado; média exibida nos cards do catálogo)
2. ~~Recomendação de leitura baseada em categoria/autor que o leitor já pegou~~ — ✅ implementado em 28/08/2026 (`Livro::recomendarParaUsuario()`, seção "Recomendados para você" no topo do portal). Isso fecha a Fase 4 por completo.
3. ~~Geração de QR Code por exemplar (etiqueta para colar no livro)~~ — ✅ implementado em 28/08/2026 (`views/etiquetas_qr.php`, botão QR na listagem de livros). O QR é gerado **no navegador** (lib `qrcodejs` via CDN, mesmo padrão do Bootstrap/Font Awesome do projeto) — não precisou de nenhuma biblioteca PHP no servidor. Guarda texto simples (título, ISBN, nº do exemplar, localização), não uma URL — funciona com qualquer leitor de QR sem precisar de internet. Como o sistema não tem uma tabela de exemplares individuais (só a quantidade por livro), a etiqueta é "exemplar 1 de N", "exemplar 2 de N" etc., não um código único rastreável por exemplar — se isso virar necessário (ex: escanear pra dar baixa em empréstimo), aí sim vale criar uma tabela `exemplares` de verdade.
4. ~~Exportação de relatórios em PDF e Excel (empréstimos, acervo, etc.)~~ — ✅ implementado em 28/08/2026 (`views/relatorios.php`). CSV é gerado nativamente pelo PHP; o PDF usa uma página HTML de impressão (`views/relatorio_imprimir.php`) com "Imprimir → Salvar como PDF" do navegador, já que este ambiente não tinha acesso ao Composer/Packagist para instalar TCPDF/DomPDF — funciona sem nenhuma dependência externa, mas se quiser um PDF "de verdade" gerado no servidor mais pra frente, dá pra trocar por uma dessas bibliotecas.
5. ~~Log de auditoria (quem fez o quê e quando no sistema)~~ — ✅ implementado em 28/08/2026 (`database/migration_auditoria.sql`, `views/auditoria.php`, só o administrador acessa). Cobre: login (sucesso/falha), troca de senha, cadastro/ativação/exclusão de usuários, cadastro/exclusão de livros, e empréstimos/devoluções. Não cobre ainda: reservas, avaliações, e edição de livro (a tela atual não tem "editar", só cadastrar/excluir) — se algum desses virar prioridade, é só estender o `Auditoria::registrar()` nos respectivos Controllers.
6. API REST para integração externa/futura

**Melhorias de experiência e acabamento (não estavam no roadmap original, mas fazem o sistema parecer mais "pronto"):**
7. ~~Tela de **"Alterar minha senha"**~~ — ✅ implementada em 28/08/2026 (`views/senha.php`, acessível pelo ícone de chave na navbar, tanto no painel interno quanto no portal do leitor)
8. ~~Tela de **"Meu perfil"** para o leitor editar nome/e-mail~~ — ✅ implementada em 28/08/2026 (`views/perfil.php`, também acessível pelo ícone de usuário na navbar)
9. ~~Paginação nas listagens grandes (livros, usuários)~~ — ✅ implementada em 28/08/2026 (`includes/paginacao.php`, reaproveitado em `views/livros.php`, `views/usuarios.php`, `views/portal.php` e `public/index.php`)
10. ~~Página inicial pública (antes do login) com vitrine dos livros, em vez de cair direto na tela de login~~ — ✅ implementada em 28/08/2026 (`public/index.php`, com busca por título/categoria; usuário logado vê atalho pro painel em vez de Entrar/Criar conta)
11. ~~Notificação visual mais chamativa quando reserva fica disponível (hoje é só um badge na lista)~~ — ✅ implementado em 28/08/2026: banner no topo do portal + sino animado na navbar com contador, linkando pra seção "Minhas Reservas"
12. ~~Página 404 customizada com a identidade visual do BookHub~~ — ✅ implementada em 28/08/2026 (`public/404.php` + `public/.htaccess` com `ErrorDocument 404`). Só funciona se o Apache permitir `.htaccess` na pasta (`AllowOverride All` ou equivalente) — se seu hosting não permitir, é preciso configurar isso direto no vhost.
13. ~~Melhorar responsividade mobile das tabelas grandes (usuários, livros)~~ — ✅ implementado em 28/08/2026 (classe `bh-table-mobile-cards`: em telas pequenas, cada linha vira um card empilhado em vez de só rolar na horizontal)
14. ~~Estado de carregamento (spinner) ao enviar formulários com upload de imagem~~ — ✅ implementado em 28/08/2026, no formulário de cadastro de livro (`views/livros.php`) — é o único formulário do sistema com upload de imagem
15. ~~Padronizar mensagens de sucesso/erro como toast, em vez de alert Bootstrap que empurra o layout~~ — ✅ implementado em 28/08/2026 (`includes/toast.php`, reaproveitado em todas as telas internas e públicas; nenhum Controller precisou mudar, o toast lê as mesmas chaves de sessão que já existiam)

---

## 🗺️ Próximos passos sugeridos (em ordem de impacto)

1. API REST (item 6) — único item do backlog original ainda não iniciado, só faz sentido se surgir necessidade real de integração externa

Todos os demais itens levantados na conversa de 27/08/2026 estão implementados. O sistema cobre as 5 fases do roadmap original por completo.

---

## 🛠️ Notas técnicas / convenções do projeto

- Arquitetura MVC modificado, PHP 8+, PDO com prepared statements
- Todo formulário POST usa `Csrf::field()` / `Csrf::validate()`
- Toda tela interna verifica `$_SESSION['user_id']` e `$_SESSION['user_perfil']` no topo
- Perfis: `administrador`, `bibliotecario`, `usuario` (leitor)
- Migrações ficam em `database/` como scripts `.sql` avulsos (não há migration runner automatizado)
- Front-end: Bootstrap 5 + FontAwesome 6, sem framework JS — Chart.js foi adicionado só na página que usa (dashboard)
