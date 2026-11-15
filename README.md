# BookHub

Sistema web para gestão de bibliotecas: centraliza o acervo, organiza empréstimos, devoluções e reservas e oferece um portal para os leitores.

## Funcionalidades

- **Acervo:** cadastro de livros, autores e categorias, com etiquetas em QR Code para os exemplares.
- **Empréstimos e devoluções**, com controle de **reservas**.
- **Portal do leitor** com perfil e **avaliações** de livros.
- **Usuários e perfis de acesso**, com login, cadastro e troca de senha.
- **Relatórios** com versão para impressão e **exportação em CSV**.
- **Auditoria:** registro das ações importantes feitas no sistema.
- **Segurança:** proteção contra CSRF e consultas preparadas com PDO.

## Tecnologias

PHP (organizado em Models, Controllers e Views) · MySQL · PDO · HTML · CSS · JavaScript

## Estrutura

```text
bookhub/
├── config/      # Conexão com o banco de dados
├── database/    # Scripts SQL (migrations e usuário administrador inicial)
├── includes/    # Cabeçalho, rodapé, paginação e notificações
├── public/      # Ponto de entrada: login, cadastro e páginas públicas
├── src/
│   ├── Controllers/
│   ├── Helpers/  # Auditoria e CSRF
│   └── Models/
└── views/       # Telas do sistema
```

## Como executar

1. Tenha PHP 8 e MySQL instalados (XAMPP ou similar funciona).
2. Crie um banco chamado `bookhub` e execute os scripts da pasta `database/`.
3. Ajuste o usuário e a senha do banco em `config/connect.php`, se necessário.
4. Aponte o servidor para a pasta `public/` e acesse pelo navegador.

---

Projeto de estudo desenvolvido por [Victor Henrique](https://github.com/VictorHcss).
