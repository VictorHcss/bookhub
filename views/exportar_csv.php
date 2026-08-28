<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_perfil']) ||
    $_SESSION['user_perfil'] === 'usuario'
) {
    header("Location: ../public/login.php");
    exit();
}

require_once __DIR__ . "/../src/Controllers/RelatorioController.php";

$tipo = $_GET['tipo'] ?? '';
$controller = new RelatorioController();

if ($tipo === 'emprestimos') {
    $filtros = [
        'data_inicio' => $_GET['data_inicio'] ?? '',
        'data_fim' => $_GET['data_fim'] ?? '',
        'status' => $_GET['status'] ?? '',
    ];
    $controller->exportarCsvEmprestimos($filtros);
} elseif ($tipo === 'acervo') {
    $filtros = [
        'autor_id' => $_GET['autor_id'] ?? '',
        'categoria_id' => $_GET['categoria_id'] ?? '',
    ];
    $controller->exportarCsvAcervo($filtros);
} else {
    header("Location: relatorios.php");
    exit();
}
