<?php
/**
 * Header compartilhado.
 *
 * Cada view define, ANTES de dar include neste arquivo:
 *   $pageTitle    (string) título da aba do navegador
 *   $activePage   (string) chave usada para destacar o item ativo no menu:
 *                 'dashboard' | 'livros' | 'autores' | 'categorias'
 *
 * Este arquivo assume que a view que o incluiu já rodou session_start()
 * e já validou o login (isset($_SESSION['user_id'])).
 */

$menuItens = [
    'dashboard'  => ['label' => 'Dashboard',    'href' => 'dashboard.php',    'icon' => 'fa-gauge'],
    'livros'     => ['label' => 'Livros',       'href' => 'livros.php',       'icon' => 'fa-book'],
    'autores'    => ['label' => 'Autores',      'href' => 'autores.php',      'icon' => 'fa-feather'],
    'categorias' => ['label' => 'Categorias',   'href' => 'categorias.php',   'icon' => 'fa-tags'],
    'emprestimos' => ['label' => 'Empréstimos', 'href' => 'emprestimos.php', 'icon' => 'fa-right-left'],
    'reservas'   => ['label' => 'Reservas',     'href' => 'reservas.php',    'icon' => 'fa-bookmark'],
    'relatorios' => ['label' => 'Relatórios',   'href' => 'relatorios.php',  'icon' => 'fa-file-export'],
];

if (($_SESSION['user_perfil'] ?? '') === 'administrador') {
    $menuItens['usuarios'] = ['label' => 'Usuários', 'href' => 'usuarios.php', 'icon' => 'fa-users'];
    $menuItens['auditoria'] = ['label' => 'Auditoria', 'href' => 'auditoria.php', 'icon' => 'fa-clipboard-list'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - <?php echo htmlspecialchars($pageTitle ?? ''); ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../public/assets/css/style.css" rel="stylesheet">
</head>

<body>

    <?php include __DIR__ . '/toast.php'; ?>

    <nav class="navbar navbar-expand-lg navbar-dark bh-navbar shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="dashboard.php">Book<span>Hub</span></a>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav align-items-center">
                    <span class="nav-item text-light me-3 small">
                        Olá, <strong><?php echo htmlspecialchars($_SESSION['user_nome'] ?? ''); ?></strong>
                        <span class="badge btn-bh-accent text-capitalize"><?php echo htmlspecialchars($_SESSION['user_perfil'] ?? ''); ?></span>
                    </span>
                    <a href="perfil.php" class="btn btn-outline-light btn-sm me-2" title="Meu perfil">
                        <i class="fa-solid fa-user"></i>
                    </a>
                    <a href="senha.php" class="btn btn-outline-light btn-sm me-2" title="Alterar minha senha">
                        <i class="fa-solid fa-key"></i>
                    </a>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-4">
        <div class="row">

            <aside class="col-lg-2 mb-4">
                <nav class="bh-sidebar">
                    <ul class="nav flex-column">
                        <?php foreach ($menuItens as $chave => $item): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($activePage ?? '') === $chave ? 'active' : ''; ?>"
                                   href="<?php echo $item['href']; ?>">
                                    <i class="fa-solid <?php echo $item['icon']; ?>"></i>
                                    <?php echo $item['label']; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            </aside>

            <main class="col-lg-10">
