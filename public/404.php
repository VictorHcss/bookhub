<?php
http_response_code(404);
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookHub - Página não encontrada</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet" />
</head>

<body class="bh-login-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <a href="index.php" class="text-decoration-none">
                    <h1 class="h3 fw-bold text-white">Book<span style="color: var(--bh-accent);">Hub</span></h1>
                </a>

                <div class="card bh-login-card p-4 mt-4">
                    <div class="card-body">
                        <i class="fa-solid fa-book-dead mb-3" style="font-size: 4rem; color: var(--bh-primary);"></i>
                        <h2 class="fw-bold mb-2" style="color: var(--bh-primary);">404</h2>
                        <p class="mb-1 fw-semibold">Esta página saiu de circulação.</p>
                        <p class="text-muted mb-4">O endereço que você tentou acessar não existe ou foi movido — como um livro que sumiu da estante.</p>

                        <div class="d-grid gap-2">
                            <a href="index.php" class="btn btn-bh-primary fw-semibold">
                                <i class="fa-solid fa-house me-1"></i> Voltar para o início
                            </a>
                            <a href="login.php" class="btn btn-outline-secondary btn-sm">
                                Ir para o login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
