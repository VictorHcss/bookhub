<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

if ($_SESSION['user_perfil'] === 'usuario') {
    header("Location: portal.php");
    exit();
}

require_once '../config/connect.php';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHub - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fc;
        }

        .navbar-brand {
            font-weight: 700;
        }

        .card-counter {
            border-left: 4px solid;
            border-radius: 8px;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="#">BookHub Admin</a>
            <button class="navbar-expand" type="button">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end">
                <div class="navbar-nav align-items-center">
                    <span class="nav-item text-light me-3">
                        Olá, <strong><?php echo htmlspecialchars($_SESSION['user_nome']); ?></strong>
                        <span class="badge bg-primary text-capitalize"><?php echo $_SESSION['user_perfil']; ?></span>
                    </span>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row mb-4">
            <div class="col">
                <h1 class="h3 mb-0 text-gray-800">Dashboard Geral</h1>
                <p class="text-muted">Bem-vindo ao centro de controle do BookHub.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card card-counter border-left shadow h-100 py-2 bg-white"
                    style="border-left-color: #4e73df;">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total de Livros
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">0</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-book fa-2x text-gray-300" style="color: #dddfeb;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card card-counter border-left shadow h-100 py-2 bg-white"
                    style="border-left-color: #1cc88a;">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Usuários Ativos
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">1</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-gray-300" style="color: #dddfeb;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card card-counter border-left shadow h-100 py-2 bg-white"
                    style="border-left-color: #f6c23e;">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Empréstimos
                                    Ativos</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">0</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clipboard-list fa-2x text-gray-300" style="color: #dddfeb;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-lg-6">
                <div class="card shadow mb-4 bg-white border-0">
                    <div class="card-header bg-transparent py-3 border-0">
                        <h6 class="m-0 font-weight-bold text-primary">Gerenciamento do Acervo</h6>
                    </div>
                    <div class="card-body">
                        <p>Utilize os botões abaixo para gerenciar os módulos ativos:</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="livros.php" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Novo
                                Livro</a>
                            <a href="autores.php" class="btn btn-secondary"><i class="fa-solid fa-feather me-1"></i>
                                Autores</a>
                            <a href="categorias.php" class="btn btn-info text-white"><i
                                    class="fa-solid fa-tags me-1"></i>
                                Categorias</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>