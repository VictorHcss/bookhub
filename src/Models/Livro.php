<?php

class Livro
{
    private $conn;
    private $table_name = "livros";

    public $id;
    public $categoria_id;
    public $autor_id;
    public $titulo;
    public $subtitulo;
    public $isbn;
    public $editora;
    public $ano_publicacao;
    public $numero_paginas;
    public $sinopse;
    public $imagem_capa;
    public $quantidade_exemplares;
    public $localizacao_fisica;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /** Monta a query base (sem ORDER BY/LIMIT) e os params, reaproveitada por listarTudo() e contarComFiltros(). */
    private function construirQueryBase(array $filtros): array
    {
        $query = "SELECT l.*, a.nome as autor_nome, c.nome as categoria_nome,
                    (l.quantidade_exemplares - COALESCE((
                        SELECT COUNT(*) FROM emprestimos e
                        WHERE e.livro_id = l.id AND e.status = 'ativo'
                    ), 0)) AS exemplares_disponiveis,
                    (SELECT AVG(nota) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_media,
                    (SELECT COUNT(*) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_total
                  FROM " . $this->table_name . " l
                  INNER JOIN autores a ON l.autor_id = a.id
                  INNER JOIN categorias c ON l.categoria_id = c.id
                  WHERE 1 = 1";

        $params = [];

        if (!empty($filtros['titulo'])) {
            $query .= " AND l.titulo LIKE :titulo";
            $params[':titulo'] = '%' . $filtros['titulo'] . '%';
        }

        if (!empty($filtros['isbn'])) {
            $query .= " AND l.isbn LIKE :isbn";
            $params[':isbn'] = '%' . $filtros['isbn'] . '%';
        }

        if (!empty($filtros['editora'])) {
            $query .= " AND l.editora LIKE :editora";
            $params[':editora'] = '%' . $filtros['editora'] . '%';
        }

        if (!empty($filtros['ano_publicacao'])) {
            $query .= " AND l.ano_publicacao = :ano_publicacao";
            $params[':ano_publicacao'] = (int) $filtros['ano_publicacao'];
        }

        if (!empty($filtros['autor_id'])) {
            $query .= " AND l.autor_id = :autor_id";
            $params[':autor_id'] = (int) $filtros['autor_id'];
        }

        if (!empty($filtros['categoria_id'])) {
            $query .= " AND l.categoria_id = :categoria_id";
            $params[':categoria_id'] = (int) $filtros['categoria_id'];
        }

        if (!empty($filtros['status']) && $filtros['status'] === 'disponivel') {
            $query .= " HAVING exemplares_disponiveis > 0";
        } elseif (!empty($filtros['status']) && $filtros['status'] === 'emprestado') {
            $query .= " HAVING exemplares_disponiveis <= 0";
        }

        return [$query, $params];
    }

    /**
     * Lista os livros do acervo, com filtros opcionais combináveis:
     * titulo (busca parcial), autor_id, categoria_id e status
     * ('disponivel' ou 'emprestado').
     *
     * Calculamos "exemplares_disponiveis" com uma subquery que soma
     * quantos empréstimos ativos aquele livro tem agora — assim
     * sabemos em tempo real quantos exemplares ainda estão livres,
     * sem precisar guardar esse número duplicado na tabela livros.
     *
     * $pagina e $porPagina são opcionais — sem eles, retorna tudo (usado
     * em telas que precisam da lista inteira, como a vitrine pública e
     * os selects de filtro). Informando os dois, aplica LIMIT/OFFSET.
     */
    public function listarTudo(array $filtros = [], ?int $pagina = null, ?int $porPagina = null): array
    {
        [$query, $params] = $this->construirQueryBase($filtros);
        $query .= " ORDER BY l.titulo ASC";

        if ($pagina !== null && $porPagina !== null) {
            $offset = ($pagina - 1) * $porPagina;
            $query .= " LIMIT :limite OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);
        foreach ($params as $chave => $valor) {
            $stmt->bindValue($chave, $valor);
        }
        if ($pagina !== null && $porPagina !== null) {
            $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Total de livros que batem com os filtros — usado para calcular quantas páginas existem. */
    public function contarComFiltros(array $filtros = []): int
    {
        [$queryBase, $params] = $this->construirQueryBase($filtros);
        $query = "SELECT COUNT(*) AS total FROM (" . $queryBase . ") AS sub";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $chave => $valor) {
            $stmt->bindValue($chave, $valor);
        }
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Recomenda livros ao leitor com base nas categorias e autores dos
     * livros que ele já pegou emprestado (qualquer status), excluindo
     * livros que ele já emprestou. Se o leitor ainda não tem histórico,
     * ou se não sobra nenhum livro novo nessas categorias/autores, cai
     * no fallback de livros em destaque (melhor avaliados).
     */
    public function recomendarParaUsuario(int $usuarioId, int $limite = 6): array
    {
        $query = "SELECT DISTINCT l.categoria_id, l.autor_id
                  FROM emprestimos e
                  INNER JOIN livros l ON e.livro_id = l.id
                  WHERE e.usuario_id = :usuario_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        $historico = $stmt->fetchAll();

        if (empty($historico)) {
            return $this->listarDestaques($limite);
        }

        $categoriaIds = array_values(array_unique(array_column($historico, 'categoria_id')));
        $autorIds = array_values(array_unique(array_column($historico, 'autor_id')));

        $placeholdersCat = implode(',', array_fill(0, count($categoriaIds), '?'));
        $placeholdersAut = implode(',', array_fill(0, count($autorIds), '?'));

        $query = "SELECT l.*, a.nome as autor_nome, c.nome as categoria_nome,
                    (l.quantidade_exemplares - COALESCE((
                        SELECT COUNT(*) FROM emprestimos e2
                        WHERE e2.livro_id = l.id AND e2.status = 'ativo'
                    ), 0)) AS exemplares_disponiveis,
                    (SELECT AVG(nota) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_media,
                    (SELECT COUNT(*) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_total
                  FROM " . $this->table_name . " l
                  INNER JOIN autores a ON l.autor_id = a.id
                  INNER JOIN categorias c ON l.categoria_id = c.id
                  WHERE (l.categoria_id IN ($placeholdersCat) OR l.autor_id IN ($placeholdersAut))
                    AND l.id NOT IN (SELECT livro_id FROM emprestimos WHERE usuario_id = ?)
                  ORDER BY avaliacao_media IS NULL, avaliacao_media DESC, l.id DESC
                  LIMIT ?";

        $params = array_merge($categoriaIds, $autorIds, [$usuarioId, $limite]);

        $stmt = $this->conn->prepare($query);
        foreach ($params as $indice => $valor) {
            $stmt->bindValue($indice + 1, (int) $valor, PDO::PARAM_INT);
        }
        $stmt->execute();
        $recomendados = $stmt->fetchAll();

        return !empty($recomendados) ? $recomendados : $this->listarDestaques($limite);
    }

    /**
     * Livros em destaque para a vitrine pública (antes do login): os
     * melhor avaliados primeiro, depois os mais recentemente cadastrados
     * (para não ficar vazio antes de existirem avaliações).
     */
    public function listarDestaques(int $limite = 8): array
    {
        $query = "SELECT l.*, a.nome as autor_nome, c.nome as categoria_nome,
                    (l.quantidade_exemplares - COALESCE((
                        SELECT COUNT(*) FROM emprestimos e
                        WHERE e.livro_id = l.id AND e.status = 'ativo'
                    ), 0)) AS exemplares_disponiveis,
                    (SELECT AVG(nota) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_media,
                    (SELECT COUNT(*) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_total
                  FROM " . $this->table_name . " l
                  INNER JOIN autores a ON l.autor_id = a.id
                  INNER JOIN categorias c ON l.categoria_id = c.id
                  ORDER BY avaliacao_media IS NULL, avaliacao_media DESC, l.id DESC
                  LIMIT :limite";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Busca um único livro pelo id, com os mesmos dados agregados de listarTudo(). */
    public function buscarPorId(int $id)
    {
        $query = "SELECT l.*, a.nome as autor_nome, c.nome as categoria_nome,
                    (l.quantidade_exemplares - COALESCE((
                        SELECT COUNT(*) FROM emprestimos e
                        WHERE e.livro_id = l.id AND e.status = 'ativo'
                    ), 0)) AS exemplares_disponiveis,
                    (SELECT AVG(nota) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_media,
                    (SELECT COUNT(*) FROM avaliacoes av WHERE av.livro_id = l.id) AS avaliacao_total
                  FROM " . $this->table_name . " l
                  INNER JOIN autores a ON l.autor_id = a.id
                  INNER JOIN categorias c ON l.categoria_id = c.id
                  WHERE l.id = :id LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }
        return false;
    }

    public function contar(): int
    {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }
    public function cadastrar()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET categoria_id = :categoria_id, autor_id = :autor_id, titulo = :titulo, 
                      subtitulo = :subtitulo, isbn = :isbn, editora = :editora, 
                      ano_publicacao = :ano_publicacao, numero_paginas = :numero_paginas, 
                      sinopse = :sinopse, quantidade_exemplares = :quantidade_exemplares, 
                      localizacao_fisica = :localizacao_fisica, imagem_capa = :imagem_capa";

        $stmt = $this->conn->prepare($query);

        // Não escapamos HTML aqui: o PDO com prepared statements já
        // neutraliza SQL Injection, e o escape para exibição
        // (htmlspecialchars) deve acontecer só nas Views, na hora de
        // imprimir o dado na tela — nunca ao gravar no banco.
        $stmt->bindParam(":categoria_id", $this->categoria_id, PDO::PARAM_INT);
        $stmt->bindParam(":autor_id", $this->autor_id, PDO::PARAM_INT);
        $stmt->bindParam(":titulo", $this->titulo);
        $stmt->bindValue(":subtitulo", empty($this->subtitulo) ? null : $this->subtitulo);
        $stmt->bindParam(":isbn", $this->isbn);
        $stmt->bindValue(":editora", empty($this->editora) ? null : $this->editora);
        $stmt->bindValue(":ano_publicacao", empty($this->ano_publicacao) ? null : $this->ano_publicacao, PDO::PARAM_INT);
        $stmt->bindValue(":numero_paginas", empty($this->numero_paginas) ? null : $this->numero_paginas, PDO::PARAM_INT);
        $stmt->bindValue(":sinopse", empty($this->sinopse) ? null : $this->sinopse);
        $stmt->bindParam(":quantidade_exemplares", $this->quantidade_exemplares, PDO::PARAM_INT);
        $stmt->bindValue(":localizacao_fisica", empty($this->localizacao_fisica) ? null : $this->localizacao_fisica);
        $stmt->bindValue(":imagem_capa", empty($this->imagem_capa) ? null : $this->imagem_capa);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function excluir()
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}